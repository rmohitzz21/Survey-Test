<!-- ═══ SIDEBAR ═══════════════════════════════════════════════════════════════
     Grouped like Asana/Linear: Work → Insight → Team; Messages & Announcements top-level.
     Active = soft blue pill; badges for unread / pending. -->
<aside class="sp-sidebar h-full flex flex-col bg-white border-r border-[#E4E7EC] transition-all duration-200 shrink-0 fixed md:relative inset-y-0 left-0 z-40"
       :class="[
         _mob ? 'translate-x-0 shadow-xl md:shadow-none' : '-translate-x-full md:translate-x-0',
         (collapsed && !_mob) ? 'is-collapsed' : ''
       ]"
       :style="(collapsed && !_mob) ? 'width:64px' : 'width:216px'">

  <!-- Brand. height:56px inline, NOT h-[56px] — that class is absent from the stale
       app.css build, so the bar collapsed to the logo's height and its bottom border
       sat above the topbar's. The two must be the same 56px to line up. -->
  <div class="border-b border-[#E4E7EC] shrink-0 flex items-center"
       :class="collapsed ? 'justify-center px-2' : ''"
       :style="'height:56px'+(collapsed ? '' : ';padding-left:18px;padding-right:18px')">
    <a href="<?= htmlspecialchars($spPageHrefs['dashboard'] ?? 'index.php', ENT_QUOTES, 'UTF-8') ?>"
       aria-label="Dashboard"
       @click="navigateSidebar($event, 'dashboard')"
       class="inline-flex items-center min-w-0"
       :class="collapsed ? 'justify-center' : ''">
      <template x-if="collapsed">
        <svg width="28" height="28" viewBox="0 0 40 40" fill="none" aria-hidden="true"><circle cx="20" cy="20" r="17" stroke="#1D3461" stroke-width="3"/><circle cx="20" cy="20" r="7" fill="#1D3461"/></svg>
      </template>
      <template x-if="!collapsed">
        <svg width="168" height="32" viewBox="0 0 300 52" fill="none" aria-hidden="true"><circle cx="26" cy="26" r="22" stroke="#1D3461" stroke-width="3.2"/><circle cx="26" cy="26" r="9" fill="#1D3461"/><text x="58" y="31" font-family="'Inter',system-ui" font-size="28" font-weight="700" fill="#1D3461" letter-spacing="-0.3">Survey Pacific</text><text x="59" y="46" font-family="'Inter',system-ui" font-size="10.5" font-weight="400" fill="#1D3461" letter-spacing="1.4">Global Research Execution Partner</text></svg>
      </template>
    </a>
  </div>

  <?php
  // Shared nav-button markup. $badgeAlpine = Alpine expr for count, or null.
  // $badgeTone = 'danger' | 'warn'.
  $navBtn = function (string $id, string $label, string $icon, ?string $badgeAlpine = null, string $badgeTone = 'danger', ?string $board = null) use ($spPageHrefs) {
    $url = $spPageHrefs[$id] ?? '#';
    // Dashboard home is index.php with no board; Launch/Internal use ?board=.
    $active = $id === 'dashboard'
      ? "(view==='dashboard' && !boardActive)"
      : "view==='$id'";
    if ($board !== null) {
      $url .= '?board=' . rawurlencode($board);
      $active = "(view==='dashboard' || view==='inquiries') && boardActive && dashBoard==='$board'";
    }
    $href = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $toneCls = $badgeTone === 'warn'
      ? 'bg-[#FFFAEB] text-[#B54708]'
      : 'bg-[#FEF3F2] text-[#B42318]';
    $dotCls = $badgeTone === 'warn' ? 'bg-[#B54708]' : 'bg-[#B42318]';
    ?>
    <a href="<?= $href ?>"
            aria-label="<?= htmlspecialchars($label, ENT_QUOTES) ?>"
            :aria-current="<?= $active ?> ? 'page' : null"
            @click="navigateSidebar($event, '<?= $id ?>')"
            :title="collapsed ? '<?= htmlspecialchars($label, ENT_QUOTES) ?>' : undefined"
            class="sp-nav-link flex items-center gap-2.5 rounded-[8px] text-[12px] font-semibold transition-colors relative h-9"
            :class="[
              <?= $active ?> ? 'bg-[#EEF4FF] text-[#175CD3]' : 'text-[#344054] hover:bg-[#F9FAFB]',
              collapsed ? 'justify-center px-0 w-9 mx-auto' : 'px-2.5 w-full'
            ]">
      <span class="relative shrink-0 flex items-center justify-center">
        <svg class="w-4 h-4"><use href="#icon-<?= $icon ?>"/></svg>
        <?php if ($badgeAlpine): ?>
        <span x-show="<?= $badgeAlpine ?> > 0" class="absolute -top-1 -right-1.5 text-[8px] font-extrabold h-3.5 flex items-center justify-center rounded-full text-white <?= $dotCls ?>"
              style="min-width:14px;padding:0 2px" x-text="<?= $badgeAlpine ?>"></span>
        <?php endif; ?>
      </span>
      <span x-show="!collapsed" class="flex-1 text-left truncate"><?= htmlspecialchars($label) ?></span>
      <?php if ($badgeAlpine): ?>
      <span x-show="!collapsed && <?= $badgeAlpine ?> > 0"
            class="text-[9px] font-extrabold px-1.5 py-0.5 rounded-full tabular-nums <?= $toneCls ?>"
            x-text="<?= $badgeAlpine ?>"></span>
      <?php endif; ?>
    </a>
    <?php
  };
  // Expandable group: header toggles inner links with height + chevron animation.
  // When the sidebar is icon-collapsed, children stay visible (icon rail).
  $navGroup = function (string $key, string $label, string $icon, ?string $badgeAlpine = null, string $badgeTone = 'danger') {
    $toneCls = $badgeTone === 'warn'
      ? 'bg-[#FFFAEB] text-[#B54708]'
      : 'bg-[#FEF3F2] text-[#B42318]';
    $dotCls = $badgeTone === 'warn' ? 'bg-[#B54708]' : 'bg-[#B42318]';
    ?>
    <div class="sp-nav-group" style="margin-top:4px">
      <!-- Group header (hidden on icon-rail; children stay reachable there) -->
      <button type="button" x-show="!collapsed" @click="toggleNavGroup('<?= $key ?>')"
              class="sp-section-toggle flex items-center gap-2.5 text-[12px] font-bold transition-colors relative"
              :aria-expanded="navOpen.<?= $key ?>"
              :class="navGroupHasActive('<?= $key ?>') && !navOpen.<?= $key ?> ? 'bg-[#F5F8FF] text-[#175CD3]' : 'text-[#344054] hover:bg-[#F9FAFB]'">
        <span class="relative shrink-0 flex items-center justify-center">
          <svg class="w-4 h-4"><use href="#icon-<?= $icon ?>"/></svg>
          <?php if ($badgeAlpine): ?>
          <span x-show="!navOpen.<?= $key ?> && (<?= $badgeAlpine ?>) > 0"
                class="absolute -top-1 -right-1.5 text-[8px] font-extrabold h-3.5 flex items-center justify-center rounded-full text-white <?= $dotCls ?>"
                style="min-width:14px;padding:0 2px" x-text="<?= $badgeAlpine ?>"></span>
          <?php endif; ?>
        </span>
        <span class="flex-1 text-left truncate"><?= htmlspecialchars($label) ?></span>
        <?php if ($badgeAlpine): ?>
        <span x-show="!navOpen.<?= $key ?> && (<?= $badgeAlpine ?>) > 0"
              class="text-[9px] font-extrabold px-1.5 py-0.5 rounded-full tabular-nums <?= $toneCls ?>"
              x-text="<?= $badgeAlpine ?>"></span>
        <?php endif; ?>
        <svg class="sp-nav-chevron w-3.5 h-3.5 text-[#98A2B3] shrink-0"
             :class="navOpen.<?= $key ?> ? 'is-open' : ''"><use href="#icon-chevron-right"/></svg>
      </button>
      <!-- Collapsed rail divider between groups -->
      <div x-show="collapsed" class="w-5 border-t border-[#E4E7EC]" style="margin:8px auto"></div>
      <div class="sp-nav-panel" :class="(navOpen.<?= $key ?> || collapsed) ? 'is-open' : ''">
        <div class="sp-nav-panel-inner">
          <div class="sp-nav-children space-y-0.5">
    <?php
  };
  $navGroupEnd = function () {
    ?>
          </div>
        </div>
      </div>
    </div>
    <?php
  };
  $remindBadge = !empty($todayFollowUps) ? (string)count($todayFollowUps) : '0';
  $workBadgeExpr = $remindBadge === '0' ? null : $remindBadge;
  ?>

  <!-- Nav (scrolls when the list is long) -->
  <nav aria-label="Portal navigation" class="sp-sidebar-nav sp-scroll flex-1 overflow-y-auto py-2 px-2 space-y-0.5">

    <div class="sp-register-links">
    <?php $navBtn('dashboard', 'Dashboard', 'layout-dashboard'); ?>
    <?php $navBtn('sales_team', 'Add Lead', 'users'); ?>
    <?php $navBtn('new_inquiry', 'Add Inquiry', 'mail'); ?>
    <?php $navBtn('dashboard', 'Launch Project', 'briefcase', null, 'danger', 'client'); ?>
    <?php if (isset($spPageHrefs['vendors'])) $navBtn('vendors', 'Add Vendor', 'users'); ?>
    <?php $navBtn('dashboard', 'Internal Task', 'check-square', null, 'danger', 'internal'); ?>
    <?php $navBtn('messages', 'Chat', 'message-circle', 'unreadMessages'); ?>
    <?php if (($user['role'] ?? '') !== 'Client') $navBtn('attendance', 'Attendance', 'clock'); ?>
    <?php $navBtn('calendar', 'Calendar', 'calendar'); ?>
    <?php $navBtn('reminders', 'Reminders', 'clock', $remindBadge === '0' ? null : $remindBadge); ?>
    <?php $navBtn('notes', 'My Diary', 'sticky-note'); ?>
    <?php $navBtn('resources', 'Company Document', 'folder'); ?>
    <?php $navBtn('reports', 'Reports', 'file-text'); ?>
    <?php if (($user['role'] ?? '') !== 'Client'): ?>
    <?php $navBtn('leave', 'Leave', 'briefcase', is_admin() ? 'pendingLeaves' : null, 'warn'); ?>
    <?php $navBtn('warnings', 'Warnings', 'alert-circle', is_admin() ? null : 'myWarnings'); ?>
    <?php if (is_admin()): ?>
    <?php $navBtn('approvals', 'Users', 'shield-check', 'pendingCount', 'warn'); ?>
    <?php endif; ?>
    <?php endif; ?>
    <?php $navBtn('announcements', 'Announcements', 'megaphone', 'unreadAnnouncements'); ?>
    <?php $navBtn('data', 'Data', 'database'); ?>
    </div>

  </nav>

  <!-- User footer. padding:10px inline (p-2.5 is absent from the build) so the avatar
       lands on the same 18px rail as the nav icons: 10px here + 8px on the row. -->
  <div class="border-t border-[#E4E7EC] shrink-0" style="padding:10px">
    <div class="flex items-center gap-2.5 rounded-[8px] px-2 py-2"
         :class="collapsed ? 'justify-center' : ''">
      <div class="w-8 h-8 rounded-full bg-[#EEF4FF] flex items-center justify-center shrink-0"
           style="box-shadow:0 0 0 1px #E4E7EC">
        <span class="text-[11px] font-extrabold text-[#175CD3]"><?= strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice(explode(' ', $user['name']), 0, 2)))) ?></span>
      </div>
      <div x-show="!collapsed" class="flex-1 min-w-0">
        <div class="text-[12px] font-semibold text-[#172B3A] truncate"><?= htmlspecialchars($user['name']) ?></div>
        <div class="text-[10px] text-[#667085] truncate"><?= htmlspecialchars($user['role']) ?></div>
      </div>
    </div>
    <!-- px-2 (not px-2.5) so the icon shares the avatar's 18px rail directly above it. -->
    <a href="api/logout.php"
       class="mt-1 w-full flex items-center gap-2.5 text-[11px] font-semibold text-[#667085] hover:text-[#B42318] transition-colors rounded-[8px] px-2 py-2 hover:bg-[#FEF3F2]"
       :class="collapsed ? 'justify-center' : ''" :title="collapsed ? 'Sign out' : undefined">
      <svg class="w-4 h-4 shrink-0"><use href="#icon-log-out"/></svg>
      <span x-show="!collapsed">Sign out</span>
    </a>
  </div>
</aside>
