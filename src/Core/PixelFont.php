<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

/** A 5 by 7 pixel alphabet. Each letter is five columns, with the lowest bit at the top. */
final class PixelFont
{
    public const int HEIGHT = 7;

    private const array GLYPHS = [
        'A' => '7E1111117E', 'B' => '7F49494936', 'C' => '3E41414122', 'D' => '7F4141221C', 'E' => '7F49494941',
        'F' => '7F09090901', 'G' => '3E4149497A', 'H' => '7F0808087F', 'I' => '00417F4100', 'J' => '2040413F01',
        'K' => '7F08142241', 'L' => '7F40404040', 'M' => '7F020C027F', 'N' => '7F0408107F', 'O' => '3E4141413E',
        'P' => '7F09090906', 'Q' => '3E4151215E', 'R' => '7F09192946', 'S' => '4649494931', 'T' => '01017F0101',
        'U' => '3F4040403F', 'V' => '1F2040201F', 'W' => '3F4038403F', 'X' => '6314081463', 'Y' => '0708700807',
        'Z' => '6151494543', '0' => '3E5149453E', '1' => '00427F4000', '2' => '4261514946', '3' => '2141454B31',
        '4' => '1814127F10', '5' => '2745454539', '6' => '3C4A494930', '7' => '0171090503', '8' => '3649494936',
        '9' => '064949291E', ' ' => '0000000000',
    ];

    public static function supports(string $text): bool
    {
        return array_diff(str_split(strtoupper($text)), array_map(strval(...), array_keys(self::GLYPHS))) === [];
    }

    /** @return list<string> Seven rows, where '#' is ink. */
    public static function write(string $text): array
    {
        $rows = array_fill(0, self::HEIGHT, '');
        foreach (str_split(strtoupper($text)) as $i => $letter) {
            $columns = array_map(hexdec(...), str_split(self::GLYPHS[$letter] ?? self::GLYPHS[' '], 2));
            foreach ($rows as $y => $row) {
                $rows[$y] = $row . ($i > 0 ? '.' : '')
                    . implode('', array_map(static fn (int|float $c): string => ((int) $c >> $y) & 1 ? '#' : '.', $columns));
            }
        }

        return $rows;
    }
}
