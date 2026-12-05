<?php
/**
 * Multi-user assignee picker — chips + searchable checkbox list.
 * Shared by "Assign First Task To" (Add Inquiry) and "Assign To" (Add Task);
 * each selected person gets their own task, so the model is a list of names.
 *
 * Callers set before including:
 *   $spApModel — Alpine path to a string[]  e.g. 'addInquiryForm.assignTo'
 *   $spApError — Alpine path to an error string, or null
 */
$m   = $spApModel;
$err = $spApError ?? null;
?>
<div x-data="{ open: false, q: '' }" @click.outside="open = false" class="relative">
  <!-- Control: the chosen people, or a prompt -->
  <div @click="open = !open" tabindex="0" @keydown.enter.prevent="open = !open"
       class="w-full text-[13px] border rounded-[8px] px-2 py-1.5 bg-white cursor-pointer flex flex-wrap items-center gap-1"
       style="min-height:38px"
       :class="<?= $err ? $err . " ? 'border-[#B42318]' : 'border-[#E4E7EC]'" : "'border-[#E4E7EC]'" ?>">
    <template x-for="n in <?= $m ?>" :key="n">
      <span class="inline-flex items-center gap-1 text-[11px] font-semibold rounded-[6px] pl-2 pr-1 py-0.5"
            :class="n === currentUser ? 'bg-[#ECFDF3] text-[#16803C]' : 'bg-[#EEF4FF] text-[#175CD3]'">
        <span x-text="assigneeLabel(n)"></span>
        <button type="button" @click.stop="<?= $m ?> = <?= $m ?>.filter(x => x !== n)"
                class="hover:text-[#B42318] leading-none" title="Remove">&times;</button>
      </span>
    </template>
    <span x-show="!<?= $m ?>.length" class="text-[#98A2B3]">Select user(s)</span>
    <svg class="w-3.5 h-3.5 text-[#98A2B3] ml-auto shrink-0"><use href="#icon-chevron-down"/></svg>
  </div>

  <!-- Dropdown -->
  <div x-show="open" x-cloak
       class="absolute left-0 right-0 top-full mt-1 z-30 bg-white border border-[#E4E7EC] rounded-[8px] overflow-hidden"
       style="box-shadow:0 8px 24px rgba(7,29,43,0.14)">
    <div class="flex items-center gap-1.5 border-b border-[#E4E7EC] px-2.5" style="height:34px">
      <svg class="w-3 h-3 text-[#98A2B3] shrink-0"><use href="#icon-search"/></svg>
      <input type="text" x-model="q" placeholder="Search people…"
             class="flex-1 min-w-0 text-[12px] bg-transparent focus:outline-none text-[#172B3A] placeholder:text-[#98A2B3]">
      <button type="button" x-show="<?= $m ?>.length" @click="<?= $m ?> = []"
              class="text-[10px] font-bold text-[#667085] hover:text-[#B42318] shrink-0">Clear</button>
    </div>
    <div class="max-h-48 overflow-y-auto">
      <!-- assignableAccounts puts you first and labels you "Me"; searching your
           own name still finds you, because _sub carries it. -->
      <template x-for="a in assignableAccounts.filter(a => !q || (a.name + ' ' + a.role).toLowerCase().includes(q.toLowerCase()))" :key="a.id">
        <label class="flex items-center gap-2 px-2.5 py-1.5 cursor-pointer hover:bg-[#F9FAFB] border-b border-[#F2F4F7] last:border-0"
               :class="a._isMe ? 'bg-[#F6FEF9]' : ''">
          <input type="checkbox" class="rounded border-[#D0D5DD] shrink-0"
                 :checked="<?= $m ?>.includes(a.name)"
                 @change="<?= $m ?> = <?= $m ?>.includes(a.name) ? <?= $m ?>.filter(x => x !== a.name) : [...<?= $m ?>, a.name]">
          <span class="min-w-0 flex-1">
            <span class="block text-[12px] font-semibold truncate"
                  :class="a._isMe ? 'text-[#16803C]' : 'text-[#172B3A]'" x-text="a._label"></span>
            <span class="block text-[10px] text-[#98A2B3] truncate" x-text="a._sub"></span>
          </span>
        </label>
      </template>
      <template x-if="!assignableAccounts.filter(a => !q || (a.name + ' ' + a.role).toLowerCase().includes(q.toLowerCase())).length">
        <div class="px-2.5 py-2 text-[12px] text-[#667085]">No matches</div>
      </template>
    </div>
    <div class="border-t border-[#E4E7EC] px-2.5 py-1.5 flex items-center justify-between">
      <span class="text-[10px] text-[#98A2B3]" x-text="<?= $m ?>.length ? <?= $m ?>.length + ' selected — one task each' : 'Pick one or more'"></span>
      <button type="button" @click="open = false" class="text-[10px] font-bold text-[#1268F3]">Done</button>
    </div>
  </div>
</div>
