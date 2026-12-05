<?php
/**
 * Portal entry — reminders.
 * Phase 3: lives under public/; app code stays outside the web root.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/paths.php';
$spPage = 'reminders';
require SP_ROOT . '/includes/portal/render.php';
