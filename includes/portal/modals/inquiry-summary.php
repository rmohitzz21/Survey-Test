<!-- Summary Modal -->
<div id="summary-print-area" x-show="summaryFor" x-cloak @click.self="summaryFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[1100px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:92vh">

    <!-- ── Title bar ── -->
    <div class="flex items-center justify-between px-5 py-3.5 rounded-t-[14px] shrink-0 gap-3" style="background:#071D2B">
      <h2 class="text-[16px] font-bold text-white leading-tight shrink-0" x-text="summaryFor?(summaryFor.id+' Journey Summary'):''"></h2>
      <div class="flex items-center gap-2 flex-wrap justify-end flex-1">
        <button @click="summaryFor=null" class="print-hide hover:text-white transition-colors text-[18px] leading-none" style="color:rgba(255,255,255,0.45)">✕</button>
      </div>
    </div>

    <div class="overflow-y-auto flex-1 p-5 flex flex-col gap-4">

      <!-- ── Client header ── -->
      <div class="flex items-center justify-between gap-4 flex-wrap">
        <div>
          <div class="text-[16px] font-bold text-[#071D2B] leading-tight" x-text="summaryFor?.client"></div>
          <div x-show="summaryFor?.designation" class="text-[12px] font-semibold text-[#1268F3] mt-0.5" x-text="summaryFor?.designation"></div>
          <div class="text-[12px] text-[#667085] mt-0.5" x-text="[summaryFor?.company, summaryFor?.country].filter(Boolean).join(' · ')"></div>
          <div x-show="summaryFor?.project_category" class="mt-1.5">
            <span class="inline-flex items-center rounded-full font-extrabold whitespace-nowrap px-2.5 py-[3px] text-[10px] bg-[#F4F3FF] text-[#5925DC]"
                  x-text="'Category: '+(summaryFor?.project_category||'')"></span>
          </div>
        </div>
      </div>

      <!-- ── Email Subject ── -->
      <template x-if="summaryFor?.email_subject">
        <div class="border border-[#E4E7EC] rounded-[10px] px-4 py-3">
          <div class="text-[9px] font-bold uppercase tracking-[0.06em] text-[#98A2B3] mb-1">Email Subject</div>
          <div class="text-[13px] font-semibold text-[#172B3A]" x-text="summaryFor?.email_subject"></div>
        </div>
      </template>

      <!-- ── Requirement ── -->
      <template x-if="stripHtml(summaryFor?.requirement||'').trim()">
        <div class="border border-[#E4E7EC] rounded-[10px] px-4 py-3 overflow-hidden">
          <div class="text-[9px] font-bold uppercase tracking-[0.06em] text-[#98A2B3] mb-1.5">Requirement</div>
          <div class="text-[12px] text-[#344054] leading-[1.7] rich-editor min-w-0"
               :style="_reqExpanded ? 'overflow-wrap:anywhere;word-break:break-word;max-height:320px;overflow-y:auto;padding-right:4px' : 'overflow-wrap:anywhere;word-break:break-word'"
               :class="!_reqExpanded ? 'line-clamp-6' : ''"
               x-html="linkify(summaryFor?.requirement||'')"></div>
          <button x-show="stripHtml(summaryFor?.requirement||'').length>200" @click="_reqExpanded=!_reqExpanded" class="text-[11px] font-semibold mt-1.5 text-[#1268F3] hover:underline" x-text="_reqExpanded?'Show less':'Read more'"></button>
        </div>
      </template>

      <!-- ── Final Updated Status only (no Closed / outcome / date chrome) ── -->
      <template x-if="summaryFinalStatus(summaryFor)">
        <div class="border border-[#E4E7EC] rounded-[10px] px-3 py-2 bg-[#ECFDF3]">
          <div class="text-[9px] font-bold uppercase tracking-[0.06em] text-[#16803C] mb-1">Final Updated Status</div>
          <div class="text-[12px] font-semibold text-[#172B3A] leading-snug whitespace-pre-wrap break-words"
               x-text="summaryFinalStatus(summaryFor)"></div>
        </div>
      </template>

      <!-- Start-to-End Summary commented out
      <div class="border border-[#E4E7EC] rounded-[10px] overflow-hidden">
        <div class="px-4 py-2.5 border-b border-[#E4E7EC] bg-[#F8FAFC]">
          <span class="text-[9px] font-bold uppercase tracking-[0.06em] text-[#667085]">Start-to-End Summary</span>
        </div>
        <div class="px-4 py-3 flex flex-col gap-3">
          ...
        </div>
      </div>
      -->

      <!-- ── Journey Steps ── -->
      <div>
        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] mb-2">Journey Steps</div>
        <div class="rounded-[10px] border border-[#E4E7EC] overflow-hidden">
          <table class="w-full text-[11px]">
            <thead><tr class="bg-[#F8FAFC] border-b border-[#E4E7EC]">
              <th class="text-left px-3 py-2 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] w-6">#</th>
              <th class="text-left px-3 py-2 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Assigned By</th>
              <th class="text-left px-3 py-2 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Assigned To</th>
              <th class="text-left px-3 py-2 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Instruction</th>
              <th class="text-left px-3 py-2 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Remark</th>
              <th class="text-left px-3 py-2 text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085]">Status</th>
            </tr></thead>
            <tbody>
              <template x-for="(s,i) in (summaryFor?.steps||[])" :key="s.id">
                <tr class="border-b border-[#E4E7EC] last:border-0" :class="i%2===0?'bg-white':'bg-[#FAFBFC]'">
                  <td class="px-3 py-2.5 font-bold text-[#667085]" x-text="i+1"></td>
                  <td class="px-3 py-2.5 font-semibold text-[#344054] whitespace-nowrap" x-text="s.assigned_by||''"></td>
                  <td class="px-3 py-2.5 font-semibold text-[#172B3A] whitespace-nowrap" x-text="s.assigned_to||''"></td>
                  <td class="px-3 py-2.5 text-[#172B3A] max-w-[180px]">
                    <div class="flex items-start gap-1">
                      <div class="min-w-0 flex-1 break-words text-[11px] leading-snug"
                           x-html="summaryCellExpanded('instr', s.id) ? linkify(s.instruction||'') : escapeHtml(truncateWords(stripHtml(s.instruction||''), 6))"></div>
                      <button type="button" x-show="wordCount(stripHtml(s.instruction||''))>6"
                              @click="toggleSummaryCell('instr', s.id)"
                              class="shrink-0 mt-0.5 inline-flex items-center gap-0.5 text-[10px] font-bold text-[#1268F3] hover:underline"
                              :title="summaryCellExpanded('instr', s.id) ? 'Show less' : 'Read more'">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        <span x-text="summaryCellExpanded('instr', s.id) ? 'Less' : 'More'"></span>
                      </button>
                    </div>
                  </td>
                  <td class="px-3 py-2.5 text-[#667085] max-w-[160px]">
                    <div class="flex items-start gap-1">
                      <div class="min-w-0 flex-1 break-words text-[11px] leading-snug"
                           x-text="summaryCellExpanded('remark', s.id) ? (s.remark||'') : truncateWords(s.remark||'', 6)"></div>
                      <button type="button" x-show="wordCount(s.remark||'')>6"
                              @click="toggleSummaryCell('remark', s.id)"
                              class="shrink-0 mt-0.5 inline-flex items-center gap-0.5 text-[10px] font-bold text-[#1268F3] hover:underline"
                              :title="summaryCellExpanded('remark', s.id) ? 'Show less' : 'Read more'">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        <span x-text="summaryCellExpanded('remark', s.id) ? 'Less' : 'More'"></span>
                      </button>
                    </div>
                  </td>
                  <td class="px-3 py-2.5"><span class="inline-flex items-center rounded-full font-extrabold whitespace-nowrap px-2.5 py-[3px] text-[9px]" :class="stepStatusClass(s.status)" x-text="s.status"></span></td>
                </tr>
              </template>
              <template x-if="!(summaryFor?.steps||[]).length">
                <tr><td colspan="6" class="px-3 py-4 text-center text-[11px] text-[#B8CCED]">No steps recorded.</td></tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white print-hide">
      <button @click="summaryFor=null" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Close</button>
      <button onclick="window.print()" class="flex items-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#071D2B] text-white hover:bg-[#0a2d43] transition-colors">
        <svg class="w-3 h-3"><use href="#icon-printer"/></svg>Print Summary
      </button>
    </div>
  </div>
</div>

