<?php

declare(strict_types=1);

// SsoTest.php declares classes before any test enables the extension and registers its autoloader.
spl_autoload_register(function (string $class): void {
    foreach (['Sso\\Providers\\' => '/providers/', 'Sso\\' => '/src/'] as $prefix => $directory) {
        if (! str_starts_with($class, $prefix)) {
            continue;
        }

        $file = dirname(__DIR__).$directory.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
        if (is_file($file)) {
            require $file;
        }

        return;
    }
});

require dirname(__DIR__, 3).'/bootstrap/tests.php';
