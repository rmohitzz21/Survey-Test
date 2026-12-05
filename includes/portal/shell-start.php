<?php
/** Opens portal chrome: toasts, due-soon modal, sidebar, topbar, content scroller. */
require __DIR__ . '/_part_toasts_due.php';
?>

<!-- Mobile sidebar backdrop -->
<div x-show="_mob" @click="_mob=false" class="fixed inset-0 z-30 md:hidden" style="background:rgba(0,0,0,0.45)" x-cloak></div>

<?php require __DIR__ . '/nav.php'; ?>

<?php require __DIR__ . '/_part_topbar.php'; ?>
