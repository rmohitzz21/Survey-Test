    <!-- ── DASHBOARD HOME — journey stats for all 4 surfaces ─────────────── -->
    <div x-show="view==='dashboard' && !boardActive" x-cloak class="min-w-0">
      <div class="mb-5">
        <div class="text-[22px] font-bold text-[#172B3A] tracking-[-0.3px]"
             x-text="'Welcome' + (currentUser ? (', ' + currentUser.split(' ')[0]) : '')"></div>
        <p class="text-[13px] text-[#667085] mt-1 max-w-[560px]">
          Snapshot of Sales Team, New Inquiry, Launch Project and Internal Task. Open a card to go to that register or board.
        </p>
      </div>

      <div class="grid gap-3" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        <a href="sales-team.php"
           @click="navigateSidebar($event, 'sales_team')"
           class="block bg-white border border-[#E4E7EC] rounded-[12px] p-4 hover:border-[#B2CCFF] transition-colors"
           style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="flex items-center gap-2 text-[#667085] mb-3">
            <svg class="w-4 h-4 text-[#175CD3]"><use href="#icon-users"/></svg>
            <span class="text-[12px] font-bold uppercase tracking-[0.04em]">Sales Team</span>
          </div>
          <div class="text-[28px] font-bold text-[#172B3A] tabular-nums leading-none" x-text="journeyStats.companies"></div>
          <div class="text-[12px] text-[#667085] mt-2">Companies in register</div>
        </a>

        <a href="new-inquiry.php"
           @click="navigateSidebar($event, 'new_inquiry')"
           class="block bg-white border border-[#E4E7EC] rounded-[12px] p-4 hover:border-[#B2CCFF] transition-colors"
           style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="flex items-center gap-2 text-[#667085] mb-3">
            <svg class="w-4 h-4 text-[#175CD3]"><use href="#icon-mail"/></svg>
            <span class="text-[12px] font-bold uppercase tracking-[0.04em]">New Inquiry</span>
          </div>
          <div class="text-[28px] font-bold text-[#172B3A] tabular-nums leading-none" x-text="journeyStats.sales_inquiries"></div>
          <div class="text-[12px] text-[#667085] mt-2">Sales inquiries</div>
        </a>

        <a href="index.php?board=client"
           @click="navigateSidebar($event, 'dashboard')"
           class="block bg-white border border-[#E4E7EC] rounded-[12px] p-4 hover:border-[#B2CCFF] transition-colors"
           style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="flex items-center gap-2 text-[#667085] mb-3">
            <svg class="w-4 h-4 text-[#175CD3]"><use href="#icon-briefcase"/></svg>
            <span class="text-[12px] font-bold uppercase tracking-[0.04em]">Launch Project</span>
          </div>
          <div class="text-[28px] font-bold text-[#172B3A] tabular-nums leading-none" x-text="journeyStats.client_projects"></div>
          <div class="text-[12px] text-[#667085] mt-2">Client projects on board</div>
        </a>

        <a href="index.php?board=internal"
           @click="navigateSidebar($event, 'dashboard')"
           class="block bg-white border border-[#E4E7EC] rounded-[12px] p-4 hover:border-[#B2CCFF] transition-colors"
           style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="flex items-center gap-2 text-[#667085] mb-3">
            <svg class="w-4 h-4 text-[#175CD3]"><use href="#icon-check-square"/></svg>
            <span class="text-[12px] font-bold uppercase tracking-[0.04em]">Internal Task</span>
          </div>
          <div class="text-[28px] font-bold text-[#172B3A] tabular-nums leading-none" x-text="journeyStats.internal_tasks"></div>
          <div class="text-[12px] text-[#667085] mt-2">Internal tasks on board</div>
        </a>
      </div>
    </div><!-- /home -->
