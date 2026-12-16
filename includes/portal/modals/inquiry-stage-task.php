<!-- Stage Update Modal -->
<div x-show="stageUpdateFor" x-cloak @click.self="stageUpdateFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[900px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <!-- Dark header -->
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 class="text-[17px] font-bold text-white leading-tight" x-text="stageUpdateFor?(stageUpdateFor.id+' Update Inquiry Stage'):'Update Stage'"></h2>
        <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.6)" x-text="stageUpdateFor?(stageUpdateFor.client+' · '+stageUpdateFor.company):''"></p>
      </div>
      <button @click="stageUpdateFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <!-- Body -->
    <div class="overflow-y-auto flex-1 p-5 space-y-5">

      <!-- Stage Pipeline Stepper -->
      <div class="bg-[#F8FAFC] rounded-[10px] p-4">
        <div class="flex items-start">
          <template x-for="s in [1,2,3,4,5]" :key="s">
            <div class="flex items-start flex-1 last:flex-none">
              <div class="flex flex-col items-center gap-1 shrink-0">
                <!-- read-only: position follows the chosen Stage Type, it is not clicked directly -->
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[12px] font-extrabold transition-colors"
                  :class="stageForm.stageNum > s ? 'bg-[#16803C] text-white' : stageForm.stageNum === s ? 'bg-[#1268F3] text-white' : 'bg-[#E4E7EC] text-[#667085]'"
                  x-text="s"></div>
                <span class="text-[9px] font-bold text-center leading-tight w-14"
                  :class="stageForm.stageNum >= s ? 'text-[#172B3A]' : 'text-[#B8CCED]'"
                  x-text="['Inquiry','Communication','Decision','Execution','Closed'][s-1]"></span>
              </div>
              <div x-show="s < 5" class="flex-1 h-[2px] mt-4 mx-1 rounded-full transition-colors"
                :class="stageForm.stageNum > s ? 'bg-[#16803C]' : 'bg-[#E4E7EC]'"></div>
            </div>
          </template>
        </div>
      </div>

      <!-- Stage + Type selectors -->
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Project Status *</label>
          <select x-model="stageForm.projectStatus" @change="onProjectStatusInStage()"
            class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white cursor-pointer">
            <template x-for="opt in projectStatusOptions(stageUpdateFor)" :key="'st-'+opt">
              <option :value="opt" x-text="opt"></option>
            </template>
          </select>
          <p class="text-[10px] text-[#98A2B3] mt-0.5"
             x-text="stageForm.projectStatus==='Closed'
                     ? 'Requires all tasks Done/Cancelled. Drops off overdue counts.'
                     : (stageForm.projectStatus==='Invoiced' ? 'Counts as closed for dashboard stats.' : 'Open pipeline — Active or Hold.')"></p>
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Stage Type *</label>
          <select x-model="stageForm.stageStep" @change="syncStageNum()"
            class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none bg-white cursor-pointer"
            :class="stageForm.stageStep ? 'border-[#E4E7EC] focus:border-[#1268F3]' : 'border-[#E4E7EC] focus:border-[#1268F3]'">
            <option value="">Select type</option>
            <template x-for="opt in currentStageSteps" :key="opt">
              <option :value="opt" x-text="opt"></option>
            </template>
          </select>
          <p class="text-[10px] text-[#98A2B3] mt-0.5"
             x-text="currentStageSteps.length+' '+(isClosedProjectStatus(stageForm.projectStatus)?'closing':'open')+' type'+(currentStageSteps.length===1?'':'s')+' available'"></p>
        </div>

        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Expected Delivery Date</label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-[#98A2B3]"><svg xmlns="http://www.w3.org/2000/svg" class="w-[14px] h-[14px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
            <input type="text" placeholder="Select date" class="hidden" x-init="_fpDate($el,()=>stageForm.deliveryDate,v=>stageForm.deliveryDate=v,'stageForm.deliveryDate')" />
          </div>
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Next Follow-up Date</label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-[#98A2B3]"><svg xmlns="http://www.w3.org/2000/svg" class="w-[14px] h-[14px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
            <input type="text" placeholder="Select date" class="hidden" x-init="_fpDate($el,()=>stageForm.followUpDate,v=>stageForm.followUpDate=v,'stageForm.followUpDate')" />
          </div>
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Proposal Value (₹)</label>
          <input type="number" x-model="stageForm.proposalValue" placeholder="e.g. 325000" class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Final Project Value (₹)</label>
          <input type="number" x-model="stageForm.finalValue" placeholder="e.g. 325000" class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
        </div>
        <div class="col-span-2">
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Stage Remark</label>
          <textarea x-model="stageForm.remark" rows="2" placeholder="What changed? Notes for the team…" class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
        </div>
        <div class="col-span-2">
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Final Updated Status <span class="text-[#B42318]">*</span></label>
          <textarea x-model="stageForm.finalRemark" rows="2" :class="stageForm._finalRemarkErr ? 'border-[#B42318]' : 'border-[#E4E7EC]'" @input="if(stageForm.finalRemark.trim()) stageForm._finalRemarkErr=false" class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
          <p x-show="stageForm._finalRemarkErr" class="text-[10px] font-semibold text-[#B42318] mt-0.5">Final Updated Status is required.</p>
        </div>
      </div>
      <!-- Stage Change History -->
      <div>
        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] pb-1.5 border-b border-[#E4E7EC] mb-3">Stage Change History</div>
        <div class="overflow-y-auto space-y-1.5" style="max-height:180px">
          <template x-for="(h,i) in (stageUpdateFor?.history||[])" :key="i">
            <div class="flex items-center gap-3 px-3 py-2 rounded-[8px] bg-[#F8FAFC] border border-[#E4E7EC] text-[11px]">
              <!-- Ownership first, then the Stage Type it moved to, so no detail is lost -->
              <span class="inline-flex items-center rounded-full font-extrabold whitespace-nowrap px-2.5 py-[3px] text-[10px] shrink-0"
                    :class="isClosed(h)?'bg-[#ECFDF3] text-[#16803C]':'bg-[#EFF8FF] text-[#1268F3]'"
                    x-text="isClosed(h)?'Closed':'Open'"></span>
              <span class="font-semibold text-[#344054] shrink-0" x-text="h.outcome"></span>
              <span class="font-semibold text-[#172B3A] shrink-0" x-text="h.by_user"></span>
              <span class="text-[#667085] shrink-0" x-text="h.date"></span>
              <span class="text-[#667085] flex-1 truncate" x-text="h.remark"></span>
            </div>
          </template>
        </div>
      </div>
    </div>
    <!-- Footer -->
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="stageUpdateFor=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Cancel</button>
      <button @click="saveStageUpdate()" :disabled="_stageSaving" class="flex items-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors disabled:opacity-60">
        <span x-text="_stageSaving?'Saving…':'Save Changes'"></span>
        <svg x-show="!_stageSaving" class="w-3 h-3"><use href="#icon-arrow-right"/></svg>
      </button>
    </div>
  </div>
</div>

<!-- Add Task Modal -->
<div x-show="addTaskFor" x-cloak @click.self="addTaskFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[700px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 class="text-[17px] font-bold text-white leading-tight">Add Team / New Task</h2>
        <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.6)" x-text="addTaskFor?(addTaskFor.id+' · '+addTaskFor.client):''"></p>
      </div>
      <button @click="addTaskFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1 p-5">
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Assigned By</label>
          <input type="text" :value="currentUser" readonly class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none bg-[#F7F8FA] text-[#667085] cursor-not-allowed" />
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Assign To *</label>
          <?php
            $spApModel = 'taskForm.assignedTo';
            $spApError = 'taskForm.errors.assignedTo';
            require __DIR__ . '/../_part_assignee_picker.php';
          ?>
          <p x-show="taskForm.errors.assignedTo" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="taskForm.errors.assignedTo"></p>
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Due Date *</label>
          <template x-if="addTaskFor && addTaskFor.inquiry_type==='Internal Usage'">
            <div>
              <div class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-[#F7F8FA] text-[#344054] font-semibold flex items-center gap-2">
                <svg class="w-3.5 h-3.5 text-[#98A2B3]"><use href="#icon-calendar"/></svg>
                <span x-text="todayLabel()"></span>
                <span class="text-[10px] font-bold text-[#175CD3] bg-[#EEF4FF] rounded-full px-2 py-0.5 ml-auto">Today only</span>
              </div>
              <p class="text-[10px] text-[#667085] mt-1">Internal inquiry — task must be due today.</p>
            </div>
          </template>
          <template x-if="!addTaskFor || addTaskFor.inquiry_type!=='Internal Usage'">
            <div class="relative">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-[#98A2B3]"><svg xmlns="http://www.w3.org/2000/svg" class="w-[14px] h-[14px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
              <input type="text" placeholder="Select date" class="hidden" x-init="_fpDate($el,()=>taskForm.due,v=>taskForm.due=v,'taskForm.due',false,{minDate:'today'})" />
            </div>
          </template>
          <p x-show="taskForm.errors.due" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="taskForm.errors.due"></p>
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Due Time (IST) *</label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-[#98A2B3]"><svg class="w-[14px] h-[14px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
            <input type="time" step="60" aria-label="Due time"
              :class="taskForm.errors.dueTime ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              class="w-full text-[13px] border rounded-[8px] pl-9 pr-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white text-[#344054] cursor-pointer caret-transparent"
              x-model="taskForm.dueTime" @input="delete taskForm.errors.dueTime" />
          </div>
          <p x-show="taskForm.errors.dueTime" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="taskForm.errors.dueTime"></p>
        </div>
        <div class="col-span-2">
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Task Instruction *</label>
          <div :class="taskForm.errors.instruction ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
               class="border rounded-[8px] overflow-hidden focus-within:border-[#1268F3] transition-colors bg-white">
            <div class="flex items-center gap-0.5 px-2 py-1.5 border-b border-[#E4E7EC] bg-[#F8FAFC]">
              <button type="button" @mousedown.prevent="document.execCommand('bold')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] font-extrabold text-[#344054] hover:bg-[#E4E7EC] transition-colors">B</button>
              <button type="button" @mousedown.prevent="document.execCommand('italic')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] italic text-[#344054] hover:bg-[#E4E7EC] transition-colors">I</button>
              <button type="button" @mousedown.prevent="document.execCommand('underline')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] underline text-[#344054] hover:bg-[#E4E7EC] transition-colors">U</button>
              <span class="w-px h-4 bg-[#E4E7EC] mx-1"></span>
              <button type="button" @mousedown.prevent="document.execCommand('insertUnorderedList')" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">• List</button>
              <button type="button" @mousedown.prevent="document.execCommand('insertOrderedList')" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">1. List</button>
              <span class="w-px h-4 bg-[#E4E7EC] mx-1"></span>
              <button type="button" @mousedown.prevent="const u=prompt('Enter link URL:');if(u)document.execCommand('createLink',false,u)" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Link</button>
              <button type="button" @mousedown.prevent="$refs.taskInstrEd.innerHTML='';taskForm.instruction='';delete taskForm.errors.instruction" class="px-2 h-7 flex items-center rounded text-[12px] text-[#B42318] hover:bg-[#FEF3F2] transition-colors">Clear</button>
            </div>
            <div contenteditable="true" x-ref="taskInstrEd"
                 x-init="$el.innerHTML=taskForm.instruction||'';$el.addEventListener('input',()=>{taskForm.instruction=$el.innerHTML;if(stripHtml(taskForm.instruction).trim())delete taskForm.errors.instruction});$watch('addTaskFor',()=>{$nextTick(()=>{$el.innerHTML=taskForm.instruction||''})})"
                 @drop.prevent
                 data-placeholder="Describe what needs to be done, or paste email chain…"
                 class="min-h-[130px] p-3 text-[13px] text-[#172B3A] focus:outline-none leading-relaxed rich-editor"></div>
          </div>
          <p x-show="taskForm.errors.instruction" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="taskForm.errors.instruction"></p>
        </div>
        <div class="col-span-2">
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Attachments</label>
          <input type="file" multiple x-ref="taskFiles" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.zip,.csv,.txt"
            class="w-full text-[12px] text-[#344054] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white file:mr-3 file:text-[11px] file:font-bold file:border-0 file:rounded-[6px] file:bg-[#EEF4FF] file:text-[#175CD3] file:px-2.5 file:py-1 file:cursor-pointer cursor-pointer" />
          <div class="text-[10px] text-[#B8CCED] mt-1">PDF, Word, Excel, images, ZIP max 10 MB each</div>
        </div>
      </div>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="addTaskFor=null" :disabled="_taskSaving" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors disabled:opacity-50">Cancel</button>
      <button type="button" @click="saveTask()" :disabled="_taskSaving" class="flex items-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
        <template x-if="_taskSaving">
          <svg class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
        </template>
        <span x-text="_taskSaving ? 'Saving…' : 'Add Task'"></span>
        <svg x-show="!_taskSaving" class="w-3 h-3"><use href="#icon-arrow-right"/></svg>
      </button>
    </div>
  </div>
</div>

<!-- Admin Remark Modal -->
<template x-if="adminRemarkFor">
<div @click.self="adminRemarkFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[580px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background:rgba(181,71,8,0.25)">
          <svg class="w-4 h-4" style="color:#FBBF24"><use href="#icon-shield-check"/></svg>
        </div>
        <div>
          <h2 class="text-[16px] font-bold text-white leading-tight">Admin Remark</h2>
          <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.55)" x-text="adminRemarkFor?(adminRemarkFor.id+' · '+adminRemarkFor.client):''"></p>
        </div>
      </div>
      <button @click="adminRemarkFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1 p-5">
      <p class="text-[11px] text-[#B54708] mb-2">Visible to all members of this inquiry.</p>
      <textarea x-model="adminRemarkFor._adminRemark" rows="5"
                placeholder="Add a remark visible to everyone involved in this inquiry…"
                @keydown.ctrl.enter="saveAdminRemark(adminRemarkFor)"
                class="w-full text-[13px] text-[#172B3A] bg-white border border-[#FDE68A] rounded-[8px] px-3 py-2 resize-none focus:outline-none focus:border-[#F59E0B] placeholder:text-[#D1D9E6]"></textarea>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="adminRemarkFor=null" :disabled="adminRemarkFor && adminRemarkFor._adminRemarkSaving" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors disabled:opacity-50">Cancel</button>
      <button type="button" @click="saveAdminRemark(adminRemarkFor)" :disabled="adminRemarkFor && adminRemarkFor._adminRemarkSaving" class="flex items-center justify-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#B54708] text-white hover:bg-[#B42318] transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
        <svg x-show="adminRemarkFor && adminRemarkFor._adminRemarkSaving" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
        <span x-text="adminRemarkFor && adminRemarkFor._adminRemarkSaving ? 'Saving…' : 'Save Remark'"></span>
      </button>
    </div>
  </div>
</div>
</template>

<!-- Team Remark Modal -->
<template x-if="teamRemarkFor">
<div @click.self="teamRemarkFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[580px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background:rgba(18,104,243,0.25)">
          <svg class="w-4 h-4" style="color:#60A5FA"><use href="#icon-message-circle"/></svg>
        </div>
        <div>
          <h2 class="text-[16px] font-bold text-white leading-tight">Remark</h2>
          <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.55)" x-text="teamRemarkFor?(teamRemarkFor.id+' · '+teamRemarkFor.client):''"></p>
        </div>
      </div>
      <button @click="teamRemarkFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1 p-5">
      <p class="text-[11px] text-[#175CD3] mb-2">Visible to everyone on this inquiry, including <span class="font-bold" x-text="teamRemarkFor?.created_by"></span> who created it. Shown with your name attached.</p>
      <textarea x-model="teamRemarkFor._teamRemark" rows="5"
                placeholder="Add a remark for the inquiry creator and team…"
                @keydown.ctrl.enter="saveTeamRemark(teamRemarkFor)"
                class="w-full text-[13px] text-[#172B3A] bg-white border border-[#DBEAFE] rounded-[8px] px-3 py-2 resize-none focus:outline-none focus:border-[#1268F3] placeholder:text-[#D1D9E6]"></textarea>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="teamRemarkFor=null" :disabled="teamRemarkFor && teamRemarkFor._teamRemarkSaving" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors disabled:opacity-50">Cancel</button>
      <button type="button" @click="saveTeamRemark(teamRemarkFor)" :disabled="teamRemarkFor && teamRemarkFor._teamRemarkSaving" class="flex items-center justify-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
        <svg x-show="teamRemarkFor && teamRemarkFor._teamRemarkSaving" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
        <span x-text="teamRemarkFor && teamRemarkFor._teamRemarkSaving ? 'Saving…' : 'Save Remark'"></span>
      </button>
    </div>
  </div>
</div>
</template>

