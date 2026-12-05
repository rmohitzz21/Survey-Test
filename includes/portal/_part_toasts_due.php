<!-- ═══ TOAST NOTIFICATIONS ══════════════════════════════════════════════════ -->
<div class="sp-toast-stack fixed top-4 right-4 z-[100] flex flex-col gap-2 pointer-events-none">
  <template x-for="t in toasts" :key="t.id">
    <div class="pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-[10px] text-[12px] font-semibold shadow-lg border min-w-[220px] max-w-[320px] toast-enter"
         :class="t.type==='success'?'bg-[#ECFDF3] text-[#16803C] border-[#BBF7D0]':t.type==='error'?'bg-[#FEF3F2] text-[#B42318] border-[#FECDCA]':'bg-white text-[#172B3A] border-[#E4E7EC]'">
      <svg x-show="t.type==='success'" class="w-3.5 h-3.5 shrink-0"><use href="#icon-check-circle"/></svg>
      <svg x-show="t.type==='error'" class="w-3.5 h-3.5 shrink-0"><use href="#icon-alert-circle"/></svg>
      <span x-text="t.msg" class="flex-1"></span>
      <button @click="toasts=toasts.filter(x=>x.id!==t.id)" class="opacity-50 hover:opacity-100 ml-1">✕</button>
    </div>
  </template>
</div>

<!-- ═══ DUE-SOON WARNING ════════════════════════════════════════════════════ -->
<div x-show="dueWarnOpen" x-cloak
     class="sp-due-warn-backdrop fixed inset-0 z-[110]"
     style="background:rgba(7,29,43,0.55)"
     @click.self="dismissDueWarn()"
     @keydown.escape.window="dueWarnOpen && dismissDueWarn()">
  <div class="sp-due-warn-card" @click.stop
       style="width:100%;max-width:400px;border-radius:14px;overflow:hidden;box-shadow:0 16px 48px rgba(0,0,0,.28)">
    <div class="sp-due-warn-head" style="padding:16px 18px;display:flex;align-items:flex-start;gap:12px">
      <div class="sp-due-warn-icon" style="width:40px;height:40px;border-radius:999px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <svg class="w-5 h-5" style="color:#B42318"><use href="#icon-clock"/></svg>
      </div>
      <div style="min-width:0;flex:1">
        <div class="sp-due-warn-title" style="font-size:15px;font-weight:800;line-height:1.3">Due in a few minutes</div>
        <div class="sp-due-warn-sub" style="font-size:12px;margin-top:4px;line-height:1.4">Finish or update these before they go overdue.</div>
      </div>
      <button type="button" @click.prevent.stop="dismissDueWarn()" class="sp-due-warn-x" style="border:0;background:transparent;font-size:18px;line-height:1;cursor:pointer;padding:2px 4px;flex-shrink:0" aria-label="Close">✕</button>
    </div>
    <div style="padding:12px 16px;display:flex;flex-direction:column;gap:8px;max-height:min(42vh,300px);overflow-y:auto">
      <template x-for="item in dueWarnList" :key="item.key">
        <button type="button" @click.prevent="openDueWarnItem(item)" class="sp-due-warn-item"
                style="width:100%;text-align:left;border-radius:10px;padding:10px 12px;cursor:pointer;border:1px solid transparent">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
            <span class="sp-due-warn-id" style="font-size:12px;font-weight:800;min-width:0;overflow:hidden;text-overflow:ellipsis" x-text="item.id"></span>
            <span class="sp-due-warn-badge" style="font-size:10px;font-weight:800;padding:3px 8px;border-radius:999px;white-space:nowrap;flex-shrink:0"
                  x-text="item.mins+' min left'"></span>
          </div>
          <div class="sp-due-warn-label" style="font-size:12px;font-weight:600;margin-top:4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="item.label"></div>
          <div class="sp-due-warn-hint" style="font-size:10px;margin-top:2px" x-text="item.kind==='task' ? 'Tap to open task steps' : 'Tap to open inquiry'"></div>
        </button>
      </template>
    </div>
    <div class="sp-due-warn-foot" style="padding:12px 16px;display:flex;justify-content:flex-end;gap:8px">
      <button type="button" @click.prevent.stop="dismissDueWarn()" class="sp-due-warn-dismiss"
              style="font-size:12px;font-weight:700;padding:8px 16px;border-radius:8px;border:0;cursor:pointer">Dismiss</button>
    </div>
  </div>
</div>

<!-- Mobile sidebar backdrop -->
<div x-show="_mob" @click="_mob=false" class="fixed inset-0 z-30 md:hidden" style="background:rgba(0,0,0,0.45)" x-cloak></div>
