<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

/** Conway's Game of Life on a grid whose edges wrap around. */
final readonly class World
{
    /** @param array<int, true> $alive Keys are y * width + x. */
    private function __construct(public int $width, public int $height, private array $alive)
    {
    }

    /** @param list<string> $rows '#' is a living cell, anything else is empty. */
    public static function fromRows(array $rows): self
    {
        $width = max([0, ...array_map(strlen(...), $rows)]);
        $alive = [];
        foreach ($rows as $y => $row) {
            foreach (str_split($row) as $x => $cell) {
                if ($cell === '#') {
                    $alive[$y * $width + $x] = true;
                }
            }
        }

        return new self($width, count($rows), $alive);
    }

    public function isAlive(int $x, int $y): bool
    {
        return isset($this->alive[$y * $this->width + $x]);
    }

    public function population(): int
    {
        return count($this->alive);
    }

    /** Only cells beside a living one can change, so empty space costs nothing. */
    public function next(): self
    {
        $neighbours = [];
        foreach (array_keys($this->alive) as $key) {
            $x = $key % $this->width;
            $y = intdiv($key, $this->width);
            for ($dy = -1; $dy <= 1; $dy++) {
                for ($dx = -1; $dx <= 1; $dx++) {
                    if ($dx !== 0 || $dy !== 0) {
                        $near = (($y + $dy + $this->height) % $this->height) * $this->width
                            + ($x + $dx + $this->width) % $this->width;
                        $neighbours[$near] = ($neighbours[$near] ?? 0) + 1;
                    }
                }
            }
        }
        $alive = [];
        foreach ($neighbours as $key => $count) {
            if ($count === 3 || ($count === 2 && isset($this->alive[$key]))) {
                $alive[$key] = true;
            }
        }

        return new self($this->width, $this->height, $alive);
    }
}
