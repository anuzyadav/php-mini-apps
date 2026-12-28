<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

interface MiniApp
{
    public function slug(): string;

    public function title(): string;

    public function summary(): string;

    /** @return list<Option> */
    public function options(): array;

    public function render(Input $input): Svg;
}
