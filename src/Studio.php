<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

/** The list of apps. Adding one here is all it takes for the site and the CLI to offer it. */
final readonly class Studio
{
    /** @var array<string, MiniApp> */
    public array $apps;

    public function __construct(MiniApp ...$apps)
    {
        $bySlug = [];
        foreach ($apps as $app) {
            $bySlug[$app->slug()] = $app;
        }
        $this->apps = $bySlug;
    }

    public static function default(): self
    {
        return new self(
            new Apps\Blink(),
            new Apps\Gurans(),
            new Apps\Life(),
            new Apps\MazeRunner(),
            new Apps\QrMaker(),
            new Apps\Authenticator(),
        );
    }

    public function find(string $slug): ?MiniApp
    {
        return $this->apps[$slug] ?? null;
    }
}
