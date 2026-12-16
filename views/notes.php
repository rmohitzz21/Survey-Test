    <!-- ── CALL NOTES (private per user) ──────────────────────────────────── -->
    <div x-show="view==='notes'" x-cloak class="space-y-4 min-w-0">

      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between gap-3 min-w-0">
        <div class="flex items-center gap-2.5 min-w-0">
          <svg class="w-4 h-4 text-[#1268F3] shrink-0"><use href="#icon-sticky-note"/></svg>
          <span class="text-[14px] font-bold text-[#172B3A]">My Diary</span>
          <span class="text-[11px] font-semibold text-[#98A2B3] tabular-nums shrink-0"
                x-show="callNotes.length" x-text="filteredNotes.length+(noteSearch.trim()?' of '+callNotes.length:'')+' note'+(filteredNotes.length===1?'':'s')"></span>
        </div>
        <div class="sp-note-search flex items-center gap-2 border border-[#E4E7EC] rounded-[8px] px-2.5 bg-white" style="height:36px;box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <svg class="w-3.5 h-3.5 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
          <input type="search" x-model="noteSearch" placeholder="Search notes…"
                 class="flex-1 min-w-0 text-[12px] bg-transparent outline-none text-[#344054] placeholder-[#98A2B3]">
        </div>
      </div>

      <!-- Composer -->
      <div class="bg-white rounded-[12px] border border-[#E4E7EC] overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)" x-ref="noteComposer">
        <div class="px-5 py-3.5 border-b border-[#E4E7EC] flex items-center justify-between gap-3">
          <div class="text-[14px] font-bold text-[#172B3A]">New note</div>
          <span class="text-[11px] text-[#98A2B3] tabular-nums shrink-0"
                x-show="(noteForm.body||'').length > 8000"
                x-text="(noteForm.body||'').length+' / 10000'"></span>
        </div>
        <div class="p-5 space-y-3.5">
          <input type="text" x-model="noteForm.title" maxlength="200" placeholder="Title — e.g. Follow-up with Acme"
                 class="w-full text-[14px] font-bold border border-[#E4E7EC] rounded-[8px] px-3 py-2.5 focus:outline-none focus:border-[#1268F3] bg-white">
          <textarea x-model="noteForm.body" rows="3" maxlength="10000"
                    placeholder="Write what you want to remember…"
                    class="block w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2.5 focus:outline-none focus:border-[#1268F3] bg-white resize-y min-h-[72px] leading-relaxed"></textarea>
          <div class="flex justify-end">
            <button type="button" @click="saveNote()" :disabled="_noteSaving || !noteForm.title.trim() || !noteForm.body.trim()"
                    class="text-[11px] font-bold px-3.5 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
              <svg class="w-3 h-3"><use href="#icon-plus"/></svg>
              <span x-text="_noteSaving ? 'Saving…' : 'Save note'"></span>
            </button>
          </div>
        </div>
      </div>

      <!-- Empty -->
      <template x-if="filteredNotes.length===0">
        <div class="bg-white rounded-[12px] border border-dashed border-[#D1D9E6] flex flex-col items-center justify-center py-14 px-6 text-center">
          <div class="w-11 h-11 rounded-full bg-[#EEF4FF] flex items-center justify-center mb-3">
            <svg class="w-5 h-5 text-[#1268F3]"><use href="#icon-sticky-note"/></svg>
          </div>
          <div class="text-[14px] font-bold text-[#344054] mb-1" x-text="noteSearch.trim() ? 'No matching notes' : 'No notes yet for your account'"></div>
          <p x-show="!noteSearch.trim()" class="text-[12px] text-[#667085] max-w-sm mx-auto">My Diary is private per login. Notes saved under another user will not appear here.</p>
          <div class="text-[12px] text-[#667085] max-w-xs leading-relaxed"
               x-text="noteSearch.trim() ? 'Try a different search.' : 'Add a title and note above to get started.'"></div>
        </div>
      </template>

      <!-- Notes table -->
      <div x-show="filteredNotes.length>0" class="bg-white rounded-[12px] border border-[#E4E7EC] overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-[#F2F4F7] border-b border-[#E4E7EC]">
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] w-10 text-center">#</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]">Title</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085]">Note</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] whitespace-nowrap">Saved</th>
                <th class="px-3 py-2.5 text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] text-right whitespace-nowrap">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#F2F4F7]">
              <template x-for="(n, ni) in filteredNotes" :key="n.id">
                <tr class="hover:bg-[#F9FAFB] transition-colors align-top"
                    :class="noteEditId===n.id ? 'bg-[#F5F8FF]' : ''">
                  <td class="px-3 py-2.5 text-[11px] font-bold text-[#98A2B3] text-center tabular-nums" x-text="ni+1"></td>
                  <td class="px-3 py-2.5 min-w-[170px] max-w-[260px]">
                    <template x-if="noteEditId!==n.id">
                      <button type="button" @click="noteViewFor=n" :title="n.title"
                              class="sp-tap-inline text-left text-[12px] font-bold text-[#172B3A] hover:text-[#1268F3] line-clamp-2 break-words"
                              x-text="n.title"></button>
                    </template>
                    <template x-if="noteEditId===n.id">
                      <input type="text" x-model="noteEditTitle" maxlength="200"
                             class="w-full text-[12px] font-bold border border-[#E4E7EC] rounded-[7px] px-2.5 py-1.5 focus:outline-none focus:border-[#1268F3] bg-white">
                    </template>
                  </td>
                  <td class="px-3 py-2.5 min-w-[260px]">
                    <template x-if="noteEditId!==n.id">
                      <div>
                        <div class="text-[12px] text-[#344054] leading-relaxed whitespace-pre-line break-words"
                             style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"
                             x-text="n.body"></div>
                        <button type="button" x-show="noteIsLong(n)" @click="noteViewFor=n"
                                class="sp-tap-inline mt-1 text-[10px] font-bold text-[#1268F3] hover:underline">View details →</button>
                      </div>
                    </template>
                    <template x-if="noteEditId===n.id">
                      <div class="space-y-2">
                        <textarea x-model="noteEditBody" rows="4" maxlength="10000"
                                  class="block w-full text-[12px] border border-[#E4E7EC] rounded-[7px] px-2.5 py-1.5 focus:outline-none focus:border-[#1268F3] bg-white resize-y leading-relaxed"></textarea>
                        <div class="flex justify-end gap-1.5">
                          <button type="button" @click="cancelEditNote()"
                                  class="sp-tap-inline text-[11px] font-bold px-3 py-1.5 rounded-[7px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC]">Cancel</button>
                          <button type="button" @click="updateNote()" :disabled="_noteSaving || !noteEditTitle.trim() || !noteEditBody.trim()"
                                  class="sp-tap-inline text-[11px] font-bold px-3 py-1.5 rounded-[7px] bg-[#1268F3] text-white hover:bg-[#0f55d6] disabled:opacity-50"
                                  x-text="_noteSaving ? 'Saving…' : 'Save changes'"></button>
                        </div>
                      </div>
                    </template>
                  </td>
                  <td class="px-3 py-2.5 text-[11px] text-[#667085] whitespace-nowrap tabular-nums" x-text="n._time"></td>
                  <td class="px-3 py-2.5 whitespace-nowrap">
                    <div class="flex items-center justify-end gap-1" x-show="noteEditId!==n.id">
                      <button type="button" @click="noteViewFor=n" title="View note"
                              class="sp-tap-inline text-[11px] font-bold px-2.5 py-1.5 rounded-[7px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors inline-flex items-center gap-1">
                        <svg class="w-3 h-3"><use href="#icon-eye"/></svg> View
                      </button>
                      <button type="button" @click="startEditNote(n)" title="Edit note"
                              class="sp-tap-inline w-7 h-7 flex items-center justify-center rounded-[6px] text-[#667085] hover:bg-[#EEF4FF] hover:text-[#1268F3] transition-colors">
                        <svg class="w-3.5 h-3.5"><use href="#icon-edit-2"/></svg>
                      </button>
                      <button type="button" @click="deleteNote(n)" title="Delete note"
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

    </div><!-- /notes -->
