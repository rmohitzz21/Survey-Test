<?php
/** New Inquiry — Inquiry Register UI (forms matched to inquiry-register.html). */
$registerEditor = static function (string $ref, string $label, string $placeholder): void { ?>
  <div class="ir-add-field register-rich-field">
    <span id="<?= $ref ?>-label"><?= $label ?> *</span>
    <div class="register-rich-box">
      <div class="register-rich-tools" role="group" aria-label="<?= $label ?> formatting" @mousedown.prevent>
        <?php foreach (['bold'=>'<b>B</b>', 'italic'=>'<i>I</i>', 'underline'=>'<u>U</u>',
            'insertUnorderedList'=>'&bull; List', 'insertOrderedList'=>'1. List', 'createLink'=>'Link', 'clear'=>'Clear'] as $cmd=>$caption): ?>
          <button type="button" title="<?= ['insertUnorderedList'=>'Bulleted list','insertOrderedList'=>'Numbered list','createLink'=>'Insert link'][$cmd] ?? ucfirst($cmd) ?>"
                  @click="formatRegisterText($refs.<?= $ref ?>, '<?= $cmd ?>')"><?= $caption ?></button>
        <?php endforeach; ?>
      </div>
      <div class="rich-editor" x-ref="<?= $ref ?>" role="textbox" aria-label="<?= $label ?>" aria-required="true"
           contenteditable="true" aria-multiline="true" data-placeholder="<?= $placeholder ?>" @drop.prevent></div>
    </div>
  </div>
<?php }; ?>
    <!-- ── NEW INQUIRY = Inquiry Register ─────────────────────────────────── -->
    <div x-show="view==='new_inquiry'" x-cloak class="register-view min-w-0"
         x-data="newInquiryUi()"
         @sp-open-add-inquiry.window="openAddInquiry()"
         style="font-family:'Segoe UI',Arial,sans-serif;color:var(--register-text, #192c40)">

      <div class="ir-summary">
        <span><b x-text="summary.open"></b>Open</span>
        <span><b x-text="summary.closed"></b>Closed</span>
        <span><b x-text="summary.hold"></b>Hold</span>
      </div>

      <div class="reg-toolbar">
        <div class="reg-controls">
          <div class="reg-choice reg-month">
            <svg aria-hidden="true"><use href="#icon-calendar"/></svg>
            <select x-model="filters.month" aria-label="Month received">
              <option value="">All months</option>
              <template x-for="m in monthOptions" :key="m.v">
                <option :value="m.v" x-text="m.l"></option>
              </template>
            </select>
            <span class="reg-count" aria-live="polite" x-text="filteredRows.length" title="Matching records"></span>
            <svg aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </div>
          <div class="reg-search">
            <svg aria-hidden="true"><use href="#icon-search"/></svg>
            <input type="search" x-model="filters.search" aria-label="Search by company or email subject"
                   placeholder="Search company or email subject…">
          </div>
          <div class="reg-choice reg-results">
            <select x-model="filters.result" aria-label="Inquiry result">
              <option value="">All results</option>
              <template x-for="r in resultOptions" :key="r.id">
                <option :value="r.id" x-text="r.name"></option>
              </template>
            </select>
            <svg aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </div>
          <div class="reg-choice">
            <select x-model="filters.creator" aria-label="Created by">
              <option value="">All creators</option>
              <template x-for="name in creators" :key="name">
                <option :value="name" x-text="name"></option>
              </template>
            </select>
            <svg aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </div>
          <div class="reg-reset"><button type="button" @click="resetFilters()">Reset</button></div>
        </div>
      </div>

      <div class="ir-table-wrap">
        <table class="ir-table">
          <thead>
            <tr>
              <th scope="col">Received On</th>
              <th scope="col">Company</th>
              <th scope="col">Email Subject</th>
              <th scope="col">Requirement</th>
              <th scope="col">Last Update</th>
              <th scope="col">Inquiry Result</th>
              <th scope="col">Created By</th>
            </tr>
          </thead>
          <tbody>
            <template x-for="row in filteredRows" :key="row.id">
              <tr>
                <td data-label="Received On" x-text="fmtDate(row.received)"></td>
                <td data-label="Company"><button type="button" class="ir-company" @click="openCompanyDetails(row)" :title="row.company" x-text="row.company"></button></td>
                <td data-label="Email Subject">
                  <span class="ir-subject" :title="row.subject" x-text="shortSubject(row.subject)"></span>
                </td>
                <td data-label="Requirement">
                  <button type="button" x-show="hasRequirement(row)" @click="openRequirementView(row)" class="ir-view">View</button>
                  <span x-show="!hasRequirement(row)" class="ir-empty-cell"></span>
                </td>
                <td data-label="Last Update">
                  <span class="ir-last-update">
                    <span :class="isOverdue(row) ? 'ir-overdue' : 'ir-muted'" :title="isOverdue(row) ? 'Overdue since ' + fmtDate(row.due_date) : ''" x-text="fmtShortDate(row.last_update)"></span>
                    <button type="button" @click="openLastUpdate(row)" class="ir-link">View</button>
                  </span>
                </td>
                <td data-label="Inquiry Result">
                  <span class="ir-result" :class="resultTone(row.result)" x-text="resultDisplay(row.result)"></span>
                </td>
                <td data-label="Created By" x-text="row.created_by || 'Unknown'"></td>
              </tr>
            </template>
            <tr x-show="filteredRows.length===0">
              <td colspan="7" class="ir-empty" x-text="loading ? 'Loading inquiries…' : (loadError || (rows.length ? 'No inquiries match these filters.' : 'No inquiries yet. Use Add Inquiry to create one.'))"></td>
            </tr>
          </tbody>
        </table>
      </div>

      <style>
        .ir-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;background:var(--register-surface, #fff);border:1px solid var(--register-line, #e2e8ef);border-radius:12px;padding:0;margin:0 0 18px;box-shadow:0 3px 12px #142c4403}
        .ir-summary>span{display:flex;align-items:center;gap:14px;padding:18px 22px;font-size:13px;color:var(--register-muted, #708094)}
        .ir-summary>span+span{border-left:1px solid var(--register-line, #e8edf3)}
        .ir-summary b{font-size:24px;letter-spacing:-.8px;font-weight:600;line-height:1;color:var(--register-text, #172c43);margin:0;font-variant-numeric:tabular-nums}
        .ir-table-wrap{border:1px solid var(--register-line, #bcc7c0);border-top:2px solid var(--register-green, #217346);border-radius:0;background:var(--register-surface, #fff)}
        .ir-table{width:100%;min-width:0;border-collapse:collapse;table-layout:auto;font-size:12px;font-family:"Segoe UI",Arial,sans-serif}
        .ir-table th{background:var(--register-raised, #edf0ed);color:var(--register-text, #253b2d);border-bottom:1px solid var(--register-line, #b8c3bb);border-right:1px solid var(--register-line, #c8d0ca);font-size:11px;font-weight:600;padding:5px 8px;line-height:16px;height:30px;white-space:normal;overflow-wrap:anywhere;text-align:left}
        .ir-table td{background:var(--register-surface, #fff);color:var(--register-text, #26352d);border-right:1px solid var(--register-line, #d5dcd7);border-bottom:1px solid var(--register-line, #d5dcd7);padding:5px 8px;line-height:20px;height:34px;vertical-align:middle;text-align:left;white-space:normal;overflow-wrap:anywhere}
        @media(min-width:701px){
          .ir-table{table-layout:fixed}
          .ir-table :is(th,td){white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
          .ir-table th:nth-child(1){width:104px}
          .ir-table th:nth-child(4){width:90px}
          .ir-table th:nth-child(5){width:94px}
          .ir-table th:nth-child(2){width:13%}
          .ir-table th:nth-child(6),.ir-table th:nth-child(7){width:13%}
          .ir-table :is(.ir-company,.ir-subject){white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        }
        .ir-table td[data-label="Inquiry Result"],
        .ir-table td[data-label="Created By"]{text-align:left}
        .ir-remark-button{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;margin:0;color:var(--register-link, #2457c5);cursor:pointer}
        .ir-remark-button:hover{background:var(--register-raised, #edf3f8);border-radius:4px}
        .ir-launch-row{display:flex;align-items:center;gap:8px;margin-top:2px;font-size:12px}
        @media(max-width:700px){
          .ir-table,.ir-table tbody,.ir-table tr{display:block;width:100%}
          .ir-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
          .ir-table tr+tr{border-top:2px solid var(--register-line, #bcc7c0)}
          .ir-table td[data-label]{display:grid;grid-template-columns:7rem minmax(0,1fr);align-items:center;height:auto;border-right:0}
          .ir-table td[data-label]::before{content:attr(data-label);font-weight:600;grid-column:1;grid-row:1 / span 2}
          .ir-table td[data-label]>*{justify-self:start;grid-column:2}
        }
        .ir-table tr:hover td{background:var(--register-raised, #f7faf8)}
        .ir-company{border:0;background:transparent;padding:0;font-size:12px;font-weight:400;line-height:18px;color:var(--register-green, #1a5433);cursor:pointer;text-align:left;font-family:inherit;max-width:100%;white-space:normal;overflow-wrap:anywhere}
        .ir-company:hover{color:var(--register-green, #174a31)}
        .ir-subject{display:block;font-size:12px;font-weight:400;line-height:18px;color:var(--register-green, #225d3c);max-width:100%;white-space:normal;overflow-wrap:anywhere}
        .ir-view{border:0;background:transparent;padding:0;font-size:13px;font-weight:400;line-height:20px;color:var(--register-link, #245f99);cursor:pointer;font-family:inherit;text-decoration:none}
        .ir-view:hover{color:var(--register-link, #174666);background:var(--register-raised, #edf3f8);border-radius:3px}
        .ir-empty-cell{display:inline-block;min-height:20px;color:var(--register-muted, #98a2b3)}
        .ir-link{border:0;background:transparent;padding:0;font-size:13px;font-weight:600;line-height:20px;color:var(--register-link, #2457c5);cursor:pointer;font-family:inherit;text-decoration:underline}
        .ir-last-update .ir-overdue,.act-row.is-latest.is-overdue time{color:var(--register-red,#b42318);font-weight:700}
        .act-row.is-latest .act-workflow{background:#175cd3;color:white;padding:3px 8px}
        .act-row.is-latest.is-overdue .act-latest{background:#b42318;color:white;border-color:transparent}
        .ir-last-update{display:inline-flex;align-items:center;flex-wrap:nowrap;white-space:nowrap;gap:0 6px;max-width:100%}
        .ir-result{display:inline-block;font-size:12px;font-weight:600;line-height:20px;text-align:left}
        .ir-table td[data-label="Launch Project"] .ir-muted,
        .ir-table td[data-label="Launch Project"] .ir-link{display:inline-block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle}

        .ir-muted{color:var(--register-muted, #6a7685);font-size:13px}
        .ir-assign-cell{position:relative;max-width:150px}
        .ir-assign-btn{width:100%;min-height:28px;padding:2px 6px;font:600 12px/1.4 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:4px;cursor:pointer;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .ir-assign-ph{color:var(--register-muted, #98a2b3);font-weight:500}
        .ir-assign-val{color:var(--register-text, #192c40)}
        .ir-assign-menu{position:absolute;left:0;min-width:200px;right:auto;top:calc(100% + 2px);z-index:40;background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:6px;box-shadow:0 8px 20px #142c441a;padding:4px 0;max-height:260px;overflow:auto}
        .ir-assign-opt{display:flex;align-items:center;gap:7px;padding:5px 8px;font:500 12px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);cursor:pointer}
        .ir-assign-opt:hover{background:var(--register-raised, #f3f6fa)}
        .ir-assign-opt input{width:13px;height:13px;accent-color:#2457c5;flex-shrink:0}
        .ir-assign-due{display:flex;flex-direction:column;gap:4px;padding:8px;border-top:1px solid var(--register-line, #e8edf3);background:var(--register-raised, #f8fafb)}
        .ir-assign-due label{font:600 10px/1.2 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6a7685)}
        .ir-assign-due input{min-height:28px;padding:3px 6px;border:1px solid var(--register-line, #d6dde6);border-radius:4px;font:400 12px/1.3 "Segoe UI",Arial,sans-serif;background:var(--register-surface, #fff);color:var(--register-text, #192c40)}
        .ir-due-hint{margin-top:2px;font:500 10px/1.2 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6a7685)}
        .ai-assign{position:relative;z-index:30}
        .ai-assign-box{min-height:40px;padding:6px 8px;border:1px solid var(--register-line, #d6dde6);border-radius:5px;background:var(--register-surface, #fff);cursor:pointer;display:flex;flex-wrap:wrap;align-items:center;gap:5px}
        .ai-assign-box:focus-within,.ai-assign-box.is-open{outline:2px solid var(--register-focus, #adc2ee);outline-offset:0;border-color:var(--register-focus, #8ba6be)}
        .ai-chip{display:inline-flex;align-items:center;gap:4px;max-width:100%;padding:3px 6px 3px 8px;border-radius:5px;background:var(--register-selected, #eef4ff);color:var(--register-link, #175cd3);font:600 12px/1.3 "Segoe UI",Arial,sans-serif}
        .ai-chip.is-me{background:var(--register-green-bg, #ecfdf3);color:var(--register-green, #16803c)}
        .ai-chip>span:first-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:160px}
        .ai-chip button{border:0;background:transparent;color:inherit;cursor:pointer;font-size:14px;line-height:1;padding:0 1px;flex-shrink:0}
        .ai-chip button:hover{color:var(--register-red, #b42318)}
        .ai-assign-ph{font:400 13px/1.4 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #98a2b3)}
        .ai-assign-menu{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:60;background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:8px;box-shadow:0 10px 28px #142c4418;overflow:hidden;display:flex;flex-direction:column;max-height:260px}
        .ai-assign-menu-head{display:flex;align-items:center;gap:8px;padding:7px 10px;border-bottom:1px solid var(--register-line, #e8edf3);font:500 11px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6a7685);background:var(--register-surface, #fff);flex-shrink:0}
        .ai-assign-menu-head input{flex:1;min-width:0;border:0;background:transparent;font:400 12px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);outline:none}
        .ai-assign-menu-head button{border:0;background:transparent;color:var(--register-link, #2457c5);font:600 11px/1 inherit;cursor:pointer;white-space:nowrap}
        .ai-assign-list{overflow-y:auto;flex:1;min-height:0}
        .ai-assign-opt{display:flex;align-items:flex-start;gap:8px;padding:7px 10px;font:500 13px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);cursor:pointer;border-bottom:1px solid var(--register-line, #f2f4f7)}
        .ai-assign-opt:last-child{border-bottom:0}
        .ai-assign-opt:hover{background:var(--register-raised, #f7fafc)}
        .ai-assign-opt.is-me{background:var(--register-green-bg, #f6fef9)}
        .ai-assign-opt input{width:14px;height:14px;margin-top:2px;accent-color:#2457c5;flex-shrink:0}
        .ai-assign-opt .ai-name{display:block;font:600 12px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-text, #172b3a)}
        .ai-assign-opt.is-me .ai-name{color:var(--register-green, #16803c)}
        .ai-assign-opt .ai-sub{display:block;font:400 10px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #98a2b3)}
        .ai-assign-foot{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 10px;border-top:1px solid var(--register-line, #e8edf3);background:var(--register-surface, #fff);flex-shrink:0;font:500 10px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #98a2b3)}
        .ai-assign-foot button{border:0;background:transparent;color:var(--register-link, #1268f3);font:700 10px/1 inherit;cursor:pointer}
        .ir-add-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 16px}
        .ir-add-field{display:flex;flex-direction:column;gap:5px;font:600 12px/1.2 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);min-width:0}
        .ir-add-field > input,.ir-add-field > textarea{min-height:38px;padding:8px 10px;border:1px solid var(--register-line, #d6dde6);border-radius:5px;font:400 14px/1.4 "Segoe UI",Arial,sans-serif;background:var(--register-surface, #fff);box-sizing:border-box;width:100%}
        .register-rich-field>span{border-bottom:1px solid var(--register-line,#e4e7ec);padding-bottom:8px;margin-bottom:6px}
        .register-rich-box{border:1px solid var(--register-line,#e4e7ec);border-radius:8px;background:var(--register-surface,#fff);overflow:hidden}
        .register-rich-box:focus-within{border-color:var(--register-link,#1268f3)}
        .register-rich-tools{display:flex;align-items:center;flex-wrap:wrap;gap:2px;padding:6px 8px;border-bottom:1px solid var(--register-line,#e4e7ec);background:var(--register-raised,#f8fafc)}
        .register-rich-tools button{min-width:28px;height:28px;padding:0 7px;color:var(--register-text,#344054);font:400 12px/1.3 Inter,sans-serif;cursor:pointer}
        .register-rich-tools button:is(:nth-child(4),:nth-child(6)){border-left:1px solid var(--register-line,#e4e7ec);padding-left:12px;margin-left:3px}
        .register-rich-tools button:last-child{color:#b42318}
        body.dark-mode .register-rich-tools button:last-child{color:#ff8585}
        .register-rich-tools button:hover{background:var(--register-selected,#eef4ff)}
        .register-rich-box .rich-editor{outline:none;min-height:110px;max-height:min(35vh,240px);padding:12px;font:400 13px/1.6 Inter,sans-serif;color:var(--register-text,#172b3a)}
        .register-rich-box .rich-editor:empty:before{color:var(--register-muted,#78869b)}
        :is(#register-inquiry-form,.req-view-body) ul{list-style:disc;padding-left:24px}
        :is(#register-inquiry-form,.req-view-body) ol{list-style:decimal;padding-left:24px}
        :is(#register-inquiry-form,.req-view-body) a{text-decoration:underline}
        #register-inquiry-form [class*="flex-wrap"] button{color:inherit}
        .ir-add-field textarea{min-height:90px;resize:vertical;font-size:13px;line-height:1.5}
        .ir-empty{padding:28px 12px!important;text-align:center!important;color:var(--register-muted, #6a7685);white-space:normal!important}
        .ir-tone-hold{color:var(--register-amber,#996100)}
        .ir-tone-green{color:var(--register-green, #17663b)}.ir-tone-red{color:var(--register-red, #a3373b)}.ir-tone-muted{color:var(--register-muted, #6a7685)}

        /* Shared dialog shell (zip tokens) */
        .ir-dlg-back{position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px;background:#10223866;backdrop-filter:blur(4px)}
        .ir-dlg{width:min(820px,calc(100vw - 32px));max-height:90dvh;display:flex;flex-direction:column;background:var(--register-surface, #fff);border:1px solid var(--register-line, #dce2e8);border-radius:12px;box-shadow:0 24px 70px #10233826;color:var(--register-text, #233345);font-family:"Segoe UI",Arial,sans-serif;overflow:hidden}
        .ir-dlg.ir-dlg-add{width:min(860px,calc(100vw - 24px));max-height:94dvh;overflow:hidden}
        .ir-dlg.ir-dlg-add .ir-dlg-body{overflow:auto}
        .ir-dlg-add .ir-add-grid{align-items:start}
        .ir-company-title{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .ir-company-title button{font-weight:600;color:var(--register-link,#2264b8);padding:4px}
        .ir-company-options{max-height:210px;overflow:auto;border:1px solid var(--register-line,#d6dde6);border-radius:7px}
        .ir-company-options [role=option]{padding:10px;cursor:pointer;overflow-wrap:anywhere;font-size:14px}
        .ir-company-options [role=option]:is(:hover,[aria-selected=true]){background:rgba(76,152,231,.17)}
        .ir-company-options small,.ir-company-hint{display:block;margin-top:3px;font:400 12px/1.4 "Segoe UI",sans-serif;color:var(--register-muted,#52667a)}
        .ir-dlg-add .ai-assign-menu{position:static;margin-top:4px;max-height:min(260px,48dvh)}
        .ir-dlg-add .ai-assign-opt{align-items:center;min-height:34px}
        .ir-dlg-add .ai-assign-opt input{appearance:auto;margin:0;flex:0 0 16px;width:16px;height:16px}
        .ir-dlg-add .ai-assign-toggle{display:flex;align-items:center;justify-content:space-between;gap:6px;flex:1 1 auto;min-height:28px;text-align:left;color:var(--register-text, #334155)}
        .ir-dlg-add .ai-assign-toggle::after{content:"▾";margin-left:auto}
        @media(max-width:600px){.ir-dlg-add .ir-add-grid{grid-template-columns:minmax(0,1fr)}}
        .ir-dlg-sm{width:min(560px,calc(100vw - 24px))}
        .ir-dlg-md{width:min(680px,calc(100vw - 24px));overflow:visible}
        .ir-dlg-md .ir-dlg-body{overflow:visible}
        .ir-dlg-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 20px;background:var(--register-raised, #fbfcfd);border-bottom:1px solid var(--register-line, #e6eaef);flex-shrink:0}
        .ir-dlg-head h2{margin:0;font-size:15px;font-weight:600;letter-spacing:-.15px;color:var(--register-text, #192c40)}
        .ir-dlg-close{min-height:29px;padding:4px 11px;font:600 12px/1 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6e7e91);background:var(--register-surface, #fff);border:1px solid var(--register-line, #e0e5eb);border-radius:6px;cursor:pointer}
        .ir-dlg-close:hover{background:var(--register-raised, #f3f6fa)}
        .ir-dlg-body{padding:16px 20px;overflow:auto;flex:1;min-height:0}

        /* Client Email / Requirement */
        .req-heading{margin:0 0 8px}
        .req-heading h3{margin:3px 0;font-size:18px;line-height:1.35;font-weight:600;letter-spacing:-.3px;color:var(--register-text, #192c40)}
        .req-heading p{margin:3px 0;font-size:12px;line-height:1.4;color:var(--register-muted, #697b8b)}
        .req-editor-wrap{border:1px solid var(--register-line, #d5dee7);border-radius:7px;background:var(--register-surface, #fff);box-shadow:0 2px 8px #1a314306;overflow:hidden}
        .req-editor-wrap:focus-within{border-color:var(--register-focus, #8ba6be);box-shadow:0 0 0 2px #dbe6ef80}
        .req-toolbar{display:flex;gap:2px;flex-wrap:wrap;padding:4px 7px;background:var(--register-raised, #f7f9fb);border-bottom:1px solid var(--register-line, #e4e9ef)}
        .req-toolbar button{min-height:27px;padding:3px 9px;font-size:11px;font-weight:500;color:var(--register-muted, #506174);border:0;background:transparent;border-radius:4px;cursor:pointer;font-family:inherit}
        .req-toolbar button:hover{background:var(--register-raised, #e8eef4);color:var(--register-text, #162e46)}
        .req-toolbar button[data-cmd=bold]{font-weight:700}
        .req-toolbar button[data-cmd=italic]{font-style:italic}
        .req-editor{min-height:190px;max-height:38dvh;overflow:auto;padding:13px 15px;font:13px/1.6 "Segoe UI",Arial,sans-serif;color:var(--register-text, #334658);outline:none;white-space:pre-wrap;overflow-wrap:anywhere}
        .req-editor:empty:before{content:attr(data-placeholder);color:var(--register-muted, #98a2b3)}
        .req-attach{margin-top:0;padding:10px 0 2px;border-top:1px solid var(--register-line, #e5ebf0)}
        .req-attach h4{margin:0 0 6px;font-size:12px;font-weight:600;color:var(--register-text, #192c40)}
        .req-drop{position:relative;display:flex;align-items:center;justify-content:center;min-height:55px;border:1px dashed var(--register-line, #aebfce);border-radius:5px;background:var(--register-raised, #f7fafc);color:var(--register-muted, #698093);font-size:12px;cursor:pointer}
        .req-drop b{color:var(--register-link, #234f72);font-weight:600}
        .req-drop:hover{background:var(--register-selected, #edf4fa);border-color:var(--register-focus, #5887ad)}
        .req-drop input{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
        .req-hint{margin:4px 0;font-size:10px;color:var(--register-muted, #6a7685)}
        .req-files{margin:5px 0;font-size:11px;color:var(--register-muted, #6a7685)}
        .req-file-row{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 0;font-size:12px;color:var(--register-text, #192c40)}
        .req-file-row button{border:0;background:transparent;color:var(--register-link, #2457c5);font:600 11px/1 inherit;cursor:pointer}
        .req-save-row{display:flex;justify-content:flex-end;margin-top:8px;min-height:32px}
        .req-save{min-height:33px;padding:6px 16px;font:600 12px/1 "Segoe UI",Arial,sans-serif;background:var(--register-primary, #18334b);border:1px solid var(--register-line, #18334b);border-radius:5px;color:#fff;cursor:pointer}
        .req-save:hover{background:var(--register-primary-hover, #294b67)}
        .req-err{margin:6px 0 0;font:600 12px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-red, #b42318)}
        .req-view-body{min-height:0;max-height:42dvh;overflow:auto;padding:13px 15px;border:1px solid var(--register-line, #d5dee7);border-radius:7px;background:var(--register-surface, #fff);font:13px/1.6 "Segoe UI",Arial,sans-serif;color:var(--register-text, #334658);white-space:normal;overflow-wrap:anywhere}
        .req-view-body [x-ref="previewBody"]{white-space:pre-wrap}
        .req-view-body:empty:before{content:'Not added';color:var(--register-muted, #98a2b3)}
        .req-view-foot{display:flex;justify-content:flex-end;padding:10px 20px;border-top:1px solid var(--register-line, #e6eaef);flex-shrink:0;background:var(--register-surface, #fff)}

        /* Inquiry Updates */
        .act-sub{font-size:12px;line-height:1.4;margin:0 0 10px;color:var(--register-muted, #738394)}
        .ir-dlg.ir-dlg-act{width:min(640px,calc(100vw - 24px));overflow:visible}
        .ir-dlg.ir-dlg-act .ir-dlg-body{padding:14px 18px 16px;overflow:auto}
        .act-compose{margin:0 0 14px;padding:0 0 14px;border:0;border-bottom:1px solid var(--register-line, #e8edf3);border-radius:0;background:transparent;display:flex;flex-direction:column;gap:10px}
        .act-select{width:100%;min-height:40px;padding:8px 12px;border:1px solid var(--register-line, #d6dde6);border-radius:6px;font:400 14px/1.4 "Segoe UI",Arial,sans-serif;background:var(--register-surface, #fff);color:var(--register-text, #192c40);appearance:auto}
        .act-assign-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 14px}
        .act-field{display:flex;flex-direction:column;gap:5px;font:600 12px/1.2 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40)}
        .act-field input,.act-field select{min-height:36px;padding:7px 10px;border:1px solid var(--register-line, #d6dde6);border-radius:5px;font:400 13px/1.4 "Segoe UI",Arial,sans-serif;background:var(--register-surface, #fff);color:var(--register-text, #192c40)}
        .act-compose textarea{display:block;width:100%;min-height:88px;resize:vertical;padding:10px 12px;border:1px solid var(--register-line, #d6dde6);border-radius:6px;font:14px/1.5 "Segoe UI",Arial,sans-serif;background:var(--register-surface, #fff);color:var(--register-text, #192c40);box-sizing:border-box}
        .act-compose textarea::placeholder{color:var(--register-muted, #98a2b3)}
        .act-compose textarea:focus,.act-select:focus,.act-field input:focus,.act-field select:focus{outline:2px solid var(--register-focus, #dce8f2);outline-offset:0;border-color:var(--register-focus, #8ba6be)}
        .act-save-row{display:flex;justify-content:flex-end;margin-top:2px}
        .act-save{min-height:34px;padding:7px 18px;font:600 13px/1 "Segoe UI",Arial,sans-serif;background:var(--register-primary, #18334b);border:1px solid var(--register-line, #18334b);border-radius:5px;color:#fff;cursor:pointer}
        .act-save:hover{background:var(--register-primary-hover, #294b67)}
        .act-history{min-width:0}
        .act-table{width:100%;table-layout:fixed;border-collapse:collapse;font:400 12px/1.35 "Segoe UI",Arial,sans-serif;color:var(--register-text,#192c40)}
        .act-table :is(th,td){padding:5px 8px;border:1px solid var(--register-line,#dce3eb);text-align:left;vertical-align:middle;overflow-wrap:anywhere}
        .act-table th{background:var(--register-raised,#f2f5f8);font-size:11px;font-weight:600}
        .act-table .is-latest{background:var(--register-selected,#eef4ff)}
        .act-table time{display:block;font-variant-numeric:tabular-nums}
        .act-table .act-latest{display:inline-block;font-size:10px;font-weight:600;border-radius:3px;padding:0 3px}
        .act-table .act-workflow{display:inline-block;font-size:11px;font-weight:600;border-radius:4px;color:var(--register-link,#175cd3)}
        .act-table .act-notes{white-space:pre-wrap}
        @media(max-width:540px){.act-table :is(th,td){padding:4px 3px;font-size:11px}}
        .act-files{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
        .act-files span{font:500 11px/1.3 "Segoe UI",Arial,sans-serif;padding:2px 7px;background:var(--register-raised, #f2f5f8);border:1px solid var(--register-line, #e2e8ed);border-radius:4px;color:var(--register-text, #405b70)}
        .act-empty{margin:8px 0 0;font:400 12px/1.4 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #98a2b3)}
        @media(max-width:540px){.act-assign-grid{grid-template-columns:1fr}}

        /* Remark by Admin */
        .rmk-sub{font-size:12px;margin:0 0 10px;color:var(--register-muted, #738394)}
        .rmk-controls{display:flex;gap:8px;margin-bottom:7px}
        .rmk-controls select{min-height:31px;padding:4px 8px;font-size:12px;border:1px solid var(--register-line, #d7e0e8);border-radius:5px;background:var(--register-surface, #fff);color:var(--register-text, #192c40);max-width:55%}
        .rmk-history article{padding:8px 0;border-top:1px solid var(--register-line, #e5ebf0)}
        .rmk-meta{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
        .rmk-meta strong{font-size:11px;font-weight:600;color:var(--register-text, #3d586d)}
        .rmk-meta time{font-size:11px;color:var(--register-muted, #718598)}
        .rmk-history p{font-size:13px;line-height:1.5;white-space:pre-wrap;margin:4px 0;color:var(--register-text, #334c61)}
        .rmk-admin{border-left:2px solid var(--register-line, #e4e8ec);padding-left:12px}
        .rmk-team{border-left:2px solid var(--register-line, #dbe7f0);padding-left:12px}

        @media(max-width:600px){
          .ir-dlg{width:calc(100vw - 16px);max-height:94dvh}
          .ir-dlg-head,.ir-dlg-body{padding-left:14px;padding-right:14px}
          .req-heading h3{font-size:16px}
          .req-editor{min-height:180px;max-height:40dvh;padding:10px}
          .ir-summary{grid-template-columns:1fr}
        }
      </style>

      <!-- Update Inquiry Result -->
      <div x-show="resultOpen" x-cloak class="ir-dlg-back" @click.self="resultOpen=false">
        <div class="ir-dlg ir-dlg-sm" @click.stop>
          <div class="ir-dlg-head">
            <h2>Update Inquiry Result</h2>
            <button type="button" class="ir-dlg-close" @click="resultOpen=false">Close</button>
          </div>
          <div class="ir-dlg-body">
            <p class="act-sub" x-text="resultForm.subject"></p>
            <label class="ar-field" style="display:flex;flex-direction:column;gap:5px;font:600 12px/1.2 'Segoe UI',Arial,sans-serif;color:var(--register-text, #192c40);margin-bottom:12px">
              <span>Inquiry Result</span>
              <select x-model="resultForm.result" style="min-height:38px;padding:8px 10px;border:1px solid var(--register-line, #d6dde6);border-radius:5px;font:400 14px/1.4 'Segoe UI',Arial,sans-serif;background:var(--register-surface, #fff)">
                <template x-for="opt in resultOptions" :key="opt.id">
                  <option :value="opt.id" x-text="opt.name"></option>
                </template>
              </select>
            </label>
            <label x-show="resultForm.result==='Other'" style="display:flex;flex-direction:column;gap:5px;font:600 12px/1.2 'Segoe UI',Arial,sans-serif;color:var(--register-text, #192c40);margin-bottom:12px">
              <span>Please write</span>
              <textarea x-model="resultForm.other" rows="3" maxlength="1000" placeholder="Write the result here"
                        style="padding:8px 10px;border:1px solid var(--register-line, #d6dde6);border-radius:5px;font:400 14px/1.4 'Segoe UI',Arial,sans-serif;resize:vertical"></textarea>
            </label>
            <p class="req-err" x-show="resultErr" x-text="resultErr"></p>
            <div class="req-save-row">
              <button type="button" class="req-save" @click="saveResult()">Save</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Requirement View (read-only) -->
      <div x-show="reqViewOpen" x-cloak class="ir-dlg-back" @click.self="closeRequirementView()"
           @keydown.escape.window="reqViewOpen && closeRequirementView()">
        <div class="ir-dlg" @click.stop role="dialog" aria-modal="true">
          <div class="ir-dlg-head">
            <h2>Client Email / Requirement</h2>
            <button type="button" class="ir-dlg-close" @click="closeRequirementView()">Close</button>
          </div>
          <div class="ir-dlg-body">
            <div class="req-heading">
              <h3 x-text="reqView.subject"></h3>
              <p x-text="reqView.company"></p>
            </div>
            <div x-data="workflowPreview(3, 'reqViewOpen')">
              <div class="req-view-body rich-editor">
                <div id="inquiry-requirement-preview" :style="open ? '' : 'max-height:3lh;overflow:clip'">
                  <div x-ref="previewBody" style="display:flow-root" x-html="reqView.html"></div>
                </div>
              </div>
              <button type="button" class="ir-link mt-1" x-cloak x-show="hasMore"
                      aria-controls="inquiry-requirement-preview" :aria-expanded="open"
                      @click="open = !open" x-text="open ? 'Show less' : 'Read more'"></button>
            </div>
            <section class="req-attach" x-show="(reqView.files || []).length">
              <h4>Attachments</h4>
              <template x-for="(f, fi) in (reqView.files || [])" :key="fi">
                <div class="req-file-row"><a class="ir-link" :href="'api/serve.php?sales_attachment_id=' + f.id" x-text="f.name"></a></div>
              </template>
            </section>
            <p class="req-files" x-show="!(reqView.files || []).length">No files attached.</p>
          </div>
          <div class="req-view-foot">
            <button type="button" class="req-save" @click="editFromRequirementView()">Edit</button>
          </div>
        </div>
      </div>

      <!-- Client Email / Requirement (edit) -->
      <div x-show="reqOpen" x-cloak class="ir-dlg-back" @click.self="closeRequirement()"
           @keydown.escape.window="reqOpen && closeRequirement()">
        <div class="ir-dlg" @click.stop role="dialog" aria-modal="true">
          <div class="ir-dlg-head">
            <h2>Client Email / Requirement</h2>
            <button type="button" class="ir-dlg-close" @click="closeRequirement()">Close</button>
          </div>
          <div class="ir-dlg-body">
            <div class="req-heading">
              <h3 x-text="reqForm.subject"></h3>
              <p x-text="reqForm.company"></p>
            </div>

            <div class="req-editor-wrap">
              <div class="req-toolbar" role="toolbar" aria-label="Email formatting">
                <button type="button" data-cmd="bold" @click="formatRequirement('bold')">Bold</button>
                <button type="button" data-cmd="italic" @click="formatRequirement('italic')">Italic</button>
                <button type="button" data-cmd="insertUnorderedList" @click="formatRequirement('insertUnorderedList')">List</button>
                <button type="button" data-cmd="undo" @click="formatRequirement('undo')">Undo</button>
                <button type="button" data-cmd="redo" @click="formatRequirement('redo')">Redo</button>
              </div>
              <div class="req-editor rich-editor" x-ref="reqEditor" contenteditable="true" role="textbox" aria-multiline="true"
                   aria-label="Client email and requirement" spellcheck="true"
                   data-placeholder="Paste or write the client email / requirement…"
                   @input="reqForm.html = $el.innerHTML"></div>
            </div>

            <section class="req-attach">
              <h4>Attachments</h4>
              <label class="req-drop">
                <span>Drop files here or <b>browse</b></span>
                <input type="file" multiple
                       accept=".pdf,.xls,.xlsx,.csv,.doc,.docx,.ppt,.pptx,.png,.jpg,.jpeg,.webp,.txt,.zip,.eml,.msg"
                       @change="onReqFiles($event)">
              </label>
              <p class="req-hint">PDF, Excel, Word, images or email files. Up to 10 files, 10 MB each.</p>
              <div>
                <template x-for="(f, fi) in reqForm.files" :key="fi">
                  <div class="req-file-row">
                    <strong x-text="f"></strong>
                    <button type="button" @click="reqForm.files.splice(fi, 1)">Remove</button>
                  </div>
                </template>
                <p class="req-files" x-show="!reqForm.files.length">No files attached.</p>
              </div>
            </section>

            <p class="req-err" x-show="reqErr" x-text="reqErr"></p>
            <div class="req-save-row">
              <button type="button" class="req-save" @click="saveRequirement()">Save</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Inquiry Updates (Last Update View) -->
      <div x-show="actOpen" x-cloak class="ir-dlg-back" @click.self="closeActivity()"
           @keydown.escape.window="actOpen && closeActivity()">
        <div class="ir-dlg ir-dlg-act register-entry-dialog" @click.stop role="dialog" aria-modal="true" aria-labelledby="inquiry-updates-title">
          <div class="ir-dlg-head register-entry-head">
            <h2 id="inquiry-updates-title">Inquiry Updates</h2>
            <button type="button" class="ir-dlg-close register-entry-close" aria-label="Close form" @click="closeActivity()">✕</button>
          </div>
          <div class="ir-dlg-body">
            <div class="act-compose">
              <label class="act-field"><span>Update Type</span>
              <select class="act-select" x-model="actForm.workflow">
                <option value="">Select update type</option>
                <template x-for="opt in updateTypeOptions" :key="opt.id">
                  <option :value="opt.id" x-text="opt.name"></option>
                </template>
              </select>
              </label>

              <label class="act-field" x-show="needsOtherText" x-cloak>
                <span>Please write</span>
                <input type="text" x-model="actForm.other" maxlength="1000" placeholder="Write the update type">
              </label>

              <?php $registerEditor('updateEditor', 'Update Notes', 'Write what you did...'); ?>

              <div class="act-assign-grid">
                <div class="act-field">
                  <span>Inquiry Assign To</span>
                  <div class="ai-assign" x-data="{ open: false, q: '' }" @click.outside="open=false; q=''">
                    <div class="ai-assign-box" :class="open ? 'is-open' : ''" @click="open=!open">
                      <template x-for="n in actForm.assign_to" :key="n">
                        <span class="ai-chip" :class="isMeName(n) ? 'is-me' : ''">
                          <span x-text="assigneeDisplay(n)"></span>
                          <button type="button" title="Remove" @click.stop="toggleActAssign(n)">&times;</button>
                        </span>
                      </template>
                      <span class="ai-assign-ph" x-show="!actForm.assign_to.length">Select user(s)</span>
                    </div>
                    <div class="ai-assign-menu" x-show="open" x-cloak @click.stop>
                      <div class="ai-assign-menu-head">
                        <input type="text" x-model="q" placeholder="Search people…" @click.stop>
                        <button type="button" x-show="actForm.assign_to.length" @click="actForm.assign_to = []">Clear</button>
                      </div>
                      <div class="ai-assign-list">
                        <template x-for="p in filteredAssignPeople(q)" :key="p.id">
                          <label class="ai-assign-opt" :class="p.isMe ? 'is-me' : ''">
                            <input type="checkbox" :checked="actForm.assign_to.includes(p.name)" @change="toggleActAssign(p.name)">
                            <span class="min-w-0">
                              <span class="ai-name" x-text="p.label"></span>
                              <span class="ai-sub" x-show="p.sub" x-text="p.sub"></span>
                            </span>
                          </label>
                        </template>
                      </div>
                      <div class="ai-assign-foot">
                        <span x-text="actForm.assign_to.length ? (actForm.assign_to.length + ' selected') : 'Pick one or more'"></span>
                        <button type="button" @click="open=false; q=''">Done</button>
                      </div>
                    </div>
                  </div>
                </div>
                <label class="act-field">
                  <span>Due Date</span>
                  <input type="date" x-model="actForm.due_date">
                </label>
              </div>

            </div>

            <div class="act-history">
              <h3 class="act-history-title">Update History</h3>
              <table class="act-table" aria-label="Update History" x-show="actForm.history.length">
                <thead>
                  <tr>
                    <th scope="col" style="width:25%">Date &amp; time</th>
                    <th scope="col" style="width:17%">Updated by</th>
                    <th scope="col" style="width:23%">Stage</th>
                    <th scope="col">Notes</th>
                  </tr>
                </thead>
                <tbody>
                  <template x-for="(item, ai) in actForm.history" :key="ai">
                    <tr class="act-row" :class="{'is-latest': ai === 0, 'is-overdue': ai === 0 && activityOverdue}">
                      <td>
                        <time x-text="item.when"></time>
                        <span class="act-latest" x-show="ai === 0" x-text="activityOverdue ? 'Last Update · Overdue' : 'Last Update'"></span>
                      </td>
                      <td x-text="item.by || '—'"></td>
                      <td><span :class="item.workflow && 'act-workflow'" x-text="item.workflow || '—'"></span></td>
                      <td>
                        <div class="act-notes rich-editor" x-html="updateNoteHtml(item.text)"></div>
                        <div class="act-files" x-show="item.files?.length">
                          <template x-for="(file, fi) in item.files" :key="fi"><span x-text="file.name || file"></span></template>
                        </div>
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
              <p class="act-empty" x-show="!actForm.history.length">No updates recorded yet.</p>
            </div>
          </div>
          <div class="register-entry-footer">
            <p class="req-err" role="alert" x-show="actErr" x-text="actErr"></p>
            <button type="button" class="ir-dlg-close" @click="closeActivity()">Close</button>
            <button type="button" class="act-save register-entry-save" :disabled="saving" @click="saveActivity()">Save Update</button>
          </div>
        </div>
      </div>

      <!-- Remark by Admin -->
      <div x-show="rmkOpen" x-cloak class="ir-dlg-back" @click.self="rmkOpen=false">
        <div class="ir-dlg ir-dlg-sm" @click.stop>
          <div class="ir-dlg-head">
            <h2>Remark by Admin</h2>
            <button type="button" class="ir-dlg-close" @click="rmkOpen=false">Close</button>
          </div>
          <div class="ir-dlg-body">
            <p class="rmk-sub" x-text="rmkForm.company + ' / ' + rmkForm.subject"></p>
            <div class="act-compose">
              <div class="rmk-controls">
                <select x-model="rmkForm.role" @change="if (rmkForm.role !== 'Team') rmkForm.member = ''">
                  <option value="Admin">Admin Remark</option>
                  <option value="Team">Team Reply</option>
                </select>
                <select x-show="rmkForm.role === 'Team'" x-model="rmkForm.member" x-cloak>
                  <option value="">Select your name</option>
                  <template x-for="p in assignPeople" :key="p.id">
                    <option :value="p.name" x-text="p.label"></option>
                  </template>
                </select>
              </div>
              <textarea x-model="rmkForm.note" maxlength="3000" rows="3" placeholder="Write a remark…"></textarea>
              <p class="req-err" x-show="rmkErr" x-text="rmkErr"></p>
              <div class="req-save-row">
                <button type="button" class="req-save" @click="saveRemark()">Save</button>
              </div>
            </div>
            <div class="rmk-history">
              <template x-for="(item, ri) in rmkForm.history" :key="ri">
                <article :class="item.role === 'Team' ? 'rmk-team' : 'rmk-admin'">
                  <div class="rmk-meta">
                    <strong x-text="item.role === 'Team' ? ('Team Reply — ' + item.by) : 'Admin Remark'"></strong>
                    <time x-text="item.when"></time>
                  </div>
                  <p x-text="item.text"></p>
                </article>
              </template>
              <p class="act-sub" x-show="!rmkForm.history.length">No remarks yet.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Add Inquiry (wider — Assign To stays visible without heavy scroll) -->
      <div x-show="addOpen" x-cloak class="ir-dlg-back" @click.self="closeAddInquiry()"
           @keydown.escape.window="addOpen && closeAddInquiry()">
        <div class="ir-dlg ir-dlg-add register-entry-dialog" @click.stop role="dialog" aria-modal="true" aria-labelledby="register-inquiry-title">
          <div class="ir-dlg-head register-entry-head">
            <h2 id="register-inquiry-title">Add Inquiry</h2>
            <button type="button" class="ir-dlg-close register-entry-close" aria-label="Close form" @click="closeAddInquiry()">✕</button>
          </div>
          <form id="register-inquiry-form" class="ir-dlg-body" style="display:flex;flex-direction:column;gap:14px" @submit.prevent="saveAddInquiry()">
            <div class="ir-add-field" @click.outside="dismissCompanySearch()">
              <div class="ir-company-title">
                <label for="inquiry-company">Company</label>
                <button type="button" :disabled="saving" @click="toggleNewCompany()"
                        x-text="addForm.company_id==='new' ? 'Search existing companies' : '+ Add new company'"></button>
              </div>
              <input id="inquiry-company" x-ref="companySearch" type="search" autocomplete="off" maxlength="255"
                     x-show="addForm.company_id!=='new'" :disabled="saving" :value="companyQuery"
                     placeholder="Enter Domain Name" role="combobox" aria-autocomplete="list"
                     aria-controls="inquiry-company-options" :aria-expanded="companyMatches.length > 0"
                     :aria-activedescendant="companyIndex < 0 ? null : 'company-match-'+companyIndex"
                     @input="searchCompany($event.target.value)" @focus="if (!addForm.company_id) searchCompany(companyQuery)"
                     @keydown.down.prevent="moveCompany(1)" @keydown.up.prevent="moveCompany(-1)"
                     @keydown.enter.prevent="if (companyIndex >= 0) selectCompany(companyMatches[companyIndex])"
                     @keydown.escape="if (companyMatches.length || companyBusy) { $event.stopPropagation(); $event.preventDefault(); dismissCompanySearch() }"
                     @blur="dismissCompanySearch()">
              <div id="inquiry-company-options" x-ref="companyOptions" class="ir-company-options" role="listbox"
                   aria-label="Matching companies" x-show="companyMatches.length">
                <template x-for="(c,i) in companyMatches" :key="c.id">
                  <div role="option" :id="'company-match-'+i" :aria-selected="companyIndex===i"
                       @mousedown.prevent @click="selectCompany(c)">
                    <span x-text="c.company_name"></span><small x-show="c.website" x-text="companyDomain(c.website)"></small>
                  </div>
                </template>
              </div>
              <div class="ir-company-hint" role="status" x-show="companyHint" x-text="companyHint"></div>
            </div>
            <fieldset x-show="addForm.company_id === 'new'" class="ir-add-grid" :disabled="addForm.company_id !== 'new' || saving">
              <label class="ir-add-field"><span>Company name *</span><input type="text" required maxlength="150" x-model="lead.company"></label>
              <label class="ir-add-field"><span>Website URL *</span><input type="url" required inputmode="url" maxlength="255" x-model="lead.website" placeholder="https://company.com"></label>
              <label class="ir-add-field"><span>Primary email *</span><input required type="email" maxlength="150" x-model="lead.primary"></label>
              <label class="ir-add-field"><span>Secondary email</span><input type="email" maxlength="150" x-model="lead.secondary"></label>
              <button type="button" class="req-save" @click="createLead()" :disabled="saving">Save Lead</button>
              <span role="alert" class="req-err" x-text="leadError"></span>
            </fieldset>
            <label class="ir-add-field">
              <span>Email Subject</span>
              <input type="text" x-model="addForm.subject" placeholder="Paste the email subject">
            </label>
            <?php $registerEditor('inquiryEditor', 'Client email / requirement', 'Paste the client email or describe the requirement...'); ?>
            <label class="ir-add-field"><span>Attachments (up to 10 files, 10 MB each)</span>
              <input type="file" multiple x-ref="inquiryFiles">
            </label>
            <div>
              <div class="ir-add-field">
                <span>Inquiry Assign To</span>
                <div class="ai-assign" x-data="{ open: false, q: '' }" x-effect="if (!addOpen) { open=false; q='' }"
                     @keydown.escape="if (open) { $event.stopPropagation(); open=false; q=''; $refs.trigger.focus() }" @click.outside="open=false; q=''">
                  <div class="ai-assign-box" :class="open ? 'is-open' : ''">
                    <template x-for="n in addForm.assign_to" :key="n">
                      <span class="ai-chip" :class="isMeName(n) ? 'is-me' : ''">
                        <span x-text="assigneeDisplay(n)"></span>
                        <button type="button" :aria-label="'Remove ' + n" @click.stop="removeAssign(n)">&times;</button>
                      </span>
                    </template>
                    <button type="button" class="ai-assign-toggle" x-ref="trigger" aria-controls="ir-add-people" :aria-expanded="open"
                            @click="open=!open; q=''; if(open) $nextTick(() => $refs.search.focus())"
                            x-text="addForm.assign_to.length ? 'Edit selection' : 'Select team members'"></button>
                  </div>
                  <div id="ir-add-people" class="ai-assign-menu" x-show="open" x-cloak @click.stop>
                    <div class="ai-assign-menu-head">
                      <input type="text" x-model="q" x-ref="search" aria-label="Search team members" @keydown.enter.prevent placeholder="Search people…" @click.stop>
                      <button type="button" x-show="addForm.assign_to.length" @click="addForm.assign_to = []">Clear</button>
                    </div>
                    <div class="ai-assign-list">
                      <template x-for="p in filteredAssignPeople(q)" :key="p.id">
                        <label class="ai-assign-opt" :class="p.isMe ? 'is-me' : ''">
                          <input type="checkbox" :checked="addForm.assign_to.includes(p.name)" @change="toggleAssign(p.name)">
                          <span class="min-w-0">
                            <span class="ai-name" x-text="p.label"></span>
                            <span class="ai-sub" x-show="p.sub" x-text="p.sub"></span>
                          </span>
                        </label>
                      </template>
                      <div class="ai-assign-opt" x-show="!filteredAssignPeople(q).length" style="cursor:default;color:var(--register-muted, #667085)">No matches</div>
                    </div>
                    <div class="ai-assign-foot">
                      <span x-text="addForm.assign_to.length ? (addForm.assign_to.length + ' selected') : 'Pick one or more'"></span>
                      <button type="button" @click="open=false; q=''; $refs.trigger.focus()">Done</button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <p class="req-err" x-show="addErr" x-text="addErr"></p>
          </form>
          <div class="register-entry-footer">
            <button type="button" class="ir-dlg-close" @click="closeAddInquiry()">Cancel</button>
            <button type="submit" form="register-inquiry-form" :disabled="saving" class="req-save register-entry-save">Save Inquiry</button>
          </div>
        </div>
      </div>

      <!-- Company Details -->
      <div x-show="cdOpen" x-cloak class="ir-dlg-back" @click.self="closeCompanyDetails()"
           @keydown.escape.window="cdOpen && closeCompanyDetails()">
        <div class="cd-dialog" @click.stop role="dialog" aria-modal="true">
          <div class="cd-head">
            <h2>Company Details</h2>
            <button type="button" class="cd-close" @click="closeCompanyDetails()">Close</button>
          </div>
          <div class="cd-body" x-show="cdRow">
            <h3 class="cd-title" x-text="cdRow?.company"></h3>
            <div class="cd-grid">
              <div><span>Country</span><p x-text="detailVal(cdRow?.country)"></p></div>
              <div><span>Industry</span><p x-text="detailVal(cdRow?.industry)"></p></div>
              <div><span>Contact type</span><p x-text="detailVal(cdRow?.contactType)"></p></div>
              <div><span>Can also work as vendor</span><p x-text="cdVendorLabel(cdRow)"></p></div>
              <div><span>Person name</span><p x-text="detailVal(cdRow?.person)"></p></div>
              <div><span>Contact number</span><p x-text="detailVal(cdRow?.phone)"></p></div>
            </div>
            <section class="cd-section">
              <h4>Website</h4>
              <a x-show="cdRow?.website" :href="cdWebsiteHref(cdRow?.website)" target="_blank" rel="noopener" class="cd-link" x-text="cdRow?.website"></a>
              <p class="cd-sub" x-show="!cdRow?.website">Not added</p>
            </section>
            <section class="cd-section">
              <h4>Email addresses</h4>
              <template x-for="(em, ei) in detailEmails(cdRow)" :key="ei">
                <div class="cd-email">
                  <span x-text="'Email ID ' + (ei + 1)"></span>
                  <a x-show="em" :href="'mailto:' + em" class="cd-link" x-text="em"></a>
                  <span class="cd-sub" x-show="!em">Not added</span>
                </div>
              </template>
            </section>
            <section class="cd-section">
              <h4>Services</h4>
              <div class="cd-tags" x-show="(cdRow?.services || []).length">
                <template x-for="svc in (cdRow?.services || [])" :key="svc"><span x-text="svc"></span></template>
              </div>
              <p class="cd-sub" x-show="!(cdRow?.services || []).length">Not added</p>
            </section>
            <section class="cd-section">
              <h4>Record details</h4>
              <div class="cd-grid">
                <div><span>Company found by</span><p x-text="detailVal(cdRow?.foundBy || currentActor)"></p></div>
                <div><span>Handled by</span><p x-text="detailVal(cdRow?.handledBy || currentActor)"></p></div>
                <div><span>Added on</span><p x-text="fmtDate(cdRow?.addedOn) !== '—' ? fmtDate(cdRow?.addedOn) : 'Not added'"></p></div>
                <div><span>Last edited</span><p x-text="fmtDate(cdRow?.lastEdited || cdRow?.addedOn) !== '—' ? fmtDate(cdRow?.lastEdited || cdRow?.addedOn) : 'Not added'"></p></div>
              </div>
            </section>
            <section class="cd-section">
              <h4>Notes</h4>
              <p class="cd-note" x-text="detailVal(cdRow?.notes)"></p>
            </section>
            <details class="cd-fold">
              <summary x-text="'Company updates (' + ((cdRow?.updates || []).length) + ')'"></summary>
              <template x-for="(u, ui) in (cdRow?.updates || [])" :key="ui">
                <article><time x-text="u.when + (u.by ? (' · ' + u.by) : '')"></time><p x-text="u.text"></p></article>
              </template>
              <p class="cd-sub" x-show="!(cdRow?.updates || []).length">No updates recorded.</p>
            </details>
            <details class="cd-fold">
              <summary x-text="'Linked inquiries (' + linkedInquiryCount(cdRow) + ')'"></summary>
              <template x-for="(inq, ii) in linkedInquiryTitles(cdRow)" :key="ii">
                <article><p x-text="inq"></p></article>
              </template>
              <p class="cd-sub" x-show="!linkedInquiryCount(cdRow)">No linked inquiries.</p>
            </details>
          </div>
          <div class="cd-foot">
            <button type="button" class="cd-edit" @click="editFromCompanyDetails()">Edit Details</button>
          </div>
        </div>
        <style>
          .cd-dialog{width:min(710px,calc(100vw - 22px));max-height:92dvh;display:flex;flex-direction:column;background:var(--register-surface, #fff);border:1px solid var(--register-line, #dce2e8);border-radius:8px;box-shadow:0 24px 70px #10233826;overflow:hidden}
          .cd-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 14px;background:var(--register-raised, #fbfcfd);border-bottom:1px solid var(--register-line, #e6eaef);flex-shrink:0}
          .cd-head h2{margin:0;font-size:15px;font-weight:600;color:var(--register-text, #192c40)}
          .cd-close{min-height:25px;padding:3px 9px;font:600 10px/1 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6e7e91);background:var(--register-surface, #fff);border:1px solid var(--register-line, #e0e5eb);border-radius:6px;cursor:pointer}
          .cd-body{padding:10px 14px;overflow:auto;flex:1;min-height:0}
          .cd-title{margin:0 0 9px;font-size:16px;line-height:1.35;font-weight:600;color:var(--register-text, #192c40)}
          .cd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px 18px}
          .cd-grid>div{display:grid;grid-template-columns:110px minmax(0,1fr);align-items:baseline;gap:7px}
          .cd-grid span{font-size:10px;line-height:1.4;color:var(--register-muted, #81909c)}
          .cd-grid p{font-size:12px;line-height:1.4;margin:0;overflow-wrap:anywhere;color:var(--register-text, #233345)}
          .cd-section{padding:7px 0;border-top:1px solid var(--register-line, #e9edf1)}
          .cd-section h4{margin:0 0 4px;font-size:11px;font-weight:600;color:var(--register-text, #192c40)}
          .cd-link{font-size:12px;color:var(--register-link, #285d84);text-decoration:none;overflow-wrap:anywhere}
          .cd-link:hover{text-decoration:underline}
          .cd-sub{margin:0;font-size:11px;color:var(--register-muted, #6a7685)}
          .cd-email{display:grid;grid-template-columns:66px minmax(0,1fr);gap:8px;padding:3px 0;align-items:baseline}
          .cd-email>span:first-child{font-size:10px;color:var(--register-muted, #7c8e9e)}
          .cd-tags{display:flex;gap:4px;flex-wrap:wrap}
          .cd-tags span{font-size:10px;padding:2px 5px;background:var(--register-raised, #f2f5f8);border:1px solid var(--register-line, #e2e8ed);border-radius:3px;color:var(--register-text, #405b70)}
          .cd-note{margin:0;font-size:12px;line-height:1.4;white-space:pre-wrap;color:var(--register-text, #233345)}
          .cd-fold{border-top:1px solid var(--register-line, #e5ebf0);padding:6px 0}
          .cd-fold summary{font-size:11px;cursor:pointer;color:var(--register-text, #4e687d)}
          .cd-fold article{padding:5px 0;border-bottom:1px solid var(--register-line, #eef1f4)}
          .cd-fold time{font-size:11px;color:var(--register-muted, #8291a0)}
          .cd-fold p{font-size:11px;margin:2px 0;color:var(--register-text, #334c61)}
          .cd-foot{display:flex;justify-content:flex-end;padding:10px 14px;border-top:1px solid var(--register-line, #e6eaef);flex-shrink:0}
          .cd-edit{min-height:27px;padding:4px 12px;font:600 11px/1 "Segoe UI",Arial,sans-serif;background:var(--register-primary, #18334b);border:1px solid var(--register-line, #18334b);border-radius:5px;color:#fff;cursor:pointer}
          .cd-edit:hover{background:var(--register-primary-hover, #294b67)}
          @media(max-width:600px){.cd-grid{grid-template-columns:1fr}.cd-grid>div{grid-template-columns:120px minmax(0,1fr)}}
        </style>
      </div>

      <!-- Company Edit Record -->
      <div x-show="coOpen" x-cloak class="ir-dlg-back" @click.self="closeCompanyEdit()"
           @keydown.escape.window="coOpen && closeCompanyEdit()">
        <div class="ar-dialog" @click.stop role="dialog" aria-modal="true">
          <div class="ar-head">
            <h2>Edit Record</h2>
            <button type="button" class="ar-close" @click="closeCompanyEdit()">Close</button>
          </div>
          <form class="ar-body" @submit.prevent="saveCompanyEdit()">
            <div class="ar-grid ar-grid-3">
              <label class="ar-field"><span>Contact type</span>
                <input type="text" x-model="coForm.contactType" list="ni-contact-types" placeholder="Client" autocomplete="off">
                <datalist id="ni-contact-types">
                  <option value="Client"></option>
                  <option value="Vendor"></option>
                  <option value="Freelancer"></option>
                </datalist>
              </label>
              <label class="ar-field"><span>Company name</span>
                <input type="text" x-model="coForm.company" autocomplete="organization">
              </label>
              <label class="ar-field"><span>Country</span>
                <input type="text" x-model="coForm.country" autocomplete="country-name">
              </label>
            </div>
            <div class="ar-grid ar-grid-3">
              <label class="ar-field"><span>Industry</span>
                <input type="text" x-model="coForm.industry">
              </label>
              <label class="ar-field"><span>Website</span>
                <input type="text" x-model="coForm.website" placeholder="company.com">
              </label>
              <label class="ar-field"><span>Person name</span>
                <input type="text" x-model="coForm.person" autocomplete="name">
              </label>
            </div>
            <div class="ar-grid ar-grid-2">
              <template x-for="(em, ei) in coForm.emails" :key="em.id">
                <label class="ar-field">
                  <span x-text="ei === 0 ? 'Email ID 1' : ('Email ID ' + (ei + 1) + ' (optional)')"></span>
                  <input type="email" x-model="em.value" maxlength="200" :placeholder="ei === 0 ? '' : 'optional'">
                </label>
              </template>
            </div>
            <button type="button" class="ar-link" x-show="coForm.emails.length < 4" @click="addCoEmail()">Add email</button>
            <div class="ar-grid ar-grid-3">
              <label class="ar-field"><span>Contact number (optional)</span>
                <input type="text" x-model="coForm.phone" autocomplete="tel">
              </label>
            </div>
            <div class="ar-service" @click.outside="coServiceOpen=false">
              <button type="button" class="ar-service-btn" @click="coServiceOpen=!coServiceOpen">
                <span>Service list</span>
                <span class="ar-service-pill" x-text="coForm.services.length ? (coForm.services.length + ' selected') : 'Select multiple'"></span>
              </button>
              <div class="ar-service-menu" x-show="coServiceOpen" x-cloak @click.stop>
                <div class="ar-service-cols">
                  <template x-for="grp in serviceGroups" :key="grp[0]">
                    <fieldset>
                      <legend x-text="grp[0]"></legend>
                      <template x-for="svc in grp[1]" :key="svc">
                        <label class="ar-svc">
                          <input type="checkbox" :checked="coForm.services.includes(svc)" @change="toggleCoService(svc)">
                          <span x-text="svc"></span>
                        </label>
                      </template>
                    </fieldset>
                  </template>
                </div>
              </div>
            </div>
            <label class="ar-field"><span>Notes</span>
              <textarea x-model="coForm.notes" rows="3"></textarea>
            </label>
            <div>
              <div class="ar-label">Attachments</div>
              <label class="ar-drop">
                <input type="file" multiple class="ar-file"
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.eml,.msg"
                       @change="onCoFiles($event)">
                <span>Drop files here or <b>browse</b></span>
              </label>
              <p class="ar-hint">PDF, Excel, Word, images or email files. Up to 10 files, 10 MB each.</p>
              <p class="ar-hint" x-text="coForm.files.length ? (coForm.files.length + ' file(s) attached') : 'No files attached.'"></p>
            </div>
            <p class="ar-err" x-show="coErr" x-text="coErr"></p>
          </form>
          <div class="ar-foot-wrap">
            <div class="ar-foot">
              <button type="button" class="ar-btn" @click="closeCompanyEdit()">Cancel</button>
              <button type="button" class="ar-btn ar-btn-primary" @click="saveCompanyEdit()">Save Record</button>
            </div>
            <div class="ar-history">
              <button type="button" class="ar-history-toggle" @click="coHistoryOpen=!coHistoryOpen">
                <span>Previous updates</span>
                <svg class="ar-history-chevron" :class="coHistoryOpen ? 'ar-history-open' : ''" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
              </button>
              <div class="ar-history-body" x-show="coHistoryOpen" x-cloak>
                <template x-for="(item, hi) in coForm.updates" :key="hi">
                  <div class="ar-history-item">
                    <div class="ar-history-meta" x-text="item.when + (item.by ? (' · ' + item.by) : '')"></div>
                    <div class="ar-history-text" x-text="item.text"></div>
                  </div>
                </template>
                <p class="ar-hint" x-show="!coForm.updates.length">No previous updates.</p>
              </div>
            </div>
          </div>
        </div>
        <style>
          .ar-dialog{width:min(700px,calc(100vw - 24px));max-height:92vh;display:flex;flex-direction:column;background:var(--register-surface, #fff);border:1px solid var(--register-line, #dce2e8);border-radius:12px;box-shadow:0 24px 70px #10233826;font-family:"Segoe UI",Arial,sans-serif;color:var(--register-text, #233345)}
          .ar-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 22px;border-bottom:1px solid var(--register-line, #e6ecf3);flex-shrink:0}
          .ar-head h2{margin:0;font-size:20px;font-weight:600;letter-spacing:-.4px;color:var(--register-text, #192c40)}
          .ar-close{font:600 12px/1 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6e7e91);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d9e0e8);border-radius:6px;min-height:32px;padding:5px 12px;cursor:pointer}
          .ar-close:hover{background:var(--register-raised, #f3f6fa)}
          .ar-body{padding:16px 22px;display:flex;flex-direction:column;gap:12px;overflow-y:auto;flex:1;min-height:0}
          .ar-grid{display:grid;gap:12px 16px}
          .ar-grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}
          .ar-grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}
          .ar-field{display:flex;flex-direction:column;gap:5px;min-width:0;font-size:13px;font-weight:600;color:var(--register-text, #192c40)}
          .ar-field>span,.ar-label{font-size:13px;font-weight:600;color:var(--register-text, #192c40)}
          .ar-field input,.ar-field textarea{width:100%;box-sizing:border-box;border:1px solid var(--register-line, #d6dde6);border-radius:5px;background:var(--register-surface, #fff);color:var(--register-text, #192c40);font:400 14px/1.4 "Segoe UI",Arial,sans-serif;padding:8px 10px;min-height:38px}
          .ar-field textarea{min-height:72px;resize:vertical}
          .ar-field input:focus,.ar-field textarea:focus{outline:2px solid var(--register-focus, #adc2ee);outline-offset:0}
          .ar-link{align-self:flex-start;border:0;background:transparent;color:var(--register-link, #2457c5);font:600 14px/1 "Segoe UI",Arial,sans-serif;padding:0;cursor:pointer;margin-top:-2px}
          .ar-link:hover{text-decoration:underline}
          .ar-service{position:relative;z-index:8}
          .ar-service-btn{width:100%;display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:42px;padding:10px 14px;border:1px solid var(--register-line, #e2e9f2);border-radius:8px;background:var(--register-raised, #f8fafd);cursor:pointer;font:600 14px/1 "Segoe UI",Arial,sans-serif;color:var(--register-text, #354f6c)}
          .ar-service-pill{font:400 12px/1 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6a7685);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d9e0e8);border-radius:5px;padding:5px 10px;white-space:nowrap}
          .ar-service-menu{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:50;background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:8px;box-shadow:0 14px 32px #142c441a;padding:12px}
          .ar-service-cols{display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;max-height:160px;overflow:auto}
          .ar-service-cols fieldset{border:0;margin:0;padding:0;min-width:0}
          .ar-service-cols legend{font:650 12px/1.2 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);margin:0 0 6px;padding:0}
          .ar-svc{display:flex;align-items:flex-start;gap:7px;font:400 12px/1.35 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);padding:3px 0;cursor:pointer}
          .ar-svc input{width:14px;height:14px;margin-top:1px;accent-color:#2457c5;flex-shrink:0}
          .ar-drop{position:relative;display:flex;align-items:center;justify-content:center;min-height:48px;border:1px dashed var(--register-line, #aebfce);border-radius:5px;background:var(--register-raised, #f7fafc);color:var(--register-muted, #698093);font:400 12px/1.3 "Segoe UI",Arial,sans-serif;cursor:pointer}
          .ar-drop b{color:var(--register-link, #234f72);font-weight:600}
          .ar-drop:hover{background:var(--register-selected, #edf4fa);border-color:var(--register-focus, #5887ad)}
          .ar-file{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
          .ar-hint{margin:6px 0 0;font:400 12px/1.35 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6a7685)}
          .ar-err{margin:0;font:600 13px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-red, #b42318)}
          .ar-foot-wrap{flex-shrink:0;background:var(--register-surface, #fff);border-top:1px solid var(--register-line, #e6ecf3)}
          .ar-foot{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 22px}
          .ar-btn{min-height:38px;padding:8px 14px;font:600 14px/1 "Segoe UI",Arial,sans-serif;border-radius:6px;cursor:pointer;border:1px solid var(--register-line, #d9e0e8);background:var(--register-surface, #fff);color:var(--register-text, #192c40)}
          .ar-btn:hover{background:var(--register-raised, #f3f6fa)}
          .ar-btn-primary{background:var(--register-primary, #17324d);border-color:var(--register-line, #17324d);color:#fff;box-shadow:0 3px 7px #17324d12}
          .ar-btn-primary:hover{background:var(--register-primary-hover, #244967);border-color:var(--register-line, #244967)}
          .ar-history{border-top:1px solid var(--register-line, #eef2f6)}
          .ar-history-toggle{width:100%;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 22px;border:0;background:transparent;cursor:pointer;font:600 14px/1.2 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40)}
          .ar-history-toggle:hover{background:var(--register-raised, #f7fafc)}
          .ar-history-chevron{color:var(--register-muted, #6a7685);transition:transform .15s ease;flex-shrink:0}
          .ar-history-open{transform:rotate(180deg)}
          .ar-history-body{padding:0 22px 14px;display:flex;flex-direction:column;gap:10px;max-height:140px;overflow:auto}
          .ar-history-item{padding:8px 10px;border:1px solid var(--register-line, #e8edf3);border-radius:6px;background:var(--register-raised, #f8fafd)}
          .ar-history-meta{font:600 11px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6a7685);margin-bottom:3px}
          .ar-history-text{font:400 13px/1.4 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40)}
          @media(max-width:640px){
            .ar-grid-3,.ar-grid-2,.ar-service-cols,.ir-add-grid{grid-template-columns:1fr}
            .ar-head,.ar-body,.ar-foot,.ar-history-toggle,.ar-history-body{padding-left:14px;padding-right:14px}
          }
        </style>
      </div>

    </div><!-- /new_inquiry -->

<script>
function newInquiryUi() {
  const RESULT_OPTIONS = ['Open', 'Closed', 'Hold'].map(id => ({ id, name: id }));
  const CLOSED = new Set(['Won', 'Lost', 'Closed', 'Invoiced']);
  const ASSIGN_WORKFLOWS = new Set(['Team assigned', 'PM assigned']);
  const SERVICE_GROUPS = [
    ['Research studies', ['Market Research', 'Quantitative Research', 'Qualitative Research', 'B2B Research']],
    ['Surveys', ['Online Surveys & Panels', 'CATI / Telephone Surveys', 'Face-to-Face / CAPI', 'Mixed-Mode Surveys']],
    ['Qualitative fieldwork', ['Focus Groups', 'In-Depth Interviews', 'Online Research Communities']],
    ['Analysis & reporting', ['Quantitative Analysis', 'Qualitative Analysis', 'Report Writing', 'Dashboards & Visualisation']],
    ['Language & data support', ['Translation & Localisation', 'Data Cleaning', 'Coding & Tabulation']],
  ];

  function fmtWhen(raw) {
    if (!raw) return '';
    const s = String(raw);
    const d = new Date(s.includes('T') ? s : (s.slice(0, 19).replace(' ', 'T')));
    if (Number.isNaN(d.getTime())) return s;
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    let h = d.getHours();
    const m = String(d.getMinutes()).padStart(2, '0');
    const ap = h >= 12 ? 'pm' : 'am';
    h = h % 12 || 12;
    return String(d.getDate()).padStart(2, '0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear()
      + ', ' + h + ':' + m + ' ' + ap;
  }

  function clientRequestId() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    return 'inq-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
  }

  return {
    rows: [],
    companies: [],
    companyQuery: '', companyMatches: [], companyIndex: -1, companyHint: '',
    companyTimer: null, companyRequest: 0, companyBusy: false,
    dismissCompanySearch() {
      clearTimeout(this.companyTimer);
      this.companyRequest++;
      this.companyMatches = [];
      this.companyIndex = -1;
      this.companyBusy = false;
      this.companyHint = '';
    },
    companyDomain(website) {
      return String(website || '').replace(/^https?:\/\//i, '').split(/[/?#]/)[0].replace(/^www\./i, '');
    },
    searchCompany(value) {
      this.dismissCompanySearch();
      this.companyQuery = value;
      this.addForm.company_id = '';
      const q = value.trim();
      if (q.length < 2) {
        this.companyHint = q ? 'Type at least two characters.' : '';
        return;
      }
      const request = this.companyRequest;
      this.companyBusy = true;
      this.companyHint = 'Searching…';
      this.companyTimer = setTimeout(async () => {
        try {
          const res = await this.apiCo('inquiry_search', {q});
          if (request !== this.companyRequest) return;
          if (!res.ok || !Array.isArray(res.data)) throw new Error();
          this.companyMatches = res.data;
          this.companyHint = !res.data.length ? 'No companies found.' :
            (res.data.length === 10 ? 'Showing 10 matches. Keep typing to narrow the list.' : '');
        } catch {
          if (request === this.companyRequest) this.companyHint = 'Company search failed. Please try again.';
        } finally {
          if (request === this.companyRequest) this.companyBusy = false;
        }
      }, 250);
    },
    moveCompany(step) {
      const n = this.companyMatches.length;
      if (!n) return;
      this.companyIndex = this.companyIndex < 0 ? (step > 0 ? 0 : n - 1) : (this.companyIndex + n + step) % n;
      this.$refs.companyOptions.querySelectorAll('[role=option]')[this.companyIndex]?.scrollIntoView({block:'nearest'});
    },
    selectCompany(c) {
      this.dismissCompanySearch();
      this.companyQuery = c.company_name;
      this.addForm.company_id = String(c.id);
      this.addErr = '';
    },
    toggleNewCompany() {
      const adding = this.addForm.company_id !== 'new';
      this.dismissCompanySearch();
      this.companyQuery = '';
      this.addForm.company_id = adding ? 'new' : '';
      this.addErr = this.leadError = '';
      if (!adding) this.$nextTick(() => this.$refs.companySearch.focus());
    },
    loading: false,
    loadError: '',
    saving: false,
    filters: { search: '', result: '', creator: '', month: '' },
    serviceGroups: SERVICE_GROUPS,
    resultOptions: RESULT_OPTIONS,
    updateTypeOptions: RESULT_OPTIONS,
    resultOpen: false, resultErr: '',
    resultForm: { id: null, subject: '', result: 'Open', other: '' },
    reqViewOpen: false,
    reqView: { id: null, subject: '', company: '', html: '', files: [] },
    reqOpen: false, reqErr: '',
    reqForm: { id: null, subject: '', company: '', html: '', files: [] },
    actOpen: false, actErr: '',
    actForm: {
      id: null, subject: '', company: '', owner: '', workflow: '', other: '',
      assign_to: [], originalSelection: [], due_date: '', history: [],
    },
    rmkOpen: false, rmkErr: '',
    rmkForm: { id: null, subject: '', company: '', role: 'Admin', member: '', note: '', history: [] },
    addOpen: false, addErr: '',
    addForm: { received: '', company_id: '', subject: '', requirement: '', assign_to: [], due_date: '', result: 'Open', client_request_id: '' },
    cdOpen: false, cdRow: null,
    coOpen: false, coErr: '', coServiceOpen: false, coHistoryOpen: false, _coEmailSeq: 1,
    coForm: {
      id: null, contactType: 'Client', company: '', country: '', industry: '', website: '', person: '',
      emails: [{ id: 1, value: '' }], phone: '', services: [], notes: '', files: [], pendingFiles: [], updates: [],
    },

    init() {
      this.$watch('view', page => { if (page === 'new_inquiry') this.reload(); });
      if (this.view === 'new_inquiry') this.reload();
    },

    get assignPeople() {
      return (this.assignableAccounts || [])
        .filter(a => a.role !== 'Client')
        .map(a => ({
          id: a.id,
          name: a.name,
          label: a._isMe ? 'Self' : a.name,
          sub: a._isMe ? a.name + ' · ' + a.role : a.role,
          isMe: a._isMe,
        }));
    },
    get teamMembers() {
      return this.assignPeople.map(p => p.name);
    },
    get currentActor() {
      const me = this.assignPeople.find(p => p.isMe);
      return this.currentUser || (me && me.name) || 'Team';
    },
    filteredAssignPeople(q) {
      const needle = String(q || '').trim().toLowerCase();
      if (!needle) return this.assignPeople;
      return this.assignPeople.filter(p =>
        (p.name + ' ' + p.label + ' ' + (p.sub || '')).toLowerCase().includes(needle)
      );
    },
    isMeName(name) {
      const p = this.assignPeople.find(x => x.name === name);
      if (p) return !!p.isMe;
      return !!(this.currentUser && name === this.currentUser);
    },
    assigneeDisplay(name) {
      const p = this.assignPeople.find(x => x.name === name);
      if (p) return p.label;
      if (this.currentUser && name === this.currentUser) return 'Self';
      return name || '';
    },

    get monthOptions() {
      const months = new Set(this.rows.map(r => (r.received || '').slice(0, 7)).filter(v => /^\d{4}-(0[1-9]|1[0-2])$/.test(v)));
      return [...months].sort().reverse().map(v => ({
        v, l: new Date(v + '-01T00:00:00').toLocaleDateString('en-GB', {month:'short', year:'numeric'})
      }));
    },
    get creators() {
      return [...new Set(this.rows.map(row => row.created_by).filter(Boolean))].sort((a, b) => a.localeCompare(b));
    },
    isOverdue(row) {
      if (!row.due_date || CLOSED.has(row.result)) return false;
      const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Kolkata' });
      return row.due_date.slice(0, 10) < today;
    },
    get filteredRows() {
      const f = this.filters;
      const search = f.search.trim().toLowerCase();
      return this.rows.filter(r => {
        if (f.month && (r.received || '').slice(0, 7) !== f.month) return false;
        if (search && ![r.company, r.subject].some(value => (value || '').toLowerCase().includes(search))) return false;
        if (f.result && this.resultDisplay(r.result) !== f.result) return false;
        if (f.creator && r.created_by !== f.creator) return false;
        return true;
      });
    },
    assignLabel(list) {
      const arr = Array.isArray(list) ? list.filter(Boolean) : [];
      if (!arr.length) return 'Select team member';
      const first = this.assigneeDisplay(arr[0]);
      if (arr.length === 1) return first;
      return first + ' +' + (arr.length - 1);
    },
    toggleAssign(name) {
      const i = this.addForm.assign_to.indexOf(name);
      if (i >= 0) this.addForm.assign_to.splice(i, 1);
      else this.addForm.assign_to.push(name);
    },
    removeAssign(name) {
      this.addForm.assign_to = this.addForm.assign_to.filter(n => n !== name);
    },
    toggleActAssign(name) {
      if (!Array.isArray(this.actForm.assign_to)) this.actForm.assign_to = [];
      const i = this.actForm.assign_to.indexOf(name);
      if (i >= 0) this.actForm.assign_to.splice(i, 1);
      else this.actForm.assign_to.push(name);
    },
    toggleRowAssign(row, name) {
      if (!Array.isArray(row.assign_to)) row.assign_to = row.assign_to ? [row.assign_to] : [];
      const i = row.assign_to.indexOf(name);
      if (i >= 0) row.assign_to.splice(i, 1);
      else row.assign_to.push(name);
    },
    get summary() {
      const counts = { open: 0, closed: 0, hold: 0 };
      for (const row of this.filteredRows) counts[this.resultDisplay(row.result).toLowerCase()]++;
      return counts;
    },
    get needsOtherText() {
      return this.actForm.workflow === 'Other';
    },

    toast(msg, type) {
      if (this.addToast) this.addToast(msg, type || 'success');
    },
    async apiInq(action, body) {
      const r = await fetch('api/sales-inquiries.php', {
        method: 'POST',
        headers: spHeaders(true),
        body: JSON.stringify({ action, ...(body || {}) }),
      });
      const d = await r.json().catch(() => ({ ok: false, message: 'Invalid server response.' }));
      if (d.csrf) window.__spCsrf = d.csrf;
      if (d.ok && ['create','add_update','assign','reassign'].includes(action)) window.dispatchEvent(new Event('sales-notifications'));
      d._http = r.status;
      return d;
    },
    async apiCo(action, body) {
      const r = await fetch('api/companies.php', {
        method: 'POST',
        headers: spHeaders(true),
        body: JSON.stringify({ action, ...(body || {}) }),
      });
      const d = await r.json().catch(() => ({ ok: false, message: 'Invalid server response.' }));
      if (d.csrf) window.__spCsrf = d.csrf;
      if (d.ok && ['create','add_update','assign','reassign'].includes(action)) window.dispatchEvent(new Event('sales-notifications'));
      d._http = r.status;
      return d;
    },

    mapCompanyList(c) {
      return {
        id: c.id,
        company: c.company_name,
        contactType: c.contact_role || 'Client',
        alsoVendor: !!c.also_vendor,
        country: c.country || '',
        industry: c.industry || '',
        website: '',
        person: '',
        emails: c.primary_email ? [c.primary_email] : [],
        phone: '',
        services: [],
        notes: '',
        files: [],
        foundBy: c.created_by_name || '',
        handledBy: c.handled_by_name || '',
        addedOn: String(c.created_at || '').slice(0, 10),
        lastEdited: String(c.updated_at || '').slice(0, 10),
        updates: [],
      };
    },
    mapCompanyDetail(c) {
      const base = this.mapCompanyList(c);
      return {
        ...base,
        website: c.website || '',
        person: c.contact_person || '',
        emails: c.emails || base.emails,
        phone: c.phone || '',
        services: c.services || [],
        notes: c.notes || '',
        files: (c.files || []).map(f => f.name || f),
        fileRows: c.files || [],
        updates: (c.updates || []).map(u => ({
          when: u.when || fmtWhen(u.created_at),
          by: u.by || '',
          text: u.text || '',
        })),
        foundBy: c.created_by_name || base.foundBy,
        handledBy: c.handled_by_name || base.handledBy,
      };
    },
    mapUpdates(list) {
      return (list || [])
        .filter(u => !u.type || u.type === 'inquiry_workflow')
        .map(u => ({
          when: fmtWhen(u.when),
          by: u.by || '',
          workflow: u.workflow || '',
          text: u.text || '',
          files: u.files || [],
        }));
    },
    mapRemarks(list) {
      return (list || [])
        .filter(u => u.type === 'admin_remark' || u.type === 'team_reply')
        .map(u => ({
          role: u.type === 'team_reply' ? 'Team' : 'Admin',
          by: u.type === 'team_reply' ? (u.by || '') : '',
          when: fmtWhen(u.when),
          text: u.text || '',
        }));
    },
    mapListRow(r) {
      const originals = r.original_assign_to || [];
      const active = r.assign_to || [];
      return {
        id: r.id,
        code: r.code || '',
        company_id: r.company_id,
        company: r.company_name || '',
        subject: r.subject || '',
        requirement: '',
        requirementHtml: '',
        files: [],
        received: r.received_on || '',
        last_update: r.last_update || String(r.updated_at || '').slice(0, 10),
        result: r.result || 'Open',
        resultOther: '',
        updates: [],
        remarks: [],
        created_by: r.created_by_name || '',
        owner: r.handled_by_name || (active[0] || ''),
        assign_to: [...active],
        initial_assignees: [...originals],
        due_date: r.due_date || '',
        launched_project_id: r.launched_project_id || null,
        _detailLoaded: false,
        _hasReq: true,
      };
    },
    applyDetail(row, d) {
      if (!row || !d) return row;
      row.company_id = d.company_id;
      row.company = d.company_name || row.company;
      row.subject = d.subject || row.subject;
      row.requirement = d.requirement || '';
      row.requirementHtml = /^<(div|p|b|i|u|ol|ul|a|strong|em|br)\b/i.test(row.requirement) ? this.cleanRequirement(row.requirement) : '';
      row.files = (d.files || []).map(f => f.name || f);
      row.fileRows = d.files || [];
      row.result = d.result || row.result;
      row.received = d.received_on || row.received;
      row.last_update = d.last_update || row.last_update;
      row.due_date = d.due_date || '';
      row.created_by = d.created_by_name || row.created_by;
      row.owner = d.handled_by_name || row.owner;
      row.assign_to = [...(d.assign_to || [])];
      row.initial_assignees = [...(d.original_assign_to || row.initial_assignees || [])];
      row.updates = this.mapUpdates(d.updates);
      row.remarks = this.mapRemarks(d.updates);
      row.launched_project_id = d.launched_project_id || row.launched_project_id || null;
      row._detailLoaded = true;
      row._hasReq = !!String(row.requirement || '').trim();
      return row;
    },
    canLaunch(row) {
      return !!(row && row.id && !row.launched_project_id);
    },
    /** Open Launch Project form prefilled from this sales inquiry (does not auto-create). */
    async openLaunchProjectForm(row) {
      if (!this.canLaunch(row) || this.saving) return;
      if (typeof this.openLaunchFromSalesInquiry !== 'function') {
        this.toast('Launch Project form is unavailable on this page.', 'info');
        return;
      }
      this.saving = true;
      try {
        await this.ensureDetail(row);
        let company = this.companies.find(c => Number(c.id) === Number(row.company_id)) || null;
        if (row.company_id) {
          const cd = await this.apiCo('detail', { id: row.company_id });
          if (cd.ok && cd.data) {
            company = this.mapCompanyDetail(cd.data);
            const idx = this.companies.findIndex(c => Number(c.id) === Number(company.id));
            if (idx >= 0) this.companies.splice(idx, 1, company);
            else this.companies.push(company);
          }
        }
        const emails = (company && company.emails) || [];
        const code = row.code || ('INQ-' + String(row.id).padStart(6, '0'));
        const dueIso = row.due_date
          ? String(row.due_date).slice(0, 10)
          : (() => {
              const d = new Date();
              d.setDate(d.getDate() + 7);
              return d.toLocaleDateString('en-CA');
            })();
        this.openLaunchFromSalesInquiry({
          salesInquiryId: row.id,
          salesCode: code,
          date: row.received || new Date().toLocaleDateString('en-CA'),
          client: (company && company.person) || row.company || '',
          company: (company && company.company) || row.company || '',
          country: (company && company.country) || 'India',
          website: (company && company.website) || '',
          phone: (company && company.phone) || '',
          email: emails[0] || '',
          emailSecondary: emails[1] || '',
          emailSubject: row.subject || '',
          requirement: row.requirement || '',
          assignTo: [...(row.assign_to || row.initial_assignees || [])],
          dueDate: dueIso,
          taskInstruction: 'Continue from sales inquiry ' + code + '.',
        });
      } finally {
        this.saving = false;
      }
    },
    async ensureDetail(row) {
      if (!row || row._detailLoaded) return row;
      const d = await this.apiInq('detail', { id: row.id });
      if (d.ok && d.data) {
        this.applyDetail(row, d.data);
      }
      return row;
    },
    async reload() {
      this.loading = true;
      this.loadError = '';
      try {
        const inq = await this.apiInq('list', {});
        if (!inq.ok) {
          this.loadError = inq.message || 'Could not load inquiries.';
          this.rows = [];
        } else {
          this.rows = (inq.data || []).map(r => this.mapListRow(r));
        }
      } catch (e) {
        this.loadError = 'Could not load inquiries.';
        this.rows = [];
      } finally {
        this.loading = false;
      }
    },

    resetFilters() { this.filters = { search: '', result: '', creator: '', month: '' }; },
    fmtShortDate(value) {
      const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''));
      return match ? Number(match[3]) + '/' + Number(match[2]) : this.fmtDate(value);
    },
    fmtDate(value) {
      if (!value) return '—';
      const raw = String(value).slice(0, 10);
      const d = new Date(raw + 'T00:00:00');
      if (Number.isNaN(d.getTime())) return String(value);
      const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      return String(d.getDate()).padStart(2, '0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
    },
    fmtNow() {
      const d = new Date();
      const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      return String(d.getDate()).padStart(2, '0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
    },
    fmtNowTime() {
      return fmtWhen(new Date().toISOString());
    },
    resultDisplay(id) {
      if (id === 'Hold') return 'Hold';
      return CLOSED.has(id) ? 'Closed' : 'Open';
    },
    resultTone(id) {
      if (id === 'Hold') return 'ir-tone-hold';
      return CLOSED.has(id) ? 'ir-tone-green' : 'ir-tone-muted';
    },
    escHtml(text) {
      return String(text || '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    },
    plainToHtml(text) {
      return this.escHtml(text).replace(/\n/g, '<br>');
    },
    htmlToPlain(html) {
      const tmp = document.createElement('div');
      tmp.innerHTML = html || '';
      return (tmp.innerText || tmp.textContent || '').trim();
    },

    openResult(row) {
      this.resultForm = { id: row.id, subject: row.subject, result: row.result, other: row.resultOther || '' };
      this.resultErr = '';
      this.resultOpen = true;
    },
    async saveResult() {
      this.resultErr = '';
      if (this.resultForm.result === 'Other' && !String(this.resultForm.other || '').trim()) {
        this.resultErr = 'Please write the result.';
        return;
      }
      this.saving = true;
      try {
        const d = await this.apiInq('add_update', {
          id: this.resultForm.id,
          workflow: this.resultForm.result,
          other: this.resultForm.result === 'Other' ? String(this.resultForm.other).trim() : '',
          note: 'Inquiry result updated to ' + this.resultDisplay(this.resultForm.result) + '.',
        });
        if (!d.ok) {
          this.resultErr = d.message || 'Could not save result.';
          return;
        }
        const row = this.rows.find(r => r.id === this.resultForm.id);
        if (row && d.inquiry) this.applyDetail(row, d.inquiry);
        this.resultOpen = false;
        this.toast('Inquiry result updated');
      } finally {
        this.saving = false;
      }
    },

    hasRequirement(row) {
      if (!row) return false;
      if (row._detailLoaded) {
        const plain = String(row.requirement || '').trim();
        if (plain) return true;
        return !!this.htmlToPlain(row.requirementHtml || '').trim();
      }
      return row._hasReq !== false;
    },
    async openRequirementView(row) {
      await this.ensureDetail(row);
      this.reqView = {
        id: row.id,
        subject: row.subject,
        company: row.company,
        html: row.requirementHtml || this.plainToHtml(row.requirement || ''),
        files: [...(row.fileRows || [])],
      };
      this.reqViewOpen = true;
    },
    closeRequirementView() {
      this.reqViewOpen = false;
    },
    editFromRequirementView() {
      const id = this.reqView.id;
      this.closeRequirementView();
      const row = this.rows.find(r => r.id === id);
      if (row) this.openRequirementEdit(row);
    },
    openRequirementEdit(row) {
      this.reqForm = {
        id: row.id,
        subject: row.subject,
        company: row.company,
        html: row.requirementHtml || this.plainToHtml(row.requirement || ''),
        files: [...(row.files || [])],
      };
      this.reqErr = 'Requirement text is set when the inquiry is created and cannot be edited here yet. Attachments can be added from Inquiry Updates.';
      this.reqOpen = true;
      this.$nextTick(() => {
        if (this.$refs.reqEditor) this.$refs.reqEditor.innerHTML = this.reqForm.html || '';
      });
    },
    closeRequirement() {
      this.reqOpen = false;
      this.reqErr = '';
    },
    formatRequirement(cmd) {
      if (this.$refs.reqEditor) this.$refs.reqEditor.focus();
      document.execCommand(cmd, false, null);
      if (this.$refs.reqEditor) this.reqForm.html = this.$refs.reqEditor.innerHTML;
    },
    onReqFiles(e) {
      e.target.value = '';
    },
    saveRequirement() {
      this.reqErr = 'Requirement text is set when the inquiry is created and cannot be edited here yet.';
    },

    get activityOverdue() {
      const row = this.rows.find(item => item.id === this.actForm.id);
      return row && this.isOverdue(row);
    },
    formatRegisterText(editor, command) {
      editor.focus();
      if (command === 'clear') {
        editor.replaceChildren();
        return;
      }
      let url = null;
      if (command === 'createLink') {
        url = (prompt('Enter link URL:') || '').trim();
        if (!/^https?:[/][/]/i.test(url)) return;
      }
      document.execCommand(command, false, url);
    },
    updateNoteHtml(text) {
      return text.startsWith('<div data-sp-note>') ? this.cleanRequirement(text) : this.plainToHtml(text);
    },
    async openLastUpdate(row) {
      await this.ensureDetail(row);
      this.actForm = {
        id: row.id,
        subject: row.subject,
        company: row.company,
        owner: row.owner || (Array.isArray(row.assign_to) && row.assign_to[0]) || this.currentActor || '',
        workflow: '',
        other: '',
        assign_to: [...(row.assign_to || [])],
        due_date: row.due_date || '',
        files: [],
        originalSelection: [...(row.assign_to || [])],
        originalDueDate: row.due_date || '',
        history: [...(row.updates || [])],
      };
      this.actErr = '';
      this.$refs.updateEditor.replaceChildren();
      this.actOpen = true;
    },
    closeActivity() {
      this.actOpen = false;
      this.actErr = '';
    },
    async saveActivity() {
      if (this.saving) return;
      this.actErr = '';
      if (!this.actForm.workflow) {
        this.actErr = 'Select an update type.';
        return;
      }
      if (this.actForm.workflow === 'Other' && !String(this.actForm.other || '').trim()) {
        this.actErr = 'Please write the update type.';
        return;
      }
      const before = this.actForm.originalSelection;
      const assign = ASSIGN_WORKFLOWS.has(this.actForm.workflow)
        || this.actForm.due_date !== this.actForm.originalDueDate
        || this.actForm.assign_to.length !== before.length
        || this.actForm.assign_to.some(name => !before.includes(name));
      if (assign) {
        if (!this.actForm.assign_to.length) {
          this.actErr = 'Select at least one team member to assign.';
          return;
        }
        if (!this.actForm.due_date) {
          this.actErr = 'Due Date is required for assignment updates.';
          return;
        }
      }
      const editor = this.$refs.updateEditor;
      const note = editor.innerText.trim();
      if (!note) { this.actErr = 'Write what you did, up to 3,000 characters.'; return; }
      if (Array.from(note).length > 3000) { this.actErr = 'Write what you did, up to 3,000 characters.'; return; }

      this.saving = true;
      try {
        const body = {
          id: this.actForm.id,
          workflow: this.actForm.workflow,
          other: this.actForm.workflow === 'Other' ? String(this.actForm.other).trim() : '',
          note,
          note_html: this.cleanRequirement(editor.innerHTML),
        };
        if (assign) {
          body.assign_to = [...this.actForm.assign_to];
          body.due_date = this.actForm.due_date;
        }
        const d = await this.apiInq('add_update', body);
        if (!d.ok) {
          this.actErr = d.message || 'Could not save update.';
          return;
        }
        const row = this.rows.find(r => r.id === this.actForm.id);
        if (row && d.inquiry) this.applyDetail(row, d.inquiry);
        else await this.reload();
        editor.replaceChildren();
        this.actForm.workflow = '';
        this.actForm.other = '';
        if (row) {
          this.actForm.history = [...(row.updates || [])];
          this.actForm.assign_to = [...(row.assign_to || [])];
          this.actForm.originalSelection = [...this.actForm.assign_to];
          this.actForm.due_date = row.due_date || '';
          this.actForm.originalDueDate = this.actForm.due_date;
        }
        this.toast('Update saved');
      } catch (_) {
        this.actErr = 'Could not confirm the update. Check Update History before retrying.';
      } finally {
        this.saving = false;
      }
    },

    async openRemark(row) {
      await this.ensureDetail(row);
      this.rmkForm = {
        id: row.id,
        subject: row.subject,
        company: row.company,
        role: 'Admin',
        member: '',
        note: '',
        history: [...(row.remarks || [])],
      };
      this.rmkErr = '';
      this.rmkOpen = true;
    },
    async saveRemark() {
      this.rmkErr = '';
      const note = String(this.rmkForm.note || '').trim();
      if (!note) { this.rmkErr = 'Enter a remark, up to 3,000 characters.'; return; }
      if (this.rmkForm.role === 'Team' && !this.rmkForm.member) {
        this.rmkErr = 'Select your name for a Team Reply.';
        return;
      }
      this.saving = true;
      try {
        const action = this.rmkForm.role === 'Team' ? 'team_reply' : 'admin_remark';
        const d = await this.apiInq(action, { id: this.rmkForm.id, note });
        if (!d.ok) {
          this.rmkErr = d.message || 'Could not save remark.';
          return;
        }
        const row = this.rows.find(r => r.id === this.rmkForm.id);
        if (row && d.inquiry) this.applyDetail(row, d.inquiry);
        if (row) this.rmkForm.history = [...(row.remarks || [])];
        this.rmkForm.note = '';
        this.toast(this.rmkForm.role === 'Team' ? 'Team reply saved' : 'Admin remark saved');
      } finally {
        this.saving = false;
      }
    },

    detailVal(v) {
      const s = String(v || '').trim();
      return s || 'Not added';
    },
    cdVendorLabel(co) {
      if (!co) return 'Not added';
      if (co.contactType === 'Client') return co.alsoVendor ? 'Yes' : 'No';
      return co.contactType || 'Not added';
    },
    detailEmails(co) {
      if (!co) return ['', '', '', ''];
      const list = Array.isArray(co.emails) ? co.emails.map(e => String(e || '').trim()) : [];
      const out = list.slice(0, 4);
      while (out.length < 4) out.push('');
      return out;
    },
    cdWebsiteHref(w) {
      if (!w) return '#';
      return /^https?:\/\//i.test(w) ? w : ('https://' + w);
    },
    linkedInquiryTitles(co) {
      if (!co) return [];
      return this.rows.filter(r => Number(r.company_id) === Number(co.id)).map(r => r.subject);
    },
    linkedInquiryCount(co) {
      return this.linkedInquiryTitles(co).length;
    },
    async openCompanyDetails(row) {
      const companyId = row.company_id || (row.id && !row.subject ? row.id : null);
      if (!companyId) {
        this.toast('Company not linked to this inquiry', 'info');
        return;
      }
      this.cdOpen = true;
      this.cdRow = this.companies.find(c => Number(c.id) === Number(companyId)) || {
        id: companyId, company: row.company || '',
      };
      const d = await this.apiCo('detail', { id: companyId });
      if (d.ok && d.data) {
        this.cdRow = this.mapCompanyDetail(d.data);
        const i = this.companies.findIndex(c => Number(c.id) === Number(companyId));
        if (i >= 0) this.companies[i] = { ...this.companies[i], ...this.cdRow };
        else this.companies.push(this.cdRow);
      }
    },
    closeCompanyDetails() {
      this.cdOpen = false;
      this.cdRow = null;
    },
    editFromCompanyDetails() {
      const co = this.cdRow;
      this.closeCompanyDetails();
      if (co) this.openCompanyEdit(co);
    },
    async openCompanyEdit(row) {
      const companyId = row.id || row.company_id;
      let co = this.companies.find(c => Number(c.id) === Number(companyId));
      if (!co || !co.emails || co.emails.length === 0) {
        const d = await this.apiCo('detail', { id: companyId });
        if (d.ok && d.data) co = this.mapCompanyDetail(d.data);
      }
      if (!co) {
        this.toast('Could not load company', 'info');
        return;
      }
      const emails = (co.emails && co.emails.length ? co.emails : ['']).slice(0, 4);
      this._coEmailSeq = 0;
      this.coForm = {
        id: co.id,
        contactType: co.contactType || 'Client',
        company: co.company || '',
        country: co.country || '',
        industry: co.industry || '',
        website: co.website || '',
        person: co.person || '',
        emails: emails.map(v => { this._coEmailSeq += 1; return { id: this._coEmailSeq, value: v }; }),
        phone: co.phone || '',
        services: [...(co.services || [])],
        notes: co.notes || '',
        files: [...(co.files || [])],
        pendingFiles: [],
        updates: [...(co.updates || [])],
      };
      this.coErr = '';
      this.coServiceOpen = false;
      this.coHistoryOpen = false;
      this.coOpen = true;
    },
    closeCompanyEdit() {
      this.coOpen = false;
      this.coServiceOpen = false;
      this.coHistoryOpen = false;
      this.coErr = '';
    },
    addCoEmail() {
      if (this.coForm.emails.length >= 4) return;
      this._coEmailSeq += 1;
      this.coForm.emails.push({ id: this._coEmailSeq, value: '' });
    },
    toggleCoService(svc) {
      const i = this.coForm.services.indexOf(svc);
      if (i >= 0) this.coForm.services.splice(i, 1);
      else this.coForm.services.push(svc);
    },
    onCoFiles(e) {
      const files = Array.from(e.target.files || []);
      const room = 10 - this.coForm.pendingFiles.length;
      files.slice(0, Math.max(0, room)).forEach(f => {
        this.coForm.pendingFiles.push(f);
        this.coForm.files.push(f.name);
      });
      e.target.value = '';
    },
    async saveCompanyEdit() {
      this.coErr = '';
      this.coServiceOpen = false;
      const name = String(this.coForm.company || '').trim();
      if (!name) { this.coErr = 'Company name is required.'; return; }
      const emails = this.coForm.emails.map(e => String(e.value || '').trim()).filter(Boolean).slice(0, 4);
      if (!emails.length) { this.coErr = 'At least one email is required.'; return; }
      this.saving = true;
      try {
        const d = await this.apiCo('update', {
          id: this.coForm.id,
          company: name,
          contactType: this.coForm.contactType || 'Client',
          country: String(this.coForm.country || '').trim(),
          industry: String(this.coForm.industry || '').trim(),
          website: String(this.coForm.website || '').trim(),
          person: String(this.coForm.person || '').trim(),
          phone: String(this.coForm.phone || '').trim(),
          notes: String(this.coForm.notes || '').trim(),
          emails,
          services: [...this.coForm.services],
        });
        if (!d.ok) {
          this.coErr = d.message || 'Could not save company.';
          return;
        }
        if (this.coForm.pendingFiles.length) {
          const fd = new FormData();
          fd.append('action', 'upload');
          fd.append('id', String(this.coForm.id));
          this.coForm.pendingFiles.forEach(f => fd.append('files[]', f));
          const res = await fetch('api/companies.php', { method: 'POST', headers: spHeaders(false), body: fd });
          const up = await res.json().catch(() => ({ ok: false }));
          if (!up.ok) this.toast(up.message || 'Company saved, but file upload failed', 'info');
        }
        const mapped = this.mapCompanyDetail(d.company || d.data || {});
        const i = this.companies.findIndex(c => Number(c.id) === Number(this.coForm.id));
        if (i >= 0) this.companies[i] = { ...this.companies[i], ...mapped };
        this.rows.forEach(r => {
          if (Number(r.company_id) === Number(this.coForm.id)) r.company = mapped.company;
        });
        this.closeCompanyEdit();
        this.toast('Company updated');
      } finally {
        this.saving = false;
      }
    },

    lead: {},
    leadError: '',
    shortSubject(value) {
      const words = value.trim().split(/\s+/);
      return words.slice(0, 6).join(' ') + (words.length > 6 ? '…' : '');
    },
    async createLead() {
      if (this.saving) return;
      this.leadError = '';
      if (!this.lead.company.trim() || !this.lead.website.trim() || !this.lead.primary.trim()) {
        this.leadError = 'Enter a company name, website URL and primary email.';
        return;
      }
      if (!this.lead.website.trim().toLowerCase().startsWith('https://')) {
        this.leadError = 'Enter a website starting with https://';
        return;
      }
      this.saving = true;
      try {
        const result = await this.apiCo('create', {
          company: this.lead.company.trim(), website: this.lead.website.trim(),
          contactType: 'Client', emails: [this.lead.primary.trim(), this.lead.secondary.trim()].filter(Boolean),
        });
        if (!result.ok) {
          this.leadError = result.message || 'Could not create lead.';
          return;
        }
        this.companies.unshift(this.mapCompanyList(result.company));
        this.selectCompany(result.company);
        this.addErr = '';
        this.toast('Lead added');
      } catch {
        this.leadError = 'Check Add Lead before retrying. The save could not be confirmed.';
      } finally {
        this.saving = false;
      }
    },
    cleanRequirement(html) {
      return window.cleanPortalRequirement(html);
    },
    async openAddInquiry() {
      this.lead = {company:'', website:'', primary:'', secondary:''};
      this.leadError = '';
      this.$refs.inquiryEditor.innerHTML = '';
      this.$refs.inquiryFiles.value = '';
      this.addForm = {

        company_id: '',
        subject: '',
        requirement: '',
        assign_to: [this.assignPeople.find(p => p.isMe)?.name || this.currentUser].filter(Boolean),
        result: 'Open',
        client_request_id: clientRequestId(),
      };
      this.addErr = '';
      this.addOpen = true;
      this.dismissCompanySearch();
      this.companyQuery = '';
      this.$nextTick(() => this.$refs.companySearch.focus());
    },
    closeAddInquiry() { this.dismissCompanySearch(); this.addOpen = false; this.addErr = ''; },
    async saveAddInquiry() {
      if (this.saving) return;
      this.addErr = '';
      if (this.addForm.company_id === 'new') {
        await this.createLead();
        if (this.addForm.company_id === 'new') return;
      }
      const companyId = Number(this.addForm.company_id);
      if (!companyId) {
        this.addErr = 'Select a company from the Sales Team register.';
        return;
      }
      if (!String(this.addForm.subject || '').trim()) {
        this.addErr = 'Email Subject is required.';
        return;
      }
      if (!this.$refs.inquiryEditor.innerText.trim()) {
        this.addErr = 'Client email / requirement is required.';
        return;
      }
      const assignees = [...(this.addForm.assign_to || [])];
      if (!assignees.length) {
        this.addErr = 'Select at least one assignee.';
        return;
      }
      const files = [...this.$refs.inquiryFiles.files];
      if (files.length > 10 || files.some(file => file.size > 10485760)) {
        this.addErr = 'Choose up to 10 files of 10 MB each.';
        return;
      }
      const requirement = '<div>' + this.cleanRequirement(this.$refs.inquiryEditor.innerHTML) + '</div>';
      if (new TextEncoder().encode(requirement).length > 65000) {
        this.addErr = 'Please shorten the requirement.';
        return;
      }
      this.saving = true;
      try {
        const d = await this.apiInq('create', {
          company_id: companyId,
          subject: String(this.addForm.subject).trim(),
          requirement,
          assign_to: assignees,
          client_request_id: this.addForm.client_request_id || clientRequestId(),
        });
        if (!d.ok) {
          this.addErr = d.message || 'Could not save inquiry.';
          return;
        }
        for (const file of files) {
          const data = new FormData();
          data.append('action', 'upload');
          data.append('id', String(d.id));
          data.append('files[]', file);
          const response = await fetch('api/sales-inquiries.php', {method:'POST', headers:spHeaders(false), body:data});
          const upload = await response.json();
          if (!upload.ok) {
            this.addErr = 'Inquiry saved. ' + (upload.message || 'Attachment failed.') + ' Correct the file selection and retry.';
            await this.reload();
            return;
          }
          const remaining = new DataTransfer();
          for (const pending of files.slice(files.indexOf(file) + 1)) remaining.items.add(pending);
          this.$refs.inquiryFiles.files = remaining.files;
        }
        await this.reload();
        this.closeAddInquiry();
        this.toast('Inquiry added');
      } catch {
        this.addErr = 'Save could not be confirmed. Check the register before retrying.';
      } finally {
        this.saving = false;
      }
    },
  };
}
</script>
