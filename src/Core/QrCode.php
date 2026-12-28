<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

use Anuz\MiniApps\InvalidInput;

/** A QR code encoder for ISO/IEC 18004 versions 1 to 10, in byte mode. */
final class QrCode
{
    private const int MAX_VERSION = 10;

    public readonly int $size;

    /** @var array<int, array<int, bool>> Rows of modules, true is dark. */
    private array $modules;

    /** @var array<int, array<int, bool>> Modules that data must not overwrite. */
    private array $reserved;

    private function __construct(public readonly int $version, private readonly ErrorCorrection $level)
    {
        $this->size = $version * 4 + 17;
        $this->modules = $this->reserved = array_fill(0, $this->size, array_fill(0, $this->size, false));
    }

    /** @throws InvalidInput */
    public static function encode(string $text, ErrorCorrection $level = ErrorCorrection::Medium): self
    {
        for ($version = 1; $version <= self::MAX_VERSION; $version++) {
            $capacity = self::dataBytes($version, $level);
            $lengthBits = $version < 10 ? 8 : 16;
            if (4 + $lengthBits + strlen($text) * 8 <= $capacity * 8) {
                $qr = new self($version, $level);
                $qr->drawFixedPatterns();
                $qr->drawData($qr->protect(self::pack($text, $lengthBits, $capacity)));
                $qr->applyBestMask();

                return $qr;
            }
        }

        throw new InvalidInput('That text is too long for this error correction level.');
    }

    public function isDark(int $x, int $y): bool
    {
        return $this->modules[$y][$x] ?? false;
    }

    private static function totalBytes(int $version): int
    {
        $bits = (16 * $version + 128) * $version + 64;
        if ($version >= 2) {
            $align = intdiv($version, 7) + 2;
            $bits -= (25 * $align - 10) * $align - 55;
        }

        return intdiv($version >= 7 ? $bits - 36 : $bits, 8);
    }

    private static function dataBytes(int $version, ErrorCorrection $level): int
    {
        [$blocks, $check] = $level->blocks($version);

        return self::totalBytes($version) - $blocks * $check;
    }

