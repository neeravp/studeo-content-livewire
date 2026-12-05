<?php

require __DIR__.'/../vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    if (! str_starts_with($class, 'App\\')) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, 4));
    $path = __DIR__.'/../app/'.$relative.'.php';

    if (is_file($path)) {
        require_once $path;
    }
});
