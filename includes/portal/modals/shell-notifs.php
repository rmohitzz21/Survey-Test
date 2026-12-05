<!-- Notifications Modal -->
<div x-show="notifsOpen" x-cloak @click.self="notifsOpen=false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[580px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 class="text-[17px] font-bold text-white leading-tight">Notifications</h2>
        <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.6)" x-text="unreadCount>0 ? unreadCount+' unread' : 'All caught up'"></p>
      </div>
      <button @click="notifsOpen=false" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1">
      <template x-if="notifications.length===0">
        <div class="flex flex-col items-center justify-center p-8 text-center">
          <svg class="w-9 h-9 text-[#D1D9E6] mb-3"><use href="#icon-bell"/></svg>
          <div class="text-[14px] font-bold text-[#344054] mb-1">No notifications</div>
          <div class="text-[12px] text-[#667085]">You're all caught up.</div>
        </div>
      </template>
      <template x-if="notifications.length>0">
        <div class="divide-y divide-[#E4E7EC]">
          <template x-for="n in notifications" :key="n.id">
            <div class="flex gap-3 px-5 py-3.5 transition-colors"
                 :class="[n.is_read?'bg-white':'bg-[#EEF4FF]', n.inquiry_id?'cursor-pointer hover:bg-[#F2F4F7]':'']"
                 @click="n.inquiry_id && openNotifInquiry(n)">
              <div class="w-7 h-7 rounded-full shrink-0 flex items-center justify-center mt-0.5"
                   :class="n.is_read?'bg-[#F2F4F7]':'bg-[#1268F3]'">
                <svg class="w-3.5 h-3.5" :class="n.is_read?'text-[#667085]':'text-white'"><use href="#icon-bell"/></svg>
              </div>
              <div class="flex-1 min-w-0">
                <div class="text-[12px] font-bold text-[#172B3A] mb-0.5" x-text="n.title"></div>
                <div class="text-[11px] text-[#667085] line-clamp-2" x-text="n.body"></div>
                <div class="text-[10px] text-[#B8CCED] mt-1" x-text="n.time_label"></div>
              </div>
            </div>
          </template>
        </div>
      </template>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex items-center justify-between shrink-0 rounded-b-[14px] bg-white">
      <button x-show="notifications.length > 0" @click="clearAllNotifs()"
              class="text-[12px] font-bold px-4 py-2 rounded-[8px] text-[#B42318] hover:bg-[#FEF3F2] transition-colors">
        Clear All
      </button>
      <button @click="notifsOpen=false" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Close</button>
    </div>
  </div>
</div>

