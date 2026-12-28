<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

/** Time-based one-time passwords, as defined by RFC 6238. */
final readonly class Totp
{
    public const int PERIOD = 30;

    public function __construct(
        #[\SensitiveParameter] private string $key,
        private int $digits = 6,
    ) {
    }

    public function at(int $time): string
    {
        $hash = hash_hmac('sha1', pack('J', intdiv($time, self::PERIOD)), $this->key, true);
        $offset = ord($hash[19]) & 0x0F;
        $number = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($number % 10 ** $this->digits), $this->digits, '0', STR_PAD_LEFT);
    }

    /** Also accepts the previous and next code, and compares in constant time. */
    public function verify(#[\SensitiveParameter] string $code, int $time): bool
    {
        $valid = false;
        foreach ([-1, 0, 1] as $step) {
            $valid = hash_equals($this->at($time + $step * self::PERIOD), $code) || $valid;
        }

        return $valid;
    }
}
