<?php
/**
 * PSR-4 autoload for App\*.
 * Prefers Composer vendor/autoload.php; falls back to a tiny loader so XAMPP
 * still works if `composer dump-autoload` has not been run yet.
 */
require_once __DIR__ . '/paths.php';

$vendor = SP_ROOT . '/vendor/autoload.php';
if (is_file($vendor)) {
    require_once $vendor;
    return;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = SP_APP . '/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
