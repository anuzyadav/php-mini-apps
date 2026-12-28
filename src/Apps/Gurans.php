<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Apps;

use Anuz\MiniApps\Core\Dice;
use Anuz\MiniApps\Input;
use Anuz\MiniApps\MiniApp;
use Anuz\MiniApps\Option;
use Anuz\MiniApps\Svg;

/** Lali gurans, the national flower of Nepal, grown from a seed number. */
final class Gurans implements MiniApp
{
    private const array COLOURS = [
        'red' => ['#8f0f22', '#d3203a', '#f4566a'],
        'pink' => ['#a83263', '#e5679a', '#fbb4cf'],
        'white' => ['#c99aa8', '#f3dfe4', '#ffffff'],
    ];

    public function slug(): string
    {
        return 'gurans';
    }

    public function title(): string
    {
        return 'Lali Gurans';
    }

    public function summary(): string
    {
        return 'Nepal\'s national flower blooms from a seed number. Every seed grows a different one.';
    }

    public function options(): array
    {
        return [
            Option::choice('colour', 'Colour', array_keys(self::COLOURS)),
            Option::number('seed', 'Seed', 2083, 1, 9999),
        ];
    }

    public function render(Input $input): Svg
    {
        $colours = self::COLOURS[$input->text('colour')];
        $dice = new Dice($input->int('seed'));
        $svg = new Svg(760, 420, 'Lali gurans blooming');
        $svg->css('
            .grow{transform:scale(0);animation:grow 1.5s cubic-bezier(.2,.9,.3,1.15) forwards}
            @keyframes grow{to{transform:scale(1)}}
            .sway{animation:sway 7s ease-in-out infinite alternate;transform-origin:380px 420px}
            @keyframes sway{from{transform:rotate(-1.4deg)}to{transform:rotate(1.4deg)}}
            @media(prefers-reduced-motion:reduce){.grow{animation:none;transform:none}.sway{animation:none}}
        ');
        $svg->begin('defs')->begin('linearGradient', ['id' => 'sky', 'x2' => 0, 'y2' => 1])
            ->add('stop', ['stop-color' => '#24446b'])->add('stop', ['offset' => 1, 'stop-color' => '#8fb3c4'])->end()
            ->begin('linearGradient', ['id' => 'leaf'])
            ->add('stop', ['stop-color' => '#123d2a'])->add('stop', ['offset' => 1, 'stop-color' => '#3d8a57'])->end();
        $svg->begin('clipPath', ['id' => 'card'])->add('rect', ['width' => 760, 'height' => 420, 'rx' => 22])->end()->end();

        $svg->begin('g', ['clip-path' => 'url(#card)'])->add('rect', ['width' => 760, 'height' => 420, 'fill' => 'url(#sky)']);
        foreach ([['#6f97ae', 250, 74], ['#4a7389', 300, 58], ['#2b5162', 352, 40]] as [$fill, $base, $size]) {
            $svg->add('path', ['d' => $this->ridge($dice, $base, $size), 'fill' => $fill]);
        }

        $svg->begin('g', ['class' => 'sway']);
        $svg->add('path', ['d' => 'M372 430C370 370 384 330 379 250L391 250C396 330 392 370 398 430Z', 'fill' => '#4b3427']);
        $svg->begin('g', ['transform' => 'translate(384 215)']);
        for ($i = 0; $i < 13; $i++) {
            $this->leaf($svg, $i * 360 / 13 + $dice->between(-9, 9), $dice->between(168, 208), $i * .05);
        }
        // Outer flowers first, so that the centre of the truss ends up on top.
        foreach ([[9, 104, .92], [6, 58, 1.0], [1, 0, 1.08]] as $ring => [$count, $radius, $scale]) {
            for ($i = 0; $i < $count; $i++) {
                $angle = 2 * M_PI * $i / $count + $ring * .4 + $dice->between(-.1, .1);
                $this->flower(
                    $svg, $dice, $colours,
                    cos($angle) * $radius, sin($angle) * $radius * .86,
                    $scale * $dice->between(.92, 1.08), $dice->between(0, 72),
                    .7 + $ring * .45 + $i * .07,
                );
            }
        }
        $svg->end()->end()->end();

        return $svg;
    }

    /** @param array{string, string, string} $colours */
    private function flower(Svg $svg, Dice $dice, array $colours, float $x, float $y, float $scale, float $turn, float $delay): void
    {
        [$deep, $main, $edge] = $colours;
        $svg->begin('g', ['transform' => sprintf('translate(%s %s) rotate(%s) scale(%s)', ...array_map(Svg::n(...), [$x, $y, $turn, $scale]))]);
        $svg->begin('g', ['class' => 'grow', 'style' => 'animation-delay:' . Svg::n($delay) . 's']);
        for ($petal = 0; $petal < 5; $petal++) {
            $outline = $this->petal($dice);
            $svg->begin('g', ['transform' => 'rotate(' . $petal * 72 . ')']);
            $svg->add('path', ['d' => $outline, 'fill' => $main, 'stroke' => $deep, 'stroke-width' => 1.1]);
            $svg->add('path', ['d' => $outline, 'fill' => $edge, 'opacity' => '.42', 'transform' => 'translate(0 -11) scale(.74)']);
            $svg->add('path', ['d' => 'M0 -5V-41M0 -14L-9 -36M0 -14L9 -36', 'fill' => 'none', 'stroke' => $deep, 'stroke-width' => 1, 'opacity' => '.45']);
            $svg->end();
        }
        $svg->add('circle', ['r' => 11, 'fill' => $deep, 'opacity' => '.85']);
        for ($i = 0; $i < 9; $i++) {
            $angle = $i * 2 * M_PI / 9 + $dice->between(-.15, .15);
            $reach = $dice->between(17, 27);
            [$tx, $ty] = [cos($angle) * $reach, sin($angle) * $reach];
            $svg->add('path', ['d' => 'M0 0L' . Svg::n($tx) . ' ' . Svg::n($ty), 'stroke' => '#ffe3d6', 'stroke-width' => 1.3]);
            $svg->add('circle', ['cx' => $tx, 'cy' => $ty, 'r' => 2.3, 'fill' => '#3a1420']);
        }
        $svg->end()->end();
    }

    /** A ruffled petal that points up. */
    private function petal(Dice $dice): string
    {
        $r = static fn (float $n): string => Svg::n($n + $dice->between(-1.6, 1.6));

        return "M0 0C-9 -10 {$r(-27)} {$r(-24)} {$r(-22)} {$r(-42)}Q{$r(-17)} {$r(-51)} {$r(-10)} {$r(-48)}"
            . "Q{$r(-2)} {$r(-57)} {$r(7)} {$r(-49)}Q{$r(18)} {$r(-51)} {$r(22)} {$r(-41)}C{$r(27)} {$r(-24)} 9 -10 0 0Z";
    }

    private function leaf(Svg $svg, float $angle, float $length, float $delay): void
    {
        $w = $length * .17;
        [$l, $n, $m] = array_map(Svg::n(...), [$length, $w, $length * .55]);
        $svg->begin('g', ['transform' => 'rotate(' . Svg::n($angle) . ')'])
            ->begin('g', ['class' => 'grow', 'style' => 'animation-delay:' . Svg::n($delay) . 's'])
            ->add('path', ['d' => "M20 0C60 -{$n} {$m} -{$n} {$l} 0C{$m} {$n} 60 {$n} 20 0Z", 'fill' => 'url(#leaf)', 'stroke' => '#0e2e20'])
            ->add('path', ['d' => "M24 0H{$l}", 'stroke' => '#9ccca0', 'stroke-width' => 1.6, 'opacity' => '.6'])
            ->end()->end();
    }

    private function ridge(Dice $dice, int $base, int $size): string
    {
        $path = 'M0 420';
        for ($x = 0; $x <= 760; $x += 38) {
            $path .= 'L' . $x . ' ' . Svg::n($base - $dice->between(0, $size));
        }

        return $path . 'V420Z';
    }
}
