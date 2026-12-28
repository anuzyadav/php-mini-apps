<?php

declare(strict_types=1);

namespace Anuz\MiniApps;

/** The visitor sent something an app cannot use. The message is safe to show them. */
final class InvalidInput extends \InvalidArgumentException
{
}
