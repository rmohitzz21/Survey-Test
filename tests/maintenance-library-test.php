<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
define('SP_ROOT', sys_get_temp_dir() . '/sp-library-' . bin2hex(random_bytes(12)));
define('SP_TEST_MODE_PATH', SP_ROOT . '/storage/system-mode.json');
require dirname(__DIR__) . '/includes/system-mode.php';
require dirname(__DIR__) . '/includes/maintenance-library.php';
function checkLibrary(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE resources (id INTEGER PRIMARY KEY,title,filename,uploaded_by,created_at);
    CREATE TABLE calendar_holidays (id INTEGER PRIMARY KEY,holiday_date,title UNIQUE,holiday_type,color,created_by,created_at,updated_at);
    INSERT INTO calendar_holidays VALUES(1,'2027-01-01','New Year','other',NULL,'QA','2026-12-19',NULL);
    INSERT INTO resources VALUES(1,'Fixture','sample.txt','QA','2026-12-19')");
$library = new MaintenanceLibrary($db, SP_ROOT);
$file = SP_ROOT . '/uploads/resources/sample.txt';
mkdir(dirname($file), 0700, true);
file_put_contents($file, 'Original');
$key = MaintenanceLibrary::fileKey('sample.txt');
$keys = [$key,'resources','calendar_holidays'];
try {
    try {
        $library->run('backup', ['accounts'], []);
        throw new RuntimeException('Unexpected table accepted');
    } catch (DomainException $e) { checkLibrary(true, 'Unlisted table rejected'); }
    $library->run('quarantine', $keys, []);
    $versions = array_map('array_key_first', $library->history());
    foreach ($keys as $item) {
        checkLibrary(isset($versions[$item]) && MaintenanceLibrary::blocked($item), "Verified copy and quarantine for $item");
    }
    checkLibrary(file_get_contents($file)==='Original', 'Original stays in place');
    $db->exec("UPDATE resources SET title='Newer'; DELETE FROM calendar_holidays");
    file_put_contents($file, 'Newer');
    $library->run('backup', [$key], []);
    checkLibrary(count($library->history()[$key])===2, 'Preserve both file versions');
    $library->run('restore', $keys, $versions);
    checkLibrary(file_get_contents($file)==='Newer' && $db->query('SELECT title FROM resources')->fetchColumn()==='Newer', 'Never overwrite existing data');
    checkLibrary($db->query('SELECT title FROM calendar_holidays')->fetchColumn()==='New Year', 'Recover missing rows');
    unlink($file);
    $library->run('restore', [$key], $versions);
    checkLibrary(file_get_contents($file)==='Original' && MaintenanceLibrary::blocked($key), 'Recover chosen version without releasing quarantine');
    $library->run('release', $keys, []);
    foreach ($keys as $item) checkLibrary(!MaintenanceLibrary::blocked($item), "Release $item");
    $backup = SP_ROOT . '/storage/maintain-library/' . $key . '-' . $versions[$key] . '.snapshot';
    file_put_contents($backup, 'Broken');
    unlink($file);
    $library->run('restore', [$key], $versions);
    checkLibrary(!file_exists($file), 'Reject corrupt backup');
} finally {
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SP_ROOT, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($entries as $entry) {
        if ($entry->isDir()) rmdir($entry->getPathname());
        else unlink($entry->getPathname());
    }
    rmdir(SP_ROOT);
}
