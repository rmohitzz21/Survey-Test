<?php
/** HTTP gate smoke for companies.php against the portal URL (auth only). */
$BASE = getenv("SP_BASE") ?: "http://localhost/SurveyPacific/Survey_work_journey/Survey-test";
$fail=0;$pass=0;
function check(bool $c,string $m){global $fail,$pass; echo ($c?"  PASS  ":"  FAIL  ").$m."\n"; $c?$pass++:$fail++;}

function http(string $cookie, string $method, string $url, $body=null, ?string $csrf=null): array {
  $ch=curl_init($url);
  $hdrs=["Accept: application/json"];
  $opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>20];
  if ($body!==null){$hdrs[]="Content-Type: application/json"; if($csrf)$hdrs[]="X-CSRF-Token: $csrf"; $opts[CURLOPT_POSTFIELDS]=json_encode($body);}
  $opts[CURLOPT_HTTPHEADER]=$hdrs;
  curl_setopt_array($ch,$opts);
  $raw=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $hsz=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE); curl_close($ch);
  $respBody=substr((string)$raw,$hsz); $json=json_decode($respBody,true);
  return ["code"=>$code,"json"=>is_array($json)?$json:[],"body"=>$respBody];
}

echo "Phase 3 HTTP gate smoke\nBASE=$BASE\n";
$dir=sys_get_temp_dir();
$anon=$dir."/sp_p3_anon.txt"; @unlink($anon);
$r=http($anon,"POST","$BASE/api/companies.php",["action"=>"list"]);
check($r["code"]===401 || ($r["json"]["expired"]??false)===true, "unauthenticated companies.php => 401 (code={$r["code"]})");

$client=$dir."/sp_p3_client.txt"; @unlink($client);
$login=http($client,"POST","$BASE/api/login.php",["email"=>"client@surveypacific.com","password"=>getenv('SP_CLIENT_PASSWORD')]);
if (!($login["json"]["ok"]??false)) { echo "  SKIP client login unavailable\n"; echo "Phase 3 HTTP: $pass passed, $fail failed (partial)\n"; exit($fail?1:0); }
$csrf=$login["json"]["csrf"]??"";
$r=http($client,"POST","$BASE/api/companies.php",["action"=>"list"],$csrf);
check($r["code"]===403, "client companies list => 403 (code={$r["code"]})");

$member=$dir."/sp_p3_member.txt"; @unlink($member);
$login=http($member,"POST","$BASE/api/login.php",["email"=>"member@surveypacific.com","password"=>getenv('SP_MEMBER_PASSWORD')]);
check(($login["json"]["ok"]??false)===true, "member login for gate test");
$csrf=$login["json"]["csrf"]??"";
$r=http($member,"POST","$BASE/api/companies.php",["action"=>"list"],$csrf);
// Portal DB may not have Phase 2 tables yet — accept 200 ok OR 500 schema-missing, but never 403 for staff.
check($r["code"]!==403 && $r["code"]!==401, "staff reaches companies API (code={$r["code"]}, ok=".(($r["json"]["ok"]??false)?"1":"0").")");
if (($r["json"]["ok"]??false)!==true) {
  echo "  NOTE  staff list not ok on portal DB (expected until Phase 2 applied to sp_work): ".substr($r["body"],0,160)."\n";
}
echo "\nPhase 3 HTTP gate: $pass passed, $fail failed\n";
exit($fail?1:0);
