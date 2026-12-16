<?php
declare(strict_types=1);

// Preserve original values. Only repair historical deadlines, never active future dates.
return static function (PDO $pdo): array {
    $pdo->exec("CREATE TABLE IF NOT EXISTS deadline_repair_log (
        entity VARCHAR(12) NOT NULL, record_id VARCHAR(64) NOT NULL,
        original_value VARCHAR(255) NULL, replacement VARCHAR(255) NOT NULL,
        reason VARCHAR(64) NOT NULL, repaired_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(entity,record_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $cutoff = new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
    $date = static function ($s) use ($cutoff) {
        foreach (['Y-m-d','d M Y','j M Y'] as $format) {
            $d = DateTimeImmutable::createFromFormat('!'.$format, trim((string)$s), $cutoff->getTimezone());
            if ($d && $d->format($format) === trim($s) && $d < $cutoff) return $d;
        }
        return null;
    };
    $log = $pdo->prepare('INSERT INTO deadline_repair_log(entity,record_id,original_value,replacement,reason) VALUES(?,?,?,?,?)');
    $step = $pdo->prepare('UPDATE inquiry_steps SET due=?, updated_at=updated_at WHERE id=?');
    $task = $pdo->prepare('UPDATE inquiries SET due_time=? WHERE id=?');
    $matched = $defaults = 0;
    $pdo->beginTransaction();
    try {
        $rows = $pdo->query("SELECT s.id,s.due,i.due_date,i.due_time FROM inquiry_steps s
            JOIN inquiries i ON i.id=s.inquiry_id WHERE RTRIM(s.due) REGEXP '[0-9]:[0-9]{2}$' FOR UPDATE")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            if (!preg_match('/^(.+?)\s*·\s*(0?[1-9]|1[012]):([0-5]\d)\s*$/u', $row['due'], $m)) continue;
            $day = $date($m[1]);
            if (!$day) continue;
            $t = $row['due_time'] ?? '';
            $same = $day == $date($row['due_date']) && preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/D',$t,$parts)
                && (int)$parts[1] % 12 === (int)$m[2] % 12 && $parts[2] === $m[3];
            $value = $day->format('d M Y').' · '.($same ? $day->setTime((int)$parts[1], (int)$parts[2])->format('h:i A') : '11:59 PM');
            $log->execute(['step',$row['id'],$row['due'],$value,$same ? 'Matching parent deadline' : 'Unknown AM/PM - end of day']);
            $step->execute([$value,$row['id']]);
            if ($same) ++$matched; else ++$defaults;
        }
        $rows = $pdo->query("SELECT id,due_time,due_date FROM inquiries WHERE inquiry_type='Internal Usage'
            AND (due_time IS NULL OR TRIM(due_time)='') FOR UPDATE")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            if (!$date($row['due_date'])) continue;
            $log->execute(['task',$row['id'],$row['due_time'],'23:59','Missing time - end of day']);
            $task->execute(['23:59',$row['id']]);
            ++$defaults;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return ["Matched $matched step deadlines. Applied $defaults end-of-day defaults. Review deadline_repair_log."];
};
