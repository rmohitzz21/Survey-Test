<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Bootstrap/autoload.php';

use App\Services\CompanyService;
use App\Services\LeadImporter;
use App\Services\LeadSpreadsheet;
use App\Repositories\CompanyRepository;

// Supply a local MySQL test schema with the portal tables. Only session-local copies receive rows.
if (PHP_SAPI !== 'cli' || !getenv('LEAD_TEST_DB')) exit("Set LEAD_TEST_DB to a local MariaDB test schema.\n");
$db = new PDO('mysql:host=127.0.0.1;dbname='.getenv('LEAD_TEST_DB'), getenv('LEAD_TEST_USER') ?: 'root', getenv('LEAD_TEST_PASSWORD') ?: '');
foreach (['companies','company_emails','sales_activities'] as $table) {
    $db->exec("CREATE TEMPORARY TABLE fixture_$table LIKE $table");
    $db->exec("CREATE TEMPORARY TABLE $table LIKE fixture_$table");
}
$service = CompanyService::make($db);
if ($service->handleAction(['id'=>1,'role'=>'Member'], 'import_leads', [])->http !== 403) throw new RuntimeException('Permission check failed');
if ($service->handleAction(['id'=>1,'role'=>'Admin'], 'import_leads', [])->http !== 400) throw new RuntimeException('Empty upload accepted');
$db->exec("INSERT INTO companies(company_name,website,contact_role,created_by_account_id) VALUES
    ('Existing','https://www.example.org','Client',5),('Vendor','https://vendor.test','Vendor',5)");
$db->exec("INSERT INTO company_emails(company_id,email,sort_order) VALUES (1,'Test@Example.org',0),(2,'old@vendor.test',0)");
$import = new LeadImporter($db, new CompanyRepository($db));
$values = [' test@example.org ','OLD@vendor.test','second@example.org','new@acme.test','NEW@acme.test','bad','x@gmail.com','other@vendor.test','2@acme.test','3@acme.test','4@acme.test','5@acme.test'];
$result = $import->save($values, 1);
if ($result !== ['total'=>12,'added'=>5,'companies'=>1,'duplicates'=>3,'invalid'=>1,'personal'=>1,'unmatched'=>2]) throw new RuntimeException(json_encode($result));
if ($import->save($values,1)['added'] !== 0 || (int)$db->query('SELECT COUNT(*) FROM company_emails')->fetchColumn() !== 7) throw new RuntimeException('Repeat upload failed');
if (!$db->query("SELECT 1 FROM companies WHERE company_name='acme.test' AND created_by_account_id=1 AND website='https://acme.test'")->fetchColumn()) throw new RuntimeException('Attribution failed');
$rows = [];
foreach (array_slice($argv,1) as $file) LeadSpreadsheet::append($file,pathinfo($file,PATHINFO_EXTENSION),$rows);
if ($rows) {
    echo json_encode($import->save($rows,1)), PHP_EOL;
    if ($import->save($rows,1)['added'] !== 0) throw new RuntimeException('Duplicate spreadsheet import');
}
echo "Lead import checks passed\n";
