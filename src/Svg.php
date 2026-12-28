<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

/** A small SVG writer. Everything passed as an attribute or text is escaped. */
final class Svg implements \Stringable
{
    private string $body = '';

    private string $css = '';

    /** @var list<string> */
    private array $open = [];

    public function __construct(
        public readonly int $width,
        public readonly int $height,
        private readonly string $title,
    ) {
    }

    /** @param array<string, string|int|float> $attributes */
    public function add(string $tag, array $attributes = [], ?string $text = null): self
    {
        $this->body .= "<{$tag}" . self::attributes($attributes)
            . ($text === null ? '/>' : '>' . self::escape($text) . "</{$tag}>");

        return $this;
    }

    /** @param array<string, string|int|float> $attributes */
    public function begin(string $tag, array $attributes = []): self
    {
        $this->body .= "<{$tag}" . self::attributes($attributes) . '>';
        $this->open[] = $tag;

        return $this;
    }

    public function end(): self
    {
        $tag = array_pop($this->open) ?? throw new \LogicException('No element is open.');
        $this->body .= "</{$tag}>";

        return $this;
    }

    /** Trusted CSS only: this is the one method that does not escape. */
    public function css(string $rules): self
    {
        $this->css .= (string) preg_replace('/\s+/', ' ', trim($rules));

        return $this;
    }

    public function __toString(): string
    {
        if ($this->open !== []) {
            throw new \LogicException('Unclosed element: ' . implode(', ', $this->open));
        }

        return '<svg' . self::attributes([
            'xmlns' => 'http://www.w3.org/2000/svg',
            'viewBox' => "0 0 {$this->width} {$this->height}",
            'width' => $this->width,
            'height' => $this->height,
            'role' => 'img',
        ]) . '><title>' . self::escape($this->title) . '</title>'
            . ($this->css === '' ? '' : "<style>{$this->css}</style>")
            . $this->body . "</svg>\n";
    }

    /** Trims coordinates to two decimals, which keeps the files small. */
    public static function n(float $number): string
    {
        $text = rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }

    /** @param array<string, string|int|float> $attributes */
    private static function attributes(array $attributes): string
    {
        $out = '';
        foreach ($attributes as $name => $value) {
            $out .= " {$name}=\"" . self::escape(is_float($value) ? self::n($value) : (string) $value) . '"';
        }

        return $out;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }
}
