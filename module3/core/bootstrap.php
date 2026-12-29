<?php
require_once __DIR__ . '/../config/config.php';
require_once dirname(__DIR__, 2) . '/session.php';
require_once __DIR__ . '/helpers.php';

spl_autoload_register(function (string $class): void {
    $directories = ['core', 'models', 'dao', 'services', 'controllers/front', 'controllers/back'];
    foreach ($directories as $directory) {
        $file = ROOT . '/' . $directory . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
