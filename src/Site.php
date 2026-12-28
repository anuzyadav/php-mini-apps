<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

/** Turns a request into a page or a picture. It never touches globals, so tests can call it directly. */
final readonly class Site
{
    public function __construct(private Studio $studio)
    {
    }

    /** @param array<array-key, mixed> $query */
    public function handle(string $path, array $query): Response
    {
        if ($path === '/') {
            return Response::html($this->page('Five small PHP apps', $this->gallery()));
        }
        if (preg_match('~^/([a-z]+)(\.svg)?$~', $path, $match) !== 1 || ($app = $this->studio->find($match[1])) === null) {
            return Response::html($this->page('Page not found', '<h1>Page not found</h1><p><a href="/">See all the apps</a></p>'), 404);
        }

        try {
            $picture = $app->render(Input::for($app, $query));
            $problem = null;
        } catch (InvalidInput $error) {
            $picture = null;
            $problem = $error->getMessage();
        }
        if (isset($match[2])) {
            return $picture === null ? Response::text((string) $problem, 422) : Response::svg((string) $picture);
        }

        return Response::html($this->page($app->title(), $this->studioPage($app, $query, $problem)), $problem === null ? 200 : 422);
    }

    private function gallery(): string
    {
        $html = '<h1>Five small PHP apps</h1><p class="lead">Each picture is drawn by PHP when you ask for it. Pick one and change its settings.</p><ul class="gallery">';
        foreach ($this->studio->apps as $slug => $app) {
            $html .= "<li class=\"{$slug}\"><a href=\"/{$slug}\"><img src=\"/{$slug}.svg\" alt=\"\"><strong>" . self::e($app->title()) . '</strong></a><p>' . self::e($app->summary()) . '</p></li>';
        }

        return $html . '</ul>';
    }

    /** @param array<array-key, mixed> $query */
    private function studioPage(MiniApp $app, array $query, ?string $problem): string
    {
        $fields = '';
        $values = [];
        foreach ($app->options() as $option) {
            $given = $query[$option->name] ?? $option->default;
            $value = $values[$option->name] = is_scalar($given) ? mb_scrub((string) $given) : '';
            $fields .= '<label>' . self::e($option->label) . $this->field($option, $value) . '</label>';
        }
        $source = '/' . $app->slug() . '.svg?' . http_build_query($values);
        $picture = $problem === null
            ? '<img class="stage" src="' . self::e($source) . '" alt="' . self::e($app->summary()) . '">'
            : '<p class="problem" role="alert">' . self::e($problem) . '</p>';
        $save = $problem === null ? '<a href="' . self::e($source) . '" download="' . $app->slug() . '.svg">Download SVG</a>' : '';

        return '<p><a href="/">All apps</a></p><h1>' . self::e($app->title()) . '</h1><p class="lead">' . self::e($app->summary()) . '</p>'
            . $picture . '<form>' . $fields . '<button>Draw it</button>' . $save . '</form>';
    }

    private function field(Option $option, string $value): string
    {
        $name = 'name="' . self::e($option->name) . '"';
        if ($option->type === OptionType::Choice) {
            $items = array_map(
                static fn (string $c): string => '<option' . ($c === $value ? ' selected' : '') . '>' . self::e($c) . '</option>',
                $option->choices,
            );

            return "<select {$name}>" . implode('', $items) . '</select>';
        }
        $limits = $option->type === OptionType::Number
            ? "type=\"number\" min=\"{$option->min}\" max=\"{$option->max}\""
            : "maxlength=\"{$option->max}\"";

        return "<input {$name} {$limits} required value=\"" . self::e($value) . '">';
    }

    private function page(string $title, string $body): string
    {
        return '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . self::e($title) . '</title><link rel="stylesheet" href="/style.css"><main>' . $body . '</main></html>';
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
