<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

/**
 * A perfect maze: exactly one route joins any two rooms.
 * It is carved by a random depth-first walk and solved by breadth-first search.
 */
final readonly class Maze
{
    /** @param array<int, list<int>> $doors For each room, the rooms it opens onto. */
    private function __construct(public int $width, public int $height, private array $doors)
    {
    }

    public static function carve(int $width, int $height, Dice $dice): self
    {
        $doors = array_fill(0, $width * $height, []);
        $seen = [0 => true];
        $trail = [0];
        while ($trail !== []) {
            $room = $trail[array_key_last($trail)];
            $x = $room % $width;
            $choices = [];
            foreach ([[$x > 0, -1], [$x < $width - 1, 1], [$room >= $width, -$width], [$room < $width * ($height - 1), $width]] as [$inside, $step]) {
                if ($inside && !isset($seen[$room + $step])) {
                    $choices[] = $room + $step;
                }
            }
            if ($choices === []) {
                array_pop($trail);
                continue;
            }
            $next = $dice->pick($choices);
            $doors[$room][] = $next;
            $doors[$next][] = $room;
            $seen[$next] = true;
            $trail[] = $next;
        }

        return new self($width, $height, $doors);
    }

    public function joined(int $a, int $b): bool
    {
        return in_array($b, $this->doors[$a] ?? [], true);
    }

    /** @return array{distance: array<int, int>, route: list<int>} Steps from the start to each room, and the way out. */
    public function solve(int $from, int $to): array
    {
        $distance = [$from => 0];
        $cameFrom = [];
        $queue = [$from];
        for ($i = 0; $i < count($queue); $i++) {
            $room = $queue[$i];
            foreach ($this->doors[$room] as $next) {
                if (!isset($distance[$next])) {
                    $distance[$next] = $distance[$room] + 1;
                    $cameFrom[$next] = $room;
                    $queue[] = $next;
                }
            }
        }
        $route = [$to];
        while (isset($cameFrom[$route[0]])) {
            array_unshift($route, $cameFrom[$route[0]]);
        }

        return ['distance' => $distance, 'route' => $route];
    }
}
