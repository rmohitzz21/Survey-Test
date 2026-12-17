<!-- ═══ MAIN CONTENT AREA ═══════════════════════════════════════════════════ -->
<div class="flex-1 flex flex-col min-w-0 overflow-hidden">

  <!-- Topbar -->
  <div class="sp-topbar bg-white border-b border-[#E4E7EC] flex items-center justify-between gap-2 px-3 sm:px-6 shrink-0" style="height:56px">
    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
      <button type="button" @click="toggleMenu()" class="text-[#667085] hover:text-[#172B3A] transition-colors shrink-0 p-1" aria-label="Menu">
        <svg class="w-[18px] h-[18px]"><use href="#icon-menu"/></svg>
      </button>
      <h1 class="text-[18px] font-bold text-[#071D2B] truncate" x-text="viewTitle"></h1>
    </div>
    <div class="sp-topbar-actions flex items-center gap-1.5 sm:gap-2 shrink-0">
      <button x-cloak x-show="view==='reminders'" @click="rmAddOpen=true" title="Add Follow-up" class="sp-cta text-[11px] font-bold px-2.5 sm:px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-plus"/></svg><span class="sp-cta-label">Add Follow-up</span>
      </button>
      <button x-cloak x-show="view==='leave' && !isAdmin" @click="openLeaveForm()" title="Request Leave" class="sp-cta text-[11px] font-bold px-2.5 sm:px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-plus"/></svg><span class="sp-cta-label">Request Leave</span>
      </button>
      <button x-cloak x-show="view==='teams'" @click="openTeamForm()" title="New Team" class="sp-cta text-[11px] font-bold px-2.5 sm:px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-plus"/></svg><span class="sp-cta-label">New Team</span>
      </button>
      <button x-cloak x-show="view==='notes'" @click="focusNoteComposer()" title="New Note" class="sp-cta text-[11px] font-bold px-2.5 sm:px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-plus"/></svg><span class="sp-cta-label">New Note</span>
      </button>
      <button x-cloak x-show="boardActive && (view==='dashboard' || view==='inquiries')" @click="openAddInquiry()" :title="boardCreateLabel || 'Add Inquiry'" :aria-label="boardCreateLabel || 'Add Inquiry'" class="sp-cta text-[11px] font-bold px-2.5 sm:px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-plus"/></svg><span class="sp-cta-label" x-text="boardCreateLabel || 'Add Inquiry'">Add Inquiry</span>
      </button>
      <button x-cloak x-show="view==='sales_team'" type="button" @click="$dispatch('sp-open-add-record')" title="Add Lead"
              class="sp-cta text-[11px] font-bold px-2.5 sm:px-3 py-1.5 rounded-[8px] text-white transition-colors flex items-center gap-1.5"
              style="background:#17324d">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-plus"/></svg><span class="sp-cta-label">Add Lead</span>
      </button>
      <button x-cloak x-show="view==='new_inquiry'" type="button" @click="$dispatch('sp-open-add-inquiry')" title="Add Inquiry"
              class="sp-cta text-[11px] font-bold px-2.5 sm:px-3 py-1.5 rounded-[8px] text-white transition-colors flex items-center gap-1.5"
              style="background:#17324d">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-plus"/></svg><span class="sp-cta-label">Add Inquiry</span>
      </button>
      <button aria-label="Notifications" @click="toggleNotifications()" @sales-notifications.window="fetchNotifications()" class="relative text-[#667085] hover:text-[#172B3A] transition-colors p-1.5">
        <svg class="w-4 h-4"><use href="#icon-bell"/></svg>
        <span x-cloak x-show="unreadCount>0" class="absolute top-0 right-0 text-[8px] font-extrabold w-3.5 h-3.5 flex items-center justify-center rounded-full bg-[#1268F3] text-white" x-text="unreadCount"></span>
      </button>
      <button type="button" @click="toggleDarkMode()" class="text-[#667085] hover:text-[#172B3A] transition-colors p-1.5" :title="darkMode?'Switch to light mode':'Switch to dark mode'">
        <svg x-cloak x-show="!darkMode" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        <svg x-cloak x-show="darkMode" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
      </button>
      <div class="flex items-center gap-2 border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 text-[11px] text-[#344054] font-semibold">
        <div class="w-5 h-5 rounded-full bg-[#EEF4FF] flex items-center justify-center text-[9px] font-extrabold text-[#175CD3]">
          <?= strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice(explode(' ', $user['name']), 0, 2)))) ?>
        </div>
        <span class="hidden sm:inline"><?= htmlspecialchars($user['name']) ?></span>
      </div>
    </div>
  </div>

  <?php if (sp_is_read_only()): ?>
  <!-- System read-only banner -->
  <div style="background:#FFFAEB;border-bottom:1px solid #FEDF89;color:#B54708;font-size:12px;font-weight:700;padding:7px 16px;text-align:center">
    Read-only mode — viewing is on, but changes are disabled right now.
  </div>
  <?php endif; ?>

  <!-- Content -->
  <div class="sp-scroll sp-main-scroll flex-1 overflow-y-auto overflow-x-hidden"
       :class="view==='messages' ? 'sp-main-scroll--messages p-0' : 'p-3 sm:p-6'">
