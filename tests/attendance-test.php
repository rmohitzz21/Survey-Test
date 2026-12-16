<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/Bootstrap/autoload.php';
use App\Services\AttendanceService;

date_default_timezone_set('Asia/Kolkata');
function attendanceRow(string $start, string $seen, ?string $out): array {
    return ['punched_in'=>$start,'last_seen'=>$seen,'punched_out'=>$out];
}
$first = strtotime('2026-12-01');
$until = strtotime('2027-01-01');
$now = strtotime('2026-12-03 15:00');
$rows = [
    attendanceRow('2026-11-30 23:00','2026-12-01 01:00','2026-12-01 01:00'),
    attendanceRow('2026-12-01 09:00','2026-12-01 12:00','2026-12-01 12:00'),
    attendanceRow('2026-12-01 11:00','2026-12-01 13:00','2026-12-01 13:00'),
    attendanceRow('2026-12-01 23:00','2026-12-02 01:00','2026-12-02 01:00'),
    attendanceRow('2026-12-02 09:00','2026-12-02 10:00',null),
    attendanceRow('2026-12-03 14:00','2026-12-03 14:58',null),
];
$sheet = AttendanceService::summarize($rows,$first,$until,$now);
if (array_column($sheet['days'],'seconds') !== [3600,7200,21600] || $sheet['seconds'] !== 32400
    || $sheet['days'][1]['sessions'][1]['status'] !== 'Last seen'
    || $sheet['days'][0]['sessions'][0]['status'] !== 'Signed in') {
    throw new RuntimeException('Attendance totals or statuses are incorrect');
}
echo "PASS monthly boundary, midnight, overlapping sessions, gaps, missed logout and active time\n";
