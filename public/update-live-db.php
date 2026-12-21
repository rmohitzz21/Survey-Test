<?php
// Legacy bookmarks must never execute a privileged operation.
header('Location: maintain/update-live-db.php', true, 303);
exit;
