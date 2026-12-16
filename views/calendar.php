    <!-- ── CALENDAR VIEW ──────────────────────────────────────────────────── -->
    <div x-show="view==='calendar'" x-cloak class="space-y-4">

      <!-- Month grid -->
      <div class="bg-white rounded-[12px] border border-[#E4E7EC] p-4 sm:p-5" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="cal-month-bar">
          <div class="cal-month-bar-left">
            <div class="flex items-center gap-2.5 flex-wrap">
              <h2 class="text-[18px] font-bold text-[#071D2B] leading-none m-0" style="font-size:20px" x-text="calMonthLabel"></h2>
              <span class="inline-flex items-center rounded-full font-bold px-2 py-0.5 text-[10px] bg-[#EEF4FF] text-[#175CD3] tabular-nums"
                    x-text="calMonthTotal+(calMonthTotal===1?' inquiry':' inquiries')"></span>
            </div>
            <div class="cal-legend" style="margin-top:10px">
              <span class="cal-legend-item"><span class="cal-legend-dot" style="background:#16803C"></span>Created</span>
              <span class="cal-legend-item"><span class="cal-legend-dot" style="background:#B54708"></span>Follow-ups</span>
              <span class="cal-legend-item"><span class="cal-legend-dot" style="background:#7A5AF8"></span>Sunday / leave</span>
              <span class="cal-legend-item"><span class="cal-legend-dot" style="background:#F79009"></span>Festival</span>
            </div>
          </div>
          <div class="cal-month-bar-right">
            <!-- Admin = all staff; Manage Role grant holders = self + granted users (even with 0 inquiries) -->
            <?php if ($canFilterEmployees): ?>
            <div class="relative">
              <select x-model="calUser" class="text-[12px] font-semibold text-[#344054] border border-[#E4E7EC] rounded-[8px] pl-3 pr-7 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer"
                      :class="calUser && 'border-[#1268F3] text-[#175CD3]'" style="height:34px;min-width:140px"
                      title="Whose inquiries & follow-ups to show on this calendar">
                <template x-for="name in calUserOptions" :key="'cal-'+name">
                  <option :value="name" x-text="name===currentUser ? name+' (me)' : name"></option>
                </template>
              </select>
              <svg class="w-3 h-3 absolute right-2.5 top-1/2 -translate-y-1/2 text-[#667085] pointer-events-none"><use href="#icon-chevron-down"/></svg>
            </div>
            <?php endif; ?>
            <button type="button" @click="calMonth = todayStr.slice(0,7); calDate=''"
                    class="text-[11px] font-bold px-3 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors" style="height:34px">Today</button>
            <div class="flex items-center gap-0.5 rounded-[9px] bg-[#F2F4F7] p-0.5" style="height:34px">
              <button type="button" @click="calShift(-1)" title="Previous month" class="w-8 h-full flex items-center justify-center rounded-[7px] text-[#344054] hover:bg-white transition-colors"><svg class="w-3 h-3"><use href="#icon-chevron-left"/></svg></button>
              <button type="button" @click="calShift(1)" title="Next month" class="w-8 h-full flex items-center justify-center rounded-[7px] text-[#344054] hover:bg-white transition-colors"><svg class="w-3 h-3"><use href="#icon-chevron-right"/></svg></button>
            </div>
          </div>
        </div>

        <div class="cal-weekdays">
          <template x-for="(d, di) in ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']" :key="'h'+di">
            <div class="cal-head" :class="(di===0||di===6) && 'is-weekend'" x-text="d"></div>
          </template>
        </div>
        <div class="cal-grid">
          <template x-for="(c, ci) in calCells" :key="'c'+ci">
            <div class="cal-slot">
              <template x-if="c">
                <button type="button" @click="calDate = (calDate===c.key ? '' : c.key)"
                        :title="calCellTitle(c)"
                        class="cal-cell"
                        :class="{
                          'has-inq': c.count>0,
                          'is-sel': calDate===c.key,
                          'is-today': c.key===todayStr,
                          'is-weekend': c.isSat,
                          'is-sunday': c.isSun && !c.holiday,
                          'is-festival': c.holiday && c.holiday.holiday_type==='festival',
                          'is-holiday': c.holiday && c.holiday.holiday_type!=='festival'
                        }"
                        :style="c.holiday && c.holiday.color ? {borderColor: c.holiday.color+'66'} : {}">
                  <div class="cal-cell-top">
                    <span class="cal-num" x-text="c.day"></span>
                  </div>
                  <span class="cal-hol-label" x-show="c.isSun || c.holiday"
                        x-text="c.holiday ? c.holiday.title : (c.isSun ? 'Sunday' : '')"></span>
                  <span class="cal-marks">
                    <span x-show="c.count" class="cal-pill" x-text="c.count"></span>
                    <span x-show="c.fu" class="cal-pill is-fu"><svg><use href="#icon-bell"/></svg><span x-text="c.fu"></span></span>
                  </span>
                </button>
              </template>
            </div>
          </template>
        </div>
      </div>

      <!-- Admin: yearly leave (inline, no popup) -->
      <?php if (is_admin()): ?>
      <div class="bg-white rounded-[12px] border border-[#E4E7EC] p-4 sm:p-5" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="cal-sec-head mb-0">
          <div class="cal-sec-title">
            <svg class="w-4 h-4 text-[#7A5AF8] shrink-0"><use href="#icon-calendar"/></svg>
            <div class="min-w-0">
              <h3>Yearly leave & festivals</h3>
              <p class="text-[11px] text-[#667085] m-0 mt-0.5 leading-snug">Sundays are automatic. Add festivals or company leave by year.</p>
            </div>
          </div>
          <button type="button" @click="holToggleManage()"
                  class="text-[11px] font-bold px-3 rounded-[8px] transition-colors shrink-0" style="height:34px"
                  :class="holManageOpen ? 'bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC]' : 'bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white'"
                  x-text="holManageOpen ? 'Done' : 'Manage'"></button>
        </div>

        <div x-show="holManageOpen" x-cloak class="mt-4 pt-4 border-t border-[#E4E7EC] space-y-4">
          <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2">
              <span class="text-[11px] font-bold text-[#667085] w-9">Year</span>
              <div class="flex items-center gap-0.5 rounded-[9px] bg-[#F2F4F7] p-0.5" style="height:34px">
                <button type="button" @click="holShiftYear(-1)" class="w-8 h-full flex items-center justify-center rounded-[7px] text-[#344054] hover:bg-white transition-colors"><svg class="w-3 h-3"><use href="#icon-chevron-left"/></svg></button>
                <span class="text-[13px] font-bold text-[#172B3A] tabular-nums px-2 min-w-[3.25rem] text-center" x-text="holManageYear"></span>
                <button type="button" @click="holShiftYear(1)" class="w-8 h-full flex items-center justify-center rounded-[7px] text-[#344054] hover:bg-white transition-colors"><svg class="w-3 h-3"><use href="#icon-chevron-right"/></svg></button>
              </div>
              <button type="button" x-show="holManageYear !== (new Date().getFullYear())" @click="holSetYear(new Date().getFullYear())"
                      class="text-[10px] font-bold px-2.5 rounded-[7px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors" style="height:28px">This year</button>
            </div>
            <button type="button" @click="holResetForm()" x-show="!holFormOpen"
                    class="text-[11px] font-bold px-3 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0B4FC7] transition-colors" style="height:34px">
              + Add for <span x-text="holManageYear"></span>
            </button>
          </div>

          <!-- Inline add/edit form -->
          <div x-show="holFormOpen" class="rounded-[10px] border border-[#E4E7EC] bg-[#F9FAFB] p-3 sm:p-4">
            <div class="text-[12px] font-bold text-[#344054] mb-3" x-text="holForm.id ? 'Update holiday' : ('New holiday · ' + holManageYear)"></div>
            <div class="cal-hol-form">
              <div>
                <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Date</label>
                <input type="date" x-model="holForm.holiday_date" :min="holManageYear+'-01-01'" :max="holManageYear+'-12-31'"
                       class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3]" style="height:38px">
              </div>
              <div>
                <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Title</label>
                <input type="text" x-model="holForm.title" maxlength="150" placeholder="e.g. Diwali / Company leave"
                       class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3]" style="height:38px">
              </div>
              <div>
                <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Type</label>
                <select x-model="holForm.holiday_type" @change="holForm.color = holDefaults[holForm.holiday_type] || holForm.color"
                        class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3]" style="height:38px">
                  <option value="leave">Yearly leave</option>
                  <option value="festival">Festival</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="flex items-end gap-2">
                <div class="flex-1 min-w-0">
                  <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Color</label>
                  <div class="flex items-center gap-2">
                    <input type="color" x-model="holForm.color" class="h-[38px] w-10 border border-[#E4E7EC] rounded-[8px] p-0.5 bg-white cursor-pointer shrink-0">
                    <input type="text" x-model="holForm.color" maxlength="7"
                           class="w-full text-[12px] border border-[#E4E7EC] rounded-[8px] px-2 py-2 bg-white font-mono focus:outline-none focus:border-[#1268F3]" style="height:38px">
                  </div>
                </div>
              </div>
            </div>
            <div class="flex items-center gap-2 mt-3 pt-3 border-t border-[#E4E7EC]">
              <button type="button" @click="holSave()" :disabled="holSaving"
                      class="text-[11px] font-bold px-4 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0B4FC7] disabled:opacity-50 transition-colors" style="height:34px"
                      x-text="holSaving ? 'Saving…' : (holForm.id ? 'Update' : 'Save')"></button>
              <button type="button" @click="holFormOpen=false; holErr=''"
                      class="text-[11px] font-bold px-4 rounded-[8px] bg-white border border-[#E4E7EC] text-[#344054] hover:bg-[#F2F4F7] transition-colors" style="height:34px">Cancel</button>
              <span class="text-[11px] text-[#B42318]" x-show="holErr" x-text="holErr"></span>
            </div>
          </div>

          <div x-show="!holManageList.length" class="text-[12px] text-[#667085] py-1">No leave or festivals for <span class="font-bold text-[#344054]" x-text="holManageYear"></span> yet.</div>
          <div class="space-y-1.5" x-show="holManageList.length">
            <template x-for="h in holManageList" :key="h.id">
              <div class="cal-row" style="grid-template-columns:minmax(0,1fr) auto">
                <div class="cal-row-main">
                  <div class="cal-row-meta">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:'+(h.color||'#7A5AF8')"></span>
                    <span class="text-[12px] font-bold text-[#172B3A] tabular-nums" x-text="h.holiday_date"></span>
                    <span class="text-[12px] font-semibold text-[#344054]" x-text="h.title"></span>
                    <span class="text-[9px] font-extrabold uppercase tracking-wide px-1.5 py-0.5 rounded-full"
                          :class="h.holiday_type==='festival' ? 'bg-[#FFFAEB] text-[#B54708]' : 'bg-[#F4F3FF] text-[#5925DC]'"
                          x-text="h.holiday_type==='festival' ? 'Festival' : (h.holiday_type==='leave' ? 'Leave' : 'Other')"></span>
                  </div>
                </div>
                <div class="cal-row-actions">
                  <button type="button" @click="holEdit(h)" class="text-[11px] font-bold px-2.5 py-1.5 rounded-[7px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC]">Edit</button>
                  <button type="button" @click="holDelete(h)" class="text-[11px] font-bold px-2.5 py-1.5 rounded-[7px] bg-[#FEF3F2] text-[#B42318] hover:bg-[#FEE4E2]">Delete</button>
                </div>
              </div>
            </template>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Inquiries for selected day / month -->
      <div x-data="{ inquiriesOpen: false }" class="bg-white rounded-[12px] border border-[#E4E7EC] p-4 sm:p-5" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="cal-sec-head">
          <button type="button" class="cal-sec-title text-left" @click="inquiriesOpen=!inquiriesOpen" :aria-expanded="inquiriesOpen" aria-controls="calendar-inquiry-list">
            <svg class="w-4 h-4 text-[#16803C] shrink-0"><use href="#icon-calendar"/></svg>
            <span class="text-[14px] font-bold text-[#172B3A]" x-text="calDate ? 'Inquiries · '+calDateLabel : 'Inquiries · '+calMonthLabel"></span>
            <span class="cal-sec-count" x-show="calInquiries.length" x-text="'('+calInquiries.length+')'"></span>
            <svg class="w-3.5 h-3.5 shrink-0" :class="inquiriesOpen ? 'rotate-180' : ''" aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </button>
          <button type="button" x-show="inquiriesOpen && calDate" @click="calDate=''"
                  class="text-[11px] font-bold px-2.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors shrink-0" style="height:30px">Whole month</button>
        </div>

        <div id="calendar-inquiry-list" x-show="inquiriesOpen" x-cloak>
        <div x-show="calInquiries.length===0" class="flex flex-col items-center justify-center border border-dashed border-[#E4E7EC] rounded-[10px] text-center py-10 px-6">
          <svg class="w-7 h-7 text-[#D1D9E6] mb-2"><use href="#icon-calendar"/></svg>
          <div class="text-[13px] font-bold text-[#344054]">No inquiries created</div>
          <div class="text-[12px] text-[#667085] mt-1" x-text="calDate ? 'Nothing on this date.' : 'Nothing this month.'"></div>
        </div>

        <div class="space-y-2">
          <template x-for="inq in calInquiries" :key="inq.id">
            <div class="cal-row cursor-pointer" @click="goToInquiry(inq)">
              <div class="cal-row-main">
                <div class="cal-row-meta">
                  <span class="text-[11px] font-extrabold text-[#1268F3]" :title="inq.id" x-text="shortInqId(inq.id)"></span>
                  <span class="text-[11px] font-semibold text-[#667085] tabular-nums" x-text="calCreatedLabel(inq)"></span>
                  <span class="text-[10px] font-bold text-[#344054] bg-[#F2F4F7] rounded-full px-2 py-0.5" x-text="inq.created_by || '—'"></span>
                  <span class="inline-flex items-center rounded-full font-extrabold whitespace-nowrap px-2 py-0.5 text-[9px]" :class="stageClass(inq.stage)" x-text="stageLabel(inq.stage)"></span>
                </div>
                <div class="flex items-baseline gap-2 min-w-0">
                  <span class="text-[13px] font-bold text-[#172B3A] truncate" x-text="inq.client"></span>
                  <span class="text-[11px] text-[#98A2B3] truncate" x-text="inq.company"></span>
                </div>
                <div class="text-[11px] text-[#667085] truncate" x-text="inq.email_subject || stripHtml(inq.requirement)"></div>
              </div>
              <div class="cal-row-actions" @click.stop>
                <span class="text-[11px] tabular-nums" :class="isOverdue(inq)?'text-[#B42318] font-bold':'text-[#667085]'" x-text="'Due '+dueLabel(inq)"></span>
                <button type="button" @click="openSummary(inq)" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Summary</button>
              </div>
            </div>
          </template>
        </div>
        </div>
      </div>

      <!-- Follow-ups for selected day / month -->
      <div class="bg-white rounded-[12px] border border-[#E4E7EC] p-4 sm:p-5" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="cal-sec-head">
          <div class="cal-sec-title">
            <svg class="w-4 h-4 text-[#B54708] shrink-0"><use href="#icon-bell"/></svg>
            <h3 x-text="calDate ? 'Follow-ups · '+calDateLabel : 'Follow-ups · '+calMonthLabel"></h3>
            <span class="cal-sec-count" x-show="calFollowUps.length" x-text="'('+calFollowUps.length+')'"></span>
          </div>
          <button type="button" x-show="calDate" @click="calDate=''"
                  class="text-[11px] font-bold px-2.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors shrink-0" style="height:30px">Whole month</button>
        </div>

        <div x-show="calFollowUps.length===0" class="flex flex-col items-center justify-center border border-dashed border-[#E4E7EC] rounded-[10px] text-center py-8 px-6">
          <svg class="w-6 h-6 text-[#D1D9E6] mb-2"><use href="#icon-bell"/></svg>
          <div class="text-[12px] text-[#667085]" x-text="calDate ? 'No follow-ups on this date.' : 'No follow-ups this month.'"></div>
        </div>

        <div class="space-y-2">
          <template x-for="fu in calFollowUps" :key="fu.id">
            <div class="cal-row">
              <div class="cal-row-main">
                <div class="cal-row-meta">
                  <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full whitespace-nowrap"
                        :class="fuStatus(fu)==='overdue'?'bg-[#FEF3F2] text-[#B42318]':fuStatus(fu)==='today'?'bg-[#EEF4FF] text-[#175CD3]':fuStatus(fu)==='upcoming'?'bg-[#F2F4F7] text-[#344054]':'bg-[#ECFDF3] text-[#16803C]'"
                        x-text="fuStatus(fu)==='overdue'?'Overdue':fuStatus(fu)==='today'?'Today':fuStatus(fu)==='upcoming'?'Upcoming':'Done'"></span>
                  <span class="text-[11px] font-semibold text-[#667085] tabular-nums"
                        x-text="(calDate ? '' : fu.follow_up_date+' · ') + (fu.follow_up_time ? fuTimeLabel(fu.follow_up_time) : 'All day')"></span>
                  <button type="button" @click="openFuInquiry(fu)" class="text-[11px] font-extrabold text-[#1268F3] hover:underline" :title="fu.inquiry_id" x-text="shortInqId(fu.inquiry_id)"></button>
                  <span class="text-[10px] font-semibold text-[#98A2B3]" x-text="fu.assigned_to"></span>
                </div>
                <div class="flex items-baseline gap-2 min-w-0">
                  <span class="text-[13px] font-bold text-[#172B3A] truncate" x-text="fu.client||''"></span>
                  <span class="text-[11px] text-[#667085] truncate" :class="fu.completed && 'line-through text-[#B8CCED]'" x-text="fu.note"></span>
                </div>
              </div>
              <div class="cal-row-actions">
                <template x-if="!fu.completed && (fu.assigned_to===currentUser || fu.created_by===currentUser)">
                  <button type="button" @click="rmComplete(fu)"
                          class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1.5 rounded-[8px] bg-[#ECFDF3] text-[#16803C] hover:bg-[#16803C] hover:text-white transition-colors">
                    <svg class="w-3 h-3"><use href="#icon-check-circle"/></svg> Done
                  </button>
                </template>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div><!-- /calendar -->
