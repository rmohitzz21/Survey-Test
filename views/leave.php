    <!-- ── LEAVE VIEW ─────────────────────────────────────────────────────── -->
    <div x-show="view==='leave'" x-cloak class="space-y-4 sp-record-page">

      <div x-show="!isAdmin" class="bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="px-5 py-4 border-b border-[#E4E7EC]">
          <div class="text-[14px] font-bold text-[#172B3A]">Request Leave</div>
          <div class="text-[12px] text-[#667085] mt-0.5">Admin will confirm the request before it is counted as leave.</div>
        </div>
        <div class="p-5 space-y-4">
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Leave type <span class="text-[#B42318]">*</span></label>
            <select x-model="leaveForm.leaveType"
                    class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer">
              <template x-for="t in leaveRequestTypes" :key="t">
                <option :value="t" x-text="t"></option>
              </template>
            </select>
            <p class="text-[11px] text-[#667085] mt-1.5" x-text="leaveNoticeHint"></p>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">From <span class="text-[#B42318]">*</span></label>
              <input x-ref="leaveStart" x-model="leaveForm.startDate" type="date" :min="new Date().toLocaleDateString('en-CA')"
                     @change="onLeaveStartChange()"
                     class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white">
            </div>
            <div>
              <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">To <span class="text-[#B42318]">*</span></label>
              <input x-model="leaveForm.endDate" type="date" :min="leaveForm.startDate || new Date().toLocaleDateString('en-CA')"
                     class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white">
            </div>
          </div>
          <div class="text-[12px] font-semibold text-[#175CD3]"
               x-text="leaveDurationLabel"></div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Reason <span class="text-[#B42318]">*</span></label>
            <textarea x-model="leaveForm.reason" rows="3" placeholder="e.g. Family function, medical appointment…"
                      class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
          </div>
          <p x-show="leaveErr" class="text-[12px] font-semibold text-[#B42318]" x-text="leaveErr"></p>
          <div class="flex justify-end">
            <button type="button" @click="submitLeave()" :disabled="_leaveSaving || !leaveDays || !leaveForm.reason.trim()"
                    class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    x-text="_leaveSaving ? 'Submitting…' : 'Submit request'"></button>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="border-b border-[#E4E7EC] flex items-center justify-between gap-2 flex-wrap" :class="isAdmin ? 'px-5 py-3.5' : 'px-3 py-2'">
          <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-[#1268F3] shrink-0"><use href="#icon-calendar"/></svg>
            <span class="text-[14px] font-bold text-[#172B3A]" x-text="isAdmin ? 'Team requests' : 'My requests'"></span>
            <span class="text-[11px] font-semibold text-[#98A2B3] tabular-nums" x-text="filteredLeaves.length+' shown'"></span>
          </div>
          <div class="flex items-center gap-2 flex-wrap">
            <select x-show="isAdmin" x-model="leaveUserFilter"
                    class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054] cursor-pointer">
              <option value="">All users</option>
              <template x-for="n in leaveUserOptions" :key="n">
                <option :value="n" x-text="n"></option>
              </template>
            </select>
            <select x-model="leaveTypeFilter"
                    class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054] cursor-pointer">
              <option value="">All types</option>
              <template x-for="t in leaveTypes" :key="t">
                <option :value="t" x-text="t"></option>
              </template>
            </select>
            <select x-model="leaveFilter"
                    class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054] cursor-pointer">
              <option value="all">All</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
            </select>
            <input x-show="isAdmin" type="month" x-model="leaveMonth" title="Filter by month (pending always shown)"
                   class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054]">
            <button x-show="isAdmin && leaveMonth" type="button" @click="leaveMonth=''"
                    class="text-[11px] font-bold px-2.5 py-1.5 rounded-[8px] border border-[#E4E7EC] text-[#667085] hover:bg-[#F9FAFB] transition-colors"
                    title="Show all months">All months</button>
            <button x-show="isAdmin" type="button" @click="exportLeaveCSV()"
                    class="flex items-center gap-1.5 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors whitespace-nowrap">
              <svg class="w-3.5 h-3.5"><use href="#icon-download"/></svg> Download CSV
            </button>
          </div>
        </div>

        <div class="sp-hscroll sp-record-wrap" x-show="filteredLeaves.length>0">
          <table class="sp-records sp-leave-rows" :class="{'sp-my-requests': !isAdmin}" aria-label="Leave requests">
            <thead>
              <tr>
                <th scope="col" x-show="isAdmin">Member</th>
                <th scope="col">Leave type</th>
                <th scope="col">Leave dates</th>
                <th scope="col" x-show="isAdmin">Applied on</th>
                <th scope="col">Days</th>
                <th scope="col" x-show="isAdmin">Reason</th>
                <th scope="col">Status</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
              <template x-for="row in filteredLeaves" :key="row.id">
                <tr>
                  <td data-label="Member" x-show="isAdmin">
                    <div class="text-[12px] font-semibold text-[#172B3A]" x-text="row.name"></div>
                  </td>
                  <td data-label="Leave type">
                    <div x-show="isAdmin" class="text-[12px] font-semibold text-[#344054]" x-text="row.leave_type || 'Casual Leave'"></div>
                    <details x-show="!isAdmin">
                      <summary class="cursor-pointer font-semibold" x-text="row.leave_type || 'Casual Leave'"></summary>
                      <div class="sp-record-muted" x-text="'Applied on ' + leaveSubmittedLabel(row.created_at)"></div>
                      <div class="whitespace-pre-line" x-text="row.reason"></div>
                      <div x-show="row.reviewed_by" x-text="'Reviewed by ' + row.reviewed_by"></div>
                      <div x-show="row.review_note" x-text="'Note: ' + row.review_note"></div>
                    </details>
                  </td>
                  <td data-label="Leave dates">
                    <div class="text-[12px] font-semibold text-[#344054]" x-text="leaveDateLabel(row)"></div>
                  </td>
                  <td data-label="Applied on" x-show="isAdmin">
                    <div class="text-[12px] text-[#344054]" x-text="leaveSubmittedLabel(row.created_at).replace(', ', '\n') || '—'"></div>
                  </td>
                  <td data-label="Days">
                    <span class="text-[12px] font-bold text-[#172B3A] tabular-nums" x-text="leaveDaysLabel(row.days)"></span>
                  </td>
                  <td data-label="Reason" x-show="isAdmin">
                    <div class="text-[12px] text-[#344054] leading-snug" x-text="row.reason"></div>
                    <div x-show="row.review_note" class="text-[10px] text-[#667085] mt-1" x-text="'Note: '+row.review_note"></div>
                  </td>
                  <td data-label="Status">
                    <span class="inline-flex items-center gap-1 text-[10px] font-extrabold px-2.5 py-1 rounded-full whitespace-nowrap"
                          :class="row.status==='approved'?'bg-[#ECFDF3] text-[#16803C]':row.status==='rejected'?'bg-[#FEF3F2] text-[#B42318]':row.status==='pending'?'bg-[#FFFAEB] text-[#B54708]':'bg-[#F2F4F7] text-[#344054]'">
                      <span x-text="row.status==='approved'?'Approved':row.status==='rejected'?'Rejected':row.status==='pending'?'Pending':'Cancelled'"></span>
                    </span>
                    <div x-show="isAdmin && row.reviewed_by" class="sp-record-muted mt-1" x-text="row.reviewed_by"></div>
                  </td>
                  <td data-label="Actions">
                    <span x-show="row.status!=='pending' || (!isAdmin && Number(row.account_id)!==currentUserId)" class="sp-record-muted">—</span>
                    <div class="flex items-center gap-1.5">
                      <template x-if="isAdmin && row.status==='pending'">
                        <div class="flex items-center gap-1.5">
                          <button type="button" @click="decideLeave(row,'approved')" class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#ECFDF3] text-[#16803C] hover:bg-[#16803C] hover:text-white transition-colors">Approve</button>
                          <button type="button" @click="openLeaveReject(row)" class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#FEF3F2] text-[#B42318] hover:bg-[#B42318] hover:text-white transition-colors">Decline</button>
                        </div>
                      </template>
                      <button type="button" x-show="!isAdmin && row.status==='pending' && Number(row.account_id)===currentUserId"
                              @click="cancelLeave(row)"
                              class="inline-flex items-center text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Cancel</button>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>

        <div x-show="filteredLeaves.length===0" class="flex flex-col items-center justify-center p-10 text-center">
          <svg class="w-9 h-9 text-[#D1D9E6] mb-3"><use href="#icon-calendar"/></svg>
          <div class="text-[14px] font-bold text-[#344054] mb-1">No leave requests</div>
          <div class="text-[12px] text-[#667085]" x-text="isAdmin ? 'Team requests will show here for approval.' : 'Submit a request and Admin will confirm it before it is counted as leave.'"></div>
        </div>
      </div>
    </div><!-- /leave -->
