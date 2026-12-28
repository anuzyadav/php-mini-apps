<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

/** Describes one setting. The web form, the CLI and the validation are all derived from it. */
final readonly class Option
{
    /** @param list<string> $choices */
    private function __construct(
        public string $name,
        public string $label,
        public OptionType $type,
        public string $default,
        public int $min = 0,
        public int $max = 0,
        public array $choices = [],
    ) {
    }

    public static function text(string $name, string $label, string $default, int $max): self
    {
        return new self($name, $label, OptionType::Text, $default, 1, $max);
    }

    public static function number(string $name, string $label, int $default, int $min, int $max): self
    {
        return new self($name, $label, OptionType::Number, (string) $default, $min, $max);
    }

    /** @param non-empty-list<string> $choices The first one is the default. */
    public static function choice(string $name, string $label, array $choices): self
    {
        return new self($name, $label, OptionType::Choice, $choices[0], choices: $choices);
    }

    /** @throws InvalidInput */
    public function validate(string $value): string
    {
        $value = trim($value);
        $problem = match ($this->type) {
            OptionType::Text => match (true) {
                !mb_check_encoding($value, 'UTF-8') => 'must be valid UTF-8 text',
                mb_strlen($value) < $this->min || mb_strlen($value) > $this->max
                    => "must be {$this->min} to {$this->max} characters long",
                default => null,
            },
            OptionType::Number => filter_var($value, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => $this->min, 'max_range' => $this->max],
            ]) === false ? "must be a whole number from {$this->min} to {$this->max}" : null,
            OptionType::Choice => in_array($value, $this->choices, true)
                ? null
                : 'must be one of: ' . implode(', ', $this->choices),
        };

        return $problem === null ? $value : throw new InvalidInput("{$this->label} {$problem}.");
    }
}
