<!-- Member Profile Drawer -->
<div x-show="profileFor" x-cloak @click.self="profileFor=null" @keydown.escape.window="profileFor=null"
     class="fixed inset-0 z-50 flex justify-end" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <!-- max-width inline: the prebuilt app.css has no max-w-[440px] utility -->
  <div class="bg-white w-full h-full flex flex-col" style="max-width:440px;box-shadow:-8px 0 40px rgba(7,29,43,0.18)">
    <!-- inline geometry: the prebuilt app.css has no py-5 / w-12 / h-12 utilities -->
    <div class="px-5 shrink-0" style="background:#071D2B;padding-top:20px;padding-bottom:20px">
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="rounded-full flex items-center justify-center shrink-0"
               style="width:48px;height:48px;background:rgba(255,255,255,0.12);border:2px solid rgba(255,255,255,0.18)">
            <span class="text-[14px] font-extrabold text-white" x-text="initials(profileFor?.name)"></span>
          </div>
          <div class="min-w-0">
            <h2 class="text-[17px] font-bold text-white leading-tight truncate" x-text="profileFor?.name"></h2>
            <p class="text-[11px] mt-0.5 truncate flex items-center gap-1" style="color:rgba(255,255,255,0.55)">
              <svg class="w-2.5 h-2.5 shrink-0"><use href="#icon-mail"/></svg>
              <span class="truncate" x-text="profileFor?.email"></span>
            </p>
          </div>
        </div>
        <button @click="profileFor=null" class="hover:text-white transition-colors text-xl shrink-0" style="color:rgba(255,255,255,0.5)">✕</button>
      </div>
      <!-- Chips are inline-styled: the dark header needs its own palette, and the light
           roleBadge()/statusPill() markup is unreadable on it. -->
      <div class="flex items-center gap-1.5 mt-3 flex-wrap">
        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
              style="background:rgba(255,255,255,0.14);color:#fff" x-text="profileFor?.role || 'Member'"></span>
        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
              :style="profileFor?.status==='approved' ? 'background:rgba(61,220,132,0.16);color:#3DDC84'
                     : profileFor?.status==='blocked' ? 'background:rgba(255,255,255,0.12);color:#D1D9E6'
                     : 'background:rgba(254,223,137,0.16);color:#FEDF89'"
              x-text="profileFor?.status==='approved' ? 'Active' : (profileFor?.status||'')"></span>
        <span class="text-[10px] px-2 py-0.5 rounded-full" style="background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.6)"
              x-text="'Joined '+(profileFor?.requested_at||'')"></span>
      </div>
    </div>

    <!-- Workload at a glance inline grid, the prebuilt app.css has no grid-cols-4 utility -->
    <div class="shrink-0 border-b border-[#E4E7EC]" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr))">
      <template x-for="(s,si) in (profileFor ? [
            {l:'Inquiries', v:memberStats(profileFor.name).inqs,   c:darkMode?'#E6EAF0':'#172B3A'},
            {l:'Open',      v:memberStats(profileFor.name).open,   c:'#1268F3'},
            {l:'Closed',    v:memberStats(profileFor.name).closed, c:'#16803C'},
            {l:'Open tasks',v:memberStats(profileFor.name).tasks,  c:'#B54708'}] : [])" :key="s.l">
        <!-- no divider after the last cell, and the divider follows the theme -->
        <div class="px-3 py-3 text-center"
             :style="si<3 ? 'border-right:1px solid '+(darkMode?'#232A33':'#E4E7EC') : ''">
          <div class="text-[17px] font-bold leading-none" :style="'color:'+s.c" x-text="s.v"></div>
          <div class="text-[9px] font-bold uppercase tracking-[0.04em] text-[#98A2B3] mt-1" x-text="s.l"></div>
        </div>
      </template>
    </div>

    <div class="overflow-y-auto flex-1 p-5 space-y-4">
      <!-- Role & Responsibilities -->
      <div class="border border-[#E4E7EC] rounded-[10px] p-4">
        <div class="flex items-center justify-between gap-2 mb-2.5">
          <div class="text-[12px] font-bold text-[#172B3A]">Role &amp; Responsibilities</div>
          <span x-html="roleBadge(profileFor?.role||'Member')"></span>
        </div>

        <template x-if="!profileDescEdit">
          <div>
            <!-- One line reads as prose; several read as a list. A lone bullet looks like a bug. -->
            <template x-if="roleDescLines(profileFor?.role_description).length===1">
              <p class="text-[12px] text-[#344054] leading-snug" x-text="roleDescLines(profileFor?.role_description)[0]"></p>
            </template>
            <template x-if="roleDescLines(profileFor?.role_description).length>1">
              <ul class="space-y-1.5">
                <template x-for="(line,li) in roleDescLines(profileFor?.role_description)" :key="li">
                  <li class="flex gap-2 text-[12px] text-[#344054] leading-snug">
                    <span class="text-[#98A2B3] shrink-0">•</span><span x-text="line"></span>
                  </li>
                </template>
              </ul>
            </template>
            <template x-if="!roleDescLines(profileFor?.role_description).length">
              <div class="text-[11px] text-[#98A2B3] italic">No responsibilities described yet.</div>
            </template>
            <?php if (is_admin()): ?>
            <button @click="profileDescDraft=profileFor?.role_description||''; profileDescEdit=true"
                    class="mt-3 text-[11px] font-bold px-3 py-1.5 rounded-[8px] border border-[#E4E7EC] text-[#344054] hover:bg-[#F2F4F7] transition-colors">
              <span x-text="profileFor?.role_description ? 'Edit description' : 'Add description'"></span>
            </button>
            <?php endif; ?>
          </div>
        </template>

        <?php if (is_admin()): ?>
        <template x-if="profileDescEdit">
          <div>
            <textarea x-model="profileDescDraft" maxlength="600" rows="6"
                      placeholder="One responsibility per line…"
                      class="w-full text-[12px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
            <div class="flex items-center justify-between mt-1.5">
              <span class="text-[10px]" style="font-variant-numeric:tabular-nums"
                    :class="profileDescDraft.length>=600?'text-[#B42318] font-bold':'text-[#98A2B3]'"
                    x-text="profileDescDraft.length+' / 600'"></span>
              <div class="flex gap-2">
                <button @click="profileDescEdit=false" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Cancel</button>
                <button @click="saveRoleDescription()" class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] bg-[#175CD3] text-white hover:bg-[#1349a8] transition-colors">Save</button>
              </div>
            </div>
          </div>
        </template>
        <?php endif; ?>
      </div>

      <!-- Account -->
      <div class="border border-[#E4E7EC] rounded-[10px] overflow-hidden">
        <div class="px-4 py-2.5 bg-[#F8FAFC] border-b border-[#E4E7EC] text-[12px] font-bold text-[#172B3A]">Account</div>
        <div class="divide-y divide-[#E4E7EC]">
          <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-[11px]">
            <span class="text-[#667085]">Status</span><span x-html="statusPill(profileFor?.status||'pending')"></span>
          </div>
          <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-[11px]">
            <span class="text-[#667085]">Role</span><span x-html="roleBadge(profileFor?.role||'Member')"></span>
          </div>
          <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-[11px]">
            <span class="text-[#667085]">Email</span>
            <a :href="'mailto:'+(profileFor?.email||'')" class="font-semibold text-[#175CD3] hover:underline truncate" x-text="profileFor?.email"></a>
          </div>
          <div class="flex items-center justify-between gap-3 px-4 py-2.5 text-[11px]">
            <span class="text-[#667085]">Joined</span><span class="font-semibold text-[#344054]" x-text="profileFor?.requested_at"></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer stays pinned so the primary action is reachable without scrolling -->
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 shrink-0 bg-white">
      <button type="button" @click="spGoPage('dashboard', { employee: profileFor.name }); profileFor=null"
              class="w-full flex items-center justify-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#EEF4FF] text-[#175CD3] hover:bg-[#1268F3] hover:text-white transition-colors">
        <svg class="w-3 h-3"><use href="#icon-file-text"/></svg> View their inquiries
      </button>
    </div>
  </div>
</div>

<!-- Delete Account Confirm -->
<?php if (is_master_admin()): ?>
<div x-show="confirmDeleteAccount" x-cloak @click.self="confirmDeleteAccount=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.55);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[12px] w-full max-w-[380px] p-5" style="box-shadow:0 20px 60px rgba(7,29,43,0.25)">
    <div class="flex items-center gap-2.5 mb-2">
      <div class="w-8 h-8 rounded-full bg-[#FEF3F2] flex items-center justify-center shrink-0 text-[#B42318]">✕</div>
      <h3 class="text-[15px] font-bold text-[#071D2B]">Delete user?</h3>
    </div>
    <p class="text-[12px] text-[#667085] mb-4 leading-[1.5]">
      This permanently removes <span class="font-bold text-[#172B3A]" x-text="confirmDeleteAccount?.name"></span>
      (<span x-text="confirmDeleteAccount?.email"></span>) from the system. This cannot be undone.
    </p>
    <div class="flex justify-end gap-2">
      <button @click="confirmDeleteAccount=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] border border-[#E4E7EC] text-[#344054] hover:bg-[#F2F4F7] transition-colors">Cancel</button>
      <button @click="accountAction('delete',confirmDeleteAccount.id,confirmDeleteAccount.name);confirmDeleteAccount=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#B42318] text-white hover:bg-[#9a1e14] transition-colors">Delete User</button>
    </div>
  </div>
</div>
<?php endif; ?>

