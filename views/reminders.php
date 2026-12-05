    <!-- ── REMINDERS VIEW ──────────────────────────────────────────────────── -->
    <div x-show="view==='reminders'" x-cloak>

      <div class="bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">

        <!-- Card header -->
        <div class="px-5 py-3.5 border-b border-[#E4E7EC] flex items-center justify-between gap-4">
          <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <span class="text-[14px] font-bold text-[#172B3A]">My Follow-ups</span>
            <span class="text-[11px] font-semibold text-[#98A2B3] tabular-nums" x-text="rmFiltered.length+' shown'"></span>
          </div>

          <div class="flex items-center gap-2">

            <!-- Filter dropdown (All / Today / Upcoming / Overdue) -->
            <div class="relative shrink-0" x-data="{open:false}">
              <button @click="open=!open" @click.outside="open=false"
                      class="flex items-center gap-2 pl-3 pr-2.5 py-1.5 rounded-[8px] border border-[#E4E7EC] bg-white text-[12px] font-semibold text-[#344054] hover:bg-[#F9FAFB] transition-colors"
                      style="min-width:136px">
                <span class="w-2 h-2 rounded-full shrink-0"
                      :class="{'bg-[#1268F3]':rmFilter==='today','bg-[#B42318]':rmFilter==='overdue','bg-[#667085]':rmFilter==='upcoming','bg-[#98A2B3]':rmFilter==='all'||rmFilter==='done'}"></span>
                <span class="flex-1 text-left"
                      x-text="rmFilter==='today'?'Today':rmFilter==='upcoming'?'Upcoming':rmFilter==='overdue'?'Overdue':'All'"></span>
                <span class="text-[11px] text-[#98A2B3] tabular-nums" x-text="rmFilter==='done'?rmMine.filter(f=>!f.completed).length:rmFiltered.length"></span>
                <svg class="w-3.5 h-3.5 text-[#98A2B3] transition-transform" :class="open?'rotate-180':''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
              </button>

              <div x-show="open" x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                   class="absolute right-0 top-full mt-1.5 bg-white border border-[#E4E7EC] rounded-[10px] py-1 z-30 w-44"
                   style="box-shadow:0 8px 24px rgba(7,29,43,0.10)">
                <template x-for="[key,label,dot] in [['all','All','#98A2B3'],['today','Today','#1268F3'],['upcoming','Upcoming','#667085'],['overdue','Overdue','#B42318']]" :key="key">
                  <button @click="rmFilter=key; open=false"
                          class="w-full flex items-center gap-2.5 px-3.5 py-2 text-[12px] font-semibold text-left transition-colors hover:bg-[#F9FAFB]"
                          :class="(rmFilter===key||(rmFilter==='done'&&key==='all')) ? 'text-[#172B3A] bg-[#F2F4F7]' : 'text-[#344054]'">
                    <span class="w-2 h-2 rounded-full shrink-0" :style="'background:'+dot"></span>
                    <span class="flex-1" x-text="label"></span>
                    <span class="text-[11px] text-[#98A2B3] tabular-nums"
                          x-text="key==='all'?rmMine.filter(f=>!f.completed).length:key==='today'?rmMine.filter(f=>!f.completed&&f.follow_up_date===new Date().toLocaleDateString('en-CA')).length:key==='upcoming'?rmMine.filter(f=>!f.completed&&f.follow_up_date>new Date().toLocaleDateString('en-CA')).length:rmMine.filter(f=>!f.completed&&f.follow_up_date<new Date().toLocaleDateString('en-CA')).length"></span>
                    <svg x-show="rmFilter===key||(rmFilter==='done'&&key==='all')" class="w-3 h-3 text-[#1268F3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                  </button>
                </template>
              </div>
            </div>

            <!-- History  standalone toggle CTA -->
            <button @click="rmFilter = rmFilter==='done' ? 'all' : 'done'"
                    class="shrink-0 flex items-center gap-1.5 px-3 py-1.5 rounded-[8px] text-[12px] font-semibold border transition-all"
                    :style="rmFilter==='done' ? 'background:#344054;border-color:#344054;color:#fff' : (darkMode ? 'background:#151B23;border-color:#2A323D;color:#93A0B4' : 'background:#fff;border-color:#E4E7EC;color:#667085')">
              <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              History
              <span class="text-[10px] font-extrabold tabular-nums px-1.5 py-0.5 rounded-full"
                    :style="rmFilter==='done' ? 'background:rgba(255,255,255,0.2);color:#fff' : (darkMode ? 'background:#232A33;color:#6B7685' : 'background:#F2F4F7;color:#98A2B3')"
                    x-text="rmMine.filter(f=>f.completed).length"></span>
            </button>

          </div>
        </div>

        <!-- Table -->
        <div class="sp-hscroll overflow-x-auto" x-show="rmFiltered.length>0">
          <table class="w-full min-w-[700px] border-collapse">
            <thead>
              <tr class="bg-[#F8FAFC]" style="border-bottom:2px solid #E4E7EC">
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3] w-[100px]">Priority</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3] w-[120px]">Date / Time</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3] w-[110px]">Inquiry</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]">Client</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3]">Note</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3] w-[120px]">Assigned To</th>
                <th class="px-5 py-3 text-left text-[10px] font-extrabold uppercase tracking-[0.07em] text-[#98A2B3] w-[90px]">Status</th>
              </tr>
            </thead>
            <tbody>
              <template x-for="fu in rmFiltered" :key="fu.id">
                <tr class="group transition-colors hover:bg-[#F9FAFB]"
                    style="border-bottom:1px solid #F2F4F7"
                    :style="fuStatus(fu)==='overdue'?(darkMode?'background:#241A1B':'background:#FFFAFA'):fuStatus(fu)==='today'?(darkMode?'background:#16223A':'background:#F5F8FF'):''">

                  <!-- Status -->
                  <td class="px-5 py-3.5">
                    <span class="inline-flex items-center gap-1 text-[10px] font-extrabold px-2.5 py-1 rounded-full whitespace-nowrap"
                          :class="fuStatus(fu)==='overdue'?'bg-[#FEF3F2] text-[#B42318]':fuStatus(fu)==='today'?'bg-[#EEF4FF] text-[#175CD3]':fuStatus(fu)==='upcoming'?'bg-[#F2F4F7] text-[#344054]':'bg-[#ECFDF3] text-[#16803C]'">
                      <span :class="fuStatus(fu)==='overdue'?'text-[#B42318]':fuStatus(fu)==='today'?'text-[#1268F3]':fuStatus(fu)==='upcoming'?'text-[#667085]':'text-[#16803C]'">●</span>
                      <span x-text="fuStatus(fu)==='overdue'?'Overdue':fuStatus(fu)==='today'?'Today':fuStatus(fu)==='upcoming'?'Upcoming':'Done'"></span>
                    </span>
                  </td>

                  <!-- Date / Time -->
                  <td class="px-5 py-3.5 whitespace-nowrap">
                    <div class="text-[12px] font-semibold text-[#344054]" x-text="fu.follow_up_date"></div>
                    <div x-show="fu.follow_up_time" class="text-[10px] text-[#98A2B3] mt-0.5" x-text="fuTimeLabel(fu.follow_up_time)"></div>
                  </td>

                  <!-- Inquiry -->
                  <td class="px-5 py-3.5 whitespace-nowrap">
                    <button @click="openFuInquiry(fu)" class="text-[12px] font-extrabold text-[#1268F3] hover:underline" :title="fu.inquiry_id" x-text="shortInqId(fu.inquiry_id)"></button>
                  </td>

                  <!-- Client -->
                  <td class="px-5 py-3.5">
                    <div class="text-[12px] font-semibold text-[#172B3A] truncate max-w-[140px]" x-text="fu.client||''"></div>
                    <div class="text-[10px] text-[#98A2B3] truncate max-w-[140px]" x-text="fu.company"></div>
                  </td>

                  <!-- Note -->
                  <td class="px-5 py-3.5">
                    <div class="text-[12px] text-[#344054] leading-snug max-w-[260px]"
                         :class="fu.completed?'line-through text-[#B8CCED]':''"
                         x-text="fu.note"></div>
                  </td>

                  <!-- Assigned To -->
                  <td class="px-5 py-3.5 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                      <div class="w-5 h-5 rounded-full bg-[#EEF4FF] flex items-center justify-center shrink-0">
                        <span class="text-[8px] font-extrabold text-[#175CD3]" x-text="fu.assigned_to.split(' ').slice(0,2).map(w=>w[0]).join('').toUpperCase()"></span>
                      </div>
                      <div>
                        <div class="text-[12px] text-[#344054]" x-text="fu.assigned_to"></div>
                        <div class="text-[10px] text-[#98A2B3]" x-text="fu.created_by===fu.assigned_to ? 'Self-assigned' : 'By: '+fu.created_by"></div>
                      </div>
                    </div>
                  </td>

                  <!-- Actions  only for the assignee -->
                  <td class="px-5 py-3.5 whitespace-nowrap">
                    <template x-if="!fu.completed && (fu.assigned_to===currentUser || fu.created_by===currentUser)">
                      <button @click="rmComplete(fu)"
                              class="inline-flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#ECFDF3] text-[#16803C] hover:bg-[#16803C] hover:text-white transition-colors">
                        <svg class="w-3 h-3"><use href="#icon-check-circle"/></svg> Done
                      </button>
                    </template>
                  </td>

                </tr>
              </template>
            </tbody>
          </table>
        </div>

        <!-- Empty state -->
        <div x-show="rmFiltered.length===0"
             class="flex flex-col items-center justify-center text-center px-6"
             style="min-height:260px">
          <div class="w-14 h-14 rounded-full bg-[#F2F4F7] flex items-center justify-center mb-4">
            <svg class="w-7 h-7 text-[#C4CAD4]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          </div>
          <div class="text-[14px] font-bold text-[#344054] mb-1"
               x-text="rmFilter==='all'?'No follow-ups yet':rmFilter==='done'?'No history yet':'No '+rmFilter+' follow-ups'"></div>
          <div class="text-[12px] text-[#667085] leading-relaxed" x-show="rmFilter==='all'">
            Click <span class="font-semibold text-[#344054]">Add Follow-up</span> to schedule one.
          </div>
          <button x-show="rmFilter!=='all'" @click="rmFilter='all'"
                  class="mt-3 text-[11px] font-bold px-3 py-1.5 rounded-[6px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors">
            Show all follow-ups
          </button>
        </div>

      </div>

    </div><!-- /reminders -->
