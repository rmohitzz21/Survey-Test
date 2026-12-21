# Survey Pacific upload checklist

## Vendor verification and register filters

For an installation that already has the current Vendor Register, the sales_activities table, and the shared portal stylesheet, upload these five files together. Preserve the paths from the project root.

- `app/Repositories/CompanyRepository.php`
- `app/Services/CompanyService.php`
- `views/sales-team.php`
- `views/new-inquiry.php`
- `public/assets/css/portal.css`

No new migration is required for these two features. Verify a test vendor, refresh, and check that the badge persists. Test month, search and Reset in all three registers.

## Wider release

This list compares application files against the previous inquiry feature branch. It is not a comparison with a live server. Check which changes are already installed. A deployment from another version may require additional dependencies.

- Back up the site and database first. Keep the existing server .env, uploads, storage and private includes/maintain-password.php. The private hash is intentionally excluded from Git. When installing Maintain for the first time, transfer that file separately through secure hosting access.
- Upload dependencies before entry points. Include public/maintain/.htaccess. Keep the public/ directory mapping used by the existing installation.
- For the wider release, check pending migrations in Maintain before applying any. The vendor schema and timestamp migrations are separate from the five-file update above.
- Project backup requires PHP ZIP and private writable space outside the document root. Recovery stages files and SQL exports separately.
- Check portal sign-in, register filters, verification and Maintain access before reopening traffic.

## 74 application files changed since ef03cb9

- [ ] `app/Bootstrap/paths.php`
- [ ] `app/Middleware/JsonApiGate.php`
- [ ] `app/Repositories/CategoryRepository.php`
- [ ] `app/Repositories/CompanyRepository.php`
- [ ] `app/Repositories/InquiryRepository.php`
- [ ] `app/Repositories/LeaveRepository.php`
- [ ] `app/Repositories/MessageRepository.php`
- [ ] `app/Services/AuthService.php`
- [ ] `app/Services/CompanyService.php`
- [ ] `app/Services/LeaveService.php`
- [ ] `app/Support/SchemaGuard.php`
- [ ] `app/Support/VersionedMigrator.php`
- [ ] `database/migrations/20261218_001_vendor_register.php`
- [ ] `database/migrations/20261218_002_timestamp_defaults.php`
- [ ] `includes/access-locks.php`
- [ ] `includes/auth.php`
- [ ] `includes/db.php`
- [ ] `includes/functions.php`
- [ ] `includes/maintain.php`
- [ ] `includes/maintenance-library.php`
- [ ] `includes/portal/_part_topbar.php`
- [ ] `includes/portal/app-script.php`
- [ ] `includes/portal/boot.php`
- [ ] `includes/portal/head.php`
- [ ] `includes/portal/modals/inquiry-complete-add.php`
- [ ] `includes/portal/modals/shell-notifs.php`
- [ ] `includes/portal/nav.php`
- [ ] `includes/portal/pages.php`
- [ ] `includes/project-backup.php`
- [ ] `includes/readonly-controls.php`
- [ ] `includes/system-mode.php`
- [ ] `includes/verify-portal-schema.php`
- [ ] `public/admin/index.php`
- [ ] `public/admin/system-mode.php`
- [ ] `public/api/_bootstrap.php`
- [ ] `public/api/holidays.php`
- [ ] `public/api/login.php`
- [ ] `public/api/ping.php`
- [ ] `public/api/resources.php`
- [ ] `public/api/serve.php`
- [ ] `public/api/signup.php`
- [ ] `public/assets/css/portal.css`
- [ ] `public/assets/js/fetch-session-guard.js`
- [ ] `public/assets/js/readonly-controls.js`
- [ ] `public/clear-overdue.php`
- [ ] `public/delete-inquiry.php`
- [ ] `public/demo-data.php`
- [ ] `public/fix-today-due.php`
- [ ] `public/login.php`
- [ ] `public/maintain/.htaccess`
- [ ] `public/maintain/backup.php`
- [ ] `public/maintain/destroy.php`
- [ ] `public/maintain/index.php`
- [ ] `public/maintain/library.php`
- [ ] `public/maintain/manage-user.php`
- [ ] `public/maintain/migrate-project-category.php`
- [ ] `public/maintain/migrate-versioned.php`
- [ ] `public/maintain/migrate.php`
- [ ] `public/maintain/system-mode.php`
- [ ] `public/maintain/update-live-db.php`
- [ ] `public/manage-user.php`
- [ ] `public/migrate-project-category.php`
- [ ] `public/migrate-versioned.php`
- [ ] `public/migrate.php`
- [ ] `public/reminder.php`
- [ ] `public/update-due-date.php`
- [ ] `public/update-live-db.php`
- [ ] `public/vendors.php`
- [ ] `views/attendance.php`
- [ ] `views/home.php`
- [ ] `views/leave.php`
- [ ] `views/new-inquiry.php`
- [ ] `views/sales-team.php`
- [ ] `views/warnings.php`
