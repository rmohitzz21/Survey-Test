-- Fix: completed inquiries stuck as Project Status = Active (look overdue).
-- Safe to run on live. Only updates rows that are still Active but already
-- look finished by stage, outcome, or closed_at. Does not touch Hold/Invoiced/Closed.

UPDATE inquiries
SET project_status = 'Closed'
WHERE project_status = 'Active'
  AND (
       outcome IN (
         'Payment Received','Inquiry Closed','Completed',
         'Project Lost','Lost','Cancelled','No Reply'
       )
    OR stage IN (
         'Payment Received','Project Closed','Proposal Lost',
         'Closure','Cancelled'
       )
    OR closed_at IS NOT NULL
  );
