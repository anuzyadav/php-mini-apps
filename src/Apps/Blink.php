<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Apps;

use Anuz\MiniApps\Core\Curve;
use Anuz\MiniApps\Core\Dice;
use Anuz\MiniApps\Input;
use Anuz\MiniApps\MiniApp;
use Anuz\MiniApps\Option;
use Anuz\MiniApps\Svg;

/**
 * A girl's eyes that look around, blink together and then wink.
 *
 * Each upper lid is one Bézier curve that morphs into the lower lid. Lashes are planted
 * along both versions of that curve, so they stay attached while the eye closes.
 */
final class Blink implements MiniApp
{
    private const string PERIOD = '7s';
    private const string TIMES = '0;.3;.318;.336;.366;.70;.722;.76;.80;1';
    private const string BOTH_EYES = 'OOCCOOOOOO';
    private const string WINKING_EYE = 'OOCCOOCCOO';

    private const array IRIS = [
        'brown' => ['#2a1208', '#6b3416', '#c98246'],
        'hazel' => ['#2b2410', '#6e6428', '#c9a64e'],
        'green' => ['#0f2a1f', '#2f6e4c', '#93c98a'],
        'blue' => ['#10233f', '#2f649c', '#9fd0ee'],
    ];

    public function slug(): string
    {
        return 'blink';
    }

    public function title(): string
    {
        return 'Blink';
    }

    public function summary(): string
    {
        return 'A girl\'s eyes that look around, blink, and wink at you.';
    }

    public function options(): array
    {
        return [
            Option::choice('iris', 'Eye colour', array_keys(self::IRIS)),
            Option::number('seed', 'Variation', 26, 1, 9999),
        ];
    }

    public function render(Input $input): Svg
    {
        [$dark, $mid, $light] = self::IRIS[$input->text('iris')];
        $dice = new Dice($input->int('seed'));
        $svg = new Svg(760, 330, 'A pair of eyes that blink and wink');

        $svg->begin('defs');
        $this->gradient($svg, 'skin', [[0, '#e9b48c'], [.6, '#dc9c72'], [1, '#c27d57']], ['cx' => '50%', 'cy' => '45%', 'r' => '70%']);
        $this->gradient($svg, 'white', [[0, '#ffffff'], [.62, '#f7efec'], [1, '#d9bdb6']], ['cx' => '50%', 'cy' => '55%', 'r' => '58%']);
        $this->gradient($svg, 'iris', [[0, $light], [.45, $mid], [.86, $dark], [1, '#120a08']], ['cx' => '50%', 'cy' => '62%', 'r' => '56%']);
        $this->gradient($svg, 'shadow', [[0, '#7c3a2c', .75], [1, '#b0664a', 0]], ['cx' => '50%', 'cy' => '50%', 'r' => '50%']);
        $this->gradient($svg, 'blush', [[0, '#e0665a', .5], [1, '#e0665a', 0]], ['cx' => '50%', 'cy' => '50%', 'r' => '50%']);
        $svg->begin('clipPath', ['id' => 'card'])->add('rect', ['width' => 760, 'height' => 330, 'rx' => 22])->end();
        $svg->end();

        $svg->begin('g', ['clip-path' => 'url(#card)']);
        $svg->add('rect', ['width' => 760, 'height' => 330, 'fill' => 'url(#skin)']);
        foreach ([105, 655] as $x) {
            $svg->add('ellipse', ['cx' => $x, 'cy' => 318, 'rx' => 135, 'ry' => 72, 'fill' => 'url(#blush)']);
        }
        // The bridge of the nose, and a tika.
        $svg->add('path', ['d' => 'M345 205C352 250 350 290 338 330M415 205C408 250 410 290 422 330', 'fill' => 'none', 'stroke' => '#a8623f', 'stroke-width' => 5, 'stroke-linecap' => 'round', 'opacity' => '.22']);
        $svg->add('circle', ['cx' => 380, 'cy' => 74, 'r' => 9.5, 'fill' => '#c3142d']);
        $svg->add('circle', ['cx' => 377, 'cy' => 71, 'r' => 2.6, 'fill' => '#ff8c8c', 'opacity' => '.8']);

        $fibres = $this->fibres($dice);
        $this->eye($svg, 'a', 200, 1, self::BOTH_EYES, $fibres, $light);
        $this->eye($svg, 'b', 560, -1, self::WINKING_EYE, $fibres, $light);

        return $svg->end();
    }

