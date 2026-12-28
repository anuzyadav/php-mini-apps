<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Tests;

use Anuz\MiniApps\Apps\Authenticator;
use Anuz\MiniApps\Input;
use Anuz\MiniApps\MiniApp;
use Anuz\MiniApps\Site;
use Anuz\MiniApps\Studio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SiteTest extends TestCase
{
    /** @return iterable<string, array{MiniApp}> */
    public static function apps(): iterable
    {
        foreach (Studio::default()->apps as $slug => $app) {
            yield $slug => [$app instanceof Authenticator ? new Authenticator(static fn (): int => 1_234_567_890) : $app];
        }
    }

    #[DataProvider('apps')]
    public function testDrawsWellFormedAndRepeatableSvg(MiniApp $app): void
    {
        $svg = (string) $app->render(Input::for($app));
        self::assertNotFalse(simplexml_load_string($svg));
        self::assertSame($svg, (string) $app->render(Input::for($app)));
        self::assertDoesNotMatchRegularExpression('/NAN|INF/', $svg);
    }

    #[DataProvider('apps')]
    public function testGalleryPicturesAreUpToDate(MiniApp $app): void
    {
        self::assertStringEqualsFile(__DIR__ . "/../docs/{$app->slug()}.svg", (string) $app->render(Input::for($app)));
    }

    #[DataProvider('apps')]
    public function testEveryAppHasAPageAndAPicture(MiniApp $app): void
    {
        $site = new Site(Studio::default());
        self::assertSame(200, $site->handle("/{$app->slug()}", [])->status);
        self::assertSame('image/svg+xml', $site->handle("/{$app->slug()}.svg", [])->type);
    }

    public function testVisitorTextIsEscapedInPagesAndPictures(): void
    {
        $site = new Site(Studio::default());
        $attack = ['account' => '"><script>x</script>'];
        foreach (['/authenticator', '/authenticator.svg'] as $path) {
            $response = $site->handle($path, $attack);
            self::assertSame(200, $response->status);
            self::assertStringNotContainsString('<script', $response->body);
        }
    }

    public function testBadInputIsRefusedWithAReason(): void
    {
        $site = new Site(Studio::default());
        $requests = [
            ['/maze.svg', ['width' => '100000']], ['/maze.svg', ['width' => '1e1']], ['/gurans.svg', ['colour' => 'plaid']],
            ['/life.svg', ['name' => 'नेपाल']], ['/qr.svg', ['text' => ['an', 'array']]], ['/qr.svg', ['text' => "\xFF"]],
        ];
        foreach ($requests as [$path, $query]) {
            $response = $site->handle($path, $query);
            self::assertSame(422, $response->status);
            self::assertStringEndsWith('.', $response->body);
        }
        self::assertSame(422, $site->handle('/qr', ['text' => "\xFF"])->status);
    }

    public function testUnknownPagesAreNotFound(): void
    {
        $site = new Site(Studio::default());
        self::assertSame(404, $site->handle('/nope', [])->status);
        self::assertSame(404, $site->handle('/../composer.json', [])->status);
    }
}
