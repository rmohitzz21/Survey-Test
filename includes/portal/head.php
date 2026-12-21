<!DOCTYPE html>
<html lang="en">
<head>
<?php require SP_ROOT . '/includes/readonly-controls.php'; ?>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
<title><?= htmlspecialchars(($spPageMeta['title'] ?? 'Portal') . ' — Survey Pacific Work Journey', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="icon" type="image/png" href="image.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdn.jsdelivr.net">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
<?php
/**
 * public/.htaccess caches CSS/JS for 7 days, so a hand-bumped ?v= means every edit
 * ships stale to anyone who visited this week. Stamp mtime instead — edit the file,
 * the URL changes. (The Tailwind rebuild is what made this bite.)
 */
$spAsset = static fn(string $rel): string => $rel . '?v=' . (int)@filemtime(SP_PUBLIC . '/' . $rel);
?>
<link rel="stylesheet" href="<?= $spAsset('assets/app.css') ?>">
<link rel="stylesheet" href="<?= $spAsset('assets/dark-mode.css') ?>">
<link rel="stylesheet" href="<?= $spAsset('assets/mobile-polish.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<link rel="stylesheet" href="<?= $spAsset('assets/css/portal.css') ?>">
<link rel="stylesheet" href="<?= $spAsset('assets/css/responsive.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.2.3/dist/purify.min.js" defer></script>
<script defer src="<?= $spAsset('assets/requirement-paste.js') ?>"></script>
<script defer src="assets/vendor/chart.umd.min.js?v=1"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
</head>
<body class="h-full flex app-shell" style="background:#F4F6F8;font-family:'Inter',system-ui,sans-serif"
      x-data="spApp()" :class="[darkMode?'dark-mode':'', _mob?'sp-drawer-open':'']">
