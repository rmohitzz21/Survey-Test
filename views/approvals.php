    <!-- ── APPROVALS VIEW ─────────────────────────────────────────────────── -->
    <?php if (is_admin()): ?>
    <div x-show="view==='approvals'" x-cloak class="space-y-5 min-w-0">

      <!-- Header -->
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <div class="text-[17px] font-bold text-[#172B3A]">Team &amp; Access</div>
          <div class="text-[11px] text-[#667085] mt-0.5">Review sign-up requests, set roles and responsibilities, control who gets in.</div>
        </div>
        <?php if (is_admin()): ?>
        <a href="admin/" class="inline-flex items-center gap-1.5 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#071D2B] text-white hover:bg-[#1268F3] transition-colors">
          <svg class="w-3.5 h-3.5"><use href="#icon-shield-check"/></svg>
          Inquiry admin tools
        </a>
        <a href="admin/?panel=role" class="inline-flex items-center gap-1.5 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors">
          Manage Role
        </a>
        <?php endif; ?>
        <?php if (!is_master_admin()): ?>
        <div class="flex items-center gap-1.5 text-[10px] font-semibold text-[#175CD3] bg-[#EEF4FF] border border-[#DBEAFE] rounded-full px-3 py-1.5">
          <svg class="w-3 h-3 shrink-0"><use href="#icon-shield-check"/></svg>
          Changing roles and deleting accounts is Master Admin only
        </div>
        <?php endif; ?>
      </div>

      <!-- Pending Requests: an amber card while there is something to do, a slim strip when clear -->
      <template x-if="pendingCount===0">
        <div class="flex items-center gap-2 rounded-[10px] border border-[#BBF7D0] bg-[#ECFDF3] px-4 py-2.5">
          <svg class="w-3.5 h-3.5 text-[#16803C] shrink-0"><use href="#icon-shield-check"/></svg>
          <span class="text-[11px] font-semibold text-[#16803C]">No sign-up requests waiting</span>
          <span class="text-[11px] text-[#667085]">new registrations land here for approval.</span>
        </div>
      </template>

      <template x-if="pendingCount>0">
        <div class="bg-white rounded-[12px] border-2 border-[#FEF0C7] overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
          <div class="px-5 py-3.5 bg-[#FFFAEB] border-b border-[#FEF0C7] flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
              <span class="w-6 h-6 rounded-full bg-[#FFFAEB] flex items-center justify-center shrink-0 text-[11px] font-extrabold text-[#B54708]" style="border:1px solid #FEF0C7" x-text="pendingCount"></span>
              <div class="min-w-0">
                <div class="text-[13px] font-bold text-[#172B3A]">Pending Requests</div>
                <div class="text-[11px] text-[#B54708]" x-text="pendingCount+' person'+(pendingCount>1?'s are':' is')+' waiting for access'"></div>
              </div>
            </div>
          </div>
          <div class="divide-y divide-[#F2F4F7]">
            <template x-for="a in accounts.filter(a=>a.status==='pending')" :key="a.id">
              <div class="flex items-center gap-3 px-5 py-3">
                <div class="w-9 h-9 rounded-full bg-[#EEF4FF] flex items-center justify-center shrink-0">
                  <span class="text-[11px] font-extrabold text-[#175CD3]" x-text="initials(a.name)"></span>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="text-[12px] font-bold text-[#172B3A] truncate" x-text="a.name"></div>
                  <div class="text-[11px] text-[#667085] flex items-center gap-1 truncate">
                    <svg class="w-2.5 h-2.5 shrink-0"><use href="#icon-mail"/></svg><span class="truncate" x-text="a.email"></span>
                  </div>
                </div>
                <div class="text-[10px] text-[#98A2B3] shrink-0 hidden sm:flex items-center gap-1">
                  <svg class="w-2.5 h-2.5"><use href="#icon-clock"/></svg><span x-text="a.requested_at"></span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <button @click="accountAction('approve',a.id,a.name)" class="flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#16803C] text-white hover:bg-[#136832] transition-colors">✓ Approve</button>
                  <button @click="accountAction('reject',a.id,a.name)"  class="flex items-center gap-1 text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#FEF3F2] text-[#B42318] hover:bg-[#B42318] hover:text-white transition-colors">✕ Reject</button>
                </div>
              </div>
            </template>
          </div>
        </div>
      </template>

      <!-- Team Directory -->
      <div class="bg-white rounded-[12px] border border-[#E4E7EC] overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="px-5 py-4 border-b border-[#E4E7EC] flex flex-wrap items-center justify-between gap-3">
          <div>
            <div class="text-[14px] font-bold text-[#172B3A]">Team Directory</div>
            <div class="text-[11px] text-[#667085] mt-0.5"
                 x-text="acctRows.length===acctStats.total-acctStats.pending
                         ? acctRows.length+' account'+(acctRows.length===1?'':'s')
                         : acctRows.length+' of '+(acctStats.total-acctStats.pending)+' shown'"></div>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <!-- Search covers name, email, role and role description -->
            <!-- inline geometry: the prebuilt app.css has no left-2.5 / pl-7 / w-[240px] utilities -->
            <div class="relative">
              <svg class="w-3 h-3 absolute top-1/2 -translate-y-1/2 text-[#98A2B3] pointer-events-none" style="left:10px"><use href="#icon-search"/></svg>
              <input x-model="acctSearch" type="search" placeholder="Search name, email, responsibilities…"
                     style="width:240px;max-width:100%;padding-left:28px;padding-right:10px"
                     class="text-[11px] border border-[#E4E7EC] rounded-[8px] py-1.5 bg-white focus:outline-none focus:border-[#1268F3]" />
            </div>
            <div class="flex items-center gap-1">
              <template x-for="f in [{k:'',l:'All',n:acctStats.total-acctStats.pending},{k:'approved',l:'Active',n:acctStats.active},{k:'blocked',l:'Blocked',n:acctStats.blocked}]" :key="f.l">
                <!-- selected state is inline, same as the Reminders chips: app.css has no bg-[#172B3A] -->
                <button @click="acctStatusFilter=f.k"
                        class="text-[10px] font-bold px-2.5 py-1.5 rounded-[8px] border transition-colors"
                        :style="acctStatusFilter===f.k ? 'background:#344054;border-color:#344054;color:#fff' : ''"
                        :class="acctStatusFilter===f.k ? '' : 'bg-white border-[#E4E7EC] text-[#344054] hover:bg-[#F2F4F7]'">
                  <span x-text="f.l"></span>
                  <span class="ml-1 opacity-60" x-text="f.n"></span>
                </button>
              </template>
            </div>
          </div>
        </div>
        <div class="p-5">
          <div class="rounded-[10px] border border-[#E4E7EC] overflow-hidden overflow-x-auto">
            <table class="w-full text-[11px]" style="min-width:640px">
              <thead><tr class="bg-[#F8FAFC] border-b border-[#E4E7EC]">
                <th class="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">User</th>
                <th class="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Role</th>
                <th class="text-left px-4 py-2.5 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Status</th>
                <th class="text-right px-4 py-2.5 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Actions</th>
              </tr></thead>
              <tbody>
                <template x-if="acctRows.length===0">
                  <tr><td colspan="4" class="px-4 text-center" style="padding-top:2.5rem;padding-bottom:2.5rem">
                    <div class="text-[12px] font-semibold text-[#344054]">No accounts match</div>
                    <div class="text-[11px] text-[#667085] mt-0.5">Try a different search or filter.</div>
                  </td></tr>
                </template>
                <template x-for="(a,i) in acctRows" :key="a.id">
                  <tr class="border-b border-[#E4E7EC] last:border-0 hover:bg-[#F5F8FF] transition-colors" :class="i%2===0?'bg-white':'bg-[#FAFBFC]'">
                    <td class="px-4 py-3">
                      <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-[#EEF4FF] flex items-center justify-center shrink-0">
                          <span class="text-[10px] font-extrabold text-[#175CD3]" x-text="initials(a.name)"></span>
                        </div>
                        <div class="min-w-0">
                          <div class="font-semibold text-[#172B3A] flex items-center gap-1.5">
                            <span class="truncate" x-text="a.name"></span>
                            <span x-show="a.email==='<?= $user['email'] ?>'" class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-[#EEF4FF] text-[#175CD3] shrink-0">You</span>
                          </div>
                          <div class="text-[10px] text-[#667085] truncate" x-text="a.email"></div>
                          <!-- The description itself lives in the profile drawer; this is just a marker -->
                          <div x-show="a.role_description" class="flex items-center gap-1 text-[9px] font-semibold text-[#16803C] mt-0.5">
                            <svg class="w-2.5 h-2.5 shrink-0"><use href="#icon-check-circle"/></svg> Responsibilities set
                          </div>
                        </div>
                      </div>
                    </td>
                    <td class="px-4 py-3">
                      <?php if (is_master_admin()): ?>
                      <template x-if="customRoleFor && customRoleFor.id===a.id">
                        <!-- gap-2, not gap-1: save and cancel sit side by side, so 4px
                             between them was a mis-tap waiting to happen on touch. -->
                        <div class="flex items-center gap-2">
                          <input x-model="customRoleFor.value" placeholder="Role name…" class="text-[10px] border border-[#175CD3] rounded-[6px] px-2 py-1 w-24 focus:outline-none" />
                          <button @click="saveCustomRole(a.id)" class="text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#175CD3] text-white hover:bg-[#1349a8]">✓</button>
                          <button @click="customRoleFor=null" class="text-[10px] px-2 py-1 rounded-[6px] bg-[#F2F4F7] text-[#344054]">✕</button>
                        </div>
                      </template>
                      <template x-if="!customRoleFor || customRoleFor.id!==a.id">
                        <select x-show="a.email!=='<?= $user['email'] ?>'"
                                @change="changeRole(a.id,$event.target.value,a.name)"
                                class="text-[10px] font-semibold border border-[#E4E7EC] rounded-[6px] px-2 py-1 bg-white focus:outline-none text-[#344054] cursor-pointer">
                          <option value="Client" :selected="a.role==='Client'">Client</option>
                          <option value="Member" :selected="a.role==='Member'">Member</option>
                          <option value="Master Admin" :selected="a.role==='Master Admin'">Master Admin</option>
                          <template x-for="cr in customRoles" :key="cr">
                            <option :value="cr" x-text="cr" :selected="a.role===cr"></option>
                          </template>
                          <option value="__custom__">Custom role…</option>
                        </select>
                      </template>
                      <?php else: ?>
                      <span x-html="roleBadge(a.role)"></span>
                      <?php endif; ?>
                    </td>
                    <td class="px-4 py-3" x-html="statusPill(a.status)"></td>
                    <td class="px-4 py-3">
                      <div class="flex items-center justify-end gap-1.5 flex-wrap">
                        <button @click="openProfile(a)"
                          class="flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#F2F4F7] text-[#344054] hover:bg-[#344054] hover:text-white transition-colors">
                          <svg class="w-2.5 h-2.5"><use href="#icon-user"/></svg> Profile
                        </button>
                        <button type="button" @click="spGoPage('dashboard', { employee: a.name })"
                          class="flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors">
                          <svg class="w-2.5 h-2.5"><use href="#icon-file-text"/></svg> View Inquiries
                        </button>
                        <template x-if="a.email!=='<?= $user['email'] ?>'">
                          <div class="flex items-center gap-1.5">
                            <template x-if="a.status==='blocked'">
                              <button @click="accountAction('unblock',a.id,a.name)" class="flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#ECFDF3] text-[#16803C] hover:bg-[#16803C] hover:text-white transition-colors">✓ Unblock</button>
                            </template>
                            <template x-if="a.status!=='blocked'">
                              <button @click="accountAction('block',a.id,a.name)" class="flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#F2F4F7] text-[#344054] hover:bg-[#344054] hover:text-white transition-colors">⊘ Block</button>
                            </template>
                            <?php if (is_master_admin()): ?>
                            <button @click="confirmDeleteAccount=a" class="flex items-center gap-1 text-[10px] font-bold px-2 py-1 rounded-[6px] bg-[#FEF3F2] text-[#B42318] hover:bg-[#B42318] hover:text-white transition-colors">✕ Delete</button>
                            <?php endif; ?>
                          </div>
                        </template>
                      </div>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Add New User (Master Admin only) -->
      <?php if (is_master_admin()): ?>
      <div class="bg-white rounded-[12px] border border-[#E4E7EC] overflow-hidden" style="box-shadow:0 1px 4px rgba(7,29,43,0.04)">
        <div class="px-5 py-4 border-b border-[#E4E7EC] flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-[#EEF4FF] flex items-center justify-center shrink-0">
            <svg class="w-4 h-4 text-[#175CD3]"><use href="#icon-user"/></svg>
          </div>
          <div class="min-w-0">
            <div class="text-[14px] font-bold text-[#172B3A]">Add New User</div>
            <div class="text-[11px] text-[#667085] mt-0.5">Creates an approved account straight away it skips the sign-up queue entirely.</div>
          </div>
        </div>
        <!-- Inner width cap: the view is full-bleed now, and full-width text inputs read badly -->
        <form class="p-5 space-y-5" style="max-width:760px" @submit.prevent="directAddUser()" autocomplete="off">

          <!-- Live preview: exactly how this person will appear in the directory above -->
          <div class="flex items-center gap-3 rounded-[10px] border border-[#E4E7EC] bg-[#F8FAFC] px-4 py-3">
            <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                 :class="newUser.name.trim() ? 'bg-[#EEF4FF]' : 'bg-[#F2F4F7]'">
              <span class="text-[11px] font-extrabold"
                    :class="newUser.name.trim() ? 'text-[#175CD3]' : 'text-[#D1D9E6]'"
                    x-text="newUser.name.trim() ? initials(newUser.name) : '??'"></span>
            </div>
            <div class="min-w-0 flex-1">
              <div class="text-[12px] font-bold truncate"
                   :class="newUser.name.trim() ? 'text-[#172B3A]' : 'text-[#98A2B3]'"
                   x-text="newUser.name.trim() || 'New team member'"></div>
              <div class="text-[10px] truncate"
                   :class="newUser.email.trim() ? 'text-[#667085]' : 'text-[#98A2B3]'"
                   x-text="newUser.email.trim() || 'their email address'"></div>
            </div>
            <span x-show="newUserRole" class="shrink-0" x-html="roleBadge(newUserRole||'Member')"></span>
          </div>

          <!-- ── Person ── -->
          <div>
            <div class="text-[10px] font-bold uppercase tracking-[0.04em] text-[#98A2B3] mb-2">Person</div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-[10px] font-bold text-[#344054] mb-1">Full Name</label>
                <input x-model="newUser.name" placeholder="e.g. Riya Patel" autocomplete="off"
                       class="w-full text-[12px] border rounded-[8px] px-3 py-2 focus:outline-none bg-white"
                       :class="newUserErr.name ? 'border-[#B42318]' : 'border-[#E4E7EC] focus:border-[#175CD3]'" />
                <p class="text-[10px] mt-1" :class="newUserErr.name ? 'text-[#B42318] font-semibold' : 'text-[#98A2B3]'"
                   x-text="newUserErr.name || 'Shown on inquiries and tasks they own.'"></p>
              </div>
              <div>
                <label class="block text-[10px] font-bold text-[#344054] mb-1">Email</label>
                <input type="email" x-model="newUser.email" placeholder="e.g. riya@client.com" autocomplete="off"
                       class="w-full text-[12px] border rounded-[8px] px-3 py-2 focus:outline-none bg-white"
                       :class="newUserErr.email ? 'border-[#B42318]' : 'border-[#E4E7EC] focus:border-[#175CD3]'" />
                <p class="text-[10px] mt-1" :class="newUserErr.email ? 'text-[#B42318] font-semibold' : 'text-[#98A2B3]'"
                   x-text="newUserErr.email || 'Used to sign in. Must be unique.'"></p>
              </div>
            </div>
          </div>

          <!-- ── Access ── -->
          <div>
            <div class="text-[10px] font-bold uppercase tracking-[0.04em] text-[#98A2B3] mb-2">Access</div>

            <label class="block text-[10px] font-bold text-[#344054] mb-1">Role</label>
            <!-- Chips rather than a <select>: three or four options is faster to scan than a dropdown -->
            <div class="flex items-center gap-1.5 flex-wrap">
              <template x-for="r in ['Client','Member','Master Admin', ...customRoles]" :key="r">
                <button type="button" @click="newUser.role=r; newUser.customRole=''"
                        class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] border transition-colors"
                        :style="newUser.role===r ? 'background:#344054;border-color:#344054;color:#fff' : ''"
                        :class="newUser.role===r ? '' : 'bg-white border-[#E4E7EC] text-[#344054] hover:bg-[#F2F4F7]'"
                        x-text="r"></button>
              </template>
              <button type="button" @click="newUser.role='__custom__'"
                      class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] border transition-colors"
                      :style="newUser.role==='__custom__' ? 'background:#344054;border-color:#344054;color:#fff' : ''"
                      :class="newUser.role==='__custom__' ? '' : 'bg-white border-[#E4E7EC] text-[#344054] hover:bg-[#F2F4F7]'">+ Custom</button>
            </div>
            <input x-show="newUser.role==='__custom__'" x-model="newUser.customRole" placeholder="Type role name…"
                   style="max-width:280px"
                   class="w-full mt-2 text-[12px] border border-[#175CD3] rounded-[8px] px-3 py-2 focus:outline-none bg-white" />
            <p class="text-[10px] text-[#98A2B3] mt-1">Responsibilities are set afterwards from their profile.</p>

            <label class="block text-[10px] font-bold text-[#344054] mb-1 mt-3">Password</label>
            <div class="flex items-center gap-2">
              <div class="relative flex-1" style="max-width:340px">
                <input :type="newUser.showPass ? 'text' : 'password'" x-model="newUser.password" placeholder="Min. 6 characters" autocomplete="new-password"
                       style="padding-right:64px"
                       class="w-full text-[12px] border rounded-[8px] px-3 py-2 focus:outline-none bg-white"
                       :class="newUserErr.pass ? 'border-[#B42318]' : 'border-[#E4E7EC] focus:border-[#175CD3]'" />
                <div class="absolute top-1/2 -translate-y-1/2 flex items-center gap-1" style="right:8px">
                  <button type="button" @click="copyNewPassword()" :disabled="!newUser.password" tabindex="-1"
                          :title="newUser.copied ? 'Copied' : 'Copy password'"
                          class="text-[#667085] hover:text-[#344054] disabled:opacity-50">
                    <svg x-show="!newUser.copied" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h10"/></svg>
                    <svg x-show="newUser.copied" class="w-3.5 h-3.5 text-[#16803C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
                  </button>
                  <button type="button" @click="newUser.showPass=!newUser.showPass" tabindex="-1"
                          :title="newUser.showPass ? 'Hide' : 'Show'" class="text-[#667085] hover:text-[#344054]">
                    <svg x-show="!newUser.showPass" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-show="newUser.showPass" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.05-3.293M6.939 6.939A9.953 9.953 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.97 9.97 0 01-1.398 2.567M6.939 6.939L3 3m3.939 3.939l10.122 10.122M3 3l18 18"/></svg>
                  </button>
                </div>
              </div>
              <button type="button" @click="genPassword()"
                      class="flex items-center gap-1.5 text-[11px] font-bold px-3 py-2 rounded-[8px] border border-[#E4E7EC] text-[#344054] hover:bg-[#F2F4F7] transition-colors shrink-0">
                <svg class="w-3 h-3"><use href="#icon-refresh-cw"/></svg> Generate
              </button>
            </div>
            <p class="text-[10px] mt-1" :class="newUserErr.pass ? 'text-[#B42318] font-semibold' : 'text-[#98A2B3]'"
               x-text="newUserErr.pass || (newUser.copied ? 'Copied to clipboard send it to them.' : 'Minimum 6 characters. You will need to share it with them.')"></p>
          </div>

          <div x-show="newUser.error" class="flex items-start gap-2 text-[11px] font-semibold text-[#B42318] bg-[#FEF3F2] border border-[#FECDCA] rounded-[8px] px-3 py-2">
            <svg class="w-3 h-3 shrink-0 mt-px"><use href="#icon-alert-circle"/></svg><span x-text="newUser.error"></span>
          </div>
          <div x-show="newUser.success" class="flex items-start gap-2 text-[11px] font-semibold text-[#16803C] bg-[#ECFDF3] border border-[#BBF7D0] rounded-[8px] px-3 py-2">
            <svg class="w-3 h-3 shrink-0 mt-px"><use href="#icon-check-circle"/></svg><span x-text="newUser.success"></span>
          </div>

          <div class="flex items-center justify-between gap-3 border-t border-[#E4E7EC]" style="padding-top:14px">
            <span class="text-[10px] text-[#98A2B3]">The account is active immediately no approval step.</span>
            <button type="submit" :disabled="!newUserReady || newUser.saving"
                    class="flex items-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#175CD3] text-white hover:bg-[#1349a8] transition-colors shrink-0 disabled:opacity-50 disabled:cursor-not-allowed">
              <template x-if="newUser.saving">
                <svg class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
              </template>
              <template x-if="!newUser.saving"><svg class="w-3 h-3"><use href="#icon-plus"/></svg></template>
              <span x-text="newUser.saving ? 'Adding…' : 'Add User'"></span>
            </button>
          </div>
        </form>
      </div>
      <?php endif; ?>

    </div><!-- /approvals -->
    <?php endif; ?>
