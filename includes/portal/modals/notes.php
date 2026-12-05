<!-- Note Details Modal -->
<div x-show="noteViewFor" x-cloak @click.self="noteViewFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full flex flex-col" style="max-width:640px;max-height:90vh;box-shadow:0 20px 60px rgba(7,29,43,0.18)">
    <div class="flex items-start justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div class="min-w-0">
        <h2 class="sp-note-title text-[16px] font-bold text-white leading-snug" x-text="noteViewFor?.title"></h2>
        <p class="text-[11px] mt-0.5 tabular-nums" style="color:rgba(255,255,255,0.55)" x-text="noteViewFor?._time"></p>
      </div>
      <button @click="noteViewFor=null" class="hover:text-white transition-colors ml-4 text-xl shrink-0" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1 p-5">
      <div class="sp-note-body text-[13px] text-[#344054] leading-relaxed" x-text="noteViewFor?.body"></div>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="noteViewFor=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Close</button>
      <button @click="startEditNote(noteViewFor); noteViewFor=null"
              class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors">Edit note</button>
    </div>
  </div>
</div>

