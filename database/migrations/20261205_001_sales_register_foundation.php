<?php
declare(strict_types=1);
/**
 * Phase 2 — Sales register foundation (additive).
 *
 * Working decisions (recorded 5 Dec 2026 for Phase 2 unblock):
 *   1. One launched project per sales inquiry (UNIQUE source_sales_inquiry_id).
 *   2. Six legacy Internal inquiry rows preserved unchanged until Phase 8.
 *   3. Staff-only register access (enforced in later API phases; schema only here).
 *
 * Idempotent. Safe to re-run. Does not drop or rewrite existing inquiry IDs.
 *
 * @return list<string> human-readable step labels applied or skipped
 */
return static function (PDO $pdo): array {
    $done = [];

    $exec = static function (string $sql, string $label) use ($pdo, &$done): void {
        $pdo->exec($sql);
        $done[] = $label;
    };

    $hasTable = static function (string $table) use ($pdo): bool {
        $st = $pdo->prepare(
            "SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
        );
        $st->execute([$table]);
        return (bool) $st->fetchColumn();
    };

    $hasColumn = static function (string $table, string $column) use ($pdo): bool {
        $st = $pdo->prepare(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1"
        );
        $st->execute([$table, $column]);
        return (bool) $st->fetchColumn();
    };

    $hasIndex = static function (string $table, string $index) use ($pdo): bool {
        $st = $pdo->prepare(
            "SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1"
        );
        $st->execute([$table, $index]);
        return (bool) $st->fetchColumn();
    };

    $hasFk = static function (string $table, string $constraint) use ($pdo): bool {
        $st = $pdo->prepare(
            "SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY' LIMIT 1"
        );
        $st->execute([$table, $constraint]);
        return (bool) $st->fetchColumn();
    };

    // ── companies ────────────────────────────────────────────────────────────
    if (!$hasTable('companies')) {
        $exec(
            "CREATE TABLE companies (
                id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
                contact_role          VARCHAR(40)  NOT NULL DEFAULT 'Client',
                also_vendor           TINYINT(1)   NOT NULL DEFAULT 0,
                company_name          VARCHAR(150) NOT NULL,
                country               VARCHAR(100) NOT NULL DEFAULT 'India',
                industry              VARCHAR(120) NULL,
                website               VARCHAR(255) NULL,
                contact_person        VARCHAR(150) NULL,
                phone                 VARCHAR(40)  NULL,
                notes                 TEXT         NULL,
                outreach_result       VARCHAR(80)  NOT NULL DEFAULT 'Not contacted',
                created_by_account_id INT          NOT NULL,
                handled_by_account_id INT          NULL,
                created_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_companies_role (contact_role),
                KEY idx_companies_country (country),
                KEY idx_companies_outreach (outreach_result),
                KEY idx_companies_handler (handled_by_account_id),
                KEY idx_companies_created_by (created_by_account_id),
                KEY idx_companies_updated (updated_at),
                CONSTRAINT fk_companies_created_by
                  FOREIGN KEY (created_by_account_id) REFERENCES accounts(id),
                CONSTRAINT fk_companies_handled_by
                  FOREIGN KEY (handled_by_account_id) REFERENCES accounts(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'companies created'
        );
    } else {
        $done[] = 'companies already present';
    }

    // ── company_emails (max 4 enforced in API; primary via sort_order=0) ──────
    if (!$hasTable('company_emails')) {
        $exec(
            "CREATE TABLE company_emails (
                id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL,
                email      VARCHAR(150) NOT NULL,
                sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_company_email (company_id, email),
                UNIQUE KEY uq_company_email_order (company_id, sort_order),
                KEY idx_company_emails_company (company_id),
                CONSTRAINT fk_company_emails_company
                  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'company_emails created'
        );
    } else {
        $done[] = 'company_emails already present';
    }

    // ── company_services ─────────────────────────────────────────────────────
    if (!$hasTable('company_services')) {
        $exec(
            "CREATE TABLE company_services (
                id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id   INT UNSIGNED NOT NULL,
                service_name VARCHAR(120) NOT NULL,
                created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_company_service (company_id, service_name),
                KEY idx_company_services_company (company_id),
                CONSTRAINT fk_company_services_company
                  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'company_services created'
        );
    } else {
        $done[] = 'company_services already present';
    }

    // ── sales_inquiries ──────────────────────────────────────────────────────
    if (!$hasTable('sales_inquiries')) {
        $exec(
            "CREATE TABLE sales_inquiries (
                id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id            INT UNSIGNED NOT NULL,
                created_by_account_id INT          NOT NULL,
                handled_by_account_id INT          NULL,
                subject               VARCHAR(255) NOT NULL,
                requirement           MEDIUMTEXT   NOT NULL,
                result                VARCHAR(80)  NOT NULL DEFAULT 'Open',
                received_on           DATE         NOT NULL,
                due_date              DATE         NULL,
                created_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sales_inq_company (company_id),
                KEY idx_sales_inq_result (result),
                KEY idx_sales_inq_handler (handled_by_account_id),
                KEY idx_sales_inq_received (received_on),
                KEY idx_sales_inq_created_by (created_by_account_id),
                CONSTRAINT fk_sales_inq_company
                  FOREIGN KEY (company_id) REFERENCES companies(id),
                CONSTRAINT fk_sales_inq_created_by
                  FOREIGN KEY (created_by_account_id) REFERENCES accounts(id),
                CONSTRAINT fk_sales_inq_handled_by
                  FOREIGN KEY (handled_by_account_id) REFERENCES accounts(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'sales_inquiries created'
        );
    } else {
        $done[] = 'sales_inquiries already present';
    }

    // ── sales_inquiry_assignees (original + later periods) ───────────────────
    // active_key is NULL when ended — multiple NULLs allowed in UNIQUE, so only
    // one active (inquiry, account) pair can exist at a time.
    if (!$hasTable('sales_inquiry_assignees')) {
        $exec(
            "CREATE TABLE sales_inquiry_assignees (
                id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                sales_inquiry_id  INT UNSIGNED NOT NULL,
                account_id        INT          NOT NULL,
                assigned_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ended_at          DATETIME     NULL,
                is_original       TINYINT(1)   NOT NULL DEFAULT 0,
                active_key        VARCHAR(64)  GENERATED ALWAYS AS (
                    IF(ended_at IS NULL, CONCAT(sales_inquiry_id, ':', account_id), NULL)
                ) STORED,
                PRIMARY KEY (id),
                UNIQUE KEY uq_sales_assign_active (active_key),
                KEY idx_sales_assign_inquiry (sales_inquiry_id),
                KEY idx_sales_assign_account (account_id),
                KEY idx_sales_assign_original (sales_inquiry_id, is_original),
                CONSTRAINT fk_sales_assign_inquiry
                  FOREIGN KEY (sales_inquiry_id) REFERENCES sales_inquiries(id) ON DELETE CASCADE,
                CONSTRAINT fk_sales_assign_account
                  FOREIGN KEY (account_id) REFERENCES accounts(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'sales_inquiry_assignees created'
        );
    } else {
        $done[] = 'sales_inquiry_assignees already present';
    }

    // ── sales_activities (exactly one parent: company XOR inquiry) ───────────
    if (!$hasTable('sales_activities')) {
        $exec(
            "CREATE TABLE sales_activities (
                id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                activity_type     VARCHAR(40)  NOT NULL,
                company_id        INT UNSIGNED NULL,
                sales_inquiry_id  INT UNSIGNED NULL,
                author_account_id INT          NOT NULL,
                body              TEXT         NOT NULL,
                workflow_label    VARCHAR(120) NULL,
                created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sales_act_company (company_id),
                KEY idx_sales_act_inquiry (sales_inquiry_id),
                KEY idx_sales_act_author (author_account_id),
                KEY idx_sales_act_type (activity_type),
                KEY idx_sales_act_created (created_at),
                CONSTRAINT fk_sales_act_company
                  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
                CONSTRAINT fk_sales_act_inquiry
                  FOREIGN KEY (sales_inquiry_id) REFERENCES sales_inquiries(id) ON DELETE CASCADE,
                CONSTRAINT fk_sales_act_author
                  FOREIGN KEY (author_account_id) REFERENCES accounts(id),
                CONSTRAINT chk_sales_act_one_parent CHECK (
                    (company_id IS NOT NULL AND sales_inquiry_id IS NULL)
                    OR (company_id IS NULL AND sales_inquiry_id IS NOT NULL)
                )
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'sales_activities created'
        );
    } else {
        $done[] = 'sales_activities already present';
    }

    // ── sales_attachments (exactly one owning parent) ────────────────────────
    if (!$hasTable('sales_attachments')) {
        $exec(
            "CREATE TABLE sales_attachments (
                id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id           INT UNSIGNED NULL,
                sales_inquiry_id     INT UNSIGNED NULL,
                sales_activity_id    INT UNSIGNED NULL,
                uploaded_by_account_id INT       NOT NULL,
                original_name        VARCHAR(255) NOT NULL,
                stored_name          VARCHAR(255) NOT NULL,
                mime_type            VARCHAR(120) NULL,
                size_bytes           INT UNSIGNED NOT NULL DEFAULT 0,
                storage_path         VARCHAR(500) NOT NULL,
                created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sales_att_company (company_id),
                KEY idx_sales_att_inquiry (sales_inquiry_id),
                KEY idx_sales_att_activity (sales_activity_id),
                KEY idx_sales_att_uploader (uploaded_by_account_id),
                CONSTRAINT fk_sales_att_company
                  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
                CONSTRAINT fk_sales_att_inquiry
                  FOREIGN KEY (sales_inquiry_id) REFERENCES sales_inquiries(id) ON DELETE CASCADE,
                CONSTRAINT fk_sales_att_activity
                  FOREIGN KEY (sales_activity_id) REFERENCES sales_activities(id) ON DELETE SET NULL,
                CONSTRAINT fk_sales_att_uploader
                  FOREIGN KEY (uploaded_by_account_id) REFERENCES accounts(id),
                CONSTRAINT chk_sales_att_one_owner CHECK (
                    (company_id IS NOT NULL AND sales_inquiry_id IS NULL)
                    OR (company_id IS NULL AND sales_inquiry_id IS NOT NULL)
                )
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'sales_attachments created'
        );
    } else {
        $done[] = 'sales_attachments already present';
    }

    // ── inquiries.source_sales_inquiry_id (one launch per sales inquiry) ─────
    if ($hasTable('inquiries') && !$hasColumn('inquiries', 'source_sales_inquiry_id')) {
        $exec(
            'ALTER TABLE inquiries
               ADD COLUMN source_sales_inquiry_id INT UNSIGNED NULL AFTER id',
            'inquiries.source_sales_inquiry_id added'
        );
    } else {
        $done[] = 'inquiries.source_sales_inquiry_id already present or inquiries missing';
    }

    if ($hasTable('inquiries') && $hasColumn('inquiries', 'source_sales_inquiry_id')
        && !$hasIndex('inquiries', 'uq_inquiries_source_sales')) {
        // UNIQUE allows many NULLs (direct-created projects) and one row per sales inquiry.
        $exec(
            'ALTER TABLE inquiries
               ADD UNIQUE KEY uq_inquiries_source_sales (source_sales_inquiry_id)',
            'uq_inquiries_source_sales added'
        );
    } else {
        $done[] = 'uq_inquiries_source_sales already present or skipped';
    }

    if ($hasTable('inquiries') && $hasColumn('inquiries', 'source_sales_inquiry_id')
        && $hasTable('sales_inquiries') && !$hasFk('inquiries', 'fk_inquiries_source_sales')) {
        $pdo->exec(
            'ALTER TABLE inquiries
               ADD CONSTRAINT fk_inquiries_source_sales
               FOREIGN KEY (source_sales_inquiry_id) REFERENCES sales_inquiries(id)
               ON DELETE SET NULL'
        );
        $done[] = 'fk_inquiries_source_sales added';
    } else {
        $done[] = 'fk_inquiries_source_sales already present or skipped';
    }

    return $done;
};
