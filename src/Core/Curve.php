<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Core;

use Anuz\MiniApps\Svg;

/** A cubic Bézier curve. */
final readonly class Curve
{
    public function __construct(
        public float $x0,
        public float $y0,
        public float $x1,
        public float $y1,
        public float $x2,
        public float $y2,
        public float $x3,
        public float $y3,
    ) {
    }

    /** @return array{float, float} The point at $t, from 0 (start) to 1 (end). */
    public function at(float $t): array
    {
        $u = 1 - $t;
        $a = $u ** 3;
        $b = 3 * $u * $u * $t;
        $c = 3 * $u * $t * $t;
        $d = $t ** 3;

        return [
            $a * $this->x0 + $b * $this->x1 + $c * $this->x2 + $d * $this->x3,
            $a * $this->y0 + $b * $this->y1 + $c * $this->y2 + $d * $this->y3,
        ];
    }

    public function reversed(): self
    {
        return new self($this->x3, $this->y3, $this->x2, $this->y2, $this->x1, $this->y1, $this->x0, $this->y0);
    }

    public function shifted(float $dx, float $dy): self
    {
        return new self(
            $this->x0 + $dx, $this->y0 + $dy, $this->x1 + $dx, $this->y1 + $dy,
            $this->x2 + $dx, $this->y2 + $dy, $this->x3 + $dx, $this->y3 + $dy,
        );
    }

    public function path(): string
    {
        return 'M' . Svg::n($this->x0) . ' ' . Svg::n($this->y0) . $this->tail();
    }

    /** The curve without its starting point, for continuing an existing path. */
    public function tail(): string
    {
        return 'C' . implode(' ', array_map(
            Svg::n(...),
            [$this->x1, $this->y1, $this->x2, $this->y2, $this->x3, $this->y3],
        ));
    }
}
