<?php
/**
 * Portal page renderer.
 * Entry scripts set $spPage then: require __DIR__ . '/includes/portal/render.php';
 */
require_once __DIR__ . '/boot.php';
require __DIR__ . '/head.php';
require __DIR__ . '/shell-start.php';

// Dashboard and Inquiries share a view. Mount each permitted view only once.
foreach (array_unique(array_column($spAllowedPages, 'view')) as $viewFile) {
    require dirname(__DIR__, 2) . '/views/' . $viewFile;
}

require __DIR__ . '/shell-end.php';
