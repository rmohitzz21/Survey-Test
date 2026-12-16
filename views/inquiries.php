    <!-- ── LAUNCH PROJECT / INTERNAL TASK BOARD (also inquiries.php) ─────── -->
    <div x-show="(view==='dashboard' && boardActive) || view==='inquiries'" x-cloak>

      <div class="board-summary" aria-label="Board statistics">
        <button type="button" @click="statFilter=statFilter==='active' ? '' : 'active'" :aria-pressed="statFilter==='active'"><b x-text="stats.active"></b><span x-text="dashBoard==='internal' ? 'Active Tasks' : 'Active Projects'"></span></button>
        <button type="button" @click="statFilter=statFilter==='done' ? '' : 'done'" :aria-pressed="statFilter==='done'"><b x-text="stats.done"></b>Closed</button>
        <button type="button" @click="statFilter=statFilter==='invoiced' ? '' : 'invoiced'" :aria-pressed="statFilter==='invoiced'"><b x-text="stats.invoiced"></b>Invoiced</button>
        <button type="button" @click="statFilter=statFilter==='overdue' ? '' : 'overdue'" :aria-pressed="statFilter==='overdue'"><b x-text="stats.overdue"></b>Overdue</button>
      </div>

      <!-- Restricted banner -->
      <?php if (!is_admin()): ?>
      <!-- <div class="flex items-center gap-2 text-[11px] text-[#026AA2] bg-[#EFF8FF] border border-[#BAE6FD] rounded-[8px] px-3 py-2 mb-3">
        <svg class="w-3 h-3 shrink-0"><use href="#icon-user"/></svg>
        Showing inquiries you created or are assigned to. Admins see all inquiries.
      </div> -->
      <?php endif; ?>

      <!-- Today's Follow-ups widget -->
      <div x-show="todayFollowUps.length > 0" x-cloak class="bg-white rounded-[10px] border border-[#E4E7EC] mb-4 overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="px-4 py-3 border-b border-[#E4E7EC] flex items-center justify-between">
            <div class="flex items-center gap-2">
              <svg class="w-4 h-4 text-[#B42318]"><use href="#icon-bell"/></svg>
              <span class="text-[13px] font-bold text-[#172B3A]">Today's Follow-ups</span>
              <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full bg-[#FEF3F2] text-[#B42318]" x-text="todayFollowUps.length"></span>
            </div>
            <button type="button" @click="spGoPage('reminders')" class="text-[11px] font-semibold text-[#1268F3] hover:underline">View All →</button>
          </div>
          <div class="divide-y divide-[#F2F4F7]">
            <template x-for="fu in todayFollowUps" :key="fu.id">
              <div class="flex items-start gap-3 px-4 py-3">
                <div class="shrink-0 min-w-[60px] text-right">
                  <div class="text-[11px] font-extrabold" :class="fu.follow_up_date < new Date().toLocaleDateString('en-CA') ? 'text-[#B42318]' : 'text-[#1268F3]'" x-text="fu.follow_up_time ? fuTimeLabel(fu.follow_up_time) : 'Today'"></div>
                  <div x-show="fu.follow_up_date < new Date().toLocaleDateString('en-CA')" class="text-[9px] font-extrabold text-[#B42318] bg-[#FEF3F2] px-1.5 py-0.5 rounded-full mt-0.5 inline-block">Overdue</div>
                </div>
                <div class="w-px self-stretch bg-[#E4E7EC] shrink-0"></div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[12px] font-extrabold text-[#1268F3]" :title="fu.inquiry_id" x-text="shortInqId(fu.inquiry_id)"></span>
                    <span class="text-[12px] font-bold text-[#172B3A] truncate" x-text="fu.client"></span>
                  </div>
                  <div class="text-[11px] text-[#344054] mt-0.5" x-text="fu.note"></div>
                  <div class="text-[10px] text-[#667085] mt-0.5" x-text="fu.created_by===currentUser ? 'Self-assigned' : 'Assigned by: '+fu.created_by"></div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                  <button @click="completeFuDashboard(fu)" class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#ECFDF3] text-[#16803C] hover:bg-[#16803C] hover:text-white transition-colors">
                    <svg class="w-3 h-3"><use href="#icon-check-circle"/></svg> Done
                  </button>
                  <button @click="openFuInquiry(fu)" class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors">
                    Open
                  </button>
                </div>
              </div>
            </template>
          </div>
      </div>

      <!-- Filter bar -->
      <div class="sp-filter-wrap">
      <div class="sp-filter-bar bg-white rounded-[10px] border border-[#E4E7EC] px-3.5 py-3" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="relative shrink-0" x-data="{open:false}">
          <button type="button" @click="open=!open" @click.outside="open=false"
                  class="sp-filter-ctl flex items-center gap-2 pl-3 pr-2.5 py-1.5 rounded-[8px] border bg-white text-[12px] font-semibold hover:bg-[#F9FAFB] transition-colors"
                  :class="!inqMonth ? 'border-[#E4E7EC] text-[#344054]' : 'border-[#1268F3] text-[#175CD3]'"
                  style="min-width:138px">
            <svg class="w-3.5 h-3.5 text-[#98A2B3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span class="flex-1 text-left" x-text="inqMonth ? monthLabel(inqMonth) : 'All months'"></span>
            <span class="text-[11px] text-[#98A2B3] tabular-nums" x-text="monthInquiries.length"></span>
            <span x-show="otherMonthsOpen>0" title="Open inquiries in other months open this list to reach them"
                  class="text-[9px] font-extrabold tabular-nums text-[#B54708] bg-[#FFFAEB] px-1.5 py-0.5 rounded-full shrink-0" x-text="otherMonthsOpen"></span>
            <svg class="w-3.5 h-3.5 text-[#98A2B3] transition-transform shrink-0" :class="open?'rotate-180':''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
          </button>

          <div x-show="open" x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
               class="absolute left-0 top-full mt-1.5 bg-white border border-[#E4E7EC] rounded-[10px] py-1 z-30 w-[230px] overflow-y-auto"
               style="box-shadow:0 8px 24px rgba(7,29,43,0.10);max-height:320px">
            <template x-for="m in monthTabs" :key="m.key">
              <button type="button" @click="inqMonth=m.key; _inqPage=0; open=false"
                      class="w-full flex items-center gap-2.5 px-3.5 py-2 text-[12px] font-semibold text-left transition-colors hover:bg-[#F9FAFB]"
                      :class="inqMonth===m.key ? 'text-[#172B3A] bg-[#F2F4F7]' : 'text-[#344054]'">
                <span class="flex-1" x-text="m.label"></span>
                <span x-show="m.key===todayStr.slice(0,7)" class="text-[9px] font-extrabold uppercase tracking-[0.04em] text-[#175CD3] bg-[#EEF4FF] px-1.5 py-0.5 rounded-full shrink-0">Now</span>
                <span x-show="m.open>0 && m.key!==todayStr.slice(0,7)" title="Still open in this month pick it to close them"
                      class="text-[9px] font-extrabold tabular-nums text-[#B54708] bg-[#FFFAEB] px-1.5 py-0.5 rounded-full shrink-0" x-text="m.open+' open'"></span>
                <span class="text-[11px] text-[#98A2B3] tabular-nums" x-text="m.count"></span>
                <svg x-show="inqMonth===m.key" class="w-3 h-3 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </button>
            </template>
            <div class="h-px bg-[#E4E7EC] my-1"></div>
            <button type="button" @click="inqMonth=''; _inqPage=0; open=false"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-[12px] font-semibold text-left transition-colors hover:bg-[#F9FAFB]"
                    :class="!inqMonth ? 'text-[#172B3A] bg-[#F2F4F7]' : 'text-[#344054]'">
              <span class="flex-1">All months</span>
              <span class="text-[11px] text-[#98A2B3] tabular-nums" x-text="boardScopedInquiries.length"></span>
              <svg x-show="!inqMonth" class="w-3 h-3 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </button>
          </div>
        </div>
        <!-- Search -->
        <div class="sp-filter-search flex items-center gap-2 border border-[#E4E7EC] rounded-[8px] px-2.5 flex-1 min-w-[180px]" style="height:36px">
          <svg class="w-3.5 h-3.5 text-[#667085] shrink-0"><use href="#icon-search"/></svg>
          <input x-model="search" placeholder="Search ID, client, email subject, person, date…" title="Searches every field on the inquiry and its tasks. Multiple words must all match." class="flex-1 text-[12px] text-[#172B3A] placeholder:text-[#667085] bg-transparent focus:outline-none min-w-0" />
          <button type="button" x-show="search" @click="search=''" class="sp-tap-inline text-[#667085] hover:text-[#172B3A] px-1 text-[12px] leading-none" aria-label="Clear search">✕</button>
        </div>
        <!-- Dropdown filters (custom Alpine menus so mobile never overflows off-screen or blows up to 16px) -->
        <div class="sp-filter-selects flex items-center gap-2 shrink-0">
          <?php if ($canFilterEmployees): ?>
          <div class="relative sp-filter-drop" x-data="{open:false}">
            <button type="button" @click="open=!open" @click.outside="open=false"
                    class="sp-filter-ctl flex items-center justify-between gap-2 text-[12px] font-semibold border rounded-[8px] pl-3 pr-2.5 bg-white hover:bg-[#F9FAFB] transition-colors w-full"
                    :class="employee ? 'border-[#1268F3] text-[#175CD3]' : 'border-[#E4E7EC] text-[#344054]'"
                    style="min-width:104px">
              <span class="truncate text-left" x-text="employee || 'All Users'"></span>
              <svg class="w-3.5 h-3.5 text-[#667085] shrink-0 transition-transform" :class="open?'rotate-180':''"><use href="#icon-chevron-down"/></svg>
            </button>
            <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                 class="sp-filter-menu absolute left-0 top-full mt-1.5 bg-white border border-[#E4E7EC] rounded-[10px] py-1 z-30 overflow-y-auto"
                 style="min-width:100%;width:210px;max-width:calc(100vw - 32px);max-height:280px;box-shadow:0 8px 24px rgba(7,29,43,0.14)">
              <button type="button" @click="employee=''; open=false"
                      class="sp-tap-inline w-full flex items-center justify-between gap-2 px-3 py-2 text-[12px] font-semibold text-left hover:bg-[#F9FAFB] transition-colors"
                      :class="!employee ? 'text-[#175CD3] bg-[#EEF4FF]' : 'text-[#344054]'">
                <span class="truncate">All Users</span>
                <svg x-show="!employee" class="w-3.5 h-3.5 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </button>
              <template x-for="name in employeeFilterNames" :key="name">
                <button type="button" @click="employee=name; open=false"
                        class="sp-tap-inline w-full flex items-center justify-between gap-2 px-3 py-2 text-[12px] font-semibold text-left hover:bg-[#F9FAFB] transition-colors"
                        :class="employee===name ? 'text-[#175CD3] bg-[#EEF4FF]' : 'text-[#344054]'">
                  <span class="truncate" x-text="name"></span>
                  <svg x-show="employee===name" class="w-3.5 h-3.5 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </button>
              </template>
            </div>
          </div>
          <?php endif; ?>
          <div x-show="dashBoard==='client'" class="relative sp-filter-drop" x-data="{open:false}">
            <button type="button" @click="open=!open" @click.outside="open=false"
                    class="sp-filter-ctl flex items-center justify-between gap-2 text-[12px] font-semibold border rounded-[8px] pl-3 pr-2.5 bg-white hover:bg-[#F9FAFB] transition-colors w-full"
                    :class="clientFilter ? 'border-[#1268F3] text-[#175CD3]' : 'border-[#E4E7EC] text-[#344054]'"
                    style="min-width:104px">
              <span class="truncate text-left" x-text="clientFilter || 'All Clients'"></span>
              <svg class="w-3.5 h-3.5 text-[#667085] shrink-0 transition-transform" :class="open?'rotate-180':''"><use href="#icon-chevron-down"/></svg>
            </button>
            <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                 class="sp-filter-menu absolute left-0 top-full mt-1.5 bg-white border border-[#E4E7EC] rounded-[10px] py-1 z-30 overflow-y-auto"
                 style="min-width:100%;width:220px;max-width:calc(100vw - 32px);max-height:280px;box-shadow:0 8px 24px rgba(7,29,43,0.14)">
              <button type="button" @click="clientFilter=''; open=false"
                      class="sp-tap-inline w-full flex items-center justify-between gap-2 px-3 py-2 text-[12px] font-semibold text-left hover:bg-[#F9FAFB] transition-colors"
                      :class="!clientFilter ? 'text-[#175CD3] bg-[#EEF4FF]' : 'text-[#344054]'">
                <span class="truncate">All Clients</span>
                <svg x-show="!clientFilter" class="w-3.5 h-3.5 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </button>
              <template x-for="name in clientFilterNames" :key="name">
                <button type="button" @click="clientFilter=name; open=false"
                        class="sp-tap-inline w-full flex items-center justify-between gap-2 px-3 py-2 text-[12px] font-semibold text-left hover:bg-[#F9FAFB] transition-colors"
                        :class="clientFilter===name ? 'text-[#175CD3] bg-[#EEF4FF]' : 'text-[#344054]'">
                  <span class="truncate" x-text="name"></span>
                  <svg x-show="clientFilter===name" class="w-3.5 h-3.5 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </button>
              </template>
            </div>
          </div>
          <div class="relative sp-filter-drop" x-data="{open:false}">
            <button type="button" @click="open=!open" @click.outside="open=false"
                    class="sp-filter-ctl flex items-center justify-between gap-2 text-[12px] font-semibold border rounded-[8px] pl-3 pr-2.5 bg-white hover:bg-[#F9FAFB] transition-colors w-full"
                    :class="categoryFilter ? 'border-[#1268F3] text-[#175CD3]' : 'border-[#E4E7EC] text-[#344054]'"
                    style="min-width:136px">
              <span class="truncate text-left" x-text="categoryFilter || 'Project Categories'"></span>
              <svg class="w-3.5 h-3.5 text-[#667085] shrink-0 transition-transform" :class="open?'rotate-180':''"><use href="#icon-chevron-down"/></svg>
            </button>
            <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                 class="sp-filter-menu sp-filter-menu-right absolute right-0 top-full mt-1.5 bg-white border border-[#E4E7EC] rounded-[10px] py-1 z-30 overflow-y-auto"
                 style="min-width:100%;width:210px;max-width:calc(100vw - 32px);max-height:280px;box-shadow:0 8px 24px rgba(7,29,43,0.14)">
              <button type="button" @click="categoryFilter=''; open=false"
                      class="sp-tap-inline w-full flex items-center justify-between gap-2 px-3 py-2 text-[12px] font-semibold text-left hover:bg-[#F9FAFB] transition-colors"
                      :class="!categoryFilter ? 'text-[#175CD3] bg-[#EEF4FF]' : 'text-[#344054]'">
                <span class="truncate">Project Categories</span>
                <svg x-show="!categoryFilter" class="w-3.5 h-3.5 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </button>
              <template x-for="c in topCategories" :key="c.id">
                <button type="button" @click="categoryFilter=c.name; open=false"
                        class="sp-tap-inline w-full flex items-center justify-between gap-2 px-3 py-2 text-[12px] font-semibold text-left hover:bg-[#F9FAFB] transition-colors"
                        :class="categoryFilter===c.name ? 'text-[#175CD3] bg-[#EEF4FF]' : 'text-[#344054]'">
                  <span class="truncate" x-text="c.name"></span>
                  <svg x-show="categoryFilter===c.name" class="w-3.5 h-3.5 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </button>
              </template>
            </div>
          </div>
        </div>
        <!-- Quick toggle pills (type owned by Client/Internal board tabs above) -->
        <div class="sp-filter-divider w-px h-5 bg-[#E4E7EC] shrink-0" aria-hidden="true"></div>
        <div class="sp-filter-types flex items-center gap-2 shrink-0">
          <button type="button" @click="dateFilter = dateFilter==='today' ? '' : 'today'" class="sp-filter-ctl text-[12px] font-semibold px-3 rounded-[8px] transition-colors whitespace-nowrap" :class="dateFilter==='today'?'bg-[#1268F3] text-white':'bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC]'">Today</button>
        </div>
      </div>
      </div>

      <!-- Active filter chips -->
      <div x-show="chips.length" class="flex flex-wrap items-center gap-2 mb-3">
        <template x-for="chip in chips" :key="chip.label">
          <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-[#175CD3] bg-[#EEF4FF] rounded-full px-2.5 py-1">
            <span x-text="chip.label"></span>
            <button type="button" @click="chip.clear()" class="sp-tap-inline hover:text-[#B42318] transition-colors leading-none">✕</button>
          </span>
        </template>
        <button type="button" @click="resetFilters()" class="sp-tap-inline text-[11px] font-bold text-[#667085] hover:text-[#B42318] px-1.5 py-1">Clear All</button>
      </div>

      <!-- Read-only banner when admin is viewing another user's inquiries -->
      <!-- <div x-show="viewingEmployee" class="flex items-center gap-2.5 mb-3 px-3 py-2.5 rounded-[10px] bg-[#FFFAEB] border border-[#FEF0C7] text-[#B54708]">
        <svg class="w-3.5 h-3.5 shrink-0"><use href="#icon-alert-circle"/></svg>
        <span class="text-[11px] font-semibold">Viewing <span class="font-bold" x-text="employee"></span>'s inquiries read only. Select "All Users" to take actions.</span>
      </div> -->

      <!-- Inquiry list -->
      <div x-show="filtered.length===0" class="flex flex-col items-center justify-center bg-white border border-dashed border-[#E4E7EC] rounded-[12px] text-center" style="padding:60px 40px">
        <svg class="w-10 h-10 text-[#D1D9E6] mb-3"><use href="#icon-file-text"/></svg>
        <div class="text-[15px] font-bold text-[#344054] mb-1">No inquiries found</div>
        <div class="text-[13px] text-[#667085] mb-4">Try adjusting your filters or search query.</div>
        <button type="button" @click="resetFilters()" class="sp-filter-ctl text-[12px] font-bold px-5 py-2 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors">Clear Filters</button>
      </div>

      <template x-if="filtered.length>0">
        <div>
          <!-- Inquiry list: table on desktop, cards on mobile -->
          <div class="inq-table-wrap dashboard-inquiry-table">
            <!-- Frozen header row -->
            <div class="inq-col-header bg-[#F2F4F7]" style="border-bottom:2px solid #C8D2DF">
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#98A2B3]" style="width:32px;align-items:center;justify-content:center;flex-direction:row">#</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:86px" x-text="dashBoard==='internal' ? 'Task ID' : 'Inquiry ID'">Inquiry ID</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:92px">Created</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:118px">Client</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:100px">Company</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="flex:1;min-width:80px">Email Subject</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:104px">Created By</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:104px">Currently With</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:110px">Due</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:100px">Project Status</div>
              <div class="inq-cell text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]" style="width:100px;border-right:none">Actions</div>
            </div>
          <template x-for="(inq, i) in pagedInqs" :key="inq.id">
            <div :data-inq="inq.id"
                 class="inq-card transition-colors"
                 :class="{ 'inq-open': inq._open }"
                 :style="inqRowStyle(inq, i)">

                <!-- Horizontal row -->
                <div class="inq-row flex cursor-pointer" @click="toggleInquiry(inq)">
                  <!-- # -->
                  <div class="inq-cell inq-cell-num" style="width:32px;align-items:center;justify-content:center;flex-direction:row">
                    <div class="h-6 w-6 rounded-full flex items-center justify-center text-[10px] font-extrabold bg-[#EEF4FF] text-[#175CD3]"
                         x-text="_inqPage*15+i+1"></div>
                  </div>
                  <!-- Inquiry ID (last 4 digits) -->
                  <div class="inq-cell inq-cell-id" style="width:86px">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Inquiry ID</div>
                    <div class="inq-ellipsis text-[11px] font-bold text-[#071D2B]" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis" :title="inq.id" x-text="inq.internal_task_code || shortInqId(inq.id)"></div>
                  </div>
                  <!-- Created: date only -->
                  <div class="inq-cell inq-cell-more" style="width:92px">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Created</div>
                    <div class="text-[11px] font-semibold text-[#344054] leading-tight" x-text="inqCreatedDate(inq)"></div>
                  </div>
                  <!-- Client name only (no New / Existing badge) -->
                  <div class="inq-cell" style="width:118px">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Client</div>
                    <div class="text-[11px] font-bold text-[#172B3A]" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis" x-text="inq.client"></div>
                  </div>
                  <!-- Company (name only — no Online/Offline category tag) -->
                  <div class="inq-cell inq-cell-more" style="width:100px">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Company</div>
                    <div class="text-[11px] text-[#344054]" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:flex;align-items:center;gap:3px">
                      <svg class="w-2.5 h-2.5 shrink-0 text-[#98A2B3]"><use href="#icon-building2"/></svg>
                      <span x-text="inq.company"></span>
                    </div>
                  </div>
                  <!-- Email Subject (popup on hover) -->
                  <div class="inq-cell inq-cell-req inq-cell-more" style="flex:1;min-width:80px"
                       @mouseenter="showReqPopup($event, inq.email_subject || '', 'Email Subject')"
                       @mouseleave="hideReqPopup()">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Email Subject</div>
                    <div class="inq-ellipsis text-[11px] text-[#667085]" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="inq.email_subject || '—'"></div>
                  </div>
                  <!-- Created By -->
                  <div class="inq-cell inq-cell-more" style="width:104px">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Created By</div>
                    <div class="inq-name text-[11px] font-bold text-[#172B3A]" x-text="inq.created_by"></div>
                  </div>
                  <!-- Currently With -->
                  <div class="inq-cell inq-cell-more" style="width:104px">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Currently With</div>
                    <div class="inq-name text-[11px] font-bold text-[#172B3A]" x-text="inq.current_owner"></div>
                  </div>
                  <!-- Internal tasks also show the saved due time. -->
                  <div class="inq-cell" style="width:110px">
                    <div class="inq-card-label text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-0.5">Due</div>
                    <div class="text-[11px] font-semibold leading-tight" :class="isOverdue(inq)?'text-[#B42318]':'text-[#344054]'" x-text="dueDateOnly(inq)"></div>
                    <div x-show="inq.inquiry_type==='Internal Usage' && dueTimeOnly(inq)" class="text-[10px] font-semibold leading-tight" :class="isOverdue(inq)?'text-[#B42318]':'text-[#667085]'" x-text="dueTimeOnly(inq)"></div>
                  </div>
                  <div class="inq-cell inq-cell-status" style="width:100px">
                    <div class="inq-card-label text-[10px] font-bold uppercase text-[#667085]">Project Status</div>
                    <span class="text-[11px] font-semibold text-[#344054]" x-text="inq.project_status || 'Active'"></span>
                  </div>
                  <!-- Actions: wide enough for Summary CTA -->
                  <div class="inq-cell inq-cell-actions" style="width:100px;border-right:none;flex-direction:row;align-items:center;justify-content:center;padding-left:8px;padding-right:12px" @click.stop>
                    <span x-show="isClient" class="text-[9px] font-bold px-1.5 py-1 rounded-[6px] bg-[#F2F4F7] text-[#667085]" x-text="stageLabel(inq.stage)"></span>
                    <button type="button" x-show="!isClient" @click="openSummary(inq)" class="sp-tap-inline text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors whitespace-nowrap">Summary</button>
                  </div>
                </div>

                <!-- Expanded Journey hidden for Clients -->
                <div x-show="inq._open && !isClient" x-cloak class="inq-expand-panel px-4 pt-3 pb-4"
                     :style="{ background: darkMode ? '#16223A' : '#EFF6FF' }">

                  <!-- ── Inquiry Info panel: attachments, admin remark, follow-ups  grouped so it reads as one zone ── -->
                  <div class="bg-white border border-[#E4E7EC] rounded-[10px] p-3 mb-4">

                  <!-- Action bar: attachments left, buttons right -->
                  <div class="inq-action-bar flex items-start justify-between gap-3 mb-3">
                    <!-- Inquiry Attachments -->
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center gap-2 mb-1">
                        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]">Inquiry Attachments</div>
                        <span x-show="inq.attachments&&inq.attachments.length>0"
                              class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-[#EEF4FF] text-[#175CD3]"
                              x-text="inq.attachments.length"></span>
                      </div>
                      <div x-show="!inq.attachments||inq.attachments.length===0"
                           class="text-[11px] text-[#B8CCED]">No attachments yet.</div>
                      <div class="flex flex-wrap gap-2">
                        <template x-for="att in (inq.attachments||[])" :key="att.id">
                          <div class="inline-flex items-center gap-1.5 text-[10px] bg-[#F8FAFC] border border-[#E4E7EC] rounded-[6px] px-2 py-1.5 max-w-[220px]">
                            <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-paperclip"/></svg>
                            <a :href="'api/serve.php?inquiry_id='+inq.id+'&file='+encodeURIComponent(att.filename)"
                               target="_blank"
                               class="text-[#175CD3] font-semibold hover:underline truncate flex-1"
                               x-text="att.filename.length>22?att.filename.slice(0,22)+'…':att.filename"></a>
                            <span class="text-[9px] text-[#B8CCED] whitespace-nowrap shrink-0" x-text="att.uploaded_by.split(' ')[0]"></span>
                            <button x-show="isAdmin || att.uploaded_by===currentUser"
                                    @click="deleteInquiryAttachment(inq,att)"
                                    title="Remove attachment"
                                    class="w-4 h-4 flex items-center justify-center rounded text-[#98A2B3] hover:text-[#B42318] hover:bg-[#FEF3F2] transition-colors shrink-0 text-[10px] font-bold">✕</button>
                          </div>
                        </template>
                      </div>
                    </div>
                    <!-- Buttons -->
                    <div class="inq-action-btns flex items-center gap-2 shrink-0 flex-wrap justify-end">
                      <button x-show="isAdmin"
                        @click="adminRemarkFor=inq" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#FFFAEB] text-[#B54708] hover:bg-[#B42318] hover:text-white transition-colors flex items-center gap-1">
                        <svg class="w-3.5 h-3.5"><use href="#icon-shield-check"/></svg> Admin Remark
                        <span x-show="inq.admin_remark" class="w-1.5 h-1.5 rounded-full bg-[#B54708]"></span>
                      </button>
                      <button x-show="!viewingEmployee && (isAdmin || inq.created_by===currentUser || inq.steps.some(s=>s.assigned_to===currentUser||s.assigned_by===currentUser))"
                        @click="teamRemarkFor=inq" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors flex items-center gap-1">
                        <svg class="w-3.5 h-3.5"><use href="#icon-message-circle"/></svg> Remark
                        <span x-show="inq.team_remark" class="w-1.5 h-1.5 rounded-full bg-[#1268F3]"></span>
                      </button>
                      <button x-show="!viewingEmployee && !isClient"
                        @click.stop="openFuForm(inq)" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors flex items-center gap-1">
                        <svg class="w-3.5 h-3.5"><use href="#icon-bell"/></svg> Follow Up
                        <span x-show="(followUps[inq.id]||[]).some(f=>!f.completed)" class="w-1.5 h-1.5 rounded-full bg-[#1268F3]"></span>
                      </button>
                      <!-- Project status via Complete Inquiry dropdown (Active / Hold / Closed / Invoiced) -->
                      <div x-show="!viewingEmployee && (isAdmin || inq.created_by===currentUser)" class="relative" @click.stop>
                        <button type="button"
                          @click="toggleProjectStatusMenu(inq)"
                          class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#ECFDF3] text-[#16803C] hover:bg-[#16803C] hover:text-white transition-colors flex items-center gap-1">
                          <svg class="w-3.5 h-3.5"><use href="#icon-check-circle"/></svg>
                          <span x-text="(inq.project_status || 'Active')"></span>
                          <svg class="w-3 h-3 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
                        </button>
                        <div x-show="projectStatusMenuId===inq.id" x-cloak
                             @click.outside="projectStatusMenuId=null"
                             class="absolute right-0 mt-1 z-30 min-w-[148px] rounded-[10px] border border-[#E4E7EC] bg-white py-1"
                             style="box-shadow:0 8px 24px rgba(7,29,43,0.12)">
                          <div class="px-3 py-1.5 text-[9px] font-extrabold uppercase tracking-[0.06em] text-[#98A2B3]">Project Status</div>
                          <template x-for="opt in projectStatusOptions(inq)" :key="'menu-'+inq.id+'-'+opt">
                            <button type="button"
                              @click="pickCompleteInquiryStatus(inq, opt)"
                              class="w-full text-left px-3 py-2 text-[12px] font-semibold hover:bg-[#F9FAFB] flex items-center justify-between gap-2"
                              :class="(inq.project_status||'Active')===opt ? 'text-[#175CD3]' : 'text-[#344054]'">
                              <span x-text="opt"></span>
                              <span x-show="(inq.project_status||'Active')===opt" class="text-[10px] font-bold">✓</span>
                            </button>
                          </template>
                          <p x-show="openSteps(inq).length>0" class="px-3 py-1.5 text-[10px] text-[#B54708] border-t border-[#E4E7EC]">Closed needs all tasks Done</p>
                        </div>
                      </div>
                      <button x-show="!viewingEmployee && (isAdmin || inq.created_by===currentUser || inq.steps.some(s=>s.assigned_to===currentUser))"
                        @click="openAddTask(inq)" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1">
                        <svg class="w-3.5 h-3.5"><use href="#icon-plus"/></svg> Add Team / New Task
                      </button>
                      <button x-show="!viewingEmployee && (isAdmin || inq.created_by===currentUser)"
                        @click="openStageUpdate(inq)" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#175CD3] hover:text-white transition-colors">
                        Update Stage
                      </button>
                    </div>
                  </div>

                  <!-- Non-admin: read-only remark, shown only if one exists -->
                  <div x-show="!isAdmin && inq.admin_remark" class="mb-3">
                    <div class="bg-[#FFFAEB] border border-[#FDE68A] rounded-[10px] px-3.5 py-3">
                      <div class="flex items-center gap-2 mb-1.5">
                        <svg class="w-3.5 h-3.5 text-[#B45309] shrink-0"><use href="#icon-shield-check"/></svg>
                        <span class="text-[10px] font-extrabold uppercase tracking-[0.08em] text-[#B45309]">Admin Remark</span>
                      </div>
                      <p class="text-[12px] text-[#172B3A] leading-relaxed whitespace-pre-line" x-text="inq.admin_remark"></p>
                    </div>
                  </div>

                  <!-- Team remark, attributed to whoever wrote it, shown only if one exists -->
                  <div x-show="inq.team_remark" class="mb-3">
                    <div class="bg-[#EEF4FF] border border-[#DBEAFE] rounded-[10px] px-3.5 py-3">
                      <div class="flex items-center justify-between gap-2 mb-1.5">
                        <div class="flex items-center gap-2 min-w-0">
                          <svg class="w-3.5 h-3.5 text-[#175CD3] shrink-0"><use href="#icon-message-circle"/></svg>
                          <span class="text-[10px] font-extrabold uppercase tracking-[0.08em] text-[#175CD3] truncate" x-text="'Remark by ' + inq.team_remark_by"></span>
                        </div>
                        <div x-show="!viewingEmployee && (isAdmin || inq.created_by===currentUser || inq.steps.some(s=>s.assigned_to===currentUser||s.assigned_by===currentUser))"
                             class="flex items-center gap-1 shrink-0">
                          <button @click="teamRemarkFor=inq" title="Edit remark" class="w-5 h-5 flex items-center justify-center rounded text-[#175CD3] hover:bg-[#DBEAFE] transition-colors">
                            <svg class="w-3 h-3"><use href="#icon-edit-2"/></svg>
                          </button>
                          <button @click="deleteTeamRemark(inq)" title="Delete remark" class="w-5 h-5 flex items-center justify-center rounded text-[#B42318] hover:bg-[#FEF3F2] transition-colors">
                            <svg class="w-3 h-3"><use href="#icon-trash-2"/></svg>
                          </button>
                        </div>
                      </div>
                      <p class="text-[12px] text-[#172B3A] leading-relaxed whitespace-pre-line" x-text="inq.team_remark"></p>
                    </div>
                  </div>

                  </div><!-- /Inquiry Info panel -->

                  <!-- ── Workflow Steps panel  separate zone from the info panel above ── -->
                  <div class="bg-white border border-[#E4E7EC] rounded-[10px] p-3">

                  <!-- Label + all-done badge -->
                  <div class="flex items-center gap-2.5 mb-2">
                    <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#1268F3]">Workflow Steps</div>
                    <div x-show="inq.steps.length>0 && inq.steps.every(s=>s.status==='Done')"
                         class="inline-flex items-center gap-1 text-[9px] font-extrabold text-[#16803C] bg-[#ECFDF3] px-2 py-0.5 rounded-full">
                      <svg class="w-2.5 h-2.5"><use href="#icon-check-circle"/></svg>All steps completed
                    </div>
                  </div>

                  <!-- Requirement (shown here instead of the inquiry list column; 1-line preview + View more / collapse) -->
                  <div x-show="stripHtml(inq.requirement||'').trim()"
                       x-data="workflowPreview(1)"
                       class="mb-3 rounded-[8px] border border-[#E4E7EC] bg-[#F8FAFC] px-3 py-2.5">
                    <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#667085] mb-1" x-text="inq.inquiry_type==='Internal Usage' ? 'Requirement' : 'Client Requirement'"></div>
                    <div class="text-[12px] text-[#172B3A] leading-relaxed rich-editor"
                         :style="open ? '' : 'max-height:1lh;overflow:clip;'">
                      <div x-ref="previewBody" style="display:flow-root" x-html="linkify(inq.requirement||'')"></div>
                    </div>
                    <button type="button" x-cloak x-show="hasMore" :aria-expanded="open"
                            @click="open = !open"
                            class="sp-tap-inline mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-[#1268F3] hover:underline">
                      <span x-text="open ? 'Show less' : 'View more'"></span>
                      <svg class="w-3 h-3 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                  </div>

                  <!-- No steps -->
                  <div x-show="inq.steps.length===0" class="flex flex-col items-center py-6 text-center">
                    <svg class="w-7 h-7 text-[#D1D9E6] mb-2"><use href="#icon-file-text"/></svg>
                    <div class="text-[12px] font-semibold text-[#344054]">No steps yet</div>
                    <div class="text-[11px] text-[#667085]">Click " Add Team / New Task" to assign the first step.</div>
                  </div>

                  <!-- Step table -->
                  <div x-show="inq.steps.length>0" class="sp-hscroll overflow-x-auto">

                    <!-- Column headers -->
                    <div class="grid gap-2 px-1 mb-1.5" style="grid-template-columns:46px 150px 1fr 1fr 120px 155px 165px;min-width:800px">
                      <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#B8CCED]">Step</div>
                      <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#B8CCED]">Assigned (By → To)</div>
                      <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#B8CCED]">Task Instruction / Email Chain</div>
                      <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#B8CCED]">Work Update / Remark</div>
                      <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#B8CCED]">Task Status</div>
                      <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#B8CCED]">Due Date & Time</div>
                      <div class="text-[9px] font-bold uppercase tracking-[0.05em] text-[#B8CCED]">Attachments</div>
                    </div>

                    <template x-for="(step, si) in inq.steps" :key="step.id">
                      <div class="grid gap-2 px-1 py-2.5 rounded-[8px] mb-2 border items-start relative"
                           :data-step="step.id"
                           :class="[
                             step.overdue?'border-[#FECDCA] bg-[#FFF8F8]':(['Done','Completed'].includes(step.status)?'border-[#D1FAE5] bg-[#F0FDF4]':'border-[#E4E7EC] bg-white'),
                             String(highlightedStep)===String(step.id) ? 'sp-step-flash' : ''
                           ]"
                           style="grid-template-columns:46px 150px 1fr 1fr 120px 155px 165px;min-width:800px">

                        <!-- Connector to next step -->
                        <div x-show="si < inq.steps.length - 1"
                             class="absolute"
                             style="left:27px;top:36px;bottom:-9px;width:0;border-left:2px dotted #16803C;transform:translateX(-50%)"></div>

                        <!-- Step number -->
                        <div class="flex flex-col items-center gap-1 pt-0.5">
                          <div class="w-[34px] h-[34px] rounded-full flex items-center justify-center text-white text-xs font-extrabold shrink-0"
                               :class="['Done','Completed'].includes(step.status)?'bg-[#16803C]':(['In Progress','New'].includes(step.status))?'bg-[#1268F3]':'bg-[#071D2B]'"
                               x-text="si+1"></div>
                          <span x-show="step.overdue" class="text-[8px] font-extrabold text-[#B42318] text-center leading-tight">Over<br>due</span>
                        </div>

                        <!-- Assigned By → To (merged into one column) -->
                        <div class="flex flex-col gap-1.5 justify-center">
                          <div class="flex items-center gap-1 min-w-0">
                            <span class="text-[8px] font-bold uppercase tracking-[0.04em] shrink-0"
                                  :class="step.assigned_by===currentUser ? 'text-[#1268F3]' : 'text-[#B8CCED]'"
                                  x-text="step.assigned_by===currentUser ? 'You' : 'By'"></span>
                            <span class="text-[11px] font-semibold truncate"
                                  :class="step.assigned_by===currentUser ? 'text-[#175CD3]' : 'text-[#344054]'"
                                  x-text="step.assigned_by"></span>
                          </div>
                          <div class="flex items-center gap-1 min-w-0">
                            <svg class="w-2.5 h-2.5 text-[#B8CCED] shrink-0"><use href="#icon-arrow-right"/></svg>
                            <span class="text-[8px] font-bold uppercase tracking-[0.04em] shrink-0"
                                  :class="step.assigned_to===currentUser ? 'text-[#16803C]' : 'text-[#B8CCED]'"
                                  x-text="step.assigned_to===currentUser ? 'You' : 'To'"></span>
                            <span class="text-[11px] font-semibold truncate"
                                  :class="step.assigned_to===currentUser ? 'text-[#16803C]' : 'text-[#344054]'"
                                  x-text="step.assigned_to"></span>
                          </div>
                        </div>

                        <!-- Task Instruction locked after creation, always read-only (2-line preview + View more) -->
                        <div class="flex flex-col gap-1"
                             x-data="workflowPreview(2)">
                          <span class="text-[8px] text-[#B8CCED]" x-text="'by ' + step.assigned_by"></span>
                          <div class="border border-[#E4E7EC] rounded-[6px] px-2 py-1.5 bg-[#F8FAFC] w-full">
                            <div class="text-[11px] leading-[1.5] text-[#172B3A] rich-editor"
                                 :style="open ? '' : 'max-height:2lh;overflow:clip;'">
                              <div x-ref="previewBody" style="display:flow-root" x-html="linkify(step._instruction)"></div>
                            </div>
                            <button type="button" x-cloak x-show="hasMore" :aria-expanded="open"
                                    @click="open = !open"
                                    class="sp-tap-inline mt-1 inline-flex items-center gap-1 text-[10px] font-bold text-[#1268F3] hover:underline">
                              <span x-text="open ? 'Show less' : 'View more'"></span>
                              <svg class="w-2.5 h-2.5 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                          </div>
                        </div>

                        <!-- Work Update / Remark auto-saves on input, required before status change (2-line preview + Show more) -->
                        <div class="flex flex-col gap-1"
                             x-data="{ open: false, hasMore: false }"
                             x-init="const check = () => $nextTick(() => { const el = $refs.remRo || $refs.remTa; if (el) hasMore = el.scrollHeight > el.clientHeight + 2; }); $watch('inq._open', v => { if (v) { open = false; check(); } }); $watch('step._remark', () => { if (!open) check(); }); check()">
                          <div class="flex items-center gap-1 min-h-[14px]">
                            <span x-show="!viewingEmployee && step.assigned_to===currentUser && !['Done','Completed'].includes(step.status)"
                                  class="text-[8px] font-extrabold px-1.5 py-0.5 rounded-[4px] bg-[#ECFDF3] text-[#16803C]">✎ Your update <span class="text-[#B42318]">*</span></span>
                            <span x-show="(viewingEmployee || step.assigned_to!==currentUser || ['Done','Completed'].includes(step.status)) && (step._remark||'').trim()"
                                  class="text-[8px] font-bold text-[#344054]" x-text="'Remark by ' + step.assigned_to"></span>
                            <span x-show="(viewingEmployee || step.assigned_to!==currentUser || ['Done','Completed'].includes(step.status)) && !(step._remark||'').trim()"
                                  class="text-[8px] text-[#B8CCED]" x-text="'No remark yet from ' + step.assigned_to"></span>
                            <span x-show="step._remarkSaved" class="text-[8px] font-bold text-[#16803C] ml-1">✓ Saved</span>
                          </div>
                          <!-- Editable textarea for active assignee -->
                          <template x-if="!viewingEmployee && step.assigned_to===currentUser && !['Done','Completed'].includes(step.status)">
                            <div class="w-full">
                              <textarea x-ref="remTa" :rows="open ? 6 : 2" x-model="step._remark"
                                @input.debounce.1000ms="autoSaveRemark(inq.id,step.id,step._remark,step)"
                                placeholder="Required add at least 20 characters before changing status…"
                                :class="'bg-white text-[#172B3A] border-l-[3px] ' + ((step._remark||'').trim().length >= 20 ? 'border-l-[#16803C]' : 'border-l-[#B42318]')"
                                class="text-[11px] border border-[#E4E7EC] rounded-[6px] px-2 py-1.5 resize-none placeholder:text-[#B8CCED] focus:outline-none focus:border-[#059669] leading-[1.5] w-full"></textarea>
                              <button type="button" x-show="hasMore || open"
                                      @click="open = !open"
                                      class="sp-tap-inline mt-0.5 inline-flex items-center gap-1 text-[10px] font-bold text-[#1268F3] hover:underline">
                                <span x-text="open ? 'Show less' : 'Show more'"></span>
                                <svg class="w-2.5 h-2.5 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
                              </button>
                            </div>
                          </template>
                          <!-- Read-only 2-line preview + Show more for completed/other users -->
                          <template x-if="viewingEmployee || step.assigned_to!==currentUser || ['Done','Completed'].includes(step.status)">
                            <div class="border border-[#E4E7EC] rounded-[6px] px-2 py-1.5 bg-[#F8FAFC] w-full">
                              <div x-ref="remRo"
                                   class="text-[11px] leading-[1.5] text-[#667085] whitespace-pre-line break-words"
                                   :style="open ? '' : 'display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;'"
                                   x-text="(step._remark||'').trim() || '—'"></div>
                              <button type="button" x-show="hasMore || open"
                                      @click="open = !open"
                                      class="sp-tap-inline mt-1 inline-flex items-center gap-1 text-[10px] font-bold text-[#1268F3] hover:underline">
                                <span x-text="open ? 'Show less' : 'Show more'"></span>
                                <svg class="w-2.5 h-2.5 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
                              </button>
                            </div>
                          </template>
                        </div>

                        <!-- Task Status -->
                        <div class="flex flex-col gap-1">

                          <!-- Current status, shown to everyone. Pending is the default and
                               Overdue is derived, so neither is ever chosen by hand. -->
                          <span x-show="!['Done','Completed','Rejected'].includes(step.status)"
                            class="inline-flex text-[10px] font-bold px-2 py-1 rounded-[6px] w-fit"
                            :class="stepStatusClass(step.status)"
                            x-text="step.status"></span>

                          <!-- Completing is the only state anyone sets by hand, so it is the only
                               control here. Still gated on the 20-character update. -->
                          <button type="button"
                            x-show="!viewingEmployee && step.assigned_to===currentUser && !['Done','Completed','Rejected','Cancelled'].includes(step.status)"
                            :disabled="(step._remark||'').trim().length < 20"
                            :title="(step._remark||'').trim().length < 20 ? 'Write your update first 20 characters minimum' : 'Mark this task completed'"
                            @click="updateStepStatus(inq.id,step.id,'Completed')"
                            class="inline-flex items-center justify-center gap-1 text-[10px] font-bold px-2 py-1.5 rounded-[6px] bg-[#16803C] text-white hover:bg-[#136832] transition-colors w-full disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg class="w-2.5 h-2.5"><use href="#icon-check-circle"/></svg> Mark Completed
                          </button>

                          <p x-show="!viewingEmployee && step.assigned_to===currentUser && !['Done','Completed','Rejected'].includes(step.status)"
                             class="text-[8px] font-semibold mt-0.5"
                             :class="(step._remark||'').trim().length < 20 ? 'text-[#B54708]' : 'text-[#16803C]'"
                             x-text="(()=>{ const w=(step._remark||'').trim().length; return w>=20 ? '✓ Ready' : w+' / 20 Keywords'; })()"></p>

                          <span x-show="['Done','Completed'].includes(step.status)"
                            class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#ECFDF3] text-[#16803C] w-fit">
                            <svg class="w-2.5 h-2.5"><use href="#icon-check-circle"/></svg>Completed
                          </span>
                          <span x-show="step.status==='Rejected'"
                            class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#FEF3F2] text-[#B42318] w-fit">
                            ✕ Rejected
                          </span>
                          <span x-show="step.overdue&&!['Done','Completed','Rejected','Cancelled'].includes(step.status)"
                            class="text-[9px] font-extrabold text-[#B42318] px-2 py-0.5 rounded-[4px] bg-[#FEF3F2] w-fit">Overdue</span>
                        </div>

                        <!-- Due Date & Time read-only, set via Add Task form only -->
                        <div class="flex flex-col gap-1">
                          <template x-if="step.due && step.due !== 'TBD'">
                            <div class="flex flex-col gap-0 pl-2 border-l-2 border-[#D1D9E6]">
                              <span class="text-[11px] font-semibold text-[#344054]" x-text="stepDueDate(step)"></span>
                              <span x-show="stepDueTime(step)" class="text-[10px] font-semibold text-[#667085]" x-text="stepDueTime(step)"></span>
                            </div>
                          </template>
                          <template x-if="!step.due || step.due === 'TBD'">
                            <span class="text-[11px] text-[#B8CCED]">TBD</span>
                          </template>
                        </div>

                        <!-- Attachments -->
                        <div class="flex flex-col gap-1">
                          <span x-show="!(step.attachments&&step.attachments.length)" class="text-[10px] text-[#B8CCED]">None</span>
                          <template x-for="f in (step.attachments||[])" :key="f">
                            <div class="inline-flex items-center gap-0.5 bg-[#EEF4FF] rounded-[4px] pl-1.5 pr-0.5 py-0.5 max-w-[170px]">
                              <svg class="w-2 h-2 shrink-0 text-[#175CD3]"><use href="#icon-paperclip"/></svg>
                              <a :href="'api/serve.php?step_id='+step.id+'&file='+encodeURIComponent(f)"
                                 target="_blank"
                                 class="text-[10px] font-semibold text-[#175CD3] hover:text-[#1268F3] transition-colors truncate"
                                 x-text="f.length>18?f.slice(0,18)+'…':f"></a>
                              <button @click.prevent="deleteStepAttachment(step.id,f,inq.id)"
                                      class="ml-0.5 shrink-0 w-3.5 h-3.5 rounded flex items-center justify-center text-[#98A2B3] hover:bg-[#FEE2E2] hover:text-[#B42318] transition-colors"
                                      title="Remove attachment">
                                <svg class="w-2.5 h-2.5"><use href="#icon-x"/></svg>
                              </button>
                            </div>
                          </template>
                          <button @click.stop="openStepUpload(step.id,inq.id)"
                                  class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#344054] border border-dashed border-[#D1D9E6] rounded-[4px] px-2 py-0.5 hover:border-[#1268F3] hover:text-[#175CD3] transition-colors w-fit">
                            <svg class="w-2.5 h-2.5"><use href="#icon-paperclip"/></svg>
                            Add Files
                          </button>
                        </div>

                      </div>
                    </template>
                  </div>

                  </div><!-- /Workflow Steps panel -->

                </div>
            </div>
          </template>
          </div><!-- /excel-grid -->

          <!-- Pagination bar — compact page window so numbers never spill outside -->
          <div x-show="filtered.length > 15" class="inq-pager">
            <div class="text-[11px] text-[#667085]">
              Showing <span class="font-semibold text-[#344054]" x-text="(_inqPage*15+1)+' – '+Math.min(_inqPage*15+15, filtered.length)"></span>
              of <span class="font-semibold text-[#344054]" x-text="filtered.length"></span>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
              <button type="button" @click="_inqPage--" :disabled="_inqPage===0"
                      class="sp-tap-inline flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-[8px] border transition-all"
                      :class="_inqPage===0 ? 'border-[#E4E7EC] text-[#C4CAD4] cursor-not-allowed' : 'border-[#E4E7EC] text-[#344054] hover:border-[#1268F3] hover:text-[#1268F3]'">
                <svg class="w-3.5 h-3.5"><use href="#icon-chevron-left"/></svg>
                Prev
              </button>
              <div class="inq-pager-pages">
                <template x-for="(p, pi) in inqPageList" :key="'pg-'+pi+'-'+p">
                  <button type="button" @click="p!=='...' && (_inqPage=p-1)"
                          class="sp-tap-inline min-w-[28px] h-7 px-1 flex items-center justify-center rounded-[6px] text-[11px] font-bold transition-all"
                          :class="p==='...' ? 'text-[#98A2B3] cursor-default' : (p-1===_inqPage ? 'bg-[#1268F3] text-white' : 'text-[#667085] hover:bg-[#EEF4FF] hover:text-[#175CD3]')"
                          :disabled="p==='...'"
                          x-text="p"></button>
                </template>
              </div>
              <button type="button" @click="_inqPage++" :disabled="_inqPage>=Math.ceil(filtered.length/15)-1"
                      class="sp-tap-inline flex items-center gap-1 text-[11px] font-semibold px-3 py-1.5 rounded-[8px] border transition-all"
                      :class="_inqPage>=Math.ceil(filtered.length/15)-1 ? 'border-[#E4E7EC] text-[#C4CAD4] cursor-not-allowed' : 'border-[#E4E7EC] text-[#344054] hover:border-[#1268F3] hover:text-[#1268F3]'">
                Next
                <svg class="w-3.5 h-3.5"><use href="#icon-chevron-right"/></svg>
              </button>
            </div>
          </div>

        </div>
      </template>
    </div><!-- /dashboard+inquiries -->
