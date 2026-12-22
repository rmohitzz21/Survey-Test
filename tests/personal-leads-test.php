<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Bootstrap/autoload.php';

use App\Services\CompanyService;

$db = new PDO('sqlite::memory:');
$db->exec("CREATE TABLE accounts(id INTEGER, name TEXT);
    CREATE TABLE companies(id INTEGER, created_by_account_id INTEGER, contact_role TEXT, created_at TEXT,
        updated_at TEXT, handled_by_account_id INTEGER DEFAULT 1, also_vendor INTEGER DEFAULT 0,
        company_name TEXT, website TEXT, contact_person TEXT, country TEXT, industry TEXT, outreach_result TEXT);
    CREATE TABLE company_emails(id INTEGER, company_id INTEGER, email TEXT, sort_order INTEGER);
    CREATE TABLE sales_activities(company_id INTEGER, activity_type TEXT);
    INSERT INTO companies(id, created_by_account_id, contact_role, created_at, updated_at) VALUES
        (1,1,'Client','2026-12-01 00:00:00','2026-12-30'),
        (2,1,'Client','2026-12-02 23:59:59','2026-12-02'),
        (3,2,'Client','2026-12-03 00:00:00','2026-12-03'),
        (4,1,'Vendor','2026-12-04 00:00:00','2026-12-04');
    INSERT INTO company_emails VALUES (1,1,'admin@surveypacific.com',0),
        (2,2,'test@surveypacific.com.au',0),(3,3,'other@surveypacific.com',0),
        (4,4,'vendor@surveypacific.com',0)");
$service = CompanyService::make($db);
$member = ['id'=>1, 'role'=>'Member'];
$check = function(array $filters, array $ids, int $total) use ($service, $member) {
    $res = $service->handleAction($member, 'my_leads', $filters);
    if (!$res->ok || array_column($res->data['rows'], 'id') !== $ids || $res->data['total'] !== $total) {
        throw new RuntimeException(json_encode($res));
    }
};
$check([], [2], 2);
$check(['email'=>' @SurveyPacific.com ', 'created_by_account_id'=>2], [1], 2);
$check(['email'=>'ADMIN@surveypacific.com'], [1], 2);
$check(['email'=>'@'], [], 2);
$check(['from'=>'2026-12-02','to'=>'2026-12-02'], [2], 1);
$check(['from'=>'2026-12-03'], [], 0);
$db->exec("INSERT INTO companies(id,created_by_account_id,contact_role,created_at) VALUES
    (5,1,'Client','2026-12-02 23:59:59');
    INSERT INTO company_emails VALUES (5,5,'new@surveypacific.com',0)");
$check([], [5], 3);
$check(['email'=>'@surveypacific.com'], [5,1], 3);
if (count($service->list(['role'=>'Admin','id'=>2])->data) !== 5
    || $service->handleAction($member, 'my_leads', ['from'=>'2026-02-30'])->ok
    || $service->handleAction(['role'=>'Client','id'=>2], 'my_leads', [])->ok) {
    throw new RuntimeException('Role or date check failed');
}
for ($i = 6; $i <= 66; $i++) {
    $db->exec("INSERT INTO companies(id,created_by_account_id,contact_role,created_at,company_name,outreach_result)
        VALUES ($i,1,'Client','2026-12-09 10:00:00','Batch $i','Email sent');
        INSERT INTO company_emails VALUES ($i,$i,'test$i@sample.test',0)");
}
$admin = ['role'=>'Admin','id'=>2];
$page = function ($user, $filters) use ($service) {
    $result = $service->handleAction($user, 'lead_page', $filters);
    if (!$result->ok) throw new RuntimeException($result->message);
    return $result->data;
};
$first = $page($admin, []);
$second = $page($admin, ['page'=>2]);
$last = $page($admin, ['page'=>999]);
if ($first['matches'] !== 66 || $first['pages'] !== 3 || count($first['rows']) !== 25
    || count($second['rows']) !== 25 || count($last['rows']) !== 16 || $last['page'] !== 3
    || count(array_unique(array_column(array_merge($first['rows'],$second['rows'],$last['rows']), 'id'))) !== 66) {
    throw new RuntimeException('Unstable pagination or incorrect page size');
}
$filtered = $page($admin, ['email'=>'batch', 'creator'=>'1', 'result'=>'Email sent', 'page'=>3]);
$mine = $page($member, ['email'=>'@sample.test','page'=>3,'creator'=>'2']);
if ($filtered['matches'] !== 61 || count($filtered['rows']) !== 11 || $filtered['creators'][1]['count'] !== 0
    || $mine['matches'] !== 61 || $mine['total'] !== 64 || count($mine['rows']) !== 11
    || count($page($member, [])['rows']) !== 1 || $page($member, ['email'=>'other@surveypacific.com'])['matches'] !== 0
    || $page($admin, ['email'=>'admin@surveypacific.com'])['rows'][0]['id'] !== 1) {
    throw new RuntimeException('Global filters or personal visibility failed');
}
$db->exec("INSERT INTO company_emails VALUES (101,66,'extra@lookup.test',1)");
$search = function ($q) use ($service, $member) {
    $res = $service->handleAction($member, 'inquiry_search', ['q'=>$q]);
    if (!$res->ok) throw new RuntimeException($res->message);
    return $res->data;
};
$db->exec("UPDATE companies SET website='https://www.unique-site.test/about' WHERE id=6");
$db->exec("UPDATE companies SET website='legacy-site.test' WHERE id=7");
if ($search('unique-site.test')[0]['id'] !== 6
    || $search('https://www.LEGACY-site.test/contact?q=1')[0]['website'] !== 'legacy-site.test'
    || $search('www.unique-site.test')[0]['id'] !== 6) {
    throw new RuntimeException('Website domain lookup failed');
}
foreach (['example.com', 'http://example.com', 'https://', 'https://user@example.com'] as $url) {
    $res = $service->handleAction($member, 'create', ['company'=>'Test', 'website'=>$url, 'contact_role'=>' Client ']);
    if ($res->ok || $res->http !== 400 || !str_contains($res->message, 'https://')) {
        throw new RuntimeException('Invalid lead website accepted');
    }
}
if ($search('a') !== [] || count($search('@sample.test')) !== 10
    || $search('Batch 6')[0]['id'] !== 6 || $search('EXTRA@lookup.test')[0]['email'] !== 'extra@lookup.test'
    || $search('other@surveypacific.com')[0]['id'] !== 3 || $search('%%') !== []) {
    throw new RuntimeException('Inquiry company lookup failed');
}
echo "Personal lead, pagination and company lookup checks passed\n";
