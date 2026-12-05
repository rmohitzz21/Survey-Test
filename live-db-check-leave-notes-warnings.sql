-- Run in phpMyAdmin on the LIVE database to diagnose empty Leave / Diary / Warnings screens.
-- Data is not deleted by uploading PHP folders — check counts and orphaned account links.

SELECT 'call_notes' AS tbl, COUNT(*) AS rows_total FROM call_notes
UNION ALL SELECT 'leave_requests', COUNT(*) FROM leave_requests
UNION ALL SELECT 'warnings', COUNT(*) FROM warnings;

-- Rows that won't show if the account was deleted/recreated (INNER JOIN used to hide these)
SELECT 'leave orphans' AS kind, COUNT(*) AS n
FROM leave_requests r LEFT JOIN accounts a ON a.id=r.account_id WHERE a.id IS NULL
UNION ALL
SELECT 'warning orphans', COUNT(*)
FROM warnings w LEFT JOIN accounts a ON a.id=w.account_id WHERE a.id IS NULL
UNION ALL
SELECT 'note orphans', COUNT(*)
FROM call_notes n LEFT JOIN accounts a ON a.id=n.account_id WHERE a.id IS NULL;

-- Which accounts own diary notes (My Diary only shows the logged-in user's rows)
SELECT a.id, a.name, a.email, a.role, COUNT(n.id) AS notes
FROM accounts a
LEFT JOIN call_notes n ON n.account_id = a.id
GROUP BY a.id, a.name, a.email, a.role
HAVING notes > 0
ORDER BY notes DESC;

-- Leave / warnings by account
SELECT a.id, a.name, COUNT(l.id) AS leaves
FROM accounts a
LEFT JOIN leave_requests l ON l.account_id = a.id
GROUP BY a.id, a.name
HAVING leaves > 0
ORDER BY leaves DESC;

SELECT a.id, a.name, COUNT(w.id) AS warnings
FROM accounts a
LEFT JOIN warnings w ON w.account_id = a.id
GROUP BY a.id, a.name
HAVING warnings > 0
ORDER BY warnings DESC;
