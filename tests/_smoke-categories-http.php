<?php
$base = getenv('SP_TEST_BASE') ?: 'http://localhost/SurveyPacific/Survey_work_journey/Survey-test';
$email = getenv('SP_TEST_ADMIN_EMAIL') ?: 'admin@surveypacific.com';
$pass  = getenv('SP_TEST_ADMIN_PASS') ?: 'Survey@404';
$jar = tempnam(sys_get_temp_dir(), 'spcat');
$fail = 0;
function ok($m){ echo "  OK  $m\n"; }
function bad($m){ global $fail; $fail++; echo "  FAIL $m\n"; }
function req($method,$url,$json,$jar,$csrf=null){
  $ch=curl_init($url); $h=['Accept: application/json'];
  if($csrf) $h[]='X-CSRF-Token: '.$csrf;
  if($json!==null){ $h[]='Content-Type: application/json'; curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($json)); }
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_COOKIEJAR=>$jar,CURLOPT_COOKIEFILE=>$jar,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_HEADER=>true,CURLOPT_HTTPHEADER=>$h,CURLOPT_TIMEOUT=>20]);
  $raw=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $hs=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE); curl_close($ch);
  return ['code'=>$code,'body'=>substr((string)$raw,$hs)];
}
echo "categories-http-smoke\n";
$login=req('POST',rtrim($base,'/').'/api/login.php',['email'=>$email,'password'=>$pass],$jar);
$lj=json_decode($login['body'],true);
if(($lj['ok']??false)===true) ok('login'); else bad('login '.$login['code']);

// get csrf from index
$idx=req('GET',rtrim($base,'/').'/index.php',null,$jar);
$csrf=null;
if(preg_match('/csrf["\']?\s*[:=]\s*["\']([a-f0-9]{32,})["\']/i',$idx['body'],$m)) $csrf=$m[1];
elseif(preg_match('/name=["\']csrf["\'][^>]*value=["\']([^"\']+)/',$idx['body'],$m)) $csrf=$m[1];
if($csrf) ok('csrf'); else bad('csrf');

$name='HttpCat_'.substr(bin2hex(random_bytes(3)),0,6);
$add=req('POST',rtrim($base,'/').'/api/categories.php',['action'=>'add','name'=>$name,'csrf'=>$csrf],$jar,$csrf);
$aj=json_decode($add['body'],true);
if(($aj['ok']??false) && !empty($aj['data']['id'])) ok('add '.$name); else bad('add '.substr($add['body'],0,180));
$id=(int)($aj['data']['id']??0);

$badDef=req('POST',rtrim($base,'/').'/api/categories.php',['action'=>'remove','name'=>'Online','csrf'=>$csrf],$jar,$csrf);
$bd=json_decode($badDef['body'],true);
if(($bd['ok']??true)===false) ok('blocks Online remove'); else bad('allowed Online remove');

$rm=req('POST',rtrim($base,'/').'/api/categories.php',['action'=>'remove','id'=>$id,'csrf'=>$csrf],$jar,$csrf);
$rj=json_decode($rm['body'],true);
if(($rj['ok']??false)===true) ok('remove custom'); else bad('remove '.substr($rm['body'],0,180));

@unlink($jar);
echo $fail?"\nFAILED ($fail)\n":"\nall passed\n";
exit($fail?1:0);
