<?php
/**
 * HTTP smoke for admin dashboard + view grants API.
 * Usage: C:\xampp\php\php.exe tests/_smoke-http-admin.php
 */
$base = getenv('SP_TEST_BASE') ?: 'http://localhost/SurveyPacific/Survey_work_journey/Survey-test';
$email = getenv('SP_TEST_ADMIN_EMAIL') ?: 'admin@surveypacific.com';
$pass  = getenv('SP_TEST_ADMIN_PASS') ?: 'Survey@404';
$jar = tempnam(sys_get_temp_dir(), 'spjar');
$fail = 0;

function ok(string $m): void { echo "  OK  $m\n"; }
function bad(string $m): void { global $fail; $fail++; echo "  FAIL $m\n"; }

function req(string $method, string $url, ?array $json, string $jar, ?string $csrf = null): array {
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($csrf) $headers[] = 'X-CSRF-Token: ' . $csrf;
    if ($json !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json));
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [
        'code' => $code,
        'err' => $err,
        'headers' => substr((string)$raw, 0, $hs),
        'body' => substr((string)$raw, $hs),
    ];
}

echo "http-admin-smoke\nbase=$base\n";

if (!function_exists('curl_init')) {
    bad('curl extension missing');
    echo "FAILED\n";
    exit(1);
}

// Login page → CSRF from cookie/session by posting login API if available
$login = req('POST', rtrim($base, '/') . '/api/login.php', [
    'email' => $email,
    'password' => $pass,
], $jar);
$lj = json_decode($login['body'], true);
if (($lj['ok'] ?? false) === true || ($login['code'] === 200 && str_contains($login['body'], '"ok":true'))) {
    ok('login');
} else {
    // Some installs return redirect HTML; still try cookie session
    if ($login['code'] >= 200 && $login['code'] < 400 && $login['body'] !== '') {
        ok('login response ' . $login['code']);
    } else {
        bad('login failed: HTTP ' . $login['code'] . ' ' . substr($login['body'], 0, 180));
    }
}

// Fetch admin page for CSRF
$admin = req('GET', rtrim($base, '/') . '/admin/?panel=role', null, $jar);
if ($admin['code'] === 200 && str_contains($admin['body'], 'Manage Role') && str_contains($admin['body'], 'adminDash')) {
    ok('admin page loads Manage Role UI');
} else {
    bad('admin page HTTP ' . $admin['code']);
}

$csrf = null;
if (preg_match('/csrf["\']?\s*[:=]\s*["\']([a-f0-9]{32,})["\']/i', $admin['body'], $m)) {
    $csrf = $m[1];
} elseif (preg_match('/name=["\']csrf["\']\s+value=["\']([^"\']+)["\']/', $admin['body'], $m)) {
    $csrf = $m[1];
} elseif (preg_match('/"([a-f0-9]{64})"/', $admin['body'], $m)) {
    $csrf = $m[1];
}
if ($csrf) ok('csrf extracted');
else bad('csrf not found on admin page');

$dash = req('GET', rtrim($base, '/') . '/api/admin-dashboard.php', null, $jar);
$dj = json_decode($dash['body'], true);
if (($dj['ok'] ?? false) && isset($dj['data']['open'], $dj['data']['overdue'])) {
    ok('admin-dashboard API open=' . $dj['data']['open'] . ' overdue=' . $dj['data']['overdue']);
} else {
    bad('admin-dashboard API: HTTP ' . $dash['code'] . ' ' . substr($dash['body'], 0, 200));
}

if ($csrf) {
    $save = req('POST', rtrim($base, '/') . '/api/accounts.php', [
        'action' => 'save_view_grants',
        'viewer' => 'Team Member',
        'subjects' => ['Admin'],
        'csrf' => $csrf,
    ], $jar, $csrf);
    $sj = json_decode($save['body'], true);
    if (($sj['ok'] ?? false) === true) ok('save_view_grants API');
    else bad('save_view_grants API: HTTP ' . $save['code'] . ' ' . substr($save['body'], 0, 220));

    // clear
    $clr = req('POST', rtrim($base, '/') . '/api/accounts.php', [
        'action' => 'save_view_grants',
        'viewer' => 'Team Member',
        'subjects' => [],
        'csrf' => $csrf,
    ], $jar, $csrf);
    $cj = json_decode($clr['body'], true);
    if (($cj['ok'] ?? false) === true) ok('clear_view_grants API');
    else bad('clear_view_grants API: HTTP ' . $clr['code'] . ' ' . substr($clr['body'], 0, 220));
}

@unlink($jar);
echo $fail ? "\nFAILED ($fail)\n" : "\nall passed\n";
exit($fail ? 1 : 0);
