<?php /* Reports — user-first (pick person → detail); overall team is secondary */ ?>

<div x-show="view==='reports'" x-cloak class="space-y-4 anim-fade min-w-0"
     x-init="
       $watch('view',     v => { if (v==='reports') _scheduleRptCharts(); });
       $watch('rptPeriod', () => { if (view==='reports') _scheduleRptCharts(); });
       $watch('rptUser',   () => { if (view==='reports') _scheduleRptCharts(); });
       $watch('rptShowOverall', () => { if (view==='reports') _scheduleRptCharts(); });
       $watch('rptFrom',   () => { if (view==='reports') _scheduleRptCharts(); });
       $watch('rptTo',     () => { if (view==='reports') _scheduleRptCharts(); });
       $watch('rptVolumeBucket', () => { if (view==='reports') _scheduleRptCharts(); });
     ">


  <!-- Header -->
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div class="min-w-0">
      <div class="flex flex-wrap items-center gap-2">
        <div class="text-[17px] font-bold text-[#172B3A]">Reports</div>
        <template x-if="isAdmin && (rptUser || rptShowOverall)">
          <button type="button" @click="openRptPeople()"
                  class="text-[11px] font-bold text-[#667085] hover:text-[#1268F3] underline">← People</button>
        </template>
      </div>
      <div class="text-[12px] text-[#344054] font-semibold mt-0.5" x-text="rptScopeTitle"></div>
      <div class="text-[11px] text-[#667085] mt-0.5" x-text="rptScopeHint"></div>
      <div class="text-[11px] text-[#98A2B3] mt-0.5 tabular-nums" x-show="rptRangeText" x-text="rptRangeText"></div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <select x-model="rptPeriod"
              class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054] cursor-pointer">
        <option value="today">Today</option>
        <option value="week">This Week</option>
        <option value="month">This Month</option>
        <option value="quarter">This Quarter</option>
        <option value="year">This Year</option>
        <option value="all">All Time</option>
        <option value="custom">Custom Range</option>
      </select>
      <template x-if="rptPeriod==='custom'">
        <div class="flex items-center gap-1">
          <input type="date" x-model="rptFrom" class="text-[11px] border border-[#E4E7EC] rounded-[8px] px-2 py-1.5 bg-white text-[#344054]" />
          <span class="text-[#98A2B3]">–</span>
          <input type="date" x-model="rptTo" class="text-[11px] border border-[#E4E7EC] rounded-[8px] px-2 py-1.5 bg-white text-[#344054]" />
        </div>
      </template>
      <template x-if="isAdmin && (rptUser || rptShowOverall)">
        <button type="button" @click="exportRptCSV()"
                class="flex items-center gap-1.5 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors whitespace-nowrap">
          <svg class="w-3.5 h-3.5"><use href="#icon-download"/></svg> Export CSV
        </button>
      </template>
      <template x-if="!isAdmin">
        <button type="button" @click="exportRptCSV()"
                class="flex items-center gap-1.5 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors whitespace-nowrap">
          <svg class="w-3.5 h-3.5"><use href="#icon-download"/></svg> Export CSV
        </button>
      </template>
    </div>
  </div>

  <!-- ═══════════ ADMIN: PEOPLE DIRECTORY (primary) ═══════════ -->
  <template x-if="isAdmin && !rptUser && !rptShowOverall">
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-[13px] font-bold text-[#172B3A]">Team members</div>
        <button type="button" @click="openRptOverall()"
                class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] border border-[#E4E7EC] bg-white text-[#344054] hover:border-[#1268F3] hover:text-[#1268F3] transition-colors">
          Overall team report →
        </button>
      </div>

      <div class="report-table-wrap">
        <table class="report-table" aria-label="Team members">
          <thead><tr><th scope="col">Team Member</th><th scope="col">Report</th></tr></thead>
          <tbody>
            <template x-if="rptPeople.length===0">
              <tr><td colspan="2" class="report-empty">No approved team members yet</td></tr>
            </template>
            <template x-for="emp in rptPeople" :key="'rp-'+emp.name">
              <tr>
                <td x-text="emp.name"></td>
                <td><button type="button" class="report-link" @click="openRptUser(emp.name)"
                            :aria-label="'View report for ' + emp.name">View report</button></td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>
  </template>

  <!-- ═══════════ USER DETAIL / MEMBER SELF / OVERALL ═══════════ -->
  <template x-if="!isAdmin || rptUser || rptShowOverall">
    <div class="space-y-4">

      <!-- Focus metrics — with plain-language meaning for each status -->
      <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="rounded-[12px] border border-[#FECDCA] bg-[#FEF3F2] px-4 py-4 min-w-0"
             title="Still open — due date/time already passed">
          <div class="text-[11px] font-bold text-[#B42318]">Overdue</div>
          <div class="text-[28px] font-bold text-[#B42318] tabular-nums leading-none mt-2" x-text="rptSummary.overdue"></div>
          <div class="text-[11px] text-[#912018] mt-2 leading-snug"
               x-text="rptSummary.overdueHrs ? ('Still open · ' + rptSummary.overdueHrsLabel + ' past due') : 'Still open · past due'"></div>
        </div>
        <div class="rounded-[12px] border border-[#B2DDFF] bg-[#EFF8FF] px-4 py-4 min-w-0"
             title="Still open — due date has not passed yet">
          <div class="text-[11px] font-bold text-[#175CD3]">Pending</div>
          <div class="text-[28px] font-bold text-[#026AA2] tabular-nums leading-none mt-2" x-text="rptSummary.pending"></div>
          <div class="text-[11px] text-[#175CD3] mt-2 leading-snug">Still open · not past due yet</div>
        </div>
        <div class="rounded-[12px] border border-[#FEDF89] bg-[#FFFAEB] px-4 py-4 min-w-0"
             title="Already closed — but closed after the due date">
          <div class="text-[11px] font-bold text-[#B54708]">Late closed</div>
          <div class="text-[28px] font-bold text-[#B54708] tabular-nums leading-none mt-2" x-text="rptSummary.lateClosed"></div>
          <div class="text-[11px] text-[#B54708] mt-2 leading-snug">Already closed · was past due</div>
        </div>
        <div class="rounded-[12px] border border-[#E4E7EC] bg-white px-4 py-4 min-w-0" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)"
             title="Internal Usage created at 11:30 AM or later">
          <div class="text-[11px] font-bold text-[#667085]">Internal late</div>
          <div class="text-[28px] font-bold tabular-nums leading-none mt-2"
               :class="rptSummary.internalLateStart?'text-[#B54708]':'text-[#172B3A]'"
               x-text="rptSummary.internalLateStart"></div>
          <div class="text-[11px] text-[#667085] mt-2 leading-snug">Internal created at/after 11:30 AM</div>
        </div>
        <div class="rounded-[12px] border border-[#E4E7EC] bg-white px-4 py-4 min-w-0" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)"
             title="Total inquiries created in this period">
          <div class="text-[11px] font-bold text-[#667085]">Created</div>
          <div class="text-[28px] font-bold text-[#172B3A] tabular-nums leading-none mt-2" x-text="rptSummary.total"></div>
          <div class="text-[11px] text-[#667085] mt-2 leading-snug"
               x-text="rptSummary.closeSample ? ('Avg close ' + rptSummary.avgCloseLabel) : (rptSummary.closed + ' closed in period')"></div>
        </div>
      </div>

      <!-- Performance pie + volume -->
      <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <div class="lg:col-span-2 bg-white border border-[#E4E7EC] rounded-[12px] p-5" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="mb-3">
            <div class="text-[13px] font-bold text-[#172B3A]">Performance mix</div>
            <div class="text-[11px] text-[#667085] mt-0.5">Share of inquiries in this period</div>
          </div>
          <template x-if="rptPerfPie.total===0">
            <div class="h-[220px] flex items-center justify-center text-[12px] text-[#667085]">No inquiries in this period</div>
          </template>
          <div x-show="rptPerfPie.total>0" x-cloak class="flex flex-col sm:flex-row items-center gap-4">
            <div class="relative shrink-0" style="width:180px;height:180px">
              <canvas id="rpt-perf-chart" width="180" height="180"></canvas>
              <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                <div class="text-[22px] font-bold text-[#172B3A] tabular-nums leading-none" x-text="rptPerfPie.total"></div>
                <div class="text-[10px] font-semibold text-[#98A2B3] mt-1">total</div>
              </div>
            </div>
            <div class="flex-1 w-full space-y-2 min-w-0">
              <template x-for="slice in rptPerfPie.slices" :key="'pie-'+slice.key">
                <div class="flex items-center gap-2.5">
                  <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:'+slice.color"></span>
                  <span class="text-[12px] font-semibold text-[#344054] flex-1 truncate" x-text="slice.label"></span>
                  <span class="text-[12px] font-bold text-[#172B3A] tabular-nums" x-text="slice.value"></span>
                  <span class="text-[11px] font-semibold text-[#98A2B3] tabular-nums w-9 text-right" x-text="slice.pct+'%'"></span>
                </div>
              </template>
            </div>
          </div>
        </div>

        <div class="lg:col-span-3 bg-white border border-[#E4E7EC] rounded-[12px] p-5" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div class="min-w-0">
              <div class="text-[13px] font-bold text-[#172B3A]">Inquiry volume</div>
              <div class="text-[11px] text-[#667085] mt-0.5">
                <span x-text="rptVolumeBucketHint ? (rptVolumeBucketHint + ' bars') : 'Volume bars'"></span>
                · created · closed · overdue
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
              <select x-model="rptVolumeBucket"
                      class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054] cursor-pointer"
                      title="Bar grouping">
                <option value="auto">Auto</option>
                <option value="day">Daily</option>
                <option value="week">Weekly</option>
                <option value="month">Monthly</option>
                <option value="quarter">Quarterly</option>
                <option value="year">Yearly</option>
              </select>
              <div class="flex items-center gap-3 text-[10px] font-semibold text-[#667085]">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#1268F3]"></span>Created</span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#16803C]"></span>Closed</span>
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-[#B42318]"></span>Overdue</span>
              </div>
            </div>
          </div>
          <template x-if="rptVolumeSeries.length===0">
            <div class="h-[220px] flex items-center justify-center text-[12px] text-[#667085]">No inquiries in this period</div>
          </template>
          <div x-show="rptVolumeSeries.length>0" class="relative" style="height:220px">
            <canvas id="rpt-volume-chart"></canvas>
          </div>
        </div>
      </div>

      <!-- Overall team table (secondary) -->
      <template x-if="isAdmin && rptShowOverall && !rptUser">
        <div class="bg-white border border-[#E4E7EC] rounded-[12px]" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="px-5 py-3.5 border-b border-[#E4E7EC] flex flex-wrap items-center justify-between gap-2">
            <div>
              <div class="text-[13px] font-bold text-[#172B3A]">Team performance</div>
              <div class="text-[11px] text-[#667085] mt-0.5">Click a member to open their full report</div>
            </div>
            <label class="flex items-center gap-1.5 text-[10px] font-semibold text-[#667085]">
              Sort
              <select x-model="rptSort"
                      class="text-[11px] font-semibold border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 bg-white text-[#344054] cursor-pointer">
                <option value="risk">Most at risk</option>
                <option value="overdue">Most overdue</option>
                <option value="avgclose">Avg close time</option>
                <option value="ontime">On-time %</option>
                <option value="close">Close rate</option>
                <option value="name">Name</option>
              </select>
            </label>
          </div>
          <div class="report-table-wrap">
            <table class="report-table report-performance" aria-label="Team performance">
              <thead>
                <tr>
                  <th scope="col">Member</th>
                  <th scope="col">Created</th>
                  <th scope="col">Pending</th>
                  <th scope="col">Overdue</th>
                  <th scope="col">Late closed</th>
                  <th scope="col">Avg close</th>
                  <th scope="col">Overdue hrs</th>
                  <th scope="col">Pending hrs</th>
                </tr>
              </thead>
              <tbody>
                <template x-if="rptTeamStats.length===0">
                  <tr><td colspan="8" class="report-empty">No inquiries in this period</td></tr>
                </template>
                <template x-for="emp in rptTeamStats" :key="'tp-'+emp.name">
                  <tr class="border-b border-[#E4E7EC] last:border-0 hover:bg-[#F5F8FF] cursor-pointer transition-colors"
                      @click="openRptUser(emp.name)">
                    <td><button type="button" class="report-link" @click.stop="openRptUser(emp.name)" x-text="emp.name"></button></td>
                    <td class="px-3 py-3 text-center font-bold text-[#172B3A] tabular-nums" x-text="emp.inqs"></td>
                    <td class="px-3 py-3 text-center font-semibold text-[#026AA2] tabular-nums" x-text="emp.pending||'—'"></td>
                    <td class="px-3 py-3 text-center font-semibold tabular-nums"
                        :class="emp.tasksOD?'text-[#B42318]':'text-[#667085]'" x-text="emp.tasksOD||'—'"></td>
                    <td class="px-3 py-3 text-center font-semibold tabular-nums"
                        :class="emp.lateClosed?'text-[#B54708]':'text-[#667085]'" x-text="emp.lateClosed||'—'"></td>
                    <td class="px-3 py-3 text-center font-semibold text-[#172B3A] tabular-nums" x-text="emp.avgCloseLabel"></td>
                    <td class="px-3 py-3 text-center font-semibold tabular-nums"
                        :class="emp.overdueHrs?'text-[#B42318]':'text-[#667085]'" x-text="emp.overdueHrsLabel"></td>
                    <td class="px-5 py-3 text-right font-semibold text-[#026AA2] tabular-nums" x-text="emp.pendingHrsLabel"></td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>
      </template>

    </div>
  </template>

</div><!-- /reports -->
