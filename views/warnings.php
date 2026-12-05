    <!-- ── WARNINGS VIEW ──────────────────────────────────────────────────── -->
    <div x-show="view==='warnings'" x-cloak class="space-y-4">

      <!-- Page header -->
      <div class="bg-white rounded-[12px] border border-[#E4E7EC] px-5 py-4"
           style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-[10px] bg-[#FEF3F2] flex items-center justify-center shrink-0">
                <svg class="w-[18px] h-[18px] text-[#B42318]"><use href="#icon-alert-circle"/></svg>
              </div>
              <div>
                <div class="text-[17px] font-bold text-[#172B3A]"
                     x-text="isAdmin ? 'Warnings' : 'My warnings'"></div>
                <div class="text-[12px] text-[#667085] mt-0.5"
                     x-text="warnStrike+' warnings trigger a ₹'+warnAmount+' salary deduction'"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Member: own standing -->
      <div x-show="!isAdmin" class="bg-white rounded-[12px] border border-[#E4E7EC] p-5" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="flex items-center gap-2.5 mb-2">
          <svg class="w-4 h-4 shrink-0" :class="myWarnings>0 ? 'text-[#B42318]' : 'text-[#16803C]'"><use href="#icon-alert-circle"/></svg>
          <span class="text-[14px] font-bold text-[#172B3A]"
                x-text="myWarnings===0 ? 'No warnings on your record' : (myWarnings+' warning'+(myWarnings===1?'':'s')+' on your record')"></span>
        </div>
        <div class="text-[12px] text-[#667085] leading-[1.6]">
          Every <span class="font-bold" x-text="warnStrike"></span> warnings deduct
          <span class="font-bold" x-text="'₹'+warnAmount"></span> from salary.
          <template x-if="myWarnings>0">
            <span x-text="' Deducted so far: ₹'+myDeduction+'.'"></span>
          </template>
          <template x-if="myWarnings>0 && myWarnings % warnStrike !== 0">
            <span x-text="' '+(warnStrike - (myWarnings % warnStrike))+' more until the next ₹'+warnAmount+' deduction.'"></span>
          </template>
        </div>
      </div>

      <!-- Admin: issue a warning -->
      <div x-show="isAdmin" class="bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="px-5 py-4 border-b border-[#E4E7EC]">
          <div class="text-[14px] font-bold text-[#172B3A]">Issue a warning</div>
          <div class="text-[12px] text-[#667085] mt-0.5">The member is notified straight away. Every <span x-text="warnStrike"></span> warnings deduct <span x-text="'₹'+warnAmount"></span> from their salary.</div>
        </div>
        <div class="p-5 space-y-4">
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Member <span class="text-[#B42318]">*</span></label>
            <select x-model="warnForm.accountId"
                    class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer">
              <option value="">Select a member…</option>
              <template x-for="a in warnableUsers" :key="a.id">
                <option :value="a.id" x-text="a.name+' · '+a.role+(warnCountFor(a.name) ? ' · '+warnCountFor(a.name)+' warning'+(warnCountFor(a.name)===1?'':'s') : '')"></option>
              </template>
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Reason <span class="text-[#B42318]">*</span></label>
            <textarea x-model="warnForm.reason" rows="3" placeholder="e.g. Repeated missed deadlines on assigned tasks…"
                      class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
          </div>
          <p x-show="warnErr" class="text-[12px] font-semibold text-[#B42318]" x-text="warnErr"></p>
          <div class="flex justify-end">
            <button type="button" @click="issueWarning()" :disabled="_warnSaving || !warnForm.accountId || !warnForm.reason.trim()"
                    class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#B42318] text-white hover:bg-[#912018] transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    x-text="_warnSaving ? 'Saving…' : 'Issue warning'"></button>
          </div>
        </div>
      </div>

      <!-- Admin: per-user standing -->
      <div x-show="isAdmin && warnSummary.length>0" class="bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="px-5 py-3.5 border-b border-[#E4E7EC] flex items-center gap-2.5">
          <svg class="w-4 h-4 text-[#B42318] shrink-0"><use href="#icon-alert-circle"/></svg>
          <span class="text-[14px] font-bold text-[#172B3A]">Salary deductions</span>
        </div>
        <div class="sp-hscroll overflow-x-auto">
          <table class="w-full border-collapse" style="min-width:420px">
            <thead>
              <tr class="bg-[#F8FAFC]" style="border-bottom:2px solid #E4E7EC">
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]">Member</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]" style="width:110px">Warnings</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]" style="width:140px">Deduction</th>
              </tr>
            </thead>
            <tbody>
              <template x-for="s in warnSummary" :key="s.name">
                <tr style="border-bottom:1px solid #F2F4F7">
                  <td class="px-5 py-3.5 text-[12px] font-semibold text-[#172B3A]" x-text="s.name"></td>
                  <td class="px-5 py-3.5">
                    <span class="inline-flex items-center text-[10px] font-extrabold px-2.5 py-1 rounded-full"
                          :class="s.deduction>0 ? 'bg-[#FEF3F2] text-[#B42318]' : 'bg-[#FFFAEB] text-[#B54708]'"
                          x-text="s.count"></span>
                  </td>
                  <td class="px-5 py-3.5 text-[12px] font-bold tabular-nums"
                      :class="s.deduction>0 ? 'text-[#B42318]' : 'text-[#98A2B3]'" x-text="'₹'+s.deduction"></td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Warning log -->
      <div class="bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)" x-data="{warnOpen:true}">
        <div @click="warnOpen=!warnOpen"
             class="px-5 py-3.5 flex items-center justify-between gap-3 flex-wrap cursor-pointer select-none hover:bg-[#F9FAFB] transition-colors"
             :class="warnOpen ? 'border-b border-[#E4E7EC]' : ''">
          <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-[#1268F3] shrink-0"><use href="#icon-list"/></svg>
            <span class="text-[14px] font-bold text-[#172B3A]" x-text="isAdmin ? 'Warning ledger' : 'Warning history'"></span>
            <span class="text-[11px] font-semibold text-[#98A2B3] tabular-nums" x-text="filteredWarnings.length+' shown'"></span>
          </div>
          <div class="flex items-center gap-2.5">
            <select x-show="isAdmin && warnOpen" x-model="warnUserFilter" @click.stop
                    class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054] cursor-pointer">
              <option value="">All members</option>
              <template x-for="s in warnSummary" :key="s.name">
                <option :value="s.name" x-text="s.name"></option>
              </template>
            </select>
            <svg class="w-4 h-4 text-[#98A2B3] shrink-0 transition-transform" :class="warnOpen ? 'rotate-180' : ''"><use href="#icon-chevron-down"/></svg>
          </div>
        </div>

        <div class="sp-hscroll overflow-x-auto" x-show="warnOpen && filteredWarnings.length>0">
          <table class="w-full border-collapse" style="min-width:640px">
            <thead>
              <tr class="bg-[#F8FAFC]" style="border-bottom:2px solid #E4E7EC">
                <th x-show="isAdmin" class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]" style="width:140px">Member</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]" style="width:120px">Level</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]">Reason</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]" style="width:150px">Issued by</th>
                <th x-show="isAdmin" class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]" style="width:110px">Actions</th>
              </tr>
            </thead>
            <tbody>
              <template x-for="row in filteredWarnings" :key="row.id">
                <tr class="transition-colors hover:bg-[#F9FAFB]" style="border-bottom:1px solid #F2F4F7">
                  <td x-show="isAdmin" class="px-5 py-3.5 text-[12px] font-semibold text-[#172B3A]" x-text="row.name"></td>
                  <td class="px-5 py-3.5">
                    <span class="inline-flex items-center text-[10px] font-extrabold px-2.5 py-1 rounded-full whitespace-nowrap"
                          :class="row._nth % warnStrike === 0 ? 'bg-[#FEF3F2] text-[#B42318]' : 'bg-[#FFFAEB] text-[#B54708]'"
                          x-text="warnLevelLabel(row._nth)"></span>
                  </td>
                  <td class="px-5 py-3.5">
                    <div class="text-[12px] text-[#344054] leading-snug" x-text="row.reason"></div>
                    <div x-show="row._nth % warnStrike === 0" class="text-[10px] font-bold text-[#B42318] mt-1"
                         x-text="'₹'+warnAmount+' deducted from salary'"></div>
                  </td>
                  <td class="px-5 py-3.5 whitespace-nowrap">
                    <div class="text-[12px] font-semibold text-[#344054]" x-text="row.issued_by"></div>
                    <div class="text-[10px] text-[#98A2B3] mt-0.5" x-text="leaveSubmittedLabel(row.created_at)"></div>
                  </td>
                  <td x-show="isAdmin" class="px-5 py-3.5">
                    <button type="button" @click="revokeWarning(row)"
                            class="inline-flex items-center text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Withdraw</button>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>

        <div x-show="warnOpen && filteredWarnings.length===0" class="flex flex-col items-center justify-center p-10 text-center">
          <svg class="w-9 h-9 text-[#D1D9E6] mb-3"><use href="#icon-check-circle"/></svg>
          <div class="text-[14px] font-bold text-[#344054] mb-1">No warnings</div>
          <div class="text-[12px] text-[#667085]" x-text="isAdmin ? 'Warnings you issue will be listed here.' : 'Your record is clear.'"></div>
        </div>
      </div>
    </div><!-- /warnings -->
