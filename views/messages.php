    <!-- ── MESSAGES VIEW ──────────────────────────────────────────────────── -->
    <div x-show="view==='messages'" x-cloak class="msg-page">
      <!-- Always in DOM so attach works (not nested under x-if) -->
      <input type="file" id="msg-chat-file" x-ref="chatFile" class="sr-only" multiple
             accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.bmp,.svg,.zip,.csv,.txt,image/*"
             @change="onMsgFilePick($event)">

      <div class="msg-shell bg-white flex overflow-hidden">
        <!-- List pane -->
        <div class="msg-list-pane border-r border-[#E4E7EC] overflow-hidden shrink-0 flex flex-col" :class="{'msg-hide': msgHasOpenChat}">
          <div class="px-3 py-2.5 border-b border-[#E4E7EC] space-y-2 shrink-0">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="text-[14px] font-bold text-[#172B3A]">Chat</span>
                <span x-show="unreadMessages>0" class="text-[9px] font-extrabold px-1.5 py-0.5 rounded-full bg-[#1268F3] text-white tabular-nums" x-text="unreadMessages"></span>
              </div>
              <button type="button" x-show="msgTab==='group'" @click="openCreateGroup()"
                      class="text-[10px] font-bold px-2 py-1 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors shrink-0">
                + Create Group
              </button>
            </div>
            <div class="inline-flex w-full p-0.5 rounded-[9px] bg-[#F2F4F7]" role="tablist">
              <button type="button" @click="setMsgTab('chat')" class="flex-1 text-[11px] font-bold py-1.5 rounded-[7px] transition-colors"
                      :class="msgTab==='chat' ? 'bg-white text-[#172B3A] shadow-sm' : 'text-[#667085]'">Chat</button>
              <button type="button" @click="setMsgTab('group')" class="flex-1 text-[11px] font-bold py-1.5 rounded-[7px] transition-colors"
                      :class="msgTab==='group' ? 'bg-white text-[#172B3A] shadow-sm' : 'text-[#667085]'">Group</button>
            </div>
            <div class="msg-search-box">
              <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
              <input type="text" x-model="msgSearch" :placeholder="msgTab==='group' ? 'Search groups…' : 'Search people…'"
                     class="flex-1 min-w-0 text-[12px] text-[#172B3A] placeholder:text-[#98A2B3] bg-transparent focus:outline-none">
              <button type="button" x-show="msgSearch" @click="msgSearch=''" class="text-[#98A2B3] hover:text-[#172B3A] shrink-0 text-[11px]">✕</button>
            </div>
          </div>

          <div class="flex-1 overflow-y-auto min-h-0 py-1">
            <div x-show="msgTab==='chat'">
              <template x-if="messagingContacts.length===0">
                <div class="flex flex-col items-center justify-center p-8 text-center">
                  <svg class="w-8 h-8 text-[#D1D9E6] mb-2"><use href="#icon-message-circle"/></svg>
                  <div class="text-[12px] text-[#667085]">No contacts</div>
                </div>
              </template>
              <template x-if="messagingContacts.length>0 && filteredContacts.length===0">
                <div class="flex flex-col items-center justify-center p-8 text-center">
                  <div class="text-[12px] text-[#667085]">No matches</div>
                </div>
              </template>
              <template x-for="c in filteredContacts" :key="'c-'+c.id">
                <div class="msg-contact-row flex items-center gap-2.5 px-3 py-2.5 cursor-pointer transition-colors"
                     :class="activeContact && activeContact.id===c.id ? 'is-active' : ''"
                     @click="selectContact(c)">
                  <div class="relative shrink-0">
                    <div class="w-10 h-10 rounded-full bg-[#EEF4FF] flex items-center justify-center text-[11px] font-extrabold text-[#175CD3]" x-text="c._initials"></div>
                    <span class="msg-avatar-dot" :style="'background:'+(c.online?'#25D366':'#D0D5DD')" :title="c.online ? 'Online' : 'Offline'"></span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                      <div class="text-[13px] font-semibold text-[#172B3A] truncate" x-text="c.name"></div>
                      <div x-show="c._lastTime" class="text-[10px] text-[#98A2B3] shrink-0 cursor-default" :title="c._lastFull" x-text="c._lastTime"></div>
                    </div>
                    <div class="flex items-center gap-1.5">
                      <div class="text-[11px] text-[#667085] truncate flex-1" :class="c.unread>0 ? 'font-semibold text-[#344054]' : ''" x-text="(c.last_body || c.role || '').replace(/\n/g,' ')"></div>
                      <span x-show="c.unread>0" class="text-[9px] font-extrabold min-w-[16px] h-4 px-1 flex items-center justify-center rounded-full bg-[#1268F3] text-white shrink-0" x-text="c.unread"></span>
                    </div>
                  </div>
                </div>
              </template>
            </div>

            <div x-show="msgTab==='group'">
              <template x-if="filteredGroups.length===0">
                <div class="flex flex-col items-center justify-center p-8 text-center">
                  <svg class="w-8 h-8 text-[#D1D9E6] mb-2"><use href="#icon-users"/></svg>
                  <div class="text-[12px] text-[#667085] mb-2" x-text="msgSearch ? 'No groups match' : 'No groups yet'"></div>
                  <button type="button" x-show="!msgSearch" @click="openCreateGroup()" class="text-[11px] font-bold text-[#1268F3] hover:underline">Create Group</button>
                </div>
              </template>
              <template x-for="g in filteredGroups" :key="'g-'+g.id">
                <div class="msg-contact-row flex items-center gap-2.5 px-3 py-2.5 cursor-pointer transition-colors"
                     :class="activeGroup && activeGroup.id===g.id ? 'is-active' : ''"
                     @click="selectGroup(g)">
                  <div class="w-10 h-10 rounded-full bg-[#F2F4F7] flex items-center justify-center text-[11px] font-extrabold text-[#344054] shrink-0" x-text="g._initials"></div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                      <div class="text-[13px] font-semibold text-[#172B3A] truncate" x-text="g.name"></div>
                      <div x-show="g._lastTime" class="text-[10px] text-[#98A2B3] shrink-0 cursor-default" :title="g._lastFull" x-text="g._lastTime"></div>
                    </div>
                    <div class="flex items-center gap-1.5">
                      <div class="text-[11px] text-[#667085] truncate flex-1" x-text="(g.last_body || ((g.member_count||0)+' members')).replace(/\n/g,' ')"></div>
                      <span x-show="g.unread>0" class="text-[9px] font-extrabold min-w-[16px] h-4 px-1 flex items-center justify-center rounded-full bg-[#1268F3] text-white shrink-0" x-text="g.unread"></span>
                    </div>
                  </div>
                </div>
              </template>
            </div>
          </div>
        </div>

        <!-- Thread -->
        <div class="msg-thread-pane flex-1 flex flex-col min-w-0" :class="{'msg-hide': !msgHasOpenChat}">
          <template x-if="!msgHasOpenChat">
            <div class="flex-1 flex flex-col items-center justify-center p-8 text-center">
              <div class="w-12 h-12 rounded-full bg-[#EEF4FF] flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-[#1268F3]"><use href="#icon-message-circle"/></svg>
              </div>
              <div class="text-[14px] font-bold text-[#344054] mb-1">Your conversations</div>
              <div class="text-[12px] text-[#667085] max-w-[280px]">Pick a chat or group. Enter = new line, Ctrl+Enter sends.</div>
            </div>
          </template>

          <template x-if="msgHasOpenChat">
            <div class="flex-1 flex min-w-0 overflow-hidden">
              <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
                <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 border-b border-[#E4E7EC] shrink-0 bg-white">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" @click="closeMsgThread()" class="md:hidden text-[#667085] hover:text-[#172B3A] p-1 -ml-1 shrink-0" title="Back">
                      <svg class="w-4 h-4"><use href="#icon-chevron-left"/></svg>
                    </button>
                    <div class="relative shrink-0">
                      <div class="w-9 h-9 rounded-full flex items-center justify-center text-[10px] font-extrabold"
                           :class="activeGroup ? 'bg-[#F2F4F7] text-[#344054]' : 'bg-[#EEF4FF] text-[#175CD3]'"
                           x-text="activeGroup ? (activeGroup._initials || activeGroup.name.split(' ').slice(0,2).map(w=>w[0]||'').join('').toUpperCase()) : activeContact.name.split(' ').slice(0,2).map(w=>w[0]||'').join('').toUpperCase()"></div>
                      <span x-show="activeContact"
                            :style="'position:absolute;bottom:0;right:0;width:9px;height:9px;border-radius:999px;border:2px solid #fff;background:'+(activeContact && isOnline(activeContact.id)?'#25D366':'#D0D5DD')"></span>
                    </div>
                    <div class="min-w-0">
                      <div class="text-[13px] font-bold text-[#172B3A] truncate" x-text="activeGroup ? activeGroup.name : activeContact.name"></div>
                      <div class="text-[10px] text-[#667085] truncate">
                        <template x-if="activeContact">
                          <span>
                            <span x-text="activeContact.role"></span>
                            <span x-show="isOnline(activeContact.id)" class="font-semibold" style="color:#25D366"> · Online</span>
                            <span x-show="!isOnline(activeContact.id)" x-text="' · '+lastSeenLabel(activeContact.id)"></span>
                          </span>
                        </template>
                        <template x-if="activeGroup">
                          <span x-text="(activeGroup.members && activeGroup.members.length ? activeGroup.members.length : activeGroup.member_count || 0) + ' members'"></span>
                        </template>
                      </div>
                    </div>
                  </div>
                  <div class="flex items-center gap-0.5 shrink-0">
                    <div x-show="msgThreadSearchOpen" x-cloak class="flex items-center gap-1 rounded-[8px] px-2 bg-[#F9FAFB] border border-[#E4E7EC]" style="height:30px;width:160px">
                      <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
                      <input type="text" id="msg-thread-search" x-ref="msgThreadSearchInput" x-model="msgThreadSearch" placeholder="Find in chat"
                             class="flex-1 min-w-0 text-[11px] bg-transparent focus:outline-none text-[#172B3A] placeholder:text-[#98A2B3]">
                      <button type="button" @click="toggleMsgThreadSearch()" class="text-[#98A2B3] text-[11px]">✕</button>
                    </div>
                    <button type="button" x-show="!msgThreadSearchOpen" @click="toggleMsgThreadSearch()" class="text-[#667085] hover:text-[#172B3A] p-1.5 rounded-[8px]" title="Find in chat">
                      <svg class="w-3.5 h-3.5"><use href="#icon-search"/></svg>
                    </button>
                    <button type="button" @click="refreshThread()" class="text-[#667085] hover:text-[#172B3A] p-1.5" title="Refresh">
                      <svg class="w-3.5 h-3.5"><use href="#icon-refresh-cw"/></svg>
                    </button>
                    <div class="relative" @click.outside="msgGroupMenuOpen=false">
                      <button type="button" @click="msgGroupMenuOpen=!msgGroupMenuOpen" class="text-[#667085] hover:text-[#172B3A] p-1.5 rounded-[8px]" :class="msgGroupMenuOpen?'bg-[#EEF4FF] text-[#175CD3]':''" title="More">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                      </button>
                      <div x-show="msgGroupMenuOpen" x-cloak
                           class="absolute right-0 top-full mt-1 z-40 bg-white border border-[#E4E7EC] rounded-[10px] py-1 min-w-[180px]"
                           style="box-shadow:0 8px 24px rgba(7,29,43,0.14)">
                        <button type="button" x-show="activeGroup" @click="openEditGroup()" class="w-full text-left px-3 py-2 text-[12px] font-semibold text-[#344054] hover:bg-[#F9FAFB]">Edit group</button>
                        <button type="button" x-show="activeGroup" @click="openAddMembers()" class="w-full text-left px-3 py-2 text-[12px] font-semibold text-[#344054] hover:bg-[#F9FAFB]">Add members</button>
                        <button type="button" @click="msgShowInfo=true; msgGroupMenuOpen=false" class="w-full text-left px-3 py-2 text-[12px] font-semibold text-[#344054] hover:bg-[#F9FAFB]">Shared files</button>
                        <button type="button" x-show="activeGroup && canDeleteActiveGroup" @click="deleteActiveGroup()" class="w-full text-left px-3 py-2 text-[12px] font-semibold text-[#B42318] hover:bg-[#FEF3F2]">Remove group</button>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="msg-thread-scroll flex-1 overflow-y-auto px-3 py-3 bg-[#F7F8FA]"
                     x-ref="threadScroll"
                     @dragover.prevent="msgDragOver=true"
                     @dragleave.prevent="msgDragOver=false"
                     @drop="onMsgDrop($event)">
                  <div class="msg-thread-end">
                    <template x-if="!threadLoading && filteredThread.length===0">
                      <div class="text-[12px] text-[#667085] text-center py-8" x-text="msgThreadSearch ? 'No messages match.' : 'No messages yet — say hello.'"></div>
                    </template>
                    <template x-for="(m, idx) in filteredThread" :key="m.id">
                      <div class="flex flex-col">
                        <div x-show="showMsgDaySep(idx)" class="flex items-center justify-center my-1.5">
                          <span class="text-[10px] font-semibold text-[#667085] bg-white/90 border border-[#E4E7EC] px-2.5 py-0.5 rounded-full" x-text="m._day"></span>
                        </div>
                        <div class="msg-row flex flex-col" :class="m.sender_id===currentUserId ? 'self-end' : 'self-start'">
                          <div x-show="activeGroup && m.sender_id!==currentUserId" class="text-[9px] font-bold text-[#667085] mb-0.5 px-1" x-text="m.sender_name || ''"></div>
                          <!-- Hover actions. Reply/forward for anyone in the thread;
                               edit for the author only; delete for author or admin. -->
                          <div class="msg-actions flex items-center gap-0.5 mb-0.5" x-show="!m._deleted"
                               :class="m.sender_id===currentUserId ? 'self-end' : 'self-start'">
                            <button type="button" @click="startReply(m)" title="Reply"
                                    class="w-6 h-6 rounded-[6px] bg-white border border-[#E4E7EC] text-[#667085] hover:text-[#1268F3] hover:border-[#1268F3] flex items-center justify-center">
                              <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                            </button>
                            <button type="button" @click="openForward(m)" title="Forward"
                                    class="w-6 h-6 rounded-[6px] bg-white border border-[#E4E7EC] text-[#667085] hover:text-[#1268F3] hover:border-[#1268F3] flex items-center justify-center">
                              <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 17 20 12 15 7"/><path d="M4 18v-2a4 4 0 0 1 4-4h12"/></svg>
                            </button>
                            <button type="button" x-show="canEditMsg(m)" @click="startEditMsg(m)" title="Edit"
                                    class="w-6 h-6 rounded-[6px] bg-white border border-[#E4E7EC] text-[#667085] hover:text-[#1268F3] hover:border-[#1268F3] flex items-center justify-center">
                              <svg class="w-3 h-3"><use href="#icon-edit-2"/></svg>
                            </button>
                            <button type="button" x-show="canDeleteMsg(m)" @click="deleteMsg(m)" title="Delete"
                                    class="w-6 h-6 rounded-[6px] bg-white border border-[#E4E7EC] text-[#667085] hover:text-[#B42318] hover:border-[#B42318] flex items-center justify-center">
                              <svg class="w-3 h-3"><use href="#icon-trash-2"/></svg>
                            </button>
                          </div>
                          <div class="msg-bubble max-w-[min(340px,82vw)] rounded-[16px] px-3 py-2 text-[13px] leading-snug"
                               :class="[
                                 m.sender_id===currentUserId ? 'bg-[#1268F3] text-white rounded-br-[5px]' : 'bg-white text-[#172B3A] border border-[#E4E7EC] rounded-bl-[5px]',
                                 editingMsg && editingMsg.id===m.id ? 'ring-2 ring-[#1268F3]' : ''
                               ]">
                            <!-- Soft-deleted: the row stays so the thread keeps its shape -->
                          <div x-show="m._deleted" class="italic opacity-70 text-[12px] flex items-center gap-1.5">
                            <svg class="w-3 h-3 shrink-0"><use href="#icon-trash-2"/></svg>
                            <span>This message was deleted</span>
                          </div>
                          <!-- Quoted message this bubble replies to -->
                            <div x-show="m._replyPreview" class="mb-1.5 rounded-[8px] border-l-2 px-2 py-1"
                                 :class="m.sender_id===currentUserId ? 'bg-white/15 border-white/60' : 'bg-[#F2F4F7] border-[#1268F3]'">
                              <div class="text-[10px] font-bold truncate"
                                   :class="m.sender_id===currentUserId ? 'text-white/90' : 'text-[#175CD3]'"
                                   x-text="m._replySender"></div>
                              <div class="text-[11px] truncate"
                                   :class="m.sender_id===currentUserId ? 'text-white/80' : 'text-[#667085]'"
                                   x-text="m._replyPreview"></div>
                            </div>
                            <template x-for="f in (m._files||[])" :key="f">
                              <div class="mb-1.5 last:mb-0">
                                <!-- Opens the in-app viewer; a new tab would lose the thread. -->
                                <button type="button" x-show="isMsgImage(f)" @click="openLightbox(m,f)"
                                   class="block w-full overflow-hidden rounded-[10px] cursor-zoom-in"
                                   :class="m.sender_id===currentUserId ? 'bg-white/10' : 'bg-[#F2F4F7]'">
                                  <img :src="msgFileUrl(m.id,f,true,!!activeGroup)" :alt="f" class="max-h-52 w-full object-contain" loading="lazy">
                                </button>
                                <div x-show="!isMsgImage(f)" class="flex items-center gap-1.5 rounded-[8px] px-2 py-1.5 text-[12px]"
                                   :class="m.sender_id===currentUserId ? 'bg-white/15' : 'bg-[#F2F4F7] border border-[#E4E7EC]'">
                                  <svg class="w-3 h-3 shrink-0"><use href="#icon-paperclip"/></svg>
                                  <a :href="msgFileUrl(m.id,f,false,!!activeGroup)" target="_blank" rel="noopener"
                                     class="truncate underline decoration-dotted flex-1 min-w-0" x-text="f"></a>
                                  <button type="button" x-show="canDeleteMsg(m)" @click="deleteMsgAttachment(m.id,f,!!activeGroup)"
                                          title="Delete this file" class="shrink-0 opacity-60 hover:opacity-100">
                                    <svg class="w-3 h-3"><use href="#icon-trash-2"/></svg>
                                  </button>
                                </div>
                              </div>
                            </template>
                            <div x-show="m.body" class="msg-body" x-text="m.body"></div>
                          </div>
                          <div class="text-[10px] mt-0.5 px-1 cursor-default"
                               :class="m.sender_id===currentUserId ? 'text-[#98A2B3] text-right' : 'text-[#98A2B3]'"
                               :title="m._fullTime"
                               x-text="m._time + (m._edited ? ' · edited' : '')"></div>
                        </div>
                      </div>
                    </template>
                    <div x-show="msgDragOver" class="pointer-events-none text-center text-[11px] font-bold px-3 py-1.5 rounded-full bg-[#1268F3] text-white mx-auto w-fit">Drop files to attach</div>
                  </div>
                </div>

                <div class="msg-composer border-t border-[#E4E7EC] px-3 py-2.5 shrink-0 bg-white"
                     @dragover.prevent="msgDragOver=true"
                     @drop="onMsgDrop($event)">
                  <!-- Editing an existing message — Send saves instead of posting -->
                  <div x-show="editingMsg" x-cloak class="flex items-center gap-2 mb-2 rounded-[8px] bg-[#FFFAEB] border-l-2 border-[#B54708] px-2.5 py-1.5">
                    <div class="min-w-0 flex-1">
                      <div class="text-[10px] font-bold text-[#B54708]">Editing message</div>
                      <div class="text-[11px] text-[#667085]">Send saves your changes · Esc cancels</div>
                    </div>
                    <button type="button" @click="cancelEditMsg()" class="text-[#667085] hover:text-[#172B3A] text-[12px] shrink-0 px-1" title="Cancel edit">✕</button>
                  </div>
                  <!-- Replying to … -->
                  <div x-show="replyTo" x-cloak class="flex items-center gap-2 mb-2 rounded-[8px] bg-[#F2F4F7] border-l-2 border-[#1268F3] px-2.5 py-1.5">
                    <div class="min-w-0 flex-1">
                      <div class="text-[10px] font-bold text-[#175CD3]" x-text="'Replying to ' + (replyTo && replyTo.sender)"></div>
                      <div class="text-[11px] text-[#667085] truncate" x-text="replyTo && replyTo.preview"></div>
                    </div>
                    <button type="button" @click="cancelReply()" class="text-[#667085] hover:text-[#172B3A] text-[12px] shrink-0 px-1" title="Cancel reply">✕</button>
                  </div>
                  <div x-show="msgPending.length" class="msg-pending-strip flex gap-2 overflow-x-auto pb-2 mb-1">
                    <template x-for="p in msgPending" :key="p.id">
                      <div class="relative shrink-0">
                        <div class="w-16 h-16 rounded-[10px] border border-[#E4E7EC] overflow-hidden bg-[#F2F4F7] flex items-center justify-center">
                          <img x-show="p.isImage && p.previewUrl" :src="p.previewUrl" :alt="p.name" class="w-full h-full object-cover">
                          <div x-show="!p.isImage" class="px-1 text-center">
                            <svg class="w-4 h-4 text-[#667085] mx-auto"><use href="#icon-paperclip"/></svg>
                            <div class="text-[8px] text-[#667085] truncate max-w-[56px]" x-text="p.name"></div>
                          </div>
                        </div>
                        <button type="button" @click="removeMsgPending(p.id)" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-[#172B3A] text-white text-[10px] leading-none flex items-center justify-center shadow">✕</button>
                      </div>
                    </template>
                  </div>
                  <div class="msg-composer-row flex items-end gap-2">
                    <label for="msg-chat-file" class="text-[#667085] hover:text-[#1268F3] p-2 shrink-0 cursor-pointer"
                           :class="(_sendingAttachment || editingMsg) ? 'opacity-50 pointer-events-none' : ''"
                           :title="editingMsg ? 'Finish editing first' : 'Attach files'">
                      <svg class="w-4 h-4" x-show="!_sendingAttachment"><use href="#icon-paperclip"/></svg>
                      <svg x-show="_sendingAttachment" class="w-4 h-4 animate-spin"><use href="#icon-refresh-cw"/></svg>
                    </label>
                    <textarea x-model="messageText" rows="1" x-ref="msgComposerInput"
                              @paste="onMsgPaste($event)"
                              @input="autosizeMsgComposer($event.target)"
                              @keydown.escape="editingMsg && cancelEditMsg()"
                              @keydown="onMsgComposerKeydown($event)"
                              placeholder="Type a message"
                              class="msg-composer-input flex-1 min-w-0 text-[13px] border border-[#E4E7EC] rounded-[12px] px-3 py-2.5 focus:outline-none focus:border-[#1268F3] bg-[#F9FAFB] focus:bg-white resize-none max-h-28 overflow-y-auto"
                              style="min-height:42px"></textarea>
                    <button type="button" @click="sendComposer()"
                            :disabled="(!messageText.trim() && !msgPending.length) || _sendingAttachment || _savingEdit"
                            class="text-[11px] font-bold px-3 py-2.5 rounded-[10px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors flex items-center gap-1.5 disabled:opacity-50 shrink-0">
                      <svg class="w-3 h-3"><use :href="editingMsg ? '#icon-save' : '#icon-send'"/></svg>
                      <span x-text="editingMsg ? 'Save' : 'Send'"></span>
                    </button>
                  </div>
                  <div class="text-[9px] text-[#98A2B3] mt-1 pl-10">Enter new line · Ctrl+Enter send · paste images above</div>
                </div>
              </div>

              <div x-show="msgShowInfo" x-cloak class="msg-info-pane border-l border-[#E4E7EC] overflow-y-auto shrink-0 bg-white hidden md:flex md:flex-col">
                <div class="px-3 py-2.5 border-b border-[#E4E7EC] flex items-center justify-between">
                  <span class="text-[12px] font-bold text-[#172B3A]" x-text="activeGroup ? 'Group info' : 'Shared files'"></span>
                  <button type="button" @click="msgShowInfo=false" class="text-[#667085] text-[12px]">✕</button>
                </div>
                <div class="p-3 space-y-2">
                  <div class="text-[11px] text-[#667085]">
                    <div class="font-bold text-[#172B3A]" x-text="activeGroup ? activeGroup.name : activeContact.name"></div>
                    <div x-show="activeContact" x-text="activeContact && activeContact.role"></div>
                    <div x-show="activeGroup" x-text="(activeGroup.members && activeGroup.members.length ? activeGroup.members.length : activeGroup.member_count || 0) + ' members'"></div>
                  </div>
                  <template x-if="activeGroup && activeGroup.members && activeGroup.members.length">
                    <div class="space-y-1 pb-2 border-b border-[#E4E7EC]">
                      <template x-for="mem in activeGroup.members" :key="mem.id">
                        <div class="text-[11px] text-[#344054] truncate" x-text="mem.name + ' · ' + mem.role"></div>
                      </template>
                    </div>
                  </template>
                  <template x-if="activeChatSharedFiles.length===0">
                    <div class="text-[11px] text-[#98A2B3] py-4 text-center">No files yet.</div>
                  </template>
                  <template x-for="f in activeChatSharedFiles" :key="f.msgId+'-'+f.name">
                    <a :href="msgFileUrl(f.msgId,f.name,f.isImage,f.isGroup)" target="_blank" rel="noopener"
                       class="flex items-center gap-2 p-2 rounded-[8px] border border-[#E4E7EC] hover:bg-[#F9FAFB]">
                      <div class="w-9 h-9 rounded-[6px] overflow-hidden bg-[#F2F4F7] flex items-center justify-center shrink-0">
                        <img x-show="f.isImage" :src="msgFileUrl(f.msgId,f.name,true,f.isGroup)" class="w-full h-full object-cover" loading="lazy">
                        <svg x-show="!f.isImage" class="w-3.5 h-3.5 text-[#667085]"><use href="#icon-paperclip"/></svg>
                      </div>
                      <div class="min-w-0 flex-1">
                        <div class="text-[11px] font-semibold text-[#172B3A] truncate" x-text="f.name"></div>
                        <div class="text-[9px] text-[#98A2B3]" :title="_fmtMsgFull(f.at)" x-text="_fmtMsgListTime(f.at)"></div>
                      </div>
                    </a>
                  </template>
                </div>
              </div>
            </div>
          </template>
        </div>
      </div>

      <!-- Edit Group modal -->
      <div x-show="editGroupOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-3 sm:p-4" style="background:rgba(7,29,43,0.5)" @click.self="editGroupOpen=false">
        <div class="msg-create-modal bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 16px 40px rgba(7,29,43,0.2);max-height:280px" @click.stop>
          <div class="px-4 py-3 border-b border-[#E4E7EC] flex items-center justify-between shrink-0">
            <h3 class="text-[14px] font-bold text-[#172B3A]">Edit group</h3>
            <button type="button" @click="editGroupOpen=false" class="text-[#667085] w-7 h-7 flex items-center justify-center rounded-[8px] hover:bg-[#F2F4F7]">✕</button>
          </div>
          <div class="px-4 py-3">
            <label class="text-[10px] font-bold text-[#667085] uppercase tracking-wide">Group name</label>
            <input type="text" x-model="editGroupName" maxlength="120" class="mt-1 w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3]">
          </div>
          <div class="px-4 py-3 border-t border-[#E4E7EC] flex justify-end gap-2">
            <button type="button" @click="editGroupOpen=false" class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054]">Cancel</button>
            <button type="button" @click="saveEditGroup()" :disabled="_savingGroupEdit" class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white disabled:opacity-50">Save</button>
          </div>
        </div>
      </div>

      <!-- Add members modal -->
      <div x-show="addMembersOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-3 sm:p-4" style="background:rgba(7,29,43,0.5)" @click.self="addMembersOpen=false">
        <div class="msg-create-modal bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 16px 40px rgba(7,29,43,0.2)" @click.stop>
          <div class="px-4 py-3 border-b border-[#E4E7EC] flex items-center justify-between shrink-0">
            <h3 class="text-[14px] font-bold text-[#172B3A]">Add members</h3>
            <button type="button" @click="addMembersOpen=false" class="text-[#667085] w-7 h-7 flex items-center justify-center rounded-[8px] hover:bg-[#F2F4F7]">✕</button>
          </div>
          <div class="msg-create-modal-body px-4 py-3 space-y-2">
            <div class="flex items-center gap-1.5 border border-[#E4E7EC] rounded-[8px] px-2.5" style="height:34px">
              <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
              <input type="text" x-model="addMembersSearch" placeholder="Search people…" class="flex-1 min-w-0 text-[12px] bg-transparent focus:outline-none text-[#172B3A] placeholder:text-[#98A2B3]">
            </div>
            <div class="msg-create-members border border-[#E4E7EC] rounded-[8px]">
              <template x-if="addMembersOptions.length===0">
                <div class="p-3 text-[12px] text-[#667085]">No more people to add</div>
              </template>
              <template x-for="c in addMembersOptions" :key="'am-'+c.id">
                <label class="flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-[#F9FAFB] border-b border-[#F2F4F7] last:border-0">
                  <input type="checkbox" class="rounded border-[#D0D5DD]"
                         :checked="addMembersIds.includes(c.id)"
                         @change="toggleAddMember(c.id)">
                  <span class="w-7 h-7 rounded-full bg-[#EEF4FF] text-[#175CD3] text-[9px] font-extrabold flex items-center justify-center shrink-0" x-text="c._initials"></span>
                  <span class="min-w-0 flex-1">
                    <span class="block text-[12px] font-semibold text-[#172B3A] truncate" x-text="c.name"></span>
                    <span class="block text-[10px] text-[#98A2B3]" x-text="c.role"></span>
                  </span>
                </label>
              </template>
            </div>
          </div>
          <div class="px-4 py-3 border-t border-[#E4E7EC] flex justify-end gap-2 shrink-0">
            <button type="button" @click="addMembersOpen=false" class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054]">Cancel</button>
            <button type="button" @click="saveAddMembers()" :disabled="_savingGroupEdit || !addMembersIds.length" class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white disabled:opacity-50">Add</button>
          </div>
        </div>
      </div>

      <!-- Create Group modal (compact, viewport-safe) -->
      <div x-show="createGroupOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-3 sm:p-4" style="background:rgba(7,29,43,0.5)" @click.self="createGroupOpen=false">
        <div class="msg-create-modal bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 16px 40px rgba(7,29,43,0.2)" @click.stop>
          <div class="px-4 py-3 border-b border-[#E4E7EC] flex items-center justify-between shrink-0">
            <h3 class="text-[14px] font-bold text-[#172B3A]">Create Group</h3>
            <button type="button" @click="createGroupOpen=false" class="text-[#667085] hover:text-[#172B3A] w-7 h-7 flex items-center justify-center rounded-[8px] hover:bg-[#F2F4F7]">✕</button>
          </div>
          <div class="msg-create-modal-body px-4 py-3 space-y-3">
            <div>
              <label class="text-[10px] font-bold text-[#667085] uppercase tracking-wide">Group name</label>
              <input type="text" x-model="createGroupForm.name" maxlength="120" placeholder="e.g. Field Team"
                     class="mt-1 w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3]"
                     :class="createGroupForm.errors.name ? 'border-[#F04438]' : 'border-[#E4E7EC]'">
              <div x-show="createGroupForm.errors.name" class="text-[11px] text-[#B42318] mt-1" x-text="createGroupForm.errors.name"></div>
            </div>
            <div>
              <div class="flex items-center justify-between gap-2 mb-1">
                <label class="text-[10px] font-bold text-[#667085] uppercase tracking-wide">Members</label>
                <span class="text-[10px] text-[#98A2B3]" x-text="createGroupSelectedCount ? (createGroupSelectedCount+' selected') : 'Optional'"></span>
              </div>
              <div class="flex items-center gap-1.5 border border-[#E4E7EC] rounded-[8px] px-2.5 mb-2" style="height:34px">
                <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
                <input type="text" x-model="createGroupSearch" placeholder="Search people…"
                       class="flex-1 min-w-0 text-[12px] bg-transparent focus:outline-none text-[#172B3A] placeholder:text-[#98A2B3]">
              </div>
              <div class="msg-create-members border border-[#E4E7EC] rounded-[8px]">
                <template x-if="createGroupMemberOptions.length===0">
                  <div class="p-3 text-[12px] text-[#667085]">No teammates found</div>
                </template>
                <template x-for="c in createGroupMemberOptions" :key="'m-'+c.id">
                  <label class="flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-[#F9FAFB] border-b border-[#F2F4F7] last:border-0">
                    <input type="checkbox" class="rounded border-[#D0D5DD]"
                           :checked="createGroupForm.memberIds.includes(c.id)"
                           @change="toggleCreateGroupMember(c.id)">
                    <span class="w-7 h-7 rounded-full bg-[#EEF4FF] text-[#175CD3] text-[9px] font-extrabold flex items-center justify-center shrink-0" x-text="c._initials"></span>
                    <span class="min-w-0 flex-1">
                      <span class="block text-[12px] font-semibold text-[#172B3A] truncate" x-text="c.name"></span>
                      <span class="block text-[10px] text-[#98A2B3] truncate" x-text="c.role"></span>
                    </span>
                  </label>
                </template>
              </div>
            </div>
          </div>
          <div class="px-4 py-3 border-t border-[#E4E7EC] flex justify-end gap-2 shrink-0 bg-white">
            <button type="button" @click="createGroupOpen=false" class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054]">Cancel</button>
            <button type="button" @click="createGroupSubmit()" :disabled="_creatingGroup"
                    class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] disabled:opacity-50">
              <span x-text="_creatingGroup ? 'Creating…' : 'Create'"></span>
            </button>
          </div>
        </div>
      </div>
      <!-- ── Image viewer ─────────────────────────────────────────────────── -->
      <div x-show="lightbox.open" x-cloak class="fixed inset-0 z-[90] flex flex-col" style="background:rgba(7,13,20,0.94)"
           @keydown.escape.window="closeLightbox()"
           @keydown.arrow-left.window="lightbox.open && stepLightbox(-1)"
           @keydown.arrow-right.window="lightbox.open && stepLightbox(1)">

        <!-- Header: who sent it, when, and what you can do with it -->
        <div class="flex items-center justify-between gap-3 px-4 shrink-0" style="height:64px">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 rounded-full bg-[#1268F3] flex items-center justify-center shrink-0">
              <svg class="w-4 h-4 text-white"><use href="#icon-user"/></svg>
            </div>
            <div class="min-w-0">
              <div class="text-[13px] font-bold text-white truncate" x-text="lightboxItem && lightboxItem.sender"></div>
              <div class="text-[11px] text-white/60 truncate" x-text="lightboxItem && lightboxItem.when"></div>
            </div>
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <button type="button" @click="replyFromLightbox()" title="Reply to this message"
                    class="flex items-center gap-1.5 text-[11px] font-bold text-white/90 hover:text-white hover:bg-white/10 rounded-[8px] px-2.5 py-2">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
              <span class="hidden sm:inline">Reply</span>
            </button>
            <button type="button" @click="forwardFromLightbox()" title="Forward"
                    class="flex items-center gap-1.5 text-[11px] font-bold text-white/90 hover:text-white hover:bg-white/10 rounded-[8px] px-2.5 py-2">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 17 20 12 15 7"/><path d="M4 18v-2a4 4 0 0 1 4-4h12"/></svg>
              <span class="hidden sm:inline">Forward</span>
            </button>
            <a :href="lightboxItem && lightboxItem.href" :download="lightboxItem && lightboxItem.name" title="Download"
               class="flex items-center gap-1.5 text-[11px] font-bold text-white/90 hover:text-white hover:bg-white/10 rounded-[8px] px-2.5 py-2">
              <svg class="w-4 h-4"><use href="#icon-download"/></svg>
              <span class="hidden sm:inline">Download</span>
            </a>
            <button type="button" x-show="canDeleteLightboxItem" @click="deleteFromLightbox()" title="Delete this image"
                    class="flex items-center gap-1.5 text-[11px] font-bold text-[#FDA29B] hover:text-white hover:bg-[#B42318] rounded-[8px] px-2.5 py-2">
              <svg class="w-4 h-4"><use href="#icon-trash-2"/></svg>
              <span class="hidden sm:inline">Delete</span>
            </button>
            <button type="button" @click="closeLightbox()" title="Close (Esc)"
                    class="text-white/90 hover:text-white hover:bg-white/10 rounded-[8px] p-2 ml-1">
              <svg class="w-5 h-5"><use href="#icon-x"/></svg>
            </button>
          </div>
        </div>

        <!-- Stage. Backdrop click closes; the image itself does not. -->
        <div class="flex-1 min-h-0 relative flex items-center justify-center px-4 pb-2" @click.self="closeLightbox()">
          <button type="button" x-show="lightbox.items.length>1" @click="stepLightbox(-1)" title="Previous"
                  class="absolute left-3 w-10 h-10 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center z-10">
            <svg class="w-5 h-5"><use href="#icon-chevron-left"/></svg>
          </button>
          <img :src="lightboxItem && lightboxItem.src" :alt="lightboxItem && lightboxItem.name"
               class="max-h-full max-w-full object-contain rounded-[8px]">
          <button type="button" x-show="lightbox.items.length>1" @click="stepLightbox(1)" title="Next"
                  class="absolute right-3 w-10 h-10 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center z-10">
            <svg class="w-5 h-5"><use href="#icon-chevron-right"/></svg>
          </button>
        </div>

        <!-- Filmstrip of every image in this conversation -->
        <div x-show="lightbox.items.length>1" class="shrink-0 flex items-center justify-center gap-2 overflow-x-auto px-4 py-3">
          <template x-for="(it, i) in lightbox.items" :key="it.key">
            <button type="button" @click="lightbox.idx = i"
                    class="w-14 h-14 rounded-[6px] overflow-hidden shrink-0 border-2"
                    :class="i===lightbox.idx ? 'border-[#25D366]' : 'border-transparent opacity-60 hover:opacity-100'">
              <img :src="it.src" :alt="it.name" class="w-full h-full object-cover" loading="lazy">
            </button>
          </template>
        </div>
      </div>

      <!-- ── Forward to … ─────────────────────────────────────────────────── -->
      <div x-show="forwardOpen" x-cloak class="fixed inset-0 z-[95] flex items-center justify-center p-3 sm:p-4"
           style="background:rgba(7,29,43,0.5)" @click.self="forwardOpen=false" @keydown.escape.window="forwardOpen=false">
        <div class="msg-create-modal bg-white rounded-[12px] border border-[#E4E7EC]" style="box-shadow:0 16px 40px rgba(7,29,43,0.2)" @click.stop>
          <div class="px-4 py-3 border-b border-[#E4E7EC] flex items-center justify-between shrink-0">
            <h3 class="text-[14px] font-bold text-[#172B3A]">Forward to…</h3>
            <button type="button" @click="forwardOpen=false" class="text-[#667085] w-7 h-7 flex items-center justify-center rounded-[8px] hover:bg-[#F2F4F7]">✕</button>
          </div>
          <div class="msg-create-modal-body px-4 py-3 space-y-2">
            <div x-show="forwardSrc && forwardSrc.preview" class="text-[11px] text-[#667085] bg-[#F9FAFB] border border-[#E4E7EC] rounded-[8px] px-2.5 py-1.5 truncate"
                 x-text="forwardSrc && forwardSrc.preview"></div>
            <div class="flex items-center gap-1.5 border border-[#E4E7EC] rounded-[8px] px-2.5" style="height:34px">
              <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
              <input type="text" x-model="forwardSearch" placeholder="Search people or groups…"
                     class="flex-1 min-w-0 text-[12px] bg-transparent focus:outline-none text-[#172B3A] placeholder:text-[#98A2B3]">
            </div>
            <div class="msg-create-members border border-[#E4E7EC] rounded-[8px]">
              <template x-for="g in forwardGroupOptions" :key="'fg-'+g.id">
                <label class="flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-[#F9FAFB] border-b border-[#F2F4F7] last:border-0">
                  <input type="checkbox" class="rounded border-[#D0D5DD]" :checked="forwardGroupIds.includes(g.id)" @change="toggleForwardGroup(g.id)">
                  <span class="w-7 h-7 rounded-full bg-[#F2F4F7] text-[#344054] text-[9px] font-extrabold flex items-center justify-center shrink-0" x-text="g._initials"></span>
                  <span class="min-w-0 flex-1">
                    <span class="block text-[12px] font-semibold text-[#172B3A] truncate" x-text="g.name"></span>
                    <span class="block text-[10px] text-[#98A2B3]" x-text="(g.member_count||0)+' members'"></span>
                  </span>
                </label>
              </template>
              <template x-for="c in forwardContactOptions" :key="'fc-'+c.id">
                <label class="flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-[#F9FAFB] border-b border-[#F2F4F7] last:border-0">
                  <input type="checkbox" class="rounded border-[#D0D5DD]" :checked="forwardAccountIds.includes(c.id)" @change="toggleForwardAccount(c.id)">
                  <span class="w-7 h-7 rounded-full bg-[#EEF4FF] text-[#175CD3] text-[9px] font-extrabold flex items-center justify-center shrink-0" x-text="c._initials"></span>
                  <span class="min-w-0 flex-1">
                    <span class="block text-[12px] font-semibold text-[#172B3A] truncate" x-text="c.name"></span>
                    <span class="block text-[10px] text-[#98A2B3] truncate" x-text="c.role"></span>
                  </span>
                </label>
              </template>
              <template x-if="forwardContactOptions.length===0 && forwardGroupOptions.length===0">
                <div class="p-3 text-[12px] text-[#667085]">No matches</div>
              </template>
            </div>
          </div>
          <div class="px-4 py-3 border-t border-[#E4E7EC] flex items-center justify-between gap-2 shrink-0">
            <span class="text-[11px] text-[#98A2B3]" x-text="forwardTargetCount ? forwardTargetCount+' selected' : ''"></span>
            <div class="flex gap-2">
              <button type="button" @click="forwardOpen=false" class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054]">Cancel</button>
              <button type="button" @click="submitForward()" :disabled="!forwardTargetCount || _forwarding"
                      class="text-[12px] font-bold px-3 py-1.5 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] disabled:opacity-50">
                <span x-text="_forwarding ? 'Sending…' : 'Forward'"></span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div><!-- /messages -->
