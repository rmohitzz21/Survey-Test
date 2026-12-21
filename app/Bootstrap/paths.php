<?php
/**
 * Phase 3 path constants.
 * SP_ROOT  = project root (includes, views, storage, .env, uploads)
 * SP_PUBLIC = Apache-facing web root (entries, api, assets, admin)
 * SP_APP   = application code outside the web root
 */
if (defined('SP_ROOT')) {
    return;
}

define('SP_ROOT', dirname(__DIR__, 2));
define('SP_APP', SP_ROOT . DIRECTORY_SEPARATOR . 'app');
define('SP_PUBLIC', SP_ROOT . DIRECTORY_SEPARATOR . 'public');
require_once SP_ROOT . '/includes/access-locks.php';
sp_access_guard('code');

/**
 * Require a legacy include from project /includes.
 */
function sp_require(string $relative): void {
    $path = SP_ROOT . '/includes/' . ltrim(str_replace('\\', '/', $relative), '/');
    require_once $path;
}
