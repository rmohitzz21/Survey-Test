<!-- Reminders  Add Follow-up Modal -->
<div x-show="rmAddOpen" x-cloak @click.self="rmAddOpen=false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[700px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">

    <!-- Header -->
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 class="text-[16px] font-bold text-white leading-tight">Schedule Follow-up</h2>
        <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.55)">Select an inquiry and fill in the details below</p>
      </div>
      <button @click="rmAddOpen=false" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>

    <!-- Fields -->
    <div class="overflow-y-auto flex-1 p-5 space-y-4">

      <!-- Inquiry -->
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Inquiry <span class="text-[#B42318]">*</span></label>
        <div class="relative">
          <select x-model="rmAddForm.inquiryId"
                  class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 pr-8 py-2 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer">
            <option value="">Select inquiry…</option>
            <template x-for="iq in inquiries" :key="iq.id">
              <option :value="iq.id" x-text="iq.id+' · '+iq.client+(iq.company?' · '+iq.company:'')"></option>
            </template>
          </select>
          <svg class="w-3 h-3 absolute right-2.5 top-1/2 -translate-y-1/2 text-[#667085] pointer-events-none"><use href="#icon-chevron-down"/></svg>
        </div>
      </div>

      <!-- Note -->
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Note <span class="text-[#B42318]">*</span></label>
        <input x-model="rmAddForm.note" type="text"
               placeholder="e.g. Call client for proposal feedback"
               class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white">
      </div>

      <!-- Date + Time -->
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Date <span class="text-[#B42318]">*</span></label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-[#98A2B3]"><svg xmlns="http://www.w3.org/2000/svg" class="w-[14px] h-[14px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
            <input type="text" placeholder="Select date" class="hidden"
              x-init="_fpDate($el,()=>rmAddForm.date,v=>rmAddForm.date=v,'rmAddForm.date',false,{minDate:'today'})" />
          </div>
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Time <span class="font-normal normal-case text-[#B8CCED]">(optional)</span></label>
          <input x-model="rmAddForm.time" type="time"
                 class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white">
        </div>
      </div>

      <!-- Assigned To -->
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Assigned To</label>
        <div class="relative">
          <select x-model="rmAddForm.assignedTo"
                  class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer">
            <option value="">Me (<?= htmlspecialchars($user['name']) ?>)</option>
            <template x-for="a in assignableAccounts.filter(a=>!a._isMe)" :key="a.id">
              <option :value="a.name" x-text="a.name"></option>
            </template>
          </select>
          <svg class="w-3 h-3 absolute right-2.5 top-1/2 -translate-y-1/2 text-[#667085] pointer-events-none"><use href="#icon-chevron-down"/></svg>
        </div>
      </div>

      <div x-show="rmAddErr" class="text-[11px] text-[#B42318] font-semibold" x-text="rmAddErr"></div>
    </div>

    <!-- Footer -->
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="rmAddOpen=false" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Cancel</button>
      <button @click="rmAdd()" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5">
        Schedule <svg class="w-3 h-3"><use href="#icon-arrow-right"/></svg>
      </button>
    </div>

  </div>
</div>

