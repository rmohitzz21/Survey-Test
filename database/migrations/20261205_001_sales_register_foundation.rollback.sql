-- Phase 2 recovery (staging only).
-- Reverses 20261205_001_sales_register_foundation on a disposable schema.
-- Do NOT run against production without an authorized cutover plan.

SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE inquiries DROP FOREIGN KEY fk_inquiries_source_sales;
ALTER TABLE inquiries DROP INDEX uq_inquiries_source_sales;
ALTER TABLE inquiries DROP COLUMN source_sales_inquiry_id;

DROP TABLE IF EXISTS sales_attachments;
DROP TABLE IF EXISTS sales_activities;
DROP TABLE IF EXISTS sales_inquiry_assignees;
DROP TABLE IF EXISTS sales_inquiries;
DROP TABLE IF EXISTS company_services;
DROP TABLE IF EXISTS company_emails;
DROP TABLE IF EXISTS companies;

DELETE FROM schema_migrations WHERE version = '20261205_001_sales_register_foundation';

SET FOREIGN_KEY_CHECKS = 1;
