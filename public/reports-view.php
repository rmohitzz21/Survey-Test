<?php
// Compatibility: old standalone URL → multi-page reports entry
header('Location: reports.php', true, 302);
exit;
