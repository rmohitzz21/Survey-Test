<?php
/**
 * Phase 2 modal loader — includes only packs registered for $spPage.
 * Pack files live in includes/portal/modals/.
 */
$packs = $spModalPacks ?? ['shell'];
$files = sp_portal_modal_files($packs);
$dir = __DIR__ . '/modals';
?>
<!-- ═══ MODALS (page packs: <?= htmlspecialchars(implode(',', $packs), ENT_QUOTES, 'UTF-8') ?>) ═══ -->
<?php
foreach ($files as $file) {
    $path = $dir . '/' . $file;
    if (!is_file($path)) {
        error_log('Portal modal missing: ' . $file);
        continue;
    }
    require $path;
}
