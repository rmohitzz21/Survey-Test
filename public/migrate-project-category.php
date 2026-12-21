<?php
// Legacy bookmarks must never execute a privileged operation.
header('Location: maintain/migrate-project-category.php', true, 303);
exit;
