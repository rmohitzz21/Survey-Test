<?php
/**
 * Portal entry — dashboard.
 * Phase 3: lives under public/; app code stays outside the web root.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/paths.php';
$spPage = 'dashboard';
require SP_ROOT . '/includes/portal/render.php';
