<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

use Anuz\MiniApps\InvalidInput;

/** RFC 4648 Base32, the format authenticator apps use for secrets. */
final class Base32
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= sprintf('%08b', ord($byte));
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[(int) bindec(str_pad($chunk, 5, '0'))];
        }

        return $bytes === '' ? '' : $out;
    }

    /** @throws InvalidInput */
    public static function decode(string $text): string
    {
        $text = rtrim(strtoupper(str_replace([' ', '-'], '', $text)), '=');
        $bits = '';
        foreach ($text === '' ? [] : str_split($text) as $letter) {
            $value = strpos(self::ALPHABET, $letter);
            if ($value === false) {
                throw new InvalidInput('The secret may only use the letters A to Z and the digits 2 to 7.');
            }
            $bits .= sprintf('%05b', $value);
        }
        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $out .= chr((int) bindec($chunk));
            }
        }

        return $out;
    }
}
