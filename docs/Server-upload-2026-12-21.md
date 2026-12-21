# Survey Pacific server uploads · 21 December 2026

Use paths relative to the project root. These lists compare local releases. They are not an inventory of missing server files.

## Incremental release after 751ee36

For Add Lead pagination, Add Inquiry company search and dashboard counts, deploy these six files together. Upload the repository and service first.

- [ ] `app/Repositories/CompanyRepository.php`
- [ ] `app/Services/CompanyService.php`
- [ ] `includes/portal/boot.php`
- [ ] `views/sales-team.php`
- [ ] `views/new-inquiry.php`
- [ ] `views/home.php`

The seventh application file, `public/maintain/update-live-db.php`, updates the maintenance screen separately. Skip it if that revision is already installed. The six feature files require no database migration on the verified 13-migration schema.

## Earlier release through 751ee36

## Which total applies?

- **32 files** if earlier application updates are already installed. These tracked application files were modified on 21 December by local file date. The five vendor verification and filter files are included.
- **74 files** for all application changes since `0bf4fe5`, the previous commit on this branch. Upload both groups below. Do not add the 32 again.
- If starting from the inquiry branch `ef03cb9` or unsure which December 17 build is installed, include `includes/portal/boot.php` as well for **75 files** covering both baselines. This assumes the earlier app structure and migrations through December 16 are installed.
- Keep the private `includes/maintain-password.php` if it already contains the current hash. If absent or outdated, transfer the local file separately. This adds one file to the applicable total. It is deliberately excluded from GitHub.

## Update procedure

1. Save a restorable backup of the site, uploads and database. Preserve the live .env, uploads and storage directories. Upload individual files to matching paths.
2. Check that all 13 PHP files in database/migrations and includes/schema-update.php are present. Group 2 includes the two December 18 migrations, schema verifier, read-only controls, versioned migrator, schema guard and hidden public/maintain/.htaccess.
3. Open Maintain and choose Full database update. The active page is `public/maintain/update-live-db.php`. The old `public/update-live-db.php` redirects there.
4. If the page says Database up to date, stop. When only the vendor and timestamp versions are pending, only those listed migrations run. For any other pending versions or schema mismatch, review the wider update before confirming. Pause other traffic before making database changes. Keep application writes enabled for the updater.
5. Confirm the schema check passes and no migrations remain. Test vendor verification after reload and search and Reset in all registers. No new column is required solely for vendor verification or filtering.

## Group 1 · 32 files modified on 21 December

- [ ] `app/Bootstrap/paths.php`
- [ ] `app/Repositories/CompanyRepository.php`
- [ ] `app/Services/AuthService.php`
- [ ] `app/Services/CompanyService.php`
- [ ] `includes/access-locks.php`
- [ ] `includes/db.php`
- [ ] `includes/maintain.php`
- [ ] `includes/maintenance-library.php`
- [ ] `includes/portal/app-script.php`
- [ ] `includes/portal/nav.php`
- [ ] `includes/project-backup.php`
- [ ] `public/api/holidays.php`
- [ ] `public/api/login.php`
- [ ] `public/api/resources.php`
- [ ] `public/api/serve.php`
- [ ] `public/assets/css/portal.css`
- [ ] `public/login.php`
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
- [ ] `views/attendance.php`
- [ ] `views/home.php`
- [ ] `views/leave.php`
- [ ] `views/new-inquiry.php`
- [ ] `views/sales-team.php`

## Group 2 · 42 additional files committed on 21 December

- [ ] `app/Middleware/JsonApiGate.php`
- [ ] `app/Repositories/CategoryRepository.php`
- [ ] `app/Repositories/InquiryRepository.php`
- [ ] `app/Repositories/LeaveRepository.php`
- [ ] `app/Repositories/MessageRepository.php`
- [ ] `app/Services/AttendanceService.php`
- [ ] `app/Services/LeaveService.php`
- [ ] `app/Support/SchemaGuard.php`
- [ ] `app/Support/VersionedMigrator.php`
- [ ] `database/migrations/20261218_001_vendor_register.php`
- [ ] `database/migrations/20261218_002_timestamp_defaults.php`
- [ ] `includes/auth.php`
- [ ] `includes/functions.php`
- [ ] `includes/portal/_part_topbar.php`
- [ ] `includes/portal/head.php`
- [ ] `includes/portal/modals/inquiry-complete-add.php`
- [ ] `includes/portal/modals/shell-notifs.php`
- [ ] `includes/portal/pages.php`
- [ ] `includes/readonly-controls.php`
- [ ] `includes/system-mode.php`
- [ ] `includes/verify-portal-schema.php`
- [ ] `public/admin/index.php`
- [ ] `public/admin/system-mode.php`
- [ ] `public/api/_bootstrap.php`
- [ ] `public/api/ping.php`
- [ ] `public/api/signup.php`
- [ ] `public/assets/js/fetch-session-guard.js`
- [ ] `public/assets/js/readonly-controls.js`
- [ ] `public/clear-overdue.php`
- [ ] `public/delete-inquiry.php`
- [ ] `public/demo-data.php`
- [ ] `public/fix-today-due.php`
- [ ] `public/maintain/.htaccess`
- [ ] `public/manage-user.php`
- [ ] `public/migrate-project-category.php`
- [ ] `public/migrate-versioned.php`
- [ ] `public/migrate.php`
- [ ] `public/reminder.php`
- [ ] `public/update-due-date.php`
- [ ] `public/update-live-db.php`
- [ ] `public/vendors.php`
- [ ] `views/warnings.php`
