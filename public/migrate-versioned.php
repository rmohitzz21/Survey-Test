<?php
// Legacy bookmarks must never execute a privileged operation.
header('Location: maintain/migrate-versioned.php', true, 303);
exit;
