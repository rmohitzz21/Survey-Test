<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';

use App\Repositories\MessageRepository;
use App\Services\MessageService;

$fail = 0;
function ok(bool $c, string $m): void {
    global $fail;
    echo ($c ? "  OK  " : " FAIL ") . $m . "\n";
    if (!$c) $fail++;
}

echo "Messages attachments\n";

$a = MessageRepository::parseAttachmentList('a.png');
ok(count($a) === 1 && $a[0] === 'a.png', 'parse single filename');

$b = MessageRepository::parseAttachmentList(json_encode(['a.png', 'b.pdf']));
ok(count($b) === 2 && $b[1] === 'b.pdf', 'parse JSON multi');

ok(MessageRepository::encodeAttachmentList(['x.jpg']) === 'x.jpg', 'encode single');
$enc = MessageRepository::encodeAttachmentList(['a.png', 'b.pdf']);
ok(str_starts_with($enc, '['), 'encode multi as JSON');

$src = file_get_contents(dirname(__DIR__) . '/app/Services/MessageService.php');
ok(str_contains($src, 'webp'), 'webp allowed');
ok(str_contains($src, 'normalizeUploads'), 'multi upload normalizer');
ok(str_contains($src, "files[]") || str_contains($src, "'files'"), 'accepts files[]');

$view = file_get_contents(dirname(__DIR__) . '/views/messages.php');
ok(str_contains($view, 'onMsgPaste'), 'paste handler wired');
ok(str_contains($view, 'multiple'), 'multi file input');
ok(str_contains($view, "setMsgTab('chat')") && str_contains($view, "setMsgTab('group')"), 'Chat/Group tabs');
ok(str_contains($view, 'msgPending'), 'pending attachment previews');

$js = file_get_contents(dirname(__DIR__) . '/includes/portal/app-script.php');
ok(str_contains($js, 'queueMsgFiles'), 'queueMsgFiles helper');
ok(str_contains($js, 'onMsgPaste'), 'onMsgPaste helper');
ok(str_contains($js, "files[]"), 'FormData files[]');

$serve = file_get_contents(dirname(__DIR__) . '/public/api/serve.php');
ok(str_contains($serve, 'parseAttachmentList'), 'serve supports multi attachments');

ok(class_exists(MessageService::class), 'MessageService loads');
// ── Upload failures must name their reason; "File is required." for an oversized
//    doc is what made users report "it failed and not sending". ──────────────
require_once dirname(__DIR__) . '/includes/functions.php';
ok(sp_ini_bytes('__sp_missing_ini__') === PHP_INT_MAX, 'unset ini = unlimited');

$msg = new ReflectionMethod(MessageService::class, 'uploadErrorMessage');
$msg->setAccessible(true);
$tooBig = $msg->invoke(null, UPLOAD_ERR_INI_SIZE, 'Field Brief.docx');
ok(str_contains($tooBig, 'Field Brief.docx') && str_contains($tooBig, 'too large'), 'oversize names the file');
ok(str_contains($msg->invoke(null, UPLOAD_ERR_PARTIAL, 'a.pdf'), 'part-way'), 'partial upload explained');
ok($msg->invoke(null, UPLOAD_ERR_NO_FILE, '') === 'File is required.', 'no file keeps old wording');

// A dropped file must surface its reason, not an empty list with a generic message.
$norm = new ReflectionMethod(MessageService::class, 'normalizeUploads');
$norm->setAccessible(true);
$svc = (new ReflectionClass(MessageService::class))->newInstanceWithoutConstructor();
$out = $norm->invoke($svc, ['files' => [
    'name' => ['Big Report.pdf'], 'tmp_name' => [''],
    'error' => [UPLOAD_ERR_INI_SIZE], 'type' => ['application/pdf'],
]]);
$errProp = new ReflectionProperty(MessageService::class, 'uploadError');
$errProp->setAccessible(true);
ok($out === [], 'failed upload is not queued');
ok(str_contains((string)$errProp->getValue($svc), 'Big Report.pdf'), 'reason reaches the caller');

// Client and server read one allowed-extension list.
ok(in_array('docx', MessageService::ALLOWED_EXT, true), 'ALLOWED_EXT public for the composer');
$js = file_get_contents(dirname(__DIR__) . '/includes/portal/app-script.php');
ok(str_contains($js, '__spUpload') && str_contains($js, 'ALLOWED_EXT'), 'composer pre-checks size + type');
ok(str_contains($js, 'autosizeMsgComposer'), 'composer grows with multi-line text');

// Tailwind build must carry the classes the messages view actually uses, or a
// pasted screenshot renders at full size in the composer.
$css = file_get_contents(dirname(__DIR__) . '/public/assets/app.css');
foreach (['w-16', 'h-16', 'object-cover', 'object-contain', 'max-h-52', 'max-h-28'] as $cls) {
    ok(str_contains($css, $cls), "app.css built with .$cls");
}


exit($fail ? 1 : 0);
