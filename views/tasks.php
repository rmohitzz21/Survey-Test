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

            <div x-show="!taskGroupsClosed.includes(g.key)" class="my-task-grid-wrap">
              <table class="my-task-grid" :aria-label="g.label + ' tasks'">
                <thead>
                  <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Client</th>
                    <th scope="col">Company</th>
                    <th scope="col">Task Instruction</th>
                    <th scope="col">Due</th>
                    <th scope="col">Status</th>
                    <th scope="col" x-text="taskViewFilter==='to_me' ? 'Assigned By' : 'Assigned To'"></th>
                  </tr>
                </thead>
                <tbody>
                  <template x-for="t in g.items" :key="t.inq.id+'-'+t.step.id">
                    <tr @click="goToInquiry(t.inq, t.step.id)">
                      <td><button type="button" class="my-task-id" @click.stop="goToInquiry(t.inq, t.step.id)"
                                  :title="t.inq.id" :aria-label="'Open task: ' + stripHtml(t.step.instruction || '')"
                                  x-text="t.inq.internal_task_code || shortInqId(t.inq.id)"></button></td>
                      <td x-text="t.inq.client || '—'"></td>
                      <td x-text="t.inq.company || '—'"></td>
                      <td :title="stripHtml(t.step.instruction || '')" x-text="stripHtml(t.step.instruction || '') || '—'"></td>
                      <td class="my-task-due" :data-state="stepDueState(t.step)">
                        <span x-text="[stepDueLabel(t.step), stepDueTime(t.step)].filter(Boolean).join(' ')"></span>
                      </td>
                      <td x-text="t.step.status"></td>
                      <td x-text="(taskViewFilter==='to_me' ? t.step.assigned_by : t.step.assigned_to) || '—'"></td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
         </template>
        </div>
      </template>
    </div>
