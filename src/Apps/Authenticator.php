<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Apps;

use Anuz\MiniApps\Core\Base32;
use Anuz\MiniApps\Core\QrCode;
use Anuz\MiniApps\Core\Totp;
use Anuz\MiniApps\Input;
use Anuz\MiniApps\MiniApp;
use Anuz\MiniApps\Option;
use Anuz\MiniApps\Svg;

/** Shows how the six digits in an authenticator app are made. Scan the code and compare. */
final readonly class Authenticator implements MiniApp
{
    /** The public test key from RFC 6238. Never protect a real account with it. */
    private const string DEMO_KEY = '12345678901234567890';

    /** @var \Closure(): int */
    private \Closure $clock;

    /** @param (\Closure(): int)|null $clock Replaced in tests, so that time stands still. */
    public function __construct(?\Closure $clock = null)
    {
        $this->clock = $clock ?? time(...);
    }

    public function slug(): string
    {
        return 'authenticator';
    }

    public function title(): string
    {
        return 'Authenticator';
    }

    public function summary(): string
    {
        return 'Two-factor login codes from RFC 6238. Scan it with your phone and the digits match.';
    }

    public function options(): array
    {
        return [Option::text('account', 'Account name', 'visitor', 24)];
    }

    public function render(Input $input): Svg
    {
        $now = ($this->clock)();
        $left = Totp::PERIOD - $now % Totp::PERIOD;
        $code = (new Totp(self::DEMO_KEY))->at($now);
        $qr = QrCode::encode(sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s',
            rawurlencode('Mini Apps:' . $input->text('account')),
            Base32::encode(self::DEMO_KEY),
            rawurlencode('Mini Apps'),
        ));

        $svg = new Svg(760, 300, 'Demo login code ' . $code);
        $length = 2 * M_PI * 30;
        $svg->css('
            text{font-family:ui-sans-serif,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
            .left{stroke-dasharray:' . Svg::n($length) . ';stroke-dashoffset:' . Svg::n(-$length) . ';animation:drain ' . $left . 's linear}
            @keyframes drain{from{stroke-dashoffset:' . Svg::n(-$length * (1 - $left / Totp::PERIOD)) . '}}
        ');
        $svg->add('rect', ['width' => 760, 'height' => 300, 'rx' => 22, 'fill' => '#1d2b53']);
        $svg->add('rect', ['x' => 24, 'y' => 24, 'width' => 252, 'height' => 252, 'rx' => 12, 'fill' => '#fff']);
        QrMaker::draw($svg, $qr, 24 + 252 * 4 / ($qr->size + 8), 24 + 252 * 4 / ($qr->size + 8), 252 / ($qr->size + 8));
        $svg->add('text', ['x' => 312, 'y' => 82, 'font-size' => 22, 'fill' => '#c5d0f5'], 'Demo code for ' . $input->text('account'));
        $svg->add('text', ['x' => 308, 'y' => 172, 'font-size' => 82, 'font-weight' => 700, 'fill' => '#fff', 'textLength' => 330], substr($code, 0, 3) . ' ' . substr($code, 3));
        $svg->add('circle', ['cx' => 700, 'cy' => 142, 'r' => 30, 'fill' => 'none', 'stroke' => '#3a4d86', 'stroke-width' => 8]);
        $svg->add('circle', ['class' => 'left', 'cx' => 700, 'cy' => 142, 'r' => 30, 'fill' => 'none', 'stroke' => '#ffd23f', 'stroke-width' => 8, 'transform' => 'rotate(-90 700 142)']);
        $svg->add('text', ['x' => 312, 'y' => 226, 'font-size' => 18, 'fill' => '#c5d0f5'], 'Scan with an authenticator app to compare.');
        $svg->add('text', ['x' => 312, 'y' => 254, 'font-size' => 18, 'fill' => '#c5d0f5'], 'Uses the public RFC 6238 test key.');

        return $svg;
    }
}
