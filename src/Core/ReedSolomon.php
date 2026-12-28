<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

/** Reed-Solomon check bytes over GF(2^8), using the QR code polynomial 0x11D. */
final class ReedSolomon
{
    /**
     * @param list<int> $data
     * @return list<int>
     */
    public static function checkBytes(array $data, int $count): array
    {
        $generator = [...array_fill(0, $count - 1, 0), 1];
        $root = 1;
        for ($i = 0; $i < $count; $i++) {
            for ($j = 0; $j < $count; $j++) {
                $generator[$j] = self::multiply($generator[$j], $root) ^ ($generator[$j + 1] ?? 0);
            }
            $root = self::multiply($root, 2);
        }

        $remainder = array_fill(0, $count, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;
            foreach ($generator as $i => $coefficient) {
                $remainder[$i] ^= self::multiply($coefficient, $factor);
            }
        }

        return array_values($remainder);
    }

    public static function multiply(int $a, int $b): int
    {
        $product = 0;
        for (; $b > 0; $b >>= 1) {
            if ($b & 1) {
                $product ^= $a;
            }
            $a = ($a << 1) ^ ($a & 0x80 ? 0x11D : 0);
        }

        return $product;
    }
}