    /** Draws one eye around its own origin. $side is -1 for the mirrored eye. */
    private function eye(Svg $svg, string $id, int $x, int $side, string $beats, string $fibres, string $light): void
    {
        // Drawn with the outer corner on the left; the other eye is a mirror image.
        $upper = new Curve(-104, -8, -62, -72, 38, -76, 92, 22);
        $lower = new Curve(-104, -8, -64, 48, 40, 60, 92, 22);
        $gaze = array_map(static fn (int $dx): string => $side * $dx . ' 0', [0, 0, -17, -17, 15, 15, 0, 0]);
        $morph = fn (string $open, string $closed): array => $this->beat($beats, $open, $closed);

        $svg->begin('g', ['transform' => "translate({$x} 190) scale({$side} 1)"]);
        $svg->add('ellipse', ['cx' => -8, 'cy' => -26, 'rx' => 138, 'ry' => 62, 'fill' => 'url(#shadow)']);

        $svg->begin('clipPath', ['id' => "open-{$id}"]);
        $opening = static fn (Curve $lid): string => $lid->path() . $lower->reversed()->tail() . 'Z';
        $svg->begin('path', ['d' => $opening($upper)])->add('animate', ['attributeName' => 'd', ...$morph($opening($upper), $opening($lower))])->end();
        $svg->end();

        $svg->begin('g', ['clip-path' => "url(#open-{$id})"]);
        $svg->add('rect', ['x' => -120, 'y' => -80, 'width' => 230, 'height' => 150, 'fill' => 'url(#white)']);
        $svg->add('ellipse', ['cx' => 86, 'cy' => 20, 'rx' => 15, 'ry' => 10, 'fill' => '#dc8a80', 'opacity' => '.8']);
        $svg->begin('g');
        $svg->add('animateTransform', [
            'attributeName' => 'transform', 'type' => 'translate', 'dur' => self::PERIOD, 'repeatCount' => 'indefinite',
            'values' => implode(';', $gaze), 'keyTimes' => '0;.07;.11;.2;.25;.44;.5;1', 'calcMode' => 'spline',
            'keySplines' => implode(';', array_fill(0, 7, '.4 0 .2 1')),
        ]);
        $svg->add('circle', ['cx' => -4, 'cy' => -10, 'r' => 45, 'fill' => 'url(#iris)']);
        $svg->add('path', ['d' => $fibres, 'stroke' => $light, 'stroke-width' => 1.1, 'opacity' => '.42', 'transform' => 'translate(-4 -10)']);
        $svg->add('circle', ['cx' => -4, 'cy' => -10, 'r' => 19, 'fill' => '#0c0605']);
        $svg->end();
        // Reflections stay put when the eye moves, because the light does.
        $svg->add('ellipse', ['cx' => -4 - 16 * $side, 'cy' => -27, 'rx' => 10, 'ry' => 12, 'fill' => '#fff', 'opacity' => '.95']);
        $svg->add('circle', ['cx' => -4 + 17 * $side, 'cy' => 9, 'r' => 4.5, 'fill' => '#fff', 'opacity' => '.7']);
        // The shadow that the lid casts on the eyeball.
        $svg->begin('path', ['d' => $upper->path(), 'fill' => 'none', 'stroke' => '#4a2018', 'stroke-width' => 26, 'opacity' => '.28'])
            ->add('animate', ['attributeName' => 'd', ...$morph($upper->path(), $lower->path())])->end();
        $svg->end();

        // Kohl along both lids, drawn out into a wing.
        $wing = static fn (Curve $lid): string => $lid->path() . $lid->shifted(0, -8)->reversed()->tail() . 'L-127 -31Z';
        $svg->add('path', ['d' => $lower->path(), 'fill' => 'none', 'stroke' => '#2a1210', 'stroke-width' => 3.6, 'stroke-linecap' => 'round', 'opacity' => '.85']);
        $svg->begin('path', ['d' => $wing($upper), 'fill' => '#140a0a', 'stroke' => '#140a0a', 'stroke-width' => 3, 'stroke-linejoin' => 'round'])
            ->add('animate', ['attributeName' => 'd', ...$morph($wing($upper), $wing($lower))])->end();
        $lashes = $this->lashes($upper, -1);
        $svg->begin('path', ['d' => $lashes, 'fill' => '#140a0a'])
            ->add('animate', ['attributeName' => 'd', ...$morph($lashes, $this->lashes($lower, 1))])->end();
        $svg->add('path', ['d' => $this->lowerLashes($lower), 'stroke' => '#2a1210', 'stroke-width' => 1.6, 'stroke-linecap' => 'round', 'opacity' => '.7']);

        $crease = new Curve(-112, -30, -66, -96, 44, -98, 96, -8);
        $relaxed = new Curve(-112, -22, -66, -66, 44, -66, 96, 0);
        $svg->begin('path', ['d' => $crease->path(), 'fill' => 'none', 'stroke' => '#7a3b28', 'stroke-width' => 3.4, 'stroke-linecap' => 'round', 'opacity' => '.7'])
            ->add('animate', ['attributeName' => 'd', ...$morph($crease->path(), $relaxed->path())])->end();
        $this->brow($svg, $beats);
        $svg->end();
    }

