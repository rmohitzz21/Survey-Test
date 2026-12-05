<!-- Email Subject / Requirement popup -->
<div x-show="reqPopup.show" x-cloak
     :style="{ position:'fixed', left:reqPopup.x+'px', top:reqPopup.y+'px', zIndex:9999, maxWidth:'320px', maxHeight:'280px', overflowY:'auto', background:darkMode?'#151B23':'#fff', border:'1px solid '+(darkMode?'#2A323D':'#D1D9E6'), borderRadius:'10px', padding:'12px 14px', boxShadow:'0 8px 28px rgba(7,29,43,0.14)', pointerEvents:'none' }">
  <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#98A2B3] mb-1.5" x-text="reqPopup.label || 'Email Subject'"></div>
  <div class="text-[12px] text-[#344054] leading-[1.7]" style="overflow-wrap:anywhere;word-break:break-word" x-text="reqPopup.text"></div>
</div>
