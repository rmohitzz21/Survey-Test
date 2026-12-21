<?php
// Page-level controls are advisory. Server-side checks apply independently.
$asset = defined('SP_PUBLIC') ? SP_PUBLIC : SP_ROOT . '/public';
?>
<script src="<?= $controlPrefix ?? '' ?>assets/js/readonly-controls.js?v=<?= filemtime($asset . '/assets/js/readonly-controls.js') ?>"
        data-frozen="<?= sp_writes_frozen() ? '1' : '0' ?>"></script>
<style>
  [data-write-locked]{opacity:.48!important;cursor:not-allowed!important}
</style>
