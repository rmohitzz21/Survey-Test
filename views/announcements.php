    <!-- ── ANNOUNCEMENTS VIEW ─────────────────────────────────────────────── -->
    <div x-show="view==='announcements'" x-cloak class="space-y-4">

      <!-- Composer Admin / Master Admin only -->
      <div x-show="isAdmin" class="bg-white rounded-[12px] border border-[#E4E7EC] p-4" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <textarea x-model="announcementText" rows="3" placeholder="Share an update with the whole team…"
                  class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
        <div class="mt-2 text-[12px]">
          <label class="inline-flex items-center gap-1 cursor-pointer text-[#1268F3] font-bold">
            <input type="file" multiple class="sr-only" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp"
                   @change="pickAnnFiles($event.target, false, 0)">
            + Attach files
          </label>
          <span class="text-[#667085]">PDF, Office, CSV, TXT or images &middot; 5 files, 10 MB each</span>
          <template x-for="(file,index) in annFiles" :key="index">
            <div class="flex items-center gap-2 mt-1">
              <span class="truncate" x-text="file.name"></span>
              <button type="button" class="text-[#B42318]" @click="annFiles.splice(index,1)">Remove</button>
            </div>
          </template>
        </div>
        <div class="flex justify-end mt-2">
          <button @click="postAnnouncement()" :disabled="!announcementText.trim() || _postingAnnouncement"
                  class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
            <svg class="w-3 h-3"><use href="#icon-megaphone"/></svg>
            <span x-text="_postingAnnouncement ? 'Posting…' : 'Post Announcement'"></span>
          </button>
        </div>
      </div>

      <!-- Feed -->
      <template x-if="announcements.length===0">
        <div class="bg-white rounded-[12px] border border-[#E4E7EC] flex flex-col items-center justify-center p-8 text-center" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <svg class="w-9 h-9 text-[#D1D9E6] mb-3"><use href="#icon-megaphone"/></svg>
          <div class="text-[14px] font-bold text-[#344054] mb-1">No announcements yet</div>
          <div class="text-[12px] text-[#667085]">Team updates will show up here.</div>
        </div>
      </template>

      <div class="space-y-3.5">
        <template x-for="a in announcements" :key="a.id">
          <div class="bg-white rounded-[12px] border border-[#E4E7EC] p-4" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
            <div class="flex items-center gap-2.5 mb-2">
              <div class="w-7 h-7 rounded-full bg-[#EEF4FF] flex items-center justify-center text-[9px] font-extrabold text-[#175CD3] shrink-0" x-text="a._initials"></div>
              <div class="flex-1 min-w-0">
                <div class="text-[12px] font-bold text-[#172B3A]" x-text="a.created_by"></div>
                <div class="text-[10px] text-[#98A2B3]" x-text="a._time"></div>
              </div>
              <div x-show="isAdmin" class="flex items-center gap-1 shrink-0">
                <button type="button" @click="startEditAnnouncement(a)" title="Edit"
                        class="w-7 h-7 flex items-center justify-center rounded-[6px] text-[#667085] hover:bg-[#F2F4F7] hover:text-[#1268F3] transition-colors">
                  <svg class="w-3.5 h-3.5"><use href="#icon-edit-2"/></svg>
                </button>
                <button type="button" @click="deleteAnnouncement(a)" title="Delete"
                        class="w-7 h-7 flex items-center justify-center rounded-[6px] text-[#667085] hover:bg-[#FEF3F2] hover:text-[#B42318] transition-colors">
                  <svg class="w-3.5 h-3.5"><use href="#icon-trash-2"/></svg>
                </button>
              </div>
            </div>
            <template x-if="annEditId!==a.id">
              <div class="text-[13px] text-[#344054] leading-[1.55]" style="white-space:pre-line" x-text="a.body"></div>
            </template>
            <template x-for="file in (a.attachments || [])" :key="file.id">
              <div class="flex items-center gap-2 mt-2 text-[12px]">
                <a class="truncate text-[#1268F3] underline" :href="'api/announcements.php?action=download&amp;id='+file.id"
                   :class="annEditId===a.id && annRemoved.includes(file.id) ? 'line-through' : ''"
                   :title="file.filename" x-text="file.filename"></a>
                <span class="shrink-0 text-[#667085]" x-text="Math.ceil(file.bytes/1024)+' KB'"></span>
                <button type="button" x-show="annEditId===a.id" class="text-[#B42318]"
                        @click="annRemoved = annRemoved.includes(file.id) ? annRemoved.filter(id=>id!==file.id) : [...annRemoved,file.id]"
                        x-text="annRemoved.includes(file.id) ? 'Undo' : 'Remove'"></button>
              </div>
            </template>
            <template x-if="annEditId===a.id">
              <div>
                <textarea x-model="annEditText" rows="3"
                          class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
        <div class="mt-2 text-[12px]">
          <label class="inline-flex items-center gap-1 cursor-pointer text-[#1268F3] font-bold">
            <input type="file" multiple class="sr-only" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp"
                   @change="pickAnnFiles($event.target, true, a.attachments.length-annRemoved.length)">
            + Attach files
          </label>
          <span class="text-[#667085]">PDF, Office, CSV, TXT or images &middot; 5 files, 10 MB each</span>
          <template x-for="(file,index) in annEditFiles" :key="index">
            <div class="flex items-center gap-2 mt-1">
              <span class="truncate" x-text="file.name"></span>
              <button type="button" class="text-[#B42318]" @click="annEditFiles.splice(index,1)">Remove</button>
            </div>
          </template>
        </div>
                <div class="flex justify-end gap-2 mt-2">
                  <button type="button" @click="annEditId=null;annEditText=''"
                          class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC]">Cancel</button>
                  <button type="button" @click="saveAnnouncement()" :disabled="!annEditText.trim() || _savingAnnouncement"
                          class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] disabled:opacity-50"
                          x-text="_savingAnnouncement ? 'Saving…' : 'Save'"></button>
                </div>
              </div>
            </template>
          </div>
        </template>
      </div>

    </div><!-- /announcements -->