    /** @return list<int> Mode, length, text and padding, as bytes. */
    private static function pack(string $text, int $lengthBits, int $capacity): array
    {
        $bits = '0100' . str_pad(decbin(strlen($text)), $lengthBits, '0', STR_PAD_LEFT);
        foreach (str_split($text) as $byte) {
            $bits .= sprintf('%08b', ord($byte));
        }
        $bits .= str_repeat('0', min(4, $capacity * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $bytes = array_map(static fn (string $b): int => (int) bindec($b), str_split($bits, 8));
        for ($pad = 0xEC; count($bytes) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $bytes[] = $pad;
        }

        return $bytes;
    }

    /**
     * Splits the data into blocks, adds check bytes and interleaves everything,
     * so that a scratch damages a little of each block and not all of one.
     *
     * @param list<int> $data
     * @return list<int>
     */
    private function protect(array $data): array
    {
        [$count, $checkSize] = $this->level->blocks($this->version);
        $short = intdiv(count($data), $count);
        $longBlocks = count($data) % $count;
        $blocks = $checks = [];
        for ($i = 0, $at = 0; $i < $count; $i++) {
            $length = $short + ($i >= $count - $longBlocks ? 1 : 0);
            $blocks[] = $block = array_slice($data, $at, $length);
            $checks[] = ReedSolomon::checkBytes($block, $checkSize);
            $at += $length;
        }
        $out = [];
        for ($i = 0; $i <= $short; $i++) {
            foreach ($blocks as $block) {
                if (isset($block[$i])) {
                    $out[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $checkSize; $i++) {
            foreach ($checks as $check) {
                $out[] = $check[$i];
            }
        }

        return $out;
    }

    private function reserve(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->reserved[$y][$x] = true;
    }

    private function drawFixedPatterns(): void
    {
        $end = $this->size - 1;
        for ($i = 0; $i < $this->size; $i++) {
            $this->reserve(6, $i, $i % 2 === 0);
            $this->reserve($i, 6, $i % 2 === 0);
        }

        foreach ([[3, 3], [$end - 3, 3], [3, $end - 3]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x <= $end && $y >= 0 && $y <= $end) {
                        $ring = max(abs($dx), abs($dy));
                        $this->reserve($x, $y, $ring !== 2 && $ring !== 4);
                    }
                }
            }
        }

        $centres = $this->alignmentCentres();
        $last = count($centres) - 1;
        foreach ($centres as $i => $cx) {
            foreach ($centres as $j => $cy) {
                if (in_array([$i, $j], [[0, 0], [0, $last], [$last, 0]], true)) {
                    continue; // A finder pattern is already there.
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->reserve($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        $this->drawFormat(0);
        if ($this->version >= 7) {
            $this->drawVersion();
        }
    }

    /** @return list<int> */
    private function alignmentCentres(): array
    {
        if ($this->version === 1) {
            return [];
        }
        $count = intdiv($this->version, 7) + 2;
        $step = intdiv($this->version * 8 + $count * 3 + 5, $count * 4 - 4) * 2;
        $centres = [6];
        for ($i = $count - 2; $i >= 0; $i--) {
            $centres[] = $this->size - 7 - $i * $step;
        }

        return $centres;
    }

    private function drawFormat(int $mask): void
    {
        $data = $this->level->formatBits() << 3 | $mask;
        $remainder = $data;
        for ($i = 0; $i < 10; $i++) {
            $remainder = ($remainder << 1) ^ (($remainder >> 9) * 0x537);
        }
        $bits = ($data << 10 | $remainder) ^ 0x5412;
        $bit = static fn (int $i): bool => (bool) ($bits >> $i & 1);

        for ($i = 0; $i < 15; $i++) {
            // One copy runs around the top left corner, stepping over the timing lines.
            [$x, $y] = match (true) {
                $i < 6 => [8, $i],
                $i === 6 => [8, 7],
                $i === 7 => [8, 8],
                $i === 8 => [7, 8],
                default => [14 - $i, 8],
            };
            $this->reserve($x, $y, $bit($i));
            // The other copy is split between the remaining two corners.
            $i < 8
                ? $this->reserve($this->size - 1 - $i, 8, $bit($i))
                : $this->reserve(8, $this->size - 15 + $i, $bit($i));
        }
        $this->reserve(8, $this->size - 8, true);
    }

    private function drawVersion(): void
    {
        $remainder = $this->version;
        for ($i = 0; $i < 12; $i++) {
            $remainder = ($remainder << 1) ^ (($remainder >> 11) * 0x1F25);
        }
        $bits = $this->version << 12 | $remainder;
        for ($i = 0; $i < 18; $i++) {
            $dark = (bool) ($bits >> $i & 1);
            $a = $this->size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $this->reserve($a, $b, $dark);
            $this->reserve($b, $a, $dark);
        }
    }

    /** @param list<int> $bytes Placed in a zigzag of two-module columns, starting at the bottom right. */
    private function drawData(array $bytes): void
    {
        $i = 0;
        $total = count($bytes) * 8;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $this->size; $step++) {
                $upward = (($right + 1) & 2) === 0;
                $y = $upward ? $this->size - 1 - $step : $step;
                foreach ([$right, $right - 1] as $x) {
                    if (!$this->reserved[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (bool) ($bytes[$i >> 3] >> (7 - ($i & 7)) & 1);
                        $i++;
                    }
                }
            }
        }
    }

    private function applyBestMask(): void
    {
        $best = 0;
        $lowest = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->toggleMask($mask);
            $this->drawFormat($mask);
            $penalty = $this->penalty();
            if ($penalty < $lowest) {
                [$best, $lowest] = [$mask, $penalty];
            }
            $this->toggleMask($mask); // Masking twice restores the original.
        }
        $this->toggleMask($best);
        $this->drawFormat($best);
    }

    private function toggleMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                $flip = match ($mask) {
                    0 => ($x + $y) % 2,
                    1 => $y % 2,
                    2 => $x % 3,
                    3 => ($x + $y) % 3,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2,
                    5 => $x * $y % 2 + $x * $y % 3,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2,
                    default => (($x + $y) % 2 + $x * $y % 3) % 2,
                } === 0;
                if ($flip && !$this->reserved[$y][$x]) {
                    $this->modules[$y][$x] = !$this->modules[$y][$x];
                }
            }
        }
    }

    /** Scores how hard the symbol is to scan, by the four rules of the standard. */
    private function penalty(): int
    {
        $score = $dark = 0;
        $rows = array_map(
            static fn (array $row): string => implode('', array_map(static fn (bool $m): string => $m ? '1' : '0', $row)),
            $this->modules,
        );
        $columns = [];
        for ($x = 0; $x < $this->size; $x++) {
            $columns[] = implode('', array_map(static fn (string $row): string => $row[$x], $rows));
        }
        foreach ([...$rows, ...$columns] as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) {
                $score += strlen($run) - 2;
            }
            $score += 40 * ((int) preg_match_all('/(?=10111010000)/', $line) + (int) preg_match_all('/(?=00001011101)/', $line));
        }
        for ($y = 0; $y < $this->size; $y++) {
            $dark += substr_count($rows[$y], '1');
            for ($x = 0; $y > 0 && $x < $this->size - 1; $x++) {
                $pair = substr($rows[$y], $x, 2);
                if (($pair === '00' || $pair === '11') && $pair === substr($rows[$y - 1], $x, 2)) {
                    $score += 3;
                }
            }
        }

        return $score + 10 * intdiv((int) abs($dark * 20 - $this->size ** 2 * 10), $this->size ** 2);
    }
}
