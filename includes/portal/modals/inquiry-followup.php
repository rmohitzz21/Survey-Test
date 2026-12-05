<!-- Schedule Follow-up Modal -->
<template x-if="fuOpenFor">
<div @click.self="fuOpenFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[580px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background:rgba(18,104,243,0.25)">
          <svg class="w-4 h-4 text-[#B8CCED]"><use href="#icon-bell"/></svg>
        </div>
        <div>
          <h2 class="text-[16px] font-bold text-white leading-tight">Schedule Follow-up</h2>
          <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.55)" x-text="fuOpenFor?(fuOpenFor.id+' · '+fuOpenFor.client):''"></p>
        </div>
      </div>
      <button @click="fuOpenFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1 p-5 space-y-4">
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Note <span class="text-[#B42318]">*</span></label>
        <input x-model="fuForm.note" type="text" placeholder="e.g. Call client for proposal feedback"
               class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Date <span class="text-[#B42318]">*</span></label>
          <input x-model="fuForm.date" type="date"
                 class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white">
        </div>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Time <span class="font-normal normal-case text-[#B8CCED]">(optional)</span></label>
          <input x-model="fuForm.time" type="time"
                 class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white">
        </div>
      </div>
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Assigned To</label>
        <select x-model="fuForm.assignedTo"
                class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer">
          <option value="">Me (<?= htmlspecialchars($user['name']) ?>)</option>
          <template x-for="a in assignableAccounts.filter(a=>!a._isMe)" :key="a.id">
            <option :value="a.name" x-text="a.name"></option>
          </template>
        </select>
      </div>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="fuOpenFor=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Cancel</button>
      <button @click="addFollowUp(fuOpenFor)" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5">
        Schedule <svg class="w-3 h-3"><use href="#icon-arrow-right"/></svg>
      </button>
    </div>
  </div>
</div>
</template>

