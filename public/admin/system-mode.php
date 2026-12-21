<?php
// Legacy bookmarks must never execute a privileged operation.
header('Location: ../maintain/system-mode.php', true, 303);
exit;
