<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Apps;

use Anuz\MiniApps\Core\ErrorCorrection;
use Anuz\MiniApps\Core\QrCode;
use Anuz\MiniApps\Input;
use Anuz\MiniApps\MiniApp;
use Anuz\MiniApps\Option;
use Anuz\MiniApps\Svg;

/** Draws a scannable QR code with an encoder written from scratch. */
final class QrMaker implements MiniApp
{
    public function slug(): string
    {
        return 'qr';
    }

    public function title(): string
    {
        return 'QR Maker';
    }

    public function summary(): string
    {
        return 'A QR encoder written from scratch, down to the Reed-Solomon arithmetic. It really scans.';
    }

    public function options(): array
    {
        return [
            Option::text('text', 'Text or link', 'https://github.com/dark-cipher-26jan', 200),
            Option::choice('level', 'Damage it can survive', array_column(ErrorCorrection::cases(), 'value')),
        ];
    }

    public function render(Input $input): Svg
    {
        $qr = QrCode::encode($input->text('text'), ErrorCorrection::from($input->text('level')));
        $size = ($qr->size + 8) * 10;
        $svg = new Svg($size, $size, 'QR code');
        $svg->css('
            .m{animation:pop .5s cubic-bezier(.3,1.6,.5,1) backwards;transform-box:fill-box;transform-origin:center}
            @keyframes pop{from{transform:scale(0)}}
            @media(prefers-reduced-motion:reduce){.m{animation:none}}
        ');
        $svg->add('rect', ['width' => $size, 'height' => $size, 'rx' => 24, 'fill' => '#fff']);
        self::draw($svg, $qr, 40, 40, 10, true);

        return $svg;
    }

    /** Draws the dark modules, joined into horizontal bars. */
    public static function draw(Svg $svg, QrCode $qr, float $left, float $top, float $module, bool $animated = false): void
    {
        for ($y = 0; $y < $qr->size; $y++) {
            for ($x = 0; $x < $qr->size; $x++) {
                $start = $x;
                while ($qr->isDark($x, $y)) {
                    $x++;
                }
                if ($x > $start) {
                    // The slight overlap in height hides hairline gaps between rows.
                    $bar = ['x' => $left + $start * $module, 'y' => $top + $y * $module, 'width' => ($x - $start) * $module, 'height' => $module * 1.04, 'fill' => '#171a3d'];
                    if ($animated) {
                        $bar += ['class' => 'm', 'style' => 'animation-delay:' . Svg::n(($start + $y) / $qr->size * .9) . 's'];
                    }
                    $svg->add('rect', $bar);
                }
            }
        }
    }
}
