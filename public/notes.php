<?php
/**
 * Portal entry — notes.
 * Phase 3: lives under public/; app code stays outside the web root.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/paths.php';
$spPage = 'notes';
require SP_ROOT . '/includes/portal/render.php';
