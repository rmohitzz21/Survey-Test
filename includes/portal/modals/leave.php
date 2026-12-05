<!-- Decline Leave Modal -->
<div x-show="leaveRejectFor" x-cloak @click.self="leaveRejectFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[420px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18)">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 class="text-[16px] font-bold text-white leading-tight">Decline leave</h2>
        <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.55)" x-text="leaveRejectFor ? (leaveRejectFor.name+' · '+leaveDateLabel(leaveRejectFor)) : ''"></p>
      </div>
      <button @click="leaveRejectFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="p-5">
      <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Note <span class="font-normal normal-case text-[#98A2B3]">(optional)</span></label>
      <textarea x-model="leaveRejectNote" rows="3" placeholder="Reason for declining, if you want to share one…"
                class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="leaveRejectFor=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Back</button>
      <button @click="decideLeave(leaveRejectFor,'rejected')" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#B42318] text-white hover:bg-[#912018] transition-colors">Decline request</button>
    </div>
  </div>
</div>

