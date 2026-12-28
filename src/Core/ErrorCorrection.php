<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

/** How much of a QR code can be damaged before it stops scanning. */
enum ErrorCorrection: string
{
    case Medium = 'medium (15%)';
    case Low = 'low (7%)';
    case Quartile = 'quartile (25%)';
    case High = 'high (30%)';

    /** The two bits that name this level inside the symbol. */
    public function formatBits(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Medium => 0,
            self::Quartile => 3,
            self::High => 2,
        };
    }

    /** @return array{int, int} Number of blocks, and check bytes in each block. */
    public function blocks(int $version): array
    {
        [$blocks, $check] = match ($this) {
            self::Low => [[1, 1, 1, 1, 1, 2, 2, 2, 2, 4], [7, 10, 15, 20, 26, 18, 20, 24, 30, 18]],
            self::Medium => [[1, 1, 1, 2, 2, 4, 4, 4, 5, 5], [10, 16, 26, 18, 24, 16, 18, 22, 22, 26]],
            self::Quartile => [[1, 1, 2, 2, 4, 4, 6, 6, 8, 8], [13, 22, 18, 26, 18, 24, 18, 22, 20, 24]],
            self::High => [[1, 1, 2, 4, 4, 4, 5, 6, 8, 8], [17, 28, 22, 16, 22, 28, 26, 26, 24, 28]],
        };

        return [$blocks[$version - 1], $check[$version - 1]];
    }
}
