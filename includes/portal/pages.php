<?php
/**
 * Portal page registry — URLs, views, access, boot data, and modal packs (Phase 2).
 * Root entry scripts set $spPage then include render.php.
 */
if (!function_exists('sp_portal_pages')) {
    /**
     * Modal packs (files under includes/portal/modals/):
     *   shell     — notifications (every page)
     *   inquiry   — create/update/steps/summary/req popup
     *   reminders — add follow-up modal
     *   notes     — note details
     *   leave     — decline leave
     *   approvals — profile drawer + delete confirm
     *
     * Boot flags:
     *   load_inquiries — full inquiry graph for the signed-in user
     *   load_followups_all — reminders/calendar follow-up lists
     *   load_client_names — Add Inquiry autocomplete
     */
    function sp_portal_pages(): array {
        $inqMods = ['shell', 'inquiry', 'reminders'];
        return [
            // Home welcome stats (index.php). Launch/Internal boards use ?board= on the same entry.
            'dashboard' => [
                'href'  => 'index.php',
                'view'  => 'home.php',
                'title' => 'Dashboard',
                'group' => 'work',
                'staff_only' => false,
                'modals' => $inqMods,
                'boot' => ['inquiries' => true, 'followups_all' => true, 'client_names' => true, 'journey_stats' => true],
            ],
            'inquiries' => [
                'href'  => 'inquiries.php',
                'view'  => 'inquiries.php',
                'title' => 'Inquiries',
                'group' => 'work',
                'staff_only' => false,
                'modals' => $inqMods,
                'boot' => ['inquiries' => true, 'followups_all' => true, 'client_names' => true],
            ],
            'tasks' => [
                'href'  => 'tasks.php',
                'view'  => 'tasks.php',
                'title' => 'My Tasks',
                'group' => 'work',
                'staff_only' => false,
                'modals' => $inqMods,
                'boot' => ['inquiries' => true, 'followups_all' => false, 'client_names' => false],
            ],
            'attendance' => [
                'href' => 'attendance.php',
                'view' => 'attendance.php',
                'title' => 'Attendance',
                'group' => 'work',
                'staff_only' => true,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'calendar' => [
                'href'  => 'calendar.php',
                'view'  => 'calendar.php',
                'title' => 'Calendar',
                'group' => 'work',
                'staff_only' => false,
                'modals' => ['shell', 'reminders'],
                'boot' => ['inquiries' => true, 'followups_all' => true, 'client_names' => false],
            ],
            'reminders' => [
                'href'  => 'reminders.php',
                'view'  => 'reminders.php',
                'title' => 'Reminders',
                'group' => 'work',
                'staff_only' => false,
                'modals' => ['shell', 'reminders'],
                'boot' => ['inquiries' => true, 'followups_all' => true, 'client_names' => false],
            ],
            'notes' => [
                'href'  => 'notes.php',
                'view'  => 'notes.php',
                'title' => 'My Diary',
                'group' => 'work',
                'staff_only' => false,
                'modals' => ['shell', 'notes'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'resources' => [
                'href'  => 'resources.php',
                'view'  => 'resources.php',
                'title' => 'Company Document',
                'group' => 'work',
                'staff_only' => false,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            // Sales Team company register (Phase 3 API live; UI still preview until Phase 5).
            'sales_team' => [
                'href'  => 'sales-team.php',
                'view'  => 'sales-team.php',
                'title' => 'Company Register',
                'group' => 'work',
                'staff_only' => true,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'vendors' => [
                'href'  => 'vendors.php',
                'view'  => 'sales-team.php',
                'title' => 'Vendor Register',
                'group' => 'work',
                'staff_only' => true,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'new_inquiry' => [
                'href'  => 'new-inquiry.php',
                'view'  => 'new-inquiry.php',
                'title' => 'Inquiry Register',
                'group' => 'work',
                'staff_only' => true,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'reports' => [
                'href'  => 'reports.php',
                'view'  => 'reports.php',
                'title' => 'Reports',
                'group' => 'insight',
                'staff_only' => false,
                'modals' => ['shell'],
                'boot' => ['inquiries' => true, 'followups_all' => false, 'client_names' => false],
            ],
            'teams' => [
                'href'  => 'teams.php',
                'view'  => 'teams.php',
                'title' => 'Teams',
                'group' => 'team',
                'staff_only' => true,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'leave' => [
                'href'  => 'leave.php',
                'view'  => 'leave.php',
                'title' => 'Leave',
                'group' => 'team',
                'staff_only' => true,
                'modals' => ['shell', 'leave'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'warnings' => [
                'href'  => 'warnings.php',
                'view'  => 'warnings.php',
                'title' => 'Warnings',
                'group' => 'team',
                'staff_only' => true,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'approvals' => [
                'href'  => 'users.php',
                'view'  => 'approvals.php',
                'title' => 'Users',
                'group' => 'team',
                'staff_only' => true,
                'admin_only' => true,
                'modals' => ['shell', 'approvals'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'messages' => [
                'href'  => 'messages.php',
                'view'  => 'messages.php',
                'title' => 'Messages',
                'group' => null,
                'staff_only' => false,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            'announcements' => [
                'href'  => 'announcements.php',
                'view'  => 'announcements.php',
                'title' => 'Announcements',
                'group' => null,
                'staff_only' => false,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
            // Personal file storage and administrative file access.
            'data' => [
                'href'  => 'data.php',
                'view'  => 'data.php',
                'title' => 'Data',
                'group' => null,
                'staff_only' => false,
                'modals' => ['shell'],
                'boot' => ['inquiries' => false, 'followups_all' => false, 'client_names' => false],
            ],
        ];
    }
}

if (!function_exists('sp_portal_page')) {
    function sp_portal_page(string $key): ?array {
        $pages = sp_portal_pages();
        return $pages[$key] ?? null;
    }
}

if (!function_exists('sp_portal_hrefs')) {
    /** @return array<string,string> pageKey => href */
    function sp_portal_hrefs(): array {
        $out = [];
        foreach (sp_portal_pages() as $key => $meta) {
            $out[$key] = $meta['href'];
        }
        return $out;
    }
}

if (!function_exists('sp_portal_modal_files')) {
    /**
     * Resolve modal pack names → relative files under includes/portal/modals/.
     * @param list<string> $packs
     * @return list<string>
     */
    function sp_portal_modal_files(array $packs): array {
        $map = [
            'shell' => ['shell-notifs.php'],
            'inquiry' => [
                'inquiry-workflow.php',
                'inquiry-stage-task.php',
                'inquiry-followup.php',
                'inquiry-complete-add.php',
                'inquiry-summary.php',
                'inquiry-req-popup.php',
            ],
            'reminders' => ['reminders.php'],
            'notes' => ['notes.php'],
            'leave' => ['leave.php'],
            'approvals' => ['approvals.php'],
        ];
        $files = [];
        $seen = [];
        foreach ($packs as $pack) {
            foreach ($map[$pack] ?? [] as $f) {
                if (isset($seen[$f])) continue;
                $seen[$f] = true;
                $files[] = $f;
            }
        }
        return $files;
    }
}
