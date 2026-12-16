-- Phase 8 read-only preflight. Run against the selected staging database.
-- Preserve legacy Internal rows as a separate cohort until classification.
SELECT i.id AS legacy_id, i.inquiry_type,
       (SELECT COUNT(*) FROM inquiry_steps s WHERE s.inquiry_id=i.id) AS steps,
       (SELECT COUNT(*) FROM stage_history h WHERE h.inquiry_id=i.id) AS history_rows,
       (SELECT COUNT(*) FROM follow_ups f WHERE f.inquiry_id=i.id) AS reminders,
       (SELECT COUNT(*) FROM inquiry_attachments a WHERE a.inquiry_id=i.id) AS inquiry_files,
       (SELECT COUNT(*) FROM step_attachments a JOIN inquiry_steps s ON s.id=a.step_id WHERE s.inquiry_id=i.id) AS step_files,
       (SELECT COUNT(*) FROM notifications n WHERE n.inquiry_id=i.id) AS notifications
FROM inquiries i
WHERE i.inquiry_type IN ('Internal Usage','Internal')
ORDER BY i.inquiry_type,BINARY i.id;
