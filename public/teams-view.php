<?php
// Compatibility: old standalone URL → multi-page teams entry
header('Location: teams.php', true, 302);
exit;
