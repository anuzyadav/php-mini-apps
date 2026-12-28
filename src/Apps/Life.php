<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Apps;

use Anuz\MiniApps\Core\PixelFont;
use Anuz\MiniApps\Core\World;
use Anuz\MiniApps\Input;
use Anuz\MiniApps\InvalidInput;
use Anuz\MiniApps\MiniApp;
use Anuz\MiniApps\Option;
use Anuz\MiniApps\Svg;

/** Writes a name on a contribution graph, then plays Conway's Game of Life with it. */
final class Life implements MiniApp
{
    private const int COLUMNS = 53;
    private const int ROWS = 13;
    private const int CELL = 14;
    private const int HOLD = 9;
    private const float FRAME = .16;

    /** Empty, then a living cell from newborn to old. */
    private const array GREENS = ['#161b22', '#56d364', '#2ea043', '#196c2e', '#0f5323'];

    public function slug(): string
    {
        return 'life';
    }

    public function title(): string
    {
        return 'Contribution Life';
    }

    public function summary(): string
    {
        return 'Your name on a contribution graph comes alive under the rules of Conway\'s Game of Life.';
    }

    public function options(): array
    {
        return [
            Option::text('name', 'Name (A to Z, 0 to 9)', 'ANUZ', 8),
            Option::number('generations', 'Generations', 60, 10, 120),
        ];
    }

    public function render(Input $input): Svg
    {
        $name = $input->text('name');
        if (!PixelFont::supports($name)) {
            throw new InvalidInput('The name can only use the letters A to Z, digits and spaces.');
        }
        $history = $this->play($this->place($name), $input->int('generations'));
        $seconds = Svg::n(count($history) * self::FRAME) . 's';

        $svg = new Svg(self::COLUMNS * self::CELL + 26, self::ROWS * self::CELL + 26, "{$name} playing the Game of Life");
        $svg->add('rect', ['width' => $svg->width, 'height' => $svg->height, 'rx' => 12, 'fill' => '#0d1117']);
        for ($y = 0; $y < self::ROWS; $y++) {
            for ($x = 0; $x < self::COLUMNS; $x++) {
                $levels = array_map(static fn (array $ages): int => $ages[$y * self::COLUMNS + $x] ?? 0, $history);
                $svg->begin('rect', [
                    'x' => 14 + $x * self::CELL, 'y' => 14 + $y * self::CELL, 'width' => 11, 'height' => 11, 'rx' => 2,
                    'fill' => self::GREENS[$levels[0]],
                ]);
                $this->animate($svg, $levels, $seconds);
                $svg->end();
            }
        }

        return $svg;
    }

    private function place(string $name): World
    {
        $letters = PixelFont::write($name);
        $left = intdiv(self::COLUMNS - strlen($letters[0]), 2);
        $top = intdiv(self::ROWS - PixelFont::HEIGHT, 2);
        $rows = array_fill(0, self::ROWS, str_repeat('.', self::COLUMNS));
        foreach ($letters as $i => $row) {
            $rows[$top + $i] = str_pad(str_repeat('.', $left) . $row, self::COLUMNS, '.');
        }

        return World::fromRows(array_values($rows));
    }

    /** @return non-empty-list<array<int, int>> For each frame, the colour level of every living cell. */
    private function play(World $world, int $generations): array
    {
        $first = $this->levels($world, []);
        $history = array_fill(0, self::HOLD, $first);
        $ages = $first;
        for ($i = 0; $i < $generations; $i++) {
            $world = $world->next();
            $history[] = $ages = $this->levels($world, $ages);
        }

        return $history;
    }

    /**
     * @param array<int, int> $before
     * @return array<int, int>
     */
    private function levels(World $world, array $before): array
    {
        $levels = [];
        for ($key = 0; $key < self::COLUMNS * self::ROWS; $key++) {
            if ($world->isAlive($key % self::COLUMNS, intdiv($key, self::COLUMNS))) {
                $levels[$key] = min(count(self::GREENS) - 1, ($before[$key] ?? 0) + 1);
            }
        }

        return $levels;
    }

    /**
     * Only writes the moments when a cell changes, which makes the file several times smaller.
     *
     * @param list<int> $levels
     */
    private function animate(Svg $svg, array $levels, string $seconds): void
    {
        $times = $values = [];
        foreach ($levels as $i => $level) {
            if ($i === 0 || $level !== $levels[$i - 1]) {
                $times[] = rtrim(sprintf('%.4F', $i / count($levels)), '0.') ?: '0';
                $values[] = self::GREENS[$level];
            }
        }
        if (count($values) > 1) {
            $svg->add('animate', [
                'attributeName' => 'fill', 'calcMode' => 'discrete', 'dur' => $seconds, 'repeatCount' => 'indefinite',
                'keyTimes' => implode(';', $times), 'values' => implode(';', $values),
            ]);
        }
    }
}
