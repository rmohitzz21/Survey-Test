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

      <!-- Notes list -->
      <div class="sp-notes-grid">
        <template x-for="n in filteredNotes" :key="n.id">
          <div class="sp-note-card bg-white rounded-[12px] border border-[#E4E7EC] overflow-hidden transition-shadow hover:shadow-md min-w-0"
               style="box-shadow:0 1px 4px rgba(7,29,43,0.04)"
               :class="noteEditId===n.id ? 'sp-note-editing ring-2 ring-[#1268F3] border-[#B2CCFF]' : ''">
            <div class="flex">
              <div class="shrink-0" style="width:4px;background:#1268F3;opacity:.85"></div>
              <div class="flex-1 min-w-0 px-5 py-4 flex flex-col">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex-1 min-w-0">
                    <template x-if="noteEditId!==n.id">
                      <div>
                        <div class="sp-note-title text-[14px] font-bold text-[#172B3A] leading-snug line-clamp-2 cursor-pointer" :title="n.title"
                             @click="noteViewFor=n" x-text="n.title"></div>
                        <div class="text-[11px] text-[#98A2B3] mt-0.5 tabular-nums" x-text="n._time"></div>
                      </div>
                    </template>
                    <template x-if="noteEditId===n.id">
                      <input type="text" x-model="noteEditTitle" maxlength="200"
                             class="w-full text-[14px] font-bold border border-[#E4E7EC] rounded-[8px] px-3 py-2.5 focus:outline-none focus:border-[#1268F3] bg-[#F9FAFB]">
                    </template>
                  </div>
                  <div class="flex items-center gap-1 shrink-0" x-show="noteEditId!==n.id">
                    <button type="button" @click="startEditNote(n)" title="Edit note"
                            class="w-8 h-8 flex items-center justify-center rounded-[8px] text-[#667085] hover:bg-[#EEF4FF] hover:text-[#1268F3] transition-colors">
                      <svg class="w-3.5 h-3.5"><use href="#icon-edit-2"/></svg>
                    </button>
                    <button type="button" @click="deleteNote(n)" title="Delete note"
                            class="w-8 h-8 flex items-center justify-center rounded-[8px] text-[#667085] hover:bg-[#FEF3F2] hover:text-[#B42318] transition-colors">
                      <svg class="w-3.5 h-3.5"><use href="#icon-trash-2"/></svg>
                    </button>
                  </div>
                </div>

                <div class="mt-3 pt-3 border-t border-[#F2F4F7]" style="flex:1;min-height:0">
                  <template x-if="noteEditId!==n.id">
                    <div class="sp-note-body text-[13px] text-[#344054] leading-relaxed" x-text="n.body"></div>
                  </template>
                  <template x-if="noteEditId===n.id">
                    <div class="space-y-2">
                      <textarea x-model="noteEditBody" rows="5" maxlength="10000"
                                class="block w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2.5 focus:outline-none focus:border-[#1268F3] bg-[#F9FAFB] resize-y leading-relaxed"></textarea>
                      <div class="flex justify-end gap-2">
                        <button type="button" @click="cancelEditNote()"
                                class="text-[11px] font-bold px-3.5 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC]">Cancel</button>
                        <button type="button" @click="updateNote()" :disabled="_noteSaving || !noteEditTitle.trim() || !noteEditBody.trim()"
                                class="text-[11px] font-bold px-3.5 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] disabled:opacity-50"
                                x-text="_noteSaving ? 'Saving…' : 'Save changes'"></button>
                      </div>
                    </div>
                  </template>
                </div>

                <div class="pt-2 shrink-0" x-show="noteEditId!==n.id && noteIsLong(n)">
                  <button type="button" @click="noteViewFor=n"
                          class="text-[11px] font-bold text-[#1268F3] hover:underline">View details →</button>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

    </div><!-- /notes -->
