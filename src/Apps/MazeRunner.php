<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Apps;

use Anuz\MiniApps\Core\Dice;
use Anuz\MiniApps\Core\Maze;
use Anuz\MiniApps\Input;
use Anuz\MiniApps\MiniApp;
use Anuz\MiniApps\Option;
use Anuz\MiniApps\Svg;

/** Carves a maze, floods it to find the way out, then draws the route. */
final class MazeRunner implements MiniApp
{
    private const int ROOM = 20;
    private const int MARGIN = 20;

    public function slug(): string
    {
        return 'maze';
    }

    public function title(): string
    {
        return 'Maze Runner';
    }

    public function summary(): string
    {
        return 'Carves a maze, floods it with a breadth-first search, and draws the shortest way out.';
    }

    public function options(): array
    {
        return [
            Option::number('seed', 'Seed', 108, 1, 9999),
            Option::number('width', 'Rooms across', 36, 8, 48),
            Option::number('height', 'Rooms down', 14, 6, 30),
        ];
    }

    public function render(Input $input): Svg
    {
        $width = $input->int('width');
        $height = $input->int('height');
        $maze = Maze::carve($width, $height, new Dice($input->int('seed')));
        ['distance' => $distance, 'route' => $route] = $maze->solve(0, $width * $height - 1);
        $furthest = max(1, ...$distance);
        $steps = count($route) - 1;

        $svg = new Svg($width * self::ROOM + 2 * self::MARGIN, $height * self::ROOM + 2 * self::MARGIN, "A maze solved in {$steps} steps");
        $svg->css('
            .w{opacity:0;animation:flood 9s infinite}
            @keyframes flood{0%{opacity:0}4%,88%{opacity:1}96%,100%{opacity:0}}
            .r{stroke-dasharray:1;stroke-dashoffset:1;animation:run 9s linear infinite}
            @keyframes run{0%,40%{stroke-dashoffset:1}66%,90%{stroke-dashoffset:0;opacity:1}96%,100%{stroke-dashoffset:0;opacity:0}}
            @media(prefers-reduced-motion:reduce){.w,.r{animation:none;opacity:1;stroke-dashoffset:0}}
        ');
        $svg->add('rect', ['width' => $svg->width, 'height' => $svg->height, 'rx' => 14, 'fill' => '#14182b']);

        $svg->begin('g', ['transform' => 'translate(' . self::MARGIN . ' ' . self::MARGIN . ')']);
        foreach ($distance as $room => $steps) {
            $far = $steps / $furthest;
            $svg->add('rect', [
                'class' => 'w', 'x' => $room % $width * self::ROOM, 'y' => intdiv($room, $width) * self::ROOM,
                'width' => self::ROOM, 'height' => self::ROOM,
                'fill' => 'hsl(' . Svg::n(215 + 120 * $far) . ' 62% ' . Svg::n(34 + 14 * $far) . '%)',
                'style' => 'animation-delay:' . Svg::n($far * 2.8) . 's',
            ]);
        }
        $svg->add('path', ['d' => $this->walls($maze), 'fill' => 'none', 'stroke' => '#dfe6ff', 'stroke-width' => 2.4, 'stroke-linecap' => 'round']);
        $points = array_map(fn (int $room): string => ($room % $width + .5) * self::ROOM . ' ' . (intdiv($room, $width) + .5) * self::ROOM, $route);
        $svg->add('path', [
            'class' => 'r', 'd' => 'M' . implode('L', $points), 'pathLength' => 1, 'fill' => 'none',
            'stroke' => '#ffd23f', 'stroke-width' => 6, 'stroke-linejoin' => 'round',
        ]);
        foreach ([[$route[0], '#58e08d'], [$route[count($route) - 1], '#ff5d5d']] as [$room, $fill]) {
            $svg->add('circle', ['cx' => ($room % $width + .5) * self::ROOM, 'cy' => (intdiv($room, $width) + .5) * self::ROOM, 'r' => 6.5, 'fill' => $fill, 'stroke' => '#14182b', 'stroke-width' => 1.5]);
        }

        return $svg->end();
    }

    private function walls(Maze $maze): string
    {
        $size = self::ROOM;
        $right = $maze->width * $size;
        $bottom = $maze->height * $size;
        $path = "M0 0H{$right}V{$bottom}H0Z";
        for ($room = 0; $room < $maze->width * $maze->height; $room++) {
            $x = $room % $maze->width;
            $y = intdiv($room, $maze->width);
            if ($x < $maze->width - 1 && !$maze->joined($room, $room + 1)) {
                $path .= 'M' . ($x + 1) * $size . ' ' . $y * $size . "v{$size}";
            }
            if ($y < $maze->height - 1 && !$maze->joined($room, $room + $maze->width)) {
                $path .= 'M' . $x * $size . ' ' . ($y + 1) * $size . "h{$size}";
            }
        }

        return $path;
    }
}
