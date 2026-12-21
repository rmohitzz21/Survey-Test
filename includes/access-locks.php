<?php
declare(strict_types=1);
require_once __DIR__ . '/system-mode.php';

// Independent, empty marker directories. No database migration or configuration edits.
function sp_access_marker(string $key): string {
    if (!in_array($key, ['code', 'database'], true)) throw new InvalidArgumentException('Invalid lock');
    return dirname(__DIR__) . '/storage/portal-' . $key . '.lock';
}

function sp_access_locked(string $key): bool {
    return file_exists(sp_access_marker($key));
}

function sp_access_paused(): bool {
    return sp_access_locked('code') || sp_access_locked('database');
}

function sp_change_access(string $key, bool $lock, ?int $actor): bool {
    $path = sp_access_marker($key);
    if (sp_access_locked($key) === $lock) return true;
    $ok = $lock ? @mkdir($path, 0700) : @rmdir($path);
    clearstatcache(true, $path);
    if (!$ok || sp_access_locked($key) !== $lock) return false;
    sp_system_mode_audit($key . ($lock ? '-locked' : '-restored'), $actor === null ? 'Maintain' : 'account-' . $actor, '');
    return true;
}

function sp_access_guard(string $key): void {
    if (PHP_SAPI === 'cli' || !sp_access_locked($key)) return;
    // Match the executing script on disk, never a user-supplied URL or query string.
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    $public = dirname(__DIR__) . '/public/';
    foreach (['login.php', 'api/login.php', 'api/logout.php', 'maintain/index.php'] as $route) {
        if ($script !== false && $script === realpath($public . $route)) return;
    }
    header('Cache-Control: no-store');
    if ($script && dirname($script) === realpath($public . 'api')) {
        http_response_code(503);
        header('Content-Type: application/json');
        header('Retry-After: 60');
        exit('{"ok":false,"locked":true,"message":"Portal temporarily unavailable."}');
    }
    sp_render_maintenance_page();
}
