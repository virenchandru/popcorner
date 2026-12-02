<?php

/**
 * Native bootstrap/autoloader (no Composer dependency).
 */

spl_autoload_register(function (string $class): void {
    $prefix = 'PopCorner\\';
    $baseDir = __DIR__ . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

require_once __DIR__ . '/src/Auth/Middleware.php';
