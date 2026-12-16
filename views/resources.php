    <!-- ── RESOURCES (shared docs — admin uploads, everyone downloads) ────── -->
    <div x-show="view==='resources'" x-cloak class="space-y-4 min-w-0">

      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-3 min-w-0">
        <div class="flex items-center gap-2.5 min-w-0">
          <svg class="w-4 h-4 text-[#1268F3] shrink-0"><use href="#icon-folder"/></svg>
          <span class="text-[14px] font-bold text-[#172B3A]">Company Document</span>
          <span class="text-[11px] font-semibold text-[#98A2B3] tabular-nums shrink-0"
                x-show="resources.length" x-text="filteredResources.length+(resSearch.trim()?' of '+resources.length:'')+' file'+(filteredResources.length===1?'':'s')"></span>
        </div>
        <div class="sp-note-search flex items-center gap-2 border border-[#E4E7EC] rounded-[8px] px-2.5 bg-white" style="height:36px;box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <svg class="w-3.5 h-3.5 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
          <input type="search" x-model="resSearch" placeholder="Search resources…"
                 class="flex-1 min-w-0 text-[12px] bg-transparent focus:outline-none text-[#344054] placeholder:text-[#667085]">
        </div>
      </div>

      <!-- Uploader — Admin / Master Admin only -->
      <div x-show="isAdmin" class="bg-white rounded-[12px] border border-[#E4E7EC] overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="px-5 py-3.5 border-b border-[#E4E7EC] text-[14px] font-bold text-[#172B3A]">Add a resource</div>
        <div class="p-5 space-y-3.5">
          <input type="text" x-model="resTitle" maxlength="200" placeholder="Title — e.g. Site Survey Checklist (optional)"
                 class="w-full text-[14px] font-bold border border-[#E4E7EC] rounded-[8px] px-3 py-2.5 focus:outline-none focus:border-[#1268F3] bg-white">
          <input type="file" multiple x-ref="resFiles" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.zip,.csv,.txt"
                 class="w-full text-[12px] text-[#344054] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white file:mr-3 file:text-[11px] file:font-bold file:border-0 file:rounded-[6px] file:bg-[#EEF4FF] file:text-[#175CD3] file:px-2.5 file:py-1 file:cursor-pointer cursor-pointer" />
          <div class="text-[10px] text-[#B8CCED]">PDF, Word, Excel, PowerPoint, images, ZIP, CSV, TXT — max 10 MB each. Title applies when one file is chosen.</div>
          <div class="flex justify-end">
            <button type="button" @click="uploadResources()" :disabled="_resUploading"
                    class="text-[11px] font-bold px-3.5 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
              <svg class="w-3 h-3"><use href="#icon-plus"/></svg>
              <span x-text="_resUploading ? 'Uploading…' : 'Upload'"></span>
            </button>
          </div>
        </div>
      </div>

      <!-- Empty -->
      <template x-if="filteredResources.length===0">
        <div class="bg-white rounded-[12px] border border-dashed border-[#D1D9E6] flex flex-col items-center justify-center p-8 text-center">
          <div class="w-9 h-9 rounded-full bg-[#EEF4FF] flex items-center justify-center mb-3">
            <svg class="w-5 h-5 text-[#1268F3]"><use href="#icon-folder"/></svg>
          </div>
          <div class="text-[14px] font-bold text-[#344054] mb-1" x-text="resSearch.trim() ? 'No matching resources' : 'No resources yet'"></div>
          <div class="text-[12px] text-[#667085] leading-relaxed"
               x-text="resSearch.trim() ? 'Try a different search.' : (isAdmin ? 'Upload a document above to share it with the team.' : 'Shared documents will show up here.')"></div>
        </div>
      </template>

      <!-- Table -->
      <div x-show="filteredResources.length>0" class="bg-white rounded-[12px] border border-[#E4E7EC] overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-[#F2F4F7] border-b border-[#E4E7EC]">
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] w-10 text-center">#</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]">Document</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]">File</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] whitespace-nowrap">Size</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] whitespace-nowrap">Uploaded By</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] whitespace-nowrap">Uploaded</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] text-right whitespace-nowrap">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#F2F4F7]">
              <template x-for="(r, ri) in filteredResources" :key="r.id">
                <tr class="hover:bg-[#F9FAFB] transition-colors">
                  <td class="px-3 py-2.5 text-[11px] font-bold text-[#98A2B3] text-center tabular-nums" x-text="ri+1"></td>
                  <td class="px-3 py-2.5 min-w-[200px] max-w-[300px]">
                    <template x-if="resEditId!==r.id">
                      <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-[7px] bg-[#EEF4FF] flex items-center justify-center shrink-0">
                          <svg class="w-3.5 h-3.5 text-[#175CD3]"><use href="#icon-file-text"/></svg>
                        </div>
                        <span class="text-[12px] font-bold text-[#172B3A] truncate" :title="r.title" x-text="r.title"></span>
                      </div>
                    </template>
                    <template x-if="resEditId===r.id">
                      <div class="flex items-center gap-1.5">
                        <input type="text" x-model="resEditTitle" maxlength="200"
                               class="flex-1 min-w-0 text-[12px] border border-[#E4E7EC] rounded-[7px] px-2.5 py-1 focus:outline-none focus:border-[#1268F3] bg-white">
                        <button type="button" @click="saveResourceTitle()" :disabled="!resEditTitle.trim()"
                                class="sp-tap-inline text-[11px] font-bold px-2.5 py-1 rounded-[7px] bg-[#1268F3] text-white hover:bg-[#0f55d6] disabled:opacity-50">Save</button>
                        <button type="button" @click="resEditId=null;resEditTitle=''"
                                class="sp-tap-inline text-[11px] font-bold px-2.5 py-1 rounded-[7px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC]">Cancel</button>
                      </div>
                    </template>
                  </td>
                  <td class="px-3 py-2.5 text-[11px] text-[#667085] max-w-[220px]">
                    <span class="block truncate" :title="r.filename" x-text="r.filename"></span>
                  </td>
                  <td class="px-3 py-2.5 text-[11px] font-semibold text-[#344054] whitespace-nowrap tabular-nums" x-text="resSize(r.size)"></td>
                  <td class="px-3 py-2.5 text-[11px] font-semibold text-[#344054] whitespace-nowrap" x-text="r.uploaded_by"></td>
                  <td class="px-3 py-2.5 text-[11px] text-[#667085] whitespace-nowrap tabular-nums" x-text="r._time"></td>
                  <td class="px-3 py-2.5 whitespace-nowrap">
                    <div class="flex items-center justify-end gap-1.5">
                      <a x-show="resCanView(r)" :href="'api/serve.php?resource_id='+r.id+'&inline=1'" target="_blank" rel="noopener"
                         class="sp-tap-inline text-[11px] font-bold px-2.5 py-1.5 rounded-[7px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors inline-flex items-center gap-1">
                        <svg class="w-3 h-3"><use href="#icon-eye"/></svg> View
                      </a>
                      <a :href="'api/serve.php?resource_id='+r.id"
                         class="sp-tap-inline text-[11px] font-bold px-2.5 py-1.5 rounded-[7px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors inline-flex items-center gap-1">
                        <svg class="w-3 h-3"><use href="#icon-download"/></svg> Download
                      </a>
                      <button x-show="isAdmin" type="button" @click="resEditId=r.id;resEditTitle=r.title" title="Rename"
                              class="sp-tap-inline w-7 h-7 flex items-center justify-center rounded-[6px] text-[#667085] hover:bg-[#F2F4F7] hover:text-[#1268F3] transition-colors">
                        <svg class="w-3.5 h-3.5"><use href="#icon-edit-2"/></svg>
                      </button>
                      <button x-show="isAdmin" type="button" @click="deleteResource(r)" title="Delete"
                              class="sp-tap-inline w-7 h-7 flex items-center justify-center rounded-[6px] text-[#667085] hover:bg-[#FEF3F2] hover:text-[#B42318] transition-colors">
                        <svg class="w-3.5 h-3.5"><use href="#icon-trash-2"/></svg>
                      </button>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>

    </div><!-- /resources -->
