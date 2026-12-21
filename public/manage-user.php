<?php
// Legacy bookmarks must never execute a privileged operation.
header('Location: maintain/manage-user.php', true, 303);
exit;
