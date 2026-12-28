<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/** Repeatable randomness: the same seed always draws the same picture. */
final readonly class Dice
{
    private Randomizer $randomizer;

    public function __construct(int $seed)
    {
        $this->randomizer = new Randomizer(new Xoshiro256StarStar($seed));
    }

    public function between(float $min, float $max): float
    {
        return $min + ($max - $min) * $this->randomizer->getFloat(0, 1);
    }

    /**
     * @template T
     * @param non-empty-list<T> $items
     * @return T
     */
    public function pick(array $items): mixed
    {
        return $items[$this->randomizer->getInt(0, count($items) - 1)];
    }
}
