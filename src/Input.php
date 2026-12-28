<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

/** Settings that have already passed validation, so apps never see raw request data. */
final readonly class Input
{
    /** @param array<string, string> $values */
    private function __construct(private array $values)
    {
    }

    /**
     * @param array<array-key, mixed> $raw For example $_GET. Unknown keys are ignored.
     * @throws InvalidInput
     */
    public static function for(MiniApp $app, array $raw = []): self
    {
        $values = [];
        foreach ($app->options() as $option) {
            $given = $raw[$option->name] ?? $option->default;
            $values[$option->name] = $option->validate(is_scalar($given) ? (string) $given : '');
        }

        return new self($values);
    }

    public function text(string $name): string
    {
        return $this->values[$name] ?? throw new \LogicException("Undeclared option: {$name}");
    }

    public function int(string $name): int
    {
        return (int) $this->text($name);
    }
}
