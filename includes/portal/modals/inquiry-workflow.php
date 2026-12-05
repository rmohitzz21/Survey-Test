<!-- ── Step File Upload Modal ──────────────────────────────────────────────── -->
<div x-show="_stepUploadFor" x-cloak
     @click.self="_stepUploadFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[380px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18)">

    <!-- Header  matches Schedule Follow-up exactly -->
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 class="text-[16px] font-bold text-white leading-tight">Upload Documents</h2>
        <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.55)">Attach files to this step</p>
      </div>
      <button @click="_stepUploadFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>

    <!-- Body -->
    <div class="p-4 space-y-2">

      <!-- Drop zone -->
      <label class="flex items-center gap-2.5 w-full border border-dashed border-[#D1D9E6] rounded-[8px] px-3 py-2.5 cursor-pointer hover:border-[#1268F3] hover:bg-[#F5F9FF] transition-colors"
             @dragover.prevent @drop.prevent="_stepUploadFiles=[..._stepUploadFiles,...Array.from($event.dataTransfer.files)]">
        <svg class="w-4 h-4 text-[#98A2B3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
        </svg>
        <span class="text-[13px] text-[#98A2B3]">Browse or drag & drop files…</span>
        <input type="file" class="sr-only" multiple
               accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.zip,.csv,.txt"
               @change="_stepUploadFiles=[..._stepUploadFiles,...Array.from($event.target.files)];$event.target.value=''">
      </label>

      <!-- Selected files -->
      <div x-show="_stepUploadFiles.length > 0" class="space-y-1 max-h-[130px] overflow-y-auto">
        <template x-for="(f,fi) in _stepUploadFiles" :key="fi">
          <div class="flex items-center gap-2 px-2.5 py-1.5 rounded-[6px] border border-[#E4E7EC] bg-[#F9FAFB]">
            <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-paperclip"/></svg>
            <span class="flex-1 truncate text-[12px] text-[#344054] font-semibold" x-text="f.name"></span>
            <span class="text-[10px] text-[#98A2B3] shrink-0" x-text="f.size>1048576?(f.size/1048576).toFixed(1)+'MB':(f.size/1024).toFixed(0)+'KB'"></span>
            <button @click="_stepUploadFiles=_stepUploadFiles.filter((_,i)=>i!==fi)"
                    class="w-4 h-4 flex items-center justify-center rounded text-[#98A2B3] hover:bg-[#FEF3F2] hover:text-[#B42318] transition-colors text-[10px] font-bold shrink-0">✕</button>
          </div>
        </template>
      </div>

    </div>

    <!-- Footer  matches Schedule Follow-up exactly -->
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="_stepUploadFor=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Cancel</button>
      <button @click="submitStepUpload()"
              :disabled="_stepUploading || !_stepUploadFiles.length"
              class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
        <svg x-show="_stepUploading" class="w-3 h-3 spin"><use href="#icon-refresh-cw"/></svg>
        <svg x-show="!_stepUploading" class="w-3 h-3"><use href="#icon-arrow-right"/></svg>
        <span x-text="_stepUploading ? 'Uploading…' : 'Upload '+_stepUploadFiles.length+(_stepUploadFiles.length===1?' file':' files')"></span>
      </button>
    </div>

  </div>
</div>

