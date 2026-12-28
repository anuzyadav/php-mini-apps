<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

final readonly class Response
{
    private function __construct(public string $body, public int $status, public string $type)
    {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, 'text/html; charset=utf-8');
    }

    public static function text(string $body, int $status = 200): self
    {
        return new self($body, $status, 'text/plain; charset=utf-8');
    }

    public static function svg(string $body): self
    {
        return new self($body, 200, 'image/svg+xml');
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: ' . $this->type);
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self' 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        echo $this->body;
    }
}
