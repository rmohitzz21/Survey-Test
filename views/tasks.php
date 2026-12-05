    <!-- ── MY TASKS VIEW ──────────────────────────────────────────────────── -->
    <div x-show="view==='tasks'" x-cloak>

      <!-- Tabs: To Me / By Me -->
      <div class="flex items-center gap-2 mb-4">
        <button @click="taskViewFilter='to_me'"
                class="flex items-center gap-1.5 text-[12px] font-bold px-3.5 py-2 rounded-[8px] border transition-colors"
                :class="taskViewFilter==='to_me' ? 'bg-[#1268F3] border-[#1268F3] text-white' : 'bg-white border-[#E4E7EC] text-[#344054] hover:border-[#1268F3]'">
          Assigned to Me
          <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full"
                :class="taskViewFilter==='to_me' ? 'bg-white/20 text-white' : 'bg-[#F2F4F7] text-[#667085]'"
                x-text="tasksAssignedToMe.length"></span>
        </button>
        <button @click="taskViewFilter='by_me'"
                class="flex items-center gap-1.5 text-[12px] font-bold px-3.5 py-2 rounded-[8px] border transition-colors"
                :class="taskViewFilter==='by_me' ? 'bg-[#1268F3] border-[#1268F3] text-white' : 'bg-white border-[#E4E7EC] text-[#344054] hover:border-[#1268F3]'">
          Assigned by Me
          <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full"
                :class="taskViewFilter==='by_me' ? 'bg-white/20 text-white' : 'bg-[#F2F4F7] text-[#667085]'"
                x-text="tasksAssignedByMe.length"></span>
        </button>
      </div>

      <template x-if="myTasks.length===0">
        <div class="flex flex-col items-center justify-center bg-white border border-dashed border-[#E4E7EC] rounded-[12px] text-center" style="padding:60px 40px">
          <svg class="w-10 h-10 text-[#D1D9E6] mb-3"><use href="#icon-check-circle"/></svg>
          <div class="text-[15px] font-bold text-[#344054] mb-1" x-text="taskViewFilter==='to_me' ? 'No open tasks' : 'You haven\'t assigned anyone a task'"></div>
          <div class="text-[13px] text-[#667085]" x-text="taskViewFilter==='to_me' ? 'All steps are completed or none assigned to you yet.' : 'Tasks you hand off to others will show up here until they\'re done.'"></div>
        </div>
      </template>
      <template x-if="myTasks.length>0">
        <div class="space-y-5">
         <template x-for="g in myTaskGroups" :key="g.key">
          <div>
            <!-- Group heading doubles as the fold control the count lives here rather than in a
                 tile, so there is exactly one place that says how many are late. -->
            <button type="button" @click="toggleTaskGroup(g.key)" class="flex items-center gap-2 w-full mb-2 text-left">
              <svg class="w-3 h-3 text-[#98A2B3]" style="transition:transform .15s"
                   :style="taskGroupsClosed.includes(g.key) ? 'transform:rotate(-90deg)' : ''"><use href="#icon-chevron-down"/></svg>
              <span class="text-[11px] font-extrabold uppercase tracking-[0.05em]"
                    :class="{ 'text-[#B42318]': g.key==='overdue', 'text-[#B54708]': g.key==='today',
                              'text-[#175CD3]': g.key==='upcoming', 'text-[#667085]': g.key==='none' }"
                    x-text="g.label"></span>
              <span class="text-[10px] font-bold text-[#667085] bg-[#F2F4F7] rounded-full px-1.5 py-0.5" x-text="g.items.length"></span>
              <span class="flex-1 border-t border-[#E4E7EC]"></span>
            </button>

            <div x-show="!taskGroupsClosed.includes(g.key)"
                 class="bg-white rounded-[10px] border border-[#E4E7EC]" style="overflow:hidden;box-shadow:0 1px 4px rgba(7,29,43,0.04)">
              <template x-for="(t, ti) in g.items" :key="t.inq.id+'-'+t.step.id">
                <!-- One task = one row. Lateness is said once in the due chip; the left bar only
                     echoes it as colour, and the row itself stays a single scannable line. -->
                <div class="task-row flex items-center gap-3 px-4 py-2.5 cursor-pointer"
                     :style="ti ? 'border-top:1px solid '+(darkMode?'#232A33':'#F2F4F7') : ''"
                     @click="goToInquiry(t.inq, t.step.id)">

                  <span class="shrink-0" style="width:3px;height:30px;border-radius:2px"
                        :style="'background:'+({overdue:'#B42318',today:'#B54708',upcoming:'#1268F3',none:'#D1D9E6'}[stepDueState(t.step)])"></span>

                  <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="text-[11px] font-extrabold text-[#1268F3] shrink-0" :title="t.inq.id" x-text="shortInqId(t.inq.id)"></span>
                      <span class="text-[12px] font-bold text-[#172B3A] truncate" x-text="t.inq.client"></span>
                      <span x-show="t.inq.company && t.inq.company!==t.inq.client"
                            class="text-[11px] text-[#667085] truncate" x-text="'· '+t.inq.company"></span>
                    </div>
                    <div class="text-[11px] text-[#667085] truncate mt-0.5" x-text="stripHtml(t.step.instruction)"></div>
                  </div>

                  <div class="task-row-meta flex items-center gap-2 shrink-0">
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-[5px] whitespace-nowrap"
                          :class="{ 'bg-[#FEF3F2] text-[#B42318]': stepDueState(t.step)==='overdue',
                                    'bg-[#FFFAEB] text-[#B54708]': stepDueState(t.step)==='today',
                                    'bg-[#F2F4F7] text-[#667085]': stepDueState(t.step)==='upcoming' || stepDueState(t.step)==='none' }">
                      <svg class="w-3 h-3 shrink-0"><use href="#icon-calendar"/></svg>
                      <span x-text="stepDueLabel(t.step)"></span>
                      <span x-show="stepDueTime(t.step)" class="font-semibold" x-text="stepDueTime(t.step)"></span>
                    </span>
                    <span class="inline-flex items-center rounded-[5px] font-bold whitespace-nowrap px-2 py-0.5 text-[10px]"
                          :class="stepStatusClass(t.step.status)" x-text="t.step.status"></span>
                    <span class="task-row-who text-[11px] text-[#667085] whitespace-nowrap"
                          x-text="(taskViewFilter==='to_me' ? 'from ' : 'with ') + (taskViewFilter==='to_me' ? t.step.assigned_by : t.step.assigned_to)"></span>
                    <svg class="w-3.5 h-3.5 text-[#D1D9E6] shrink-0"><use href="#icon-chevron-right"/></svg>
                  </div>

                </div>
              </template>
            </div>
          </div>
         </template>
        </div>
      </template>
    </div>
