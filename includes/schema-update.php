<?php
/**
 * Safe, idempotent schema update for Survey Pacific.
 * Returns a list of [status, message] rows. Safe to re-run on live.
 *
 *   $results = sp_run_schema_update($pdo);
 */
function sp_run_schema_update(PDO $pdo, bool $markCurrent = true): array {
    $results = [];

    // ── Base tables (CREATE IF NOT EXISTS — safe to run on existing DBs) ──────────

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS accounts (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            name          VARCHAR(100)  NOT NULL,
            email         VARCHAR(150)  NOT NULL UNIQUE,
            password_hash VARCHAR(255)  NOT NULL,
            role          VARCHAR(50)   NOT NULL DEFAULT 'Member',
            status        ENUM('approved','pending','rejected','blocked') NOT NULL DEFAULT 'pending',
            requested_at  DATE          NOT NULL,
            INDEX idx_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'accounts — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'accounts — ERROR: '.$e->getMessage()];
    }

    // Bootstrap Master Admin only when accounts is empty.
    // Credentials must come from one-time .env / process env (SP_BOOTSTRAP_ADMIN_*),
    // never from a hardcoded password or fixed hash. Existing accounts are never touched.
    try {
        if ((int)$pdo->query("SELECT COUNT(*) FROM accounts")->fetchColumn() === 0) {
            if (!function_exists('sp_env')) {
                require_once __DIR__ . '/env.php';
                sp_load_env();
            }
            $bootEmail = sp_env('SP_BOOTSTRAP_ADMIN_EMAIL');
            $bootPass  = sp_env('SP_BOOTSTRAP_ADMIN_PASSWORD');
            $bootName  = sp_env('SP_BOOTSTRAP_ADMIN_NAME');
            if ($bootName === null || $bootName === '') {
                $bootName = 'Admin';
            }

            if ($bootEmail === null || $bootEmail === '' || $bootPass === null || $bootPass === '') {
                $results[] = ['err', 'accounts — table is empty; set SP_BOOTSTRAP_ADMIN_EMAIL and SP_BOOTSTRAP_ADMIN_PASSWORD in .env (see .env.example), re-run this update, then remove those values. No default password is created.'];
            } elseif (!filter_var($bootEmail, FILTER_VALIDATE_EMAIL)) {
                $results[] = ['err', 'accounts — SP_BOOTSTRAP_ADMIN_EMAIL is not a valid email address.'];
            } elseif (strlen($bootPass) < 12) {
                $results[] = ['err', 'accounts — SP_BOOTSTRAP_ADMIN_PASSWORD must be at least 12 characters.'];
            } else {
                $hash = password_hash($bootPass, PASSWORD_DEFAULT);
                $bootPass = null; // do not keep plaintext in scope
                $ins = $pdo->prepare(
                    "INSERT INTO accounts (name,email,password_hash,role,status,requested_at)
                     VALUES (?,?,?,'Master Admin','approved',CURDATE())"
                );
                $ins->execute([$bootName, $bootEmail, $hash]);
                $results[] = ['ok', 'accounts — initial Master Admin created from SP_BOOTSTRAP_* (remove those .env values after first login).'];
            }
            unset($bootEmail, $bootPass, $bootName, $hash, $ins);
        } else {
            $results[] = ['skip', 'accounts — already has users, seed skipped'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'accounts seed — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inquiries (
            id             VARCHAR(20)  PRIMARY KEY,
            date           VARCHAR(20)  NOT NULL,
            inquiry_type   VARCHAR(20)  NOT NULL DEFAULT 'Client Project',
            client         VARCHAR(150) NOT NULL,
            designation    VARCHAR(150),
            company        VARCHAR(150) NOT NULL,
            country        VARCHAR(100) NOT NULL DEFAULT 'India',
            is_new         TINYINT(1)   NOT NULL DEFAULT 0,
            client_type    VARCHAR(50)  NOT NULL DEFAULT 'New',
            requirement    TEXT         NOT NULL,
            created_by     VARCHAR(100) NOT NULL,
            current_owner  VARCHAR(100) NOT NULL,
            due_date       VARCHAR(20)  NOT NULL DEFAULT 'TBD',
            stage          VARCHAR(100) NOT NULL DEFAULT 'Inquiry Received',
            outcome        VARCHAR(100) NOT NULL DEFAULT 'In Progress',
            project_status VARCHAR(20)  NOT NULL DEFAULT 'Active',
            outcome_reason VARCHAR(255),
            proposal_value VARCHAR(30),
            delivery_date  VARCHAR(20),
            follow_up_date VARCHAR(20),
            final_value    VARCHAR(30),
            email          VARCHAR(150),
            secondary_email VARCHAR(150),
            phone          VARCHAR(30),
            website        VARCHAR(255),
            email_subject  VARCHAR(255),
            admin_remark   TEXT,
            team_remark    TEXT,
            team_remark_by VARCHAR(100),
            created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'inquiries — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'inquiries — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS stage_history (
            id             INT AUTO_INCREMENT PRIMARY KEY,
            inquiry_id     VARCHAR(20)  NOT NULL,
            stage          VARCHAR(100) NOT NULL,
            outcome        VARCHAR(100) NOT NULL,
            outcome_reason VARCHAR(255),
            by_user        VARCHAR(100) NOT NULL,
            date           VARCHAR(50)  NOT NULL,
            remark         TEXT,
            final_remark   TEXT,
            FOREIGN KEY (inquiry_id) REFERENCES inquiries(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'stage_history — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'stage_history — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inquiry_steps (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            inquiry_id  VARCHAR(20)  NOT NULL,
            assigned_by VARCHAR(100) NOT NULL,
            assigned_to VARCHAR(100) NOT NULL,
            instruction TEXT         NOT NULL,
            remark      TEXT,
            status      VARCHAR(50)  NOT NULL DEFAULT 'New',
            due         VARCHAR(32)  NOT NULL DEFAULT 'TBD',
            created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (inquiry_id) REFERENCES inquiries(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'inquiry_steps — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'inquiry_steps — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS step_attachments (
            id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            step_id  INT UNSIGNED NOT NULL,
            filename VARCHAR(255) NOT NULL,
            INDEX idx_sa_step (step_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'step_attachments — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'step_attachments — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inquiry_attachments (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            inquiry_id  VARCHAR(20) NOT NULL,
            filename    VARCHAR(255) NOT NULL,
            uploaded_by VARCHAR(100) NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ia_inquiry (inquiry_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'inquiry_attachments — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'inquiry_attachments — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT          NOT NULL,
            title      VARCHAR(255) NOT NULL,
            body       TEXT         NOT NULL,
            is_read    TINYINT(1)   NOT NULL DEFAULT 0,
            inquiry_id VARCHAR(20),
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'notifications — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'notifications — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS follow_ups (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            inquiry_id    VARCHAR(20) NOT NULL,
            note          TEXT NOT NULL,
            follow_up_date DATE NOT NULL,
            follow_up_time TIME NULL,
            assigned_to   VARCHAR(100) NOT NULL,
            completed     TINYINT(1) DEFAULT 0,
            completed_at  DATETIME NULL,
            completed_by  VARCHAR(100) NULL,
            created_by    VARCHAR(100) NOT NULL,
            created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_fu_inquiry (inquiry_id),
            INDEX idx_fu_date    (follow_up_date),
            INDEX idx_fu_assigned(assigned_to)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("ALTER TABLE follow_ups CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $results[] = ['ok', 'follow_ups — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'follow_ups — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            sender_id   INT       NOT NULL,
            receiver_id INT       NOT NULL,
            body        TEXT      NOT NULL,
            attachment  TEXT NULL,
            is_read     TINYINT(1) NOT NULL DEFAULT 0,
            created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (sender_id) REFERENCES accounts(id) ON DELETE CASCADE,
            FOREIGN KEY (receiver_id) REFERENCES accounts(id) ON DELETE CASCADE,
            INDEX idx_conversation (sender_id, receiver_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'messages — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'messages — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS announcements (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            created_by VARCHAR(100) NOT NULL,
            body       TEXT         NOT NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'announcements — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'announcements — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS announcement_reads (
            account_id   INT       PRIMARY KEY,
            last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'announcement_reads — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'announcement_reads — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            account_id  INT         NOT NULL,
            leave_type  VARCHAR(40) NOT NULL DEFAULT 'Casual Leave',
            start_date  DATE        NOT NULL,
            end_date    DATE        NOT NULL,
            days        DECIMAL(4,1) NOT NULL,
            reason      TEXT        NOT NULL,
            status      ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
            reviewed_by VARCHAR(100) NULL,
            reviewed_at TIMESTAMP   NULL,
            review_note VARCHAR(255) NULL,
            created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_leave_account (account_id, status),
            INDEX idx_leave_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'leave_requests — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'leave_requests — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS warnings (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT          NOT NULL,
            reason     TEXT         NOT NULL,
            issued_by  VARCHAR(100) NOT NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
            INDEX idx_warn_account (account_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'warnings — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'warnings — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_view_grants (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            viewer_name  VARCHAR(100) NOT NULL,
            subject_name VARCHAR(100) NOT NULL,
            granted_by   VARCHAR(100) NULL,
            created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_viewer_subject (viewer_name, subject_name),
            INDEX idx_viewer (viewer_name),
            INDEX idx_subject (subject_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'user_view_grants — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'user_view_grants — ERROR: '.$e->getMessage()];
    }

    // ── Column migrations (ALTER — skipped if column already exists) ──────────────

    $migrations = [
        ['table'=>'inquiry_steps', 'column'=>'updated_at',      'sql'=>"ALTER TABLE inquiry_steps ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"],
        ['table'=>'inquiries',     'column'=>'secondary_email',  'sql'=>"ALTER TABLE inquiries ADD COLUMN secondary_email VARCHAR(150) NULL AFTER email"],
        ['table'=>'inquiries',     'column'=>'outcome_reason',   'sql'=>"ALTER TABLE inquiries ADD COLUMN outcome_reason VARCHAR(255) NULL AFTER outcome"],
        ['table'=>'stage_history', 'column'=>'outcome_reason',   'sql'=>"ALTER TABLE stage_history ADD COLUMN outcome_reason VARCHAR(255) NULL AFTER outcome"],
        ['table'=>'stage_history', 'column'=>'final_remark',     'sql'=>"ALTER TABLE stage_history ADD COLUMN final_remark TEXT NULL AFTER remark"],
        ['table'=>'inquiries',     'column'=>'designation',      'sql'=>"ALTER TABLE inquiries ADD COLUMN designation VARCHAR(150) NULL AFTER client"],
        ['table'=>'inquiries',     'column'=>'email_subject',    'sql'=>"ALTER TABLE inquiries ADD COLUMN email_subject VARCHAR(255) NULL AFTER website"],
        ['table'=>'inquiries',     'column'=>'admin_remark',     'sql'=>"ALTER TABLE inquiries ADD COLUMN admin_remark TEXT NULL"],
        ['table'=>'inquiries',     'column'=>'team_remark',      'sql'=>"ALTER TABLE inquiries ADD COLUMN team_remark TEXT NULL AFTER admin_remark"],
        ['table'=>'inquiries',     'column'=>'team_remark_by',   'sql'=>"ALTER TABLE inquiries ADD COLUMN team_remark_by VARCHAR(100) NULL AFTER team_remark"],
        ['table'=>'inquiries',     'column'=>'inquiry_type',     'sql'=>"ALTER TABLE inquiries ADD COLUMN inquiry_type VARCHAR(20) NOT NULL DEFAULT 'Client Project' AFTER date"],
        ['table'=>'messages',      'column'=>'attachment',       'sql'=>"ALTER TABLE messages ADD COLUMN attachment TEXT NULL AFTER body"],
        ['table'=>'messages',      'column'=>'reply_to_id',      'sql'=>"ALTER TABLE messages ADD COLUMN reply_to_id INT NULL AFTER attachment"],
        ['table'=>'messages',      'column'=>'edited_at',        'sql'=>"ALTER TABLE messages ADD COLUMN edited_at TIMESTAMP NULL DEFAULT NULL"],
        ['table'=>'messages',      'column'=>'deleted_at',       'sql'=>"ALTER TABLE messages ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL"],
        ['table'=>'accounts',      'column'=>'last_seen_at',     'sql'=>"ALTER TABLE accounts ADD COLUMN last_seen_at TIMESTAMP NULL AFTER requested_at"],
        ['table'=>'leave_requests', 'column'=>'leave_type',       'sql'=>"ALTER TABLE leave_requests ADD COLUMN leave_type VARCHAR(40) NOT NULL DEFAULT 'Casual Leave' AFTER account_id"],
        ['table'=>'inquiries',     'column'=>'due_time',         'sql'=>"ALTER TABLE inquiries ADD COLUMN due_time VARCHAR(5) NULL AFTER due_date"],
        ['table'=>'inquiries',     'column'=>'slot_date',        'sql'=>"ALTER TABLE inquiries ADD COLUMN slot_date DATE NULL AFTER due_time"],
        ['table'=>'inquiries',     'column'=>'slot_start',       'sql'=>"ALTER TABLE inquiries ADD COLUMN slot_start VARCHAR(5) NULL AFTER slot_date"],
        ['table'=>'inquiry_steps', 'column'=>'slot_date',        'sql'=>"ALTER TABLE inquiry_steps ADD COLUMN slot_date DATE NULL AFTER due"],
        ['table'=>'inquiry_steps', 'column'=>'slot_start',       'sql'=>"ALTER TABLE inquiry_steps ADD COLUMN slot_start VARCHAR(5) NULL AFTER slot_date"],
        ['table'=>'inquiry_steps', 'column'=>'completed_at',     'sql'=>"ALTER TABLE inquiry_steps ADD COLUMN completed_at TIMESTAMP NULL AFTER status"],
        ['table'=>'inquiries',     'column'=>'closed_at',        'sql'=>"ALTER TABLE inquiries ADD COLUMN closed_at TIMESTAMP NULL AFTER outcome_reason"],
        ['table'=>'accounts',      'column'=>'role_description', 'sql'=>"ALTER TABLE accounts ADD COLUMN role_description VARCHAR(600) NULL AFTER role"],
        ['table'=>'inquiries',     'column'=>'project_category', 'sql'=>"ALTER TABLE inquiries ADD COLUMN project_category VARCHAR(100) NULL AFTER inquiry_type"],
        ['table'=>'inquiries',     'column'=>'project_status',   'sql'=>"ALTER TABLE inquiries ADD COLUMN project_status VARCHAR(20) NOT NULL DEFAULT 'Active' AFTER outcome"],
    ];

    foreach ($migrations as $m) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
        $check->execute([$m['table'], $m['column']]);
        if ((int)$check->fetchColumn() > 0) {
            $results[] = ['skip', $m['table'].'.'.$m['column'].' — already exists, skipped'];
            continue;
        }
        try {
            $pdo->exec($m['sql']);
            $results[] = ['ok', $m['table'].'.'.$m['column'].' — added ✓'];
        } catch (Exception $e) {
            $results[] = ['err', $m['table'].'.'.$m['column'].' — ERROR: '.$e->getMessage()];
        }
    }

    // Backfill project_status from legacy stage/outcome / closed_at.
    // When the column was first added it DEFAULT'd every row to Active, so finished
    // work looked open and overdue. Safe to re-run — only touches Active rows that
    // already look closed by stage, outcome, or closed_at.
    try {
        $hasPs = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND COLUMN_NAME='project_status'")->fetchColumn();
        if ((int)$hasPs > 0) {
            $closedOutcomes = ['Payment Received','Inquiry Closed','Completed','Project Lost','Lost','Cancelled','No Reply'];
            $closedStages   = ['Payment Received','Project Closed','Proposal Lost','Closure','Cancelled'];
            $phO = implode(',', array_fill(0, count($closedOutcomes), '?'));
            $phS = implode(',', array_fill(0, count($closedStages), '?'));
            $hasClosedAt = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND COLUMN_NAME='closed_at'")->fetchColumn() > 0;
            $closedAtClause = $hasClosedAt ? ' OR closed_at IS NOT NULL' : '';
            $stmt = $pdo->prepare("UPDATE inquiries SET project_status='Closed'
                WHERE project_status='Active'
                  AND (outcome IN ($phO) OR stage IN ($phS)$closedAtClause)");
            $stmt->execute(array_merge($closedOutcomes, $closedStages));
            $results[] = ['ok', 'inquiries.project_status — backfilled Closed from legacy stage/outcome/closed_at ('.$stmt->rowCount().' rows) ✓'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'inquiries.project_status backfill — ERROR: '.$e->getMessage()];
    }

    // One internal inquiry per slot per day (NULLs allowed for Client Project).
    try {
        $idx = $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND INDEX_NAME='uq_inquiry_slot'")->fetchColumn();
        if ((int)$idx === 0) {
            $pdo->exec("ALTER TABLE inquiries ADD UNIQUE KEY uq_inquiry_slot (slot_date, slot_start)");
            $results[] = ['ok', 'inquiries.uq_inquiry_slot — unique (slot_date, slot_start) ✓'];
        } else {
            $results[] = ['skip', 'inquiries.uq_inquiry_slot — already exists, skipped'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'inquiries.uq_inquiry_slot — ERROR: '.$e->getMessage()];
    }

    try {
        $idx = $pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiry_steps' AND INDEX_NAME='uq_step_slot'")->fetchColumn();
        if ((int)$idx === 0) {
            $pdo->exec("ALTER TABLE inquiry_steps ADD UNIQUE KEY uq_step_slot (slot_date, slot_start)");
            $results[] = ['ok', 'inquiry_steps.uq_step_slot — unique (slot_date, slot_start) ✓'];
        } else {
            $results[] = ['skip', 'inquiry_steps.uq_step_slot — already exists, skipped'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'inquiry_steps.uq_step_slot — ERROR: '.$e->getMessage()];
    }

    // VARCHAR(20) silently chopped "01 Sep 2026 · 02:30 PM" (22 chars) down to "… · 02:30 ",
    // and the lost AM/PM made every afternoon task read as overdue since 02:30 that morning.
    try {
        $pdo->exec("ALTER TABLE inquiry_steps MODIFY due VARCHAR(32) NOT NULL DEFAULT 'TBD'");
        $results[] = ['ok', 'inquiry_steps.due — VARCHAR(32), fits "01 Sep 2026 · 02:30 PM" ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'inquiry_steps.due — ERROR: '.$e->getMessage()];
    }

    // Backfill the two new stamps for work that finished before this migration existed, otherwise the
    // report shows a blank history. Steps have no completion log, so `updated_at` is the best proxy;
    // inquiries take the timestamp of their closing stage_history row.
    // ponytail: proxy backfill, one-shot — accurate stamps only start from the migration onward.
    try {
        $n = $pdo->exec("UPDATE inquiry_steps SET completed_at=updated_at
                         WHERE completed_at IS NULL AND status IN ('Done','Completed')");
        $results[] = ['ok', "inquiry_steps.completed_at — backfilled $n done task(s) from updated_at ✓"];
    } catch (Exception $e) {
        $results[] = ['err', 'inquiry_steps.completed_at backfill — ERROR: '.$e->getMessage()];
    }

    try {
        $n = $pdo->exec("UPDATE inquiries i SET i.closed_at = (
                             SELECT MIN(STR_TO_DATE(REPLACE(h.date,' · ',' '), '%d %b %Y %H:%i'))
                             FROM stage_history h
                             WHERE h.inquiry_id = i.id
                               AND (h.outcome IN ('Payment Received','Inquiry Closed','Completed','Lost','Cancelled')
                                 OR h.stage   IN ('Payment Received','Project Closed','Proposal Lost','Closure','Cancelled')))
                         WHERE i.closed_at IS NULL
                           AND (i.outcome IN ('Payment Received','Inquiry Closed','Completed','Lost','Cancelled')
                             OR i.stage   IN ('Payment Received','Project Closed','Proposal Lost','Closure','Cancelled'))");
        $results[] = ['ok', "inquiries.closed_at — backfilled $n closed inquiry(ies) from stage_history ✓"];
    } catch (Exception $e) {
        $results[] = ['err', 'inquiries.closed_at backfill — ERROR: '.$e->getMessage()];
    }

    // ── Step status: 'New' → 'Pending' ───────────────────────────────────────────
    // New tasks now insert as 'Pending' (api/inquiry.php). Rows created before that still carry the
    // old 'New' label, which has no colour of its own — backfill so old and new tasks read alike.
    // 'New' stays in $validStatuses so a row mid-flight is never rejected.
    try {
        $n = $pdo->exec("UPDATE inquiry_steps SET status='Pending' WHERE status='New'");
        $results[] = $n > 0
            ? ['ok',   "inquiry_steps.status — $n row(s) backfilled 'New' → 'Pending' ✓"]
            : ['skip', "inquiry_steps.status — no 'New' rows left, skipped"];
    } catch (Exception $e) {
        $results[] = ['err', "inquiry_steps.status backfill — ERROR: ".$e->getMessage()];
    }

    try {
        $pdo->exec("ALTER TABLE leave_requests MODIFY days DECIMAL(4,1) NOT NULL");
        $results[] = ['ok', 'leave_requests.days — DECIMAL(4,1) for half-day ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'leave_requests.days — ERROR: '.$e->getMessage()];
    }

    // Final Updated Status can be longer than a short reason line.
    try {
        $pdo->exec('ALTER TABLE inquiries MODIFY outcome_reason TEXT NULL');
        $results[] = ['ok', 'inquiries.outcome_reason — TEXT for Final Updated Status ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'inquiries.outcome_reason TEXT — ERROR: '.$e->getMessage()];
    }
    $results[] = ['ok', 'leave types — Casual Leave, Half Day, Sick Leave, Emergency Leave, WFH ✓'];

    // ── Index migrations (skipped if index already exists) ────────────────────────

    $indexMigrations = [
        ['table'=>'inquiries',     'index'=>'idx_inq_created_by',    'sql'=>"CREATE INDEX idx_inq_created_by    ON inquiries(created_by)"],
        ['table'=>'inquiries',     'index'=>'idx_inq_current_owner', 'sql'=>"CREATE INDEX idx_inq_current_owner ON inquiries(current_owner)"],
        ['table'=>'inquiries',     'index'=>'idx_inq_created_at',    'sql'=>"CREATE INDEX idx_inq_created_at    ON inquiries(created_at)"],
        ['table'=>'inquiry_steps', 'index'=>'idx_steps_assigned_to', 'sql'=>"CREATE INDEX idx_steps_assigned_to ON inquiry_steps(assigned_to)"],
        ['table'=>'inquiry_steps', 'index'=>'idx_steps_assigned_by', 'sql'=>"CREATE INDEX idx_steps_assigned_by ON inquiry_steps(assigned_by)"],
    ];

    foreach ($indexMigrations as $m) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");
        $check->execute([$m['table'], $m['index']]);
        if ((int)$check->fetchColumn() > 0) {
            $results[] = ['skip', $m['table'].'('.$m['index'].') — index already exists, skipped'];
            continue;
        }
        try {
            $pdo->exec($m['sql']);
            $results[] = ['ok', $m['table'].'('.$m['index'].') — index added ✓'];
        } catch (Exception $e) {
            $results[] = ['err', $m['table'].'('.$m['index'].') — ERROR: '.$e->getMessage()];
        }
    }

    // ── Teams (ensure present on live; APIs also CREATE IF NOT EXISTS) ─────────
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS teams (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            name        VARCHAR(100) NOT NULL,
            description TEXT         NULL,
            lead_id     INT          NOT NULL,
            created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (lead_id) REFERENCES accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'teams — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'teams — ERROR: '.$e->getMessage()];
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS team_members (
            team_id    INT NOT NULL,
            account_id INT NOT NULL,
            PRIMARY KEY (team_id, account_id),
            FOREIGN KEY (team_id)    REFERENCES teams(id)    ON DELETE CASCADE,
            FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'team_members — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'team_members — ERROR: '.$e->getMessage()];
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS team_tasks (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            team_id      INT          NOT NULL,
            assigned_to  INT          NOT NULL,
            assigned_by  VARCHAR(100) NOT NULL,
            title        VARCHAR(200) NOT NULL,
            requirement  TEXT         NULL,
            status       VARCHAR(30)  NOT NULL DEFAULT 'Pending',
            remark       TEXT         NULL,
            due          VARCHAR(32)  NOT NULL DEFAULT 'TBD',
            completed_at TIMESTAMP    NULL,
            created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (team_id)     REFERENCES teams(id)    ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES accounts(id) ON DELETE CASCADE,
            INDEX idx_tt_assignee (assigned_to, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'team_tasks — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'team_tasks — ERROR: '.$e->getMessage()];
    }

    // ── Calendar holidays (Sundays are automatic; festivals / yearly leave are stored) ──
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS calendar_holidays (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            holiday_date  DATE         NOT NULL,
            title         VARCHAR(150) NOT NULL,
            holiday_type  ENUM('festival','leave','other') NOT NULL DEFAULT 'leave',
            color         VARCHAR(7)   NULL,
            created_by    VARCHAR(100) NOT NULL,
            created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at    TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_holiday_date_title (holiday_date, title),
            INDEX idx_holiday_date (holiday_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'calendar_holidays — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'calendar_holidays — ERROR: '.$e->getMessage()];
    }

    // ── Call notes (private per-user notepad; API scopes by account_id) ──
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS call_notes (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT          NOT NULL,
            title      VARCHAR(200) NOT NULL,
            body       TEXT         NOT NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_notes_account (account_id, updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'call_notes — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'call_notes — ERROR: '.$e->getMessage()];
    }

    // ── Resources (shared document library; admin-managed, everyone reads) ──
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS resources (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            title       VARCHAR(200) NOT NULL,
            filename    VARCHAR(255) NOT NULL,
            uploaded_by VARCHAR(100) NOT NULL,
            created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'resources — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'resources — ERROR: '.$e->getMessage()];
    }

    // ── Project categories (Add Inquiry dropdown; Online/Offline seeded) ──
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS project_categories (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(100) NOT NULL,
            is_default TINYINT(1)   NOT NULL DEFAULT 0,
            created_by VARCHAR(100) NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_category_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'project_categories — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'project_categories — ERROR: '.$e->getMessage()];
    }
    try {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM project_categories")->fetchColumn();
        if ($n === 0) {
            $pdo->exec("INSERT INTO project_categories (name, is_default, created_by) VALUES
                ('Online', 1, 'system'), ('Offline', 1, 'system')");
            $results[] = ['ok', 'project_categories — seeded Online, Offline ✓'];
        } else {
            foreach (['Online', 'Offline'] as $def) {
                $chk = $pdo->prepare("SELECT id FROM project_categories WHERE LOWER(TRIM(name))=LOWER(?)");
                $chk->execute([$def]);
                if (!$chk->fetch()) {
                    $pdo->prepare("INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)")
                        ->execute([$def, 1, 'system']);
                }
            }
            $results[] = ['skip', 'project_categories — already has rows, defaults ensured'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'project_categories seed — ERROR: '.$e->getMessage()];
    }

    // ── Messages: multi-file attachments (TEXT), groups, reply / edit / soft-delete ──
    // Keep in sync with MessageRepository::ensureSchema(). Safe on live; no data wipe.
    try {
        $col = $pdo->query("SHOW COLUMNS FROM messages LIKE 'attachment'")->fetch(PDO::FETCH_ASSOC);
        $type = strtolower((string)($col['Type'] ?? ''));
        if ($col && str_starts_with($type, 'varchar')) {
            $pdo->exec('ALTER TABLE messages MODIFY COLUMN attachment TEXT NULL');
            $results[] = ['ok', 'messages.attachment — widened to TEXT (multi-file JSON) ✓'];
        } else {
            $results[] = ['skip', 'messages.attachment — already TEXT or missing, skipped'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'messages.attachment TEXT — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS chat_groups (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(120) NOT NULL,
            created_by INT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'chat_groups — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'chat_groups — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS chat_group_members (
            group_id              INT NOT NULL,
            account_id            INT NOT NULL,
            joined_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_read_message_id  INT NOT NULL DEFAULT 0,
            PRIMARY KEY (group_id, account_id),
            INDEX idx_member_account (account_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'chat_group_members — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'chat_group_members — ERROR: '.$e->getMessage()];
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS group_messages (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            group_id   INT NOT NULL,
            sender_id  INT NOT NULL,
            body       TEXT NOT NULL,
            attachment TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_group_thread (group_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'group_messages — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'group_messages — ERROR: '.$e->getMessage()];
    }

    $groupMsgCols = [
        ['column' => 'reply_to_id', 'sql' => "ALTER TABLE group_messages ADD COLUMN reply_to_id INT NULL AFTER attachment"],
        ['column' => 'edited_at',   'sql' => "ALTER TABLE group_messages ADD COLUMN edited_at TIMESTAMP NULL DEFAULT NULL"],
        ['column' => 'deleted_at',  'sql' => "ALTER TABLE group_messages ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL"],
    ];
    foreach ($groupMsgCols as $m) {
        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='group_messages' AND COLUMN_NAME=?"
        );
        $check->execute([$m['column']]);
        if ((int)$check->fetchColumn() > 0) {
            $results[] = ['skip', 'group_messages.'.$m['column'].' — already exists, skipped'];
            continue;
        }
        try {
            $pdo->exec($m['sql']);
            $results[] = ['ok', 'group_messages.'.$m['column'].' — added ✓'];
        } catch (Exception $e) {
            $results[] = ['err', 'group_messages.'.$m['column'].' — ERROR: '.$e->getMessage()];
        }
    }

    // The combined updater locks only after all numbered migrations and checks pass.
    if (!$markCurrent || in_array('err', array_column($results, 0), true)) return $results;
    // Mark schema current so repository ensureSchema() skips DDL on every poll.
    try {
        $autoload = dirname(__DIR__) . '/app/Bootstrap/autoload.php';
        if (!class_exists(\App\Support\SchemaGuard::class) && is_file($autoload)) {
            require_once $autoload;
        }
        if (class_exists(\App\Support\SchemaGuard::class)) {
            \App\Support\SchemaGuard::lock();
            $results[] = ['ok', 'schema lock — version '.\App\Support\SchemaGuard::VERSION.' marked current ✓'];
        } else {
            $results[] = ['skip', 'schema lock — SchemaGuard not available, skipped'];
        }
    } catch (Throwable $e) {
        $results[] = ['err', 'schema lock — ERROR: '.$e->getMessage()];
    }

    return $results;
}
