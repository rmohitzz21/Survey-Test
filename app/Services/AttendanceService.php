<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

final class AttendanceService
{
    private const GAP = 1800;

    public function __construct(private PDO $db) {}

    // Authentication must remain available during a rolling database deployment.
    public function record(string $event): void
    {
        if (defined('SP_DB_FROZEN')) return;
        $user = $_SESSION['user'] ?? [];
        if (empty($user['id']) || $user['role'] === 'Client') return;
        $key = $_SESSION['attendance_key'] ?? null;
        $now = time();
        if ($event === 'ping' && $now - ($_SESSION['attendance_seen'] ?? 0) < 60) return;
        try {
            if ($key) {
                $close = $event === 'logout' || $event === 'login';
                $sql = 'UPDATE attendance_sessions SET last_seen=NOW()'
                    . ($close ? ', punched_out=NOW()' : '')
                    . ' WHERE session_key=? AND account_id=? AND punched_out IS NULL
                        AND last_seen >= DATE_SUB(NOW(), INTERVAL ' . self::GAP . ' SECOND)';
                $update = $this->db->prepare($sql);
                $update->execute([$key,$user['id']]);
                if (!$close && $update->rowCount()) {
                    $_SESSION['attendance_seen'] = $now;
                    return;
                }
            }
            unset($_SESSION['attendance_key'], $_SESSION['attendance_seen']);
            if ($event === 'logout') return;
            $key = bin2hex(random_bytes(16));
            $this->db->prepare('INSERT INTO attendance_sessions(account_id,session_key,punched_in,last_seen)
                VALUES(?,?,NOW(),NOW())')->execute([$user['id'],$key]);
            $_SESSION['attendance_key'] = $key;
            $_SESSION['attendance_seen'] = $now;
        } catch (Throwable $error) {
            error_log('Attendance recording failed: '.$error->getMessage());
        }
    }

    public function sheet(int $account, string $month): array
    {
        $first = strtotime($month.'-01 00:00:00');
        $until = strtotime('+1 month',$first);
        $query = $this->db->prepare('SELECT punched_in, punched_out, last_seen FROM attendance_sessions
            WHERE account_id=? AND punched_in < ? AND COALESCE(punched_out,last_seen) >= ?
            ORDER BY punched_in,id');
        $query->execute([$account,date('Y-m-d H:i:s',$until),date('Y-m-d H:i:s',$first-self::GAP)]);
        return self::summarize($query->fetchAll(PDO::FETCH_ASSOC),$first,$until,time());
    }

    // Split at local midnight and count only the uncovered portion of each session.
    public static function summarize(array $sessions, int $first, int $until, int $now): array
    {
        $days = [];
        $total = 0;
        foreach ($sessions as $session) {
            $start = strtotime($session['punched_in']);
            $seen = strtotime($session['last_seen']);
            $closed = !empty($session['punched_out']);
            $active = !$closed && $now - $seen <= self::GAP;
            $finish = $closed ? strtotime($session['punched_out']) : ($active ? $now : $seen);
            $cursor = max($first,$start);
            if ($finish < $cursor || (!$closed && $finish === $cursor && $start < $cursor)) continue;
            do {
                if ($cursor >= $until) break;
                $date = date('Y-m-d',$cursor);
                $midnight = strtotime('tomorrow',$cursor);
                $end = min($finish,$midnight);
                // A punch out at exactly midnight belongs to the following date.
                $continues = $end < $finish || ($closed && $finish === $midnight);
                $days[$date] ??= ['date'=>$date,'seconds'=>0,'logins'=>0,'logouts'=>0,'sessions'=>[],'through'=>$cursor];
                $day = &$days[$date];
                if ($cursor === $start) $day['logins']++;
                if ($closed && !$continues) $day['logouts']++;
                $seconds = max(0,$end-max($cursor,$day['through']));
                $day['through'] = max($day['through'],$end);
                $day['seconds'] += $seconds;
                $total += $seconds;
                $day['sessions'][] = [
                    'in'=>date('H:i:s',$cursor),
                    'carried'=>$cursor !== $start,
                    'out'=>$continues ? '24:00:00' : ($active ? null : date('H:i:s',$end)),
                    'status'=>$continues ? 'Continued' : ($closed ? 'Signed out' : ($active ? 'Signed in' : 'Last seen')),
                    'duration'=>$end-$cursor,
                ];
                unset($day);
                $cursor = $end;
            } while ($continues);
        }
        // Compute overlapping hours chronologically before reversing for display.
        foreach ($days as $date => $day) {
            $days[$date]['sessions'] = array_reverse($day['sessions']);
        }
        return ['days'=>array_values(array_reverse($days)), 'seconds'=>$total];
    }
}
