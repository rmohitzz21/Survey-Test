<!-- Notifications Modal -->
<div x-show="notifsOpen" x-cloak @click.self="notifsOpen=false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div role="dialog" aria-modal="true" aria-labelledby="sp-notif-title" class="sp-notif-dialog bg-white rounded-[14px] w-full flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 id="sp-notif-title" class="text-[17px] font-bold text-white leading-tight">Notifications</h2>
        <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.6)" x-text="unreadCount>0 ? unreadCount+' unread' : 'All caught up'"></p>
      </div>
      <button aria-label="Close notifications" @click="notifsOpen=false" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="sp-record-wrap overflow-y-auto flex-1">
      <template x-if="notifications.length===0">
        <div class="flex flex-col items-center justify-center p-8 text-center">
          <svg class="w-9 h-9 text-[#D1D9E6] mb-3"><use href="#icon-bell"/></svg>
          <div class="text-[14px] font-bold text-[#344054] mb-1">No notifications</div>
          <div class="text-[12px] text-[#667085]">You're all caught up.</div>
        </div>
      </template>
      <template x-if="notifications.length>0">
        <table class="sp-records sp-notif-rows" aria-label="Notifications">
          <thead>
            <tr>
              <th scope="col">Notification</th>
              <th scope="col">Message</th>
              <th scope="col">Received</th>
              <th scope="col">Action</th>
            </tr>
          </thead>
          <tbody>
            <template x-for="n in notifications" :key="n.id">
              <tr :class="{'sp-unread': !n.is_read, 'cursor-pointer': n.inquiry_id}"
                  @click="n.inquiry_id && openNotifInquiry(n)">
                <td data-label="Notification">
                  <strong x-text="n.title"></strong>
                  <span x-show="!n.is_read" class="sp-new-notice">Unread</span>
                </td>
                <td data-label="Message" x-text="n.body || '—'"></td>
                <td data-label="Received">
                  <div x-text="leaveSubmittedLabel(n.created_at) || n.time_label"></div>
                </td>
                <td data-label="Action">
                  <button type="button" x-show="n.inquiry_id" @click.stop="openNotifInquiry(n)"
                          class="sp-notif-open" :aria-label="'Open inquiry ' + n.inquiry_id">Open</button>
                  <span x-show="!n.inquiry_id" class="sp-record-muted">—</span>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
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