    /**
     * Turns a string of beats, O for open and C for closed, into animation attributes.
     *
     * @return array<string, string>
     */
    private function beat(string $beats, string $open, string $closed): array
    {
        return [
            'dur' => self::PERIOD,
            'repeatCount' => 'indefinite',
            'keyTimes' => self::TIMES,
            'values' => implode(';', array_map(static fn (string $b): string => $b === 'C' ? $closed : $open, str_split($beats))),
        ];
    }

    /** Tapered lashes that fan outwards. $curl is -1 when they point up and 1 when they point down. */
    private function lashes(Curve $lid, int $curl): string
    {
        $path = '';
        for ($i = 0; $i < 19; $i++) {
            $t = $i / 18 * .9;
            [$x, $y] = $lid->at($t);
            $length = 40 - 25 * $t + 4 * sin($i * 2.3);
            $angle = deg2rad(-152 + 88 * $t);
            $tipX = $x + cos($angle) * $length;
            $tipY = $y - $curl * sin($angle) * $length * ($curl === 1 ? .62 : 1);
            $bendX = $x + cos($angle) * $length * .72;
            $bendY = $y - $curl * sin($angle) * $length * .22;
            $path .= sprintf(
                'M%s %sQ%s %s %s %sQ%s %s %s %sZ',
                ...array_map(Svg::n(...), [$x - 2, $y, $bendX, $bendY, $tipX, $tipY, $bendX + 2.6, $bendY + 1.5, $x + 2.4, $y]),
            );
        }

        return $path;
    }

    private function lowerLashes(Curve $lid): string
    {
        $path = '';
        for ($i = 1; $i < 14; $i++) {
            [$x, $y] = $lid->at($i / 15);
            $lean = 7 * ($i / 15 - .75);
            $path .= 'M' . Svg::n($x) . ' ' . Svg::n($y + 1) . 'l' . Svg::n($lean) . ' ' . Svg::n(8 + 2 * sin($i * 1.9));
        }

        return $path;
    }

    private function brow(Svg $svg, string $beats): void
    {
        $svg->begin('g');
        $svg->add('animateTransform', [
            'attributeName' => 'transform', 'type' => 'translate',
            ...$this->beat($beats, '0 0', $beats === self::WINKING_EYE ? '0 7' : '0 3'),
        ]);
        $svg->add('path', [
            'd' => 'M-134 -78C-96 -124 -20 -140 92 -104C100 -100 100 -84 90 -84C-10 -112 -86 -104 -134 -78Z',
            'fill' => '#2b1512', 'opacity' => '.9',
        ]);
        $hairs = '';
        $spine = new Curve(-112, -90, -70, -122, 10, -124, 92, -92);
        for ($i = 0; $i < 34; $i++) {
            [$x, $y] = $spine->at($i / 33);
            $hairs .= 'M' . Svg::n($x) . ' ' . Svg::n($y + 5) . 'q' . Svg::n(-7) . ' ' . Svg::n(-9) . ' ' . Svg::n(-17 + $i * .28) . ' ' . Svg::n(-13 - $i * .12);
        }
        $svg->add('path', ['d' => $hairs, 'fill' => 'none', 'stroke' => '#2b1512', 'stroke-width' => 1.8, 'stroke-linecap' => 'round', 'opacity' => '.75']);
        $svg->end();
    }

    private function fibres(Dice $dice): string
    {
        $path = '';
        for ($i = 0; $i < 72; $i++) {
            $angle = $i / 72 * 2 * M_PI + $dice->between(-.03, .03);
            $from = $dice->between(20, 24);
            $to = $dice->between(29, 41);
            $path .= 'M' . Svg::n(cos($angle) * $from) . ' ' . Svg::n(sin($angle) * $from)
                . 'L' . Svg::n(cos($angle) * $to) . ' ' . Svg::n(sin($angle) * $to);
        }

        return $path;
    }

    /**
     * @param list<array{0: int|float, 1: string, 2?: int|float}> $stops Offset, colour and opacity.
     * @param array<string, string> $shape
     */
    private function gradient(Svg $svg, string $id, array $stops, array $shape): void
    {
        $svg->begin('radialGradient', ['id' => $id, ...$shape]);
        foreach ($stops as $stop) {
            $svg->add('stop', ['offset' => $stop[0], 'stop-color' => $stop[1], 'stop-opacity' => $stop[2] ?? 1]);
        }
        $svg->end();
    }
}
