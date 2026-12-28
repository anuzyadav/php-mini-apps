<?php

declare(strict_types=1);

// Lets the apps run straight after cloning, before anyone installs Composer.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Anuz\\MiniApps\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/src/' . strtr(substr($class, strlen($prefix)), '\\', '/') . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
