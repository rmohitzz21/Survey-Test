<?php
/** New Inquiry — Inquiry Register UI (forms matched to inquiry-register.html). */
?>
    <!-- ── NEW INQUIRY = Inquiry Register ─────────────────────────────────── -->
    <div x-show="view==='new_inquiry'" x-cloak class="register-view min-w-0"
         x-data="newInquiryUi()"
         @sp-open-add-inquiry.window="openAddInquiry()"
         style="font-family:'Segoe UI',Arial,sans-serif;color:var(--register-text, #192c40)">

      <div class="ir-summary">
        <span><b x-text="summary.inquiries"></b>Inquiries</span>
        <span><b x-text="summary.open"></b>Open</span>
        <span><b x-text="summary.won"></b>Won</span>
      </div>

      <div class="ir-filters">
        <select x-model="filters.result" class="ir-filter ir-filter-wide">
          <option value="">All inquiry results</option>
          <template x-for="r in resultOptions" :key="r.id">
            <option :value="r.id" x-text="r.name"></option>
          </template>
        </select>
        <select x-model="filters.owner" class="ir-filter ir-filter-team">
          <option value="">All team members</option>
          <template x-for="p in assignPeople" :key="p.id">
            <option :value="p.name" x-text="p.label"></option>
          </template>
        </select>
        <button type="button" @click="resetFilters()" class="ir-reset">Reset</button>
      </div>

      <div class="ir-table-wrap">
        <table class="ir-table">
          <thead>
            <tr>
              <th scope="col" style="width:9%">Received On</th>
              <th scope="col" style="width:16%">Company</th>
              <th scope="col">Email Subject</th>
              <th scope="col" style="width:82px">Requirement</th>
              <th scope="col" style="width:135px">Last Update</th>
              <th scope="col" style="width:10%">Inquiry Result</th>
              <th scope="col" style="width:6%">Admin Remark</th>
              <th scope="col" style="width:11%">Assign To</th>
              <th scope="col" style="width:11%">Created By</th>
            </tr>
          </thead>
          <tbody>
            <template x-for="row in filteredRows" :key="row.id">
              <tr>
                <td data-label="Received On" x-text="fmtDate(row.received)"></td>
                <td data-label="Company"><button type="button" class="ir-company" @click="openCompanyDetails(row)" x-text="row.company"></button></td>
                <td data-label="Email Subject"><span class="ir-subject" x-text="row.subject"></span></td>
                <td data-label="Requirement">
                  <button type="button" x-show="hasRequirement(row)" @click="openRequirementView(row)" class="ir-view">View</button>
                  <span x-show="!hasRequirement(row)" class="ir-empty-cell"></span>
                </td>
                <td data-label="Last Update">
                  <span class="ir-last-update">
                    <span class="ir-muted" x-text="fmtDate(row.last_update)"></span>
                    <button type="button" @click="openLastUpdate(row)" class="ir-link">View</button>
                  </span>
                </td>
                <td data-label="Inquiry Result">
                  <span class="ir-result" :class="resultTone(row.result)" x-text="resultDisplay(row.result)"></span>
                </td>
                <td data-label="Admin Remark"><button type="button" class="ir-remark-button" @click="openRemark(row)" aria-label="View admin remarks" title="View admin remarks">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 4h16v12H9l-5 4z"/><path d="M8 8h8M8 12h5"/></svg>
                </button></td>
                <td data-label="Assign To" x-text="row.initial_assignees.length ? row.initial_assignees.join(', ') : 'Unassigned'"></td>
                <td data-label="Created By" x-text="row.created_by || 'Unknown'"></td>
              </tr>
            </template>
            <tr x-show="filteredRows.length===0">
              <td colspan="9" class="ir-empty">No inquiries match these filters.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <style>
        .ir-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;background:var(--register-surface, #fff);border:1px solid var(--register-line, #e2e8ef);border-radius:12px;padding:0;margin:0 0 18px;box-shadow:0 3px 12px #142c4403}
        .ir-summary>span{display:flex;align-items:center;gap:14px;padding:18px 22px;font-size:13px;color:var(--register-muted, #708094)}
        .ir-summary>span+span{border-left:1px solid var(--register-line, #e8edf3)}
        .ir-summary b{font-size:24px;letter-spacing:-.8px;font-weight:600;line-height:1;color:var(--register-text, #172c43);margin:0;font-variant-numeric:tabular-nums}
        .ir-filters{display:flex;flex-wrap:nowrap;align-items:center;gap:10px;margin:0 0 16px;overflow-x:auto;padding-bottom:2px}
        .ir-filter{flex:0 0 auto;width:200px;min-height:40px;padding:8px 10px;font:600 14px/1.5 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:5px;cursor:pointer}
        .ir-filter-wide{width:220px}.ir-filter-team{width:200px}
        .ir-filter:focus{outline:2px solid var(--register-focus, #adc2ee);outline-offset:1px}
        .ir-reset{flex:0 0 auto;min-height:40px;padding:8px 14px;font:600 14px/1.5 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d9e0e8);border-radius:6px;cursor:pointer;white-space:nowrap}
        .ir-reset:hover{background:var(--register-raised, #f3f6fa)}
        .ir-table-wrap{border:1px solid var(--register-line, #bcc7c0);border-top:2px solid var(--register-green, #217346);border-radius:0;background:var(--register-surface, #fff)}
        .ir-table{width:100%;min-width:0;border-collapse:collapse;table-layout:fixed;font-size:13px;font-family:"Segoe UI",Arial,sans-serif}
        .ir-table th{background:var(--register-raised, #edf0ed);color:var(--register-text, #253b2d);border-bottom:1px solid var(--register-line, #b8c3bb);border-right:1px solid var(--register-line, #c8d0ca);font-size:12px;font-weight:600;padding:4px 10px;line-height:20px;height:32px;white-space:nowrap;text-align:left}
        .ir-table td{background:var(--register-surface, #fff);color:var(--register-text, #26352d);border-right:1px solid var(--register-line, #d5dcd7);border-bottom:1px solid var(--register-line, #d5dcd7);padding:4px 10px;line-height:20px;height:32px;vertical-align:middle;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .ir-table th,.ir-table td{white-space:normal;overflow-wrap:anywhere;padding:5px 6px}
        .ir-remark-button{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;color:var(--register-link, #2457c5);cursor:pointer}
        .ir-remark-button:hover{background:var(--register-raised, #edf3f8);border-radius:4px}
        @media(max-width:700px){
          .ir-table,.ir-table tbody,.ir-table tr{display:block;width:100%}
          .ir-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
          .ir-table tr+tr{border-top:2px solid var(--register-line, #bcc7c0)}
          .ir-table td[data-label]{display:grid;grid-template-columns:7rem minmax(0,1fr);align-items:center;height:auto;border-right:0}
          .ir-table td[data-label]::before{content:attr(data-label);font-weight:600;grid-column:1;grid-row:1 / span 2}
          .ir-table td[data-label]>*{justify-self:start;grid-column:2}
        }
        .ir-table tr:hover td{background:var(--register-raised, #f7faf8)}
        .ir-company{border:0;background:transparent;padding:0;font-size:12px;font-weight:400;line-height:18px;color:var(--register-green, #1a5433);cursor:pointer;text-align:left;font-family:inherit;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .ir-company:hover{color:var(--register-green, #174a31)}
        .ir-subject{display:block;font-size:12px;font-weight:400;line-height:18px;color:var(--register-green, #225d3c);max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .ir-view{border:0;background:transparent;padding:0;font-size:13px;font-weight:400;line-height:20px;color:var(--register-link, #245f99);cursor:pointer;font-family:inherit;text-decoration:none}
        .ir-view:hover{color:var(--register-link, #174666);background:var(--register-raised, #edf3f8);border-radius:3px}
        .ir-empty-cell{display:inline-block;min-height:20px;color:var(--register-muted, #98a2b3)}
        .ir-link{border:0;background:transparent;padding:0;font-size:13px;font-weight:600;line-height:20px;color:var(--register-link, #2457c5);cursor:pointer;font-family:inherit;text-decoration:underline}
        .ir-last-update{display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
        .ir-result{font-size:12px;font-weight:600;line-height:20px}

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
        .ir-add-field textarea{min-height:90px;resize:vertical;font-size:13px;line-height:1.5}
        .ir-empty{padding:28px 12px!important;text-align:center!important;color:var(--register-muted, #6a7685);white-space:normal!important}
        .ir-tone-green{color:var(--register-green, #17663b)}.ir-tone-red{color:var(--register-red, #a3373b)}.ir-tone-muted{color:var(--register-muted, #6a7685)}

        /* Shared dialog shell (zip tokens) */
        .ir-dlg-back{position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px;background:#10223866;backdrop-filter:blur(4px)}
        .ir-dlg{width:min(820px,calc(100vw - 32px));max-height:90dvh;display:flex;flex-direction:column;background:var(--register-surface, #fff);border:1px solid var(--register-line, #dce2e8);border-radius:12px;box-shadow:0 24px 70px #10233826;color:var(--register-text, #233345);font-family:"Segoe UI",Arial,sans-serif;overflow:hidden}
        .ir-dlg.ir-dlg-add{width:min(860px,calc(100vw - 24px));max-height:94dvh;overflow:hidden}
        .ir-dlg.ir-dlg-add .ir-dlg-body{overflow:auto}
        .ir-dlg-add .ir-add-grid{align-items:start}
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
        .req-view-body{min-height:120px;max-height:42dvh;overflow:auto;padding:13px 15px;border:1px solid var(--register-line, #d5dee7);border-radius:7px;background:var(--register-surface, #fff);font:13px/1.6 "Segoe UI",Arial,sans-serif;color:var(--register-text, #334658);white-space:pre-wrap;overflow-wrap:anywhere}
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
        .act-attach{display:flex;flex-direction:column;gap:6px}
        .act-attach h4{margin:0;font:600 13px/1.3 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40)}
        .act-attach .req-drop{min-height:58px;border:1px dashed var(--register-line, #b7c5d3);border-radius:6px;background:var(--register-raised, #f8fafc);color:var(--register-muted, #667085);font:400 13px/1.4 "Segoe UI",Arial,sans-serif}
        .act-attach .req-drop b{color:var(--register-text, #192c40);font-weight:700}
        .act-attach .req-drop:hover{background:var(--register-selected, #eef4fa);border-color:var(--register-focus, #7a9bbb)}
        .act-attach .req-hint{margin:0;font:400 11px/1.4 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #98a2b3)}
        .act-attach .req-files{margin:0;font:400 12px/1.4 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #98a2b3)}
        .act-attach .req-file-row{padding:4px 0}
        .act-save-row{display:flex;justify-content:flex-end;margin-top:2px}
        .act-save{min-height:34px;padding:7px 18px;font:600 13px/1 "Segoe UI",Arial,sans-serif;background:var(--register-primary, #18334b);border:1px solid var(--register-line, #18334b);border-radius:5px;color:#fff;cursor:pointer}
        .act-save:hover{background:var(--register-primary-hover, #294b67)}
        .act-history{display:flex;flex-direction:column;gap:0}
        .act-row{display:grid;grid-template-columns:132px minmax(0,1fr);gap:12px;padding:10px 8px;border-bottom:1px solid var(--register-line, #edf0f3);align-items:start}
        .act-row:last-child{border-bottom:0}
        .act-row.is-latest{background:var(--register-amber-bg, #fff8d6);border-bottom-color:var(--register-line, #f0e4a8);border-radius:4px}
        .act-date{display:flex;flex-direction:column;gap:5px;padding-top:1px}
        .act-date time{font:500 12px/1.35 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #667085)}
        .act-latest{align-self:flex-start;font:600 10px/1.2 "Segoe UI",Arial,sans-serif;padding:2px 7px;background:var(--register-amber-bg, #ffe58b);color:var(--register-amber, #7a5b0a);border:1px solid var(--register-line, #efd56a);border-radius:4px;letter-spacing:.01em}
        .act-content{min-width:0;padding-left:12px;border-left:1px solid var(--register-line, #e4eaf0)}
        .act-row.is-latest .act-content{border-left-color:var(--register-line, #ead98a)}
        .act-content p{margin:0;font:400 13px/1.5 "Segoe UI",Arial,sans-serif;color:var(--register-text, #334658);white-space:pre-wrap}
        .act-author{font-weight:600;color:var(--register-text, #192c40)}
        .act-files{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
        .act-files span{font:500 11px/1.3 "Segoe UI",Arial,sans-serif;padding:2px 7px;background:var(--register-raised, #f2f5f8);border:1px solid var(--register-line, #e2e8ed);border-radius:4px;color:var(--register-text, #405b70)}
        .act-empty{margin:8px 0 0;font:400 12px/1.4 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #98a2b3)}
        @media(max-width:540px){.act-assign-grid{grid-template-columns:1fr}.act-row{grid-template-columns:1fr}.act-content{border-left:0;padding-left:0}}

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
          .act-row{grid-template-columns:1fr}
          .ir-summary{grid-template-columns:1fr}
          .ir-filters{flex-wrap:wrap}
          .ir-filter,.ir-filter-wide,.ir-filter-team{width:auto;flex:1 1 140px}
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
            <div class="req-view-body" x-html="reqView.html"></div>
            <section class="req-attach" x-show="(reqView.files || []).length">
              <h4>Attachments</h4>
              <template x-for="(f, fi) in (reqView.files || [])" :key="fi">
                <div class="req-file-row"><strong x-text="f"></strong></div>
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
              <div class="req-editor" x-ref="reqEditor" contenteditable="true" role="textbox" aria-multiline="true"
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
        <div class="ir-dlg ir-dlg-act" @click.stop>
          <div class="ir-dlg-head">
            <h2>Inquiry Updates</h2>
            <button type="button" class="ir-dlg-close" @click="closeActivity()">Close</button>
          </div>
          <div class="ir-dlg-body">
            <div class="act-compose">
              <select class="act-select" x-model="actForm.workflow">
                <option value="">Select update type</option>
                <template x-for="opt in updateTypeOptions" :key="opt.id">
                  <option :value="opt.id" x-text="opt.name"></option>
                </template>
              </select>

              <div class="act-assign-grid" x-show="needsAssignFields" x-cloak>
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

              <label class="act-field" x-show="needsOtherText" x-cloak>
                <span>Please write</span>
                <input type="text" x-model="actForm.other" maxlength="1000" placeholder="Write the update type">
              </label>

              <textarea x-model="actForm.note" maxlength="3000" rows="4" placeholder="Write what you did..."></textarea>

              <div class="act-attach">
                <h4>Attach Document</h4>
                <label class="req-drop">
                  <span>Drop files here or <b>browse</b></span>
                  <input type="file" multiple
                         accept=".pdf,.xls,.xlsx,.csv,.doc,.docx,.ppt,.pptx,.png,.jpg,.jpeg,.webp,.txt,.zip,.eml,.msg"
                         @change="onActFiles($event)">
                </label>
                <p class="req-hint">PDF, Excel, Word, images or email files. Up to 10 files, 10 MB each.</p>
                <template x-for="(f, fi) in actForm.files" :key="fi">
                  <div class="req-file-row">
                    <strong x-text="f"></strong>
                    <button type="button" @click="actForm.files.splice(fi, 1)">Remove</button>
                  </div>
                </template>
                <p class="req-files" x-show="!actForm.files.length">No files attached.</p>
              </div>

              <p class="req-err" x-show="actErr" x-text="actErr"></p>
              <div class="act-save-row">
                <button type="button" class="act-save" @click="saveActivity()">Save</button>
              </div>
            </div>

            <div class="act-history">
              <template x-for="(item, ai) in actForm.history" :key="ai">
                <article class="act-row" :class="ai === 0 ? 'is-latest' : ''">
                  <div class="act-date">
                    <span class="act-latest" x-show="ai === 0">Last Update</span>
                    <time x-text="item.when"></time>
                  </div>
                  <div class="act-content">
                    <p>
                      <span class="act-author" x-show="item.by" x-text="item.by + ' — '"></span>
                      <span x-text="item.text"></span>
                    </p>
                    <div class="act-files" x-show="(item.files || []).length">
                      <template x-for="(f, fi) in (item.files || [])" :key="fi"><span x-text="f"></span></template>
                    </div>
                  </div>
                </article>
              </template>
              <p class="act-empty" x-show="!actForm.history.length">No updates recorded yet.</p>
            </div>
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
        <div class="ir-dlg ir-dlg-add" @click.stop>
          <div class="ir-dlg-head">
            <h2>Add Inquiry</h2>
            <button type="button" class="ir-dlg-close" @click="closeAddInquiry()">Close</button>
          </div>
          <form class="ir-dlg-body" style="display:flex;flex-direction:column;gap:14px" @submit.prevent="saveAddInquiry()">
            <div class="ir-add-grid">
              <label class="ir-add-field">
                <span>Received On</span>
                <input type="date" x-model="addForm.received">
              </label>
              <label class="ir-add-field">
                <span>Company</span>
                <input type="text" x-model="addForm.company" placeholder="Select company" list="ni-company-list" autocomplete="off">
                <datalist id="ni-company-list">
                  <template x-for="c in companies" :key="c.id">
                    <option :value="c.company"></option>
                  </template>
                </datalist>
              </label>
            </div>
            <label class="ir-add-field">
              <span>Email Subject</span>
              <input type="text" x-model="addForm.subject" placeholder="Paste the email subject">
            </label>
            <label class="ir-add-field">
              <span>Client email / requirement</span>
              <textarea x-model="addForm.requirement" rows="4" placeholder="Paste or write the client email / requirement"></textarea>
            </label>
            <div class="ir-add-grid">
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
              <label class="ir-add-field">
                <span>Due Date</span>
                <input type="date" x-model="addForm.due_date">
              </label>
            </div>
            <p class="req-err" x-show="addErr" x-text="addErr"></p>
            <div style="display:flex;justify-content:space-between;gap:12px;padding-top:2px">
              <button type="button" class="ir-dlg-close" style="min-height:33px" @click="closeAddInquiry()">Cancel</button>
              <button type="submit" class="req-save">Save Inquiry</button>
            </div>
          </form>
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
  const RESULT_OPTIONS = [
    { id: 'Open', name: 'Open' },
    { id: 'Email communication', name: 'Start Email Communication' },
    { id: 'Team assigned', name: 'Assign to Team' },
    { id: 'Meeting done', name: 'Meeting Done by Zoom/Phone Call' },
    { id: 'Proposal submitted', name: 'Proposal Submitted /Cost Submitted' },
    { id: 'Follow-up done', name: 'Follow Up Done (Minimum 1 Follow up)' },
    { id: 'No client response', name: 'No Response from Client' },
    { id: 'Won', name: 'Project Won' },
    { id: 'Lost', name: 'Project Lost' },
    { id: 'PM assigned', name: 'Assign to PM for Launch' },
    { id: 'Other', name: 'Other ( Write please)' },
  ];
  const UPDATE_TYPE_OPTIONS = RESULT_OPTIONS.filter(o => o.id !== 'Open');
  const CLOSED = new Set(['Won', 'Lost']);
  const ASSIGN_WORKFLOWS = new Set(['Team assigned', 'PM assigned']);
  const SERVICE_GROUPS = [
    ['Research studies', ['Market Research', 'Quantitative Research', 'Qualitative Research', 'B2B Research']],
    ['Surveys', ['Online Surveys & Panels', 'CATI / Telephone Surveys', 'Face-to-Face / CAPI', 'Mixed-Mode Surveys']],
    ['Qualitative fieldwork', ['Focus Groups', 'In-Depth Interviews', 'Online Research Communities']],
    ['Analysis & reporting', ['Quantitative Analysis', 'Qualitative Analysis', 'Report Writing', 'Dashboards & Visualisation']],
    ['Language & data support', ['Translation & Localisation', 'Data Cleaning', 'Coding & Tabulation']],
  ];
  const DEMO_REQ = 'Dear Survey Pacific team,\n\nWe need feasibility and costing for an India study with senior business leaders.\n\nRecruitment target: N=200 C-level / C-1 decision makers in metro and Tier-1 cities. Age 35–60. Soft quotas by industry (Manufacturing, BFSI, IT/ITES, Pharma). Online English survey, 15–20 minutes, expected IR around 30%.\n\nPlease share field timelines, sample feasibility and a cost estimate by Friday.\n\nKind regards,\nJames Carter\nNorthbridge Fieldwork';

  const companySeed = [
    { id: 'c1', company: 'Northbridge Fieldwork (Demo)', contactType: 'Vendor', country: 'United Kingdom', industry: 'Market Research', website: 'https://company2.example', person: 'James Carter', emails: ['research@company2.example', 'projects@company2.example', 'sales@company2.example', 'operations@company2.example'], phone: '00000 00000', services: ['Market Research', 'Quantitative Research', 'Online Surveys & Panels'], notes: '', files: [], foundBy: 'Priya Shah', handledBy: 'Priya Shah', addedOn: '2026-11-20', lastEdited: '2026-12-04', updates: [{ when: '04 Dec 2026', by: 'Priya Shah', text: 'Company profile updated with additional emails and services.' }, { when: '20 Nov 2026', by: 'Rahul Mehta', text: 'Initial vendor record created.' }] },
    { id: 'c2', company: 'Oakline Financial Research (Demo)', contactType: 'Client', country: 'India', industry: 'Financial Services', website: 'https://company10.example', person: 'Kavya Rao', emails: ['research@company10.example', 'projects@company10.example', 'sales@company10.example', 'operations@company10.example'], phone: '00000 00000', services: ['Data Cleaning', 'In-Depth Interviews', 'Market Research'], notes: 'Fictional company for previewing the register.', files: [], foundBy: 'Parthiv', handledBy: 'Parthiv', addedOn: '2026-11-18', lastEdited: '2026-11-18', updates: [{ when: '18 Nov 2026', by: 'Parthiv', text: 'Demo company profile prepared for register preview.' }] },
    { id: 'c3', company: 'Meridian Sample Partners (Demo)', contactType: 'Vendor', country: 'Singapore', industry: 'Market Research', website: 'https://meridian.example', person: 'Wei Ling', emails: ['hello@meridian.example'], phone: '', services: ['Online Surveys & Panels'], notes: '', files: [], foundBy: 'Amit Verma', handledBy: 'Amit Verma', addedOn: '2026-12-04', lastEdited: '2026-12-04', updates: [] },
    { id: 'c4', company: 'Blue Harbor Insights (Demo)', contactType: 'Client', country: 'United Kingdom', industry: 'Financial Services', website: 'https://blueharbor.example', person: 'Emily Clarke', emails: ['bd@blueharbor.example'], phone: '', services: ['Qualitative Research'], notes: '', files: [], foundBy: 'Sneha Patil', handledBy: 'Sneha Patil', addedOn: '2026-12-04', lastEdited: '2026-12-04', updates: [] },
    { id: 'c5', company: 'Harborline Panels Ltd (Demo)', contactType: 'Vendor', country: 'Australia', industry: 'Market Research', website: 'https://harborline.example', person: 'Tom Harris', emails: ['panels@harborline.example'], phone: '', services: ['Online Surveys & Panels', 'CATI / Telephone Surveys'], notes: '', files: [], foundBy: 'Priya Shah', handledBy: 'Priya Shah', addedOn: '2026-12-04', lastEdited: '2026-12-04', updates: [] },
  ];

  const seed = [
    {
      id: 1, received: '2026-12-04', company: 'Northbridge Fieldwork (Demo)',
      subject: 'India senior business leaders survey (Example)',
      requirement: DEMO_REQ, requirementHtml: '', files: [],
      last_update: '2026-12-04',
      owner: 'Priya Shah',
      updates: [
        { when: '04 Dec 2026, 2:30 pm', by: 'Priya Shah', workflow: '', text: 'Asked the client to confirm target cities and the recruitment criteria.', files: [] },
        { when: '04 Dec 2026, 11:30 am', by: 'Priya Shah', workflow: '', text: 'Demo: Discussed the audience profile with the client. City list and recruitment criteria still need confirmation.', files: [] },
        { when: '04 Dec 2026, 9:30 am', by: 'Priya Shah', workflow: '', text: 'Demo: Received the client RFQ and reviewed the project brief.', files: [] },
      ],
      result: 'Open',
      remarks: [{ role: 'Admin', by: '', when: '04 Dec 2026', text: 'Demo row — replace with live inquiry notes.' }],
      created_by: 'Priya Shah', assign_to: ['Shalini Singh'], due_date: '',
    },
    {
      id: 2, received: '2026-12-04', company: 'Oakline Financial Research (Demo)',
      subject: 'APAC consumer panel feasibility (Example)',
      requirement: 'Feasibility for APAC consumer panel, multi-market soft launch.', requirementHtml: '', files: [],
      last_update: '2026-12-04',
      updates: [{ when: '04 Dec 2026', by: 'Rahul Mehta', text: 'Waiting on panel specs from client.' }],
      result: 'Open',
      remarks: [{ role: 'Admin', by: '', when: '04 Dec 2026', text: 'Demo remark for admin review.' }],
      created_by: 'Rahul Mehta', assign_to: ['Ekta Shah'], due_date: '',
    },
    {
      id: 3, received: '2026-12-04', company: 'Meridian Sample Partners (Demo)',
      subject: 'Singapore B2B decision makers (Example)',
      requirement: 'B2B DM sample in Singapore, N=250 online.', requirementHtml: '', files: [],
      last_update: '2026-12-04',
      updates: [{ when: '04 Dec 2026', by: 'Amit Verma', text: 'Client declined after cost review.' }],
      result: 'Lost',
      remarks: [{ role: 'Admin', by: '', when: '04 Dec 2026', text: 'Closed as Project Lost — budget mismatch.' }],
      created_by: 'Amit Verma', assign_to: ['Parthiv'], due_date: '',
    },
    {
      id: 4, received: '2026-12-04', company: 'Blue Harbor Insights (Demo)',
      subject: 'UK wealth managers IDI (Example)',
      requirement: '20 IDIs with UK wealth managers over 3 weeks.', requirementHtml: '', files: [],
      last_update: '2026-12-04',
      updates: [{ when: '04 Dec 2026', by: 'Sneha Patil', text: 'Proposal accepted — handoff to PM.' }],
      result: 'Won',
      remarks: [{ role: 'Admin', by: '', when: '04 Dec 2026', text: 'Project Won — kickoff scheduled.' }],
      created_by: 'Sneha Patil', assign_to: ['Dhruv'], due_date: '',
    },
    {
      id: 5, received: '2026-12-04', company: 'Harborline Panels Ltd (Demo)',
      subject: 'SEA employee pulse tracker (Example)',
      requirement: 'Monthly employee pulse SG/MY/ID, N=800/mo.', requirementHtml: '', files: [],
      last_update: '2026-12-04',
      updates: [{ when: '04 Dec 2026', by: 'Priya Shah', text: 'Brief received; scoping in progress.' }],
      result: 'Open',
      remarks: [],
      created_by: 'Priya Shah', assign_to: ['Zula Prajapati'], due_date: '',
    },
  ];

  return {
    rows: seed.map(row => ({ ...row, initial_assignees: [...row.assign_to] })),
    companies: companySeed,
    filters: { result: '', owner: '' },
    serviceGroups: SERVICE_GROUPS,
    resultOptions: RESULT_OPTIONS,
    updateTypeOptions: UPDATE_TYPE_OPTIONS,
    resultOpen: false, resultErr: '',
    resultForm: { id: null, subject: '', result: 'Open', other: '' },
    reqViewOpen: false,
    reqView: { id: null, subject: '', company: '', html: '', files: [] },
    reqOpen: false, reqErr: '',
    reqForm: { id: null, subject: '', company: '', html: '', files: [] },
    actOpen: false, actErr: '',
    actForm: {
      id: null, subject: '', company: '', owner: '', workflow: '', other: '', note: '',
      assign_to: [], due_date: '', files: [], history: [],
    },
    rmkOpen: false, rmkErr: '',
    rmkForm: { id: null, subject: '', company: '', role: 'Admin', member: '', note: '', history: [] },
    addOpen: false, addErr: '',
    addForm: { received: '', company: '', subject: '', requirement: '', assign_to: [], due_date: '', result: 'Open' },
    cdOpen: false, cdRow: null,
    coOpen: false, coErr: '', coServiceOpen: false, coHistoryOpen: false, _coEmailSeq: 1,
    coForm: {
      id: null, contactType: 'Client', company: '', country: '', industry: '', website: '', person: '',
      emails: [{ id: 1, value: '' }], phone: '', services: [], notes: '', files: [], updates: [],
    },

    /** Portal accounts (Me/Self first). Falls back to demo names if root has none. */
    get assignPeople() {
      const accounts = this.assignableAccounts || [];
      if (accounts.length) {
        return accounts.map(a => ({
          id: a.id,
          name: a.name,
          label: a._isMe ? 'Self' : a.name,
          sub: a._isMe ? ((a.name || '') + (a.role ? ' · ' + a.role : '')) : (a.role || a._sub || ''),
          isMe: !!a._isMe,
        }));
      }
      const me = this.currentUser || 'Self';
      return [
        { id: 'self', name: me, label: 'Self', sub: me, isMe: true },
        { id: 'd1', name: 'Shalini Singh', label: 'Shalini Singh', sub: '', isMe: false },
        { id: 'd2', name: 'Ekta Shah', label: 'Ekta Shah', sub: '', isMe: false },
        { id: 'd3', name: 'Zula Prajapati', label: 'Zula Prajapati', sub: '', isMe: false },
        { id: 'd4', name: 'Parthiv', label: 'Parthiv', sub: '', isMe: false },
        { id: 'd5', name: 'Mahendra Gangwar', label: 'Mahendra Gangwar', sub: '', isMe: false },
        { id: 'd6', name: 'Aradhya Arya', label: 'Aradhya Arya', sub: '', isMe: false },
        { id: 'd7', name: 'Dhruv', label: 'Dhruv', sub: '', isMe: false },
      ];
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
      return !!(this.$root && this.$root.currentUser && name === this.$root.currentUser);
    },
    assigneeDisplay(name) {
      const p = this.assignPeople.find(x => x.name === name);
      if (p) return p.label;
      if (this.$root && this.$root.currentUser && name === this.$root.currentUser) return 'Self';
      return name || '';
    },

    get filteredRows() {
      const f = this.filters;
      return this.rows.filter(r => {
        if (f.result) {
          if (f.result === 'Open') { if (CLOSED.has(r.result)) return false; }
          else if (r.result !== f.result) return false;
        }
        if (f.owner) {
          if (!r.initial_assignees.includes(f.owner)) return false;
        }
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
      const list = this.filteredRows;
      return {
        inquiries: list.length,
        open: list.filter(r => !CLOSED.has(r.result)).length,
        won: list.filter(r => r.result === 'Won').length,
      };
    },
    get needsAssignFields() {
      return ASSIGN_WORKFLOWS.has(this.actForm.workflow);
    },
    get needsOtherText() {
      return this.actForm.workflow === 'Other';
    },

    resetFilters() { this.filters = { result: '', owner: '' }; },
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
      const d = new Date();
      const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      let h = d.getHours();
      const m = String(d.getMinutes()).padStart(2, '0');
      const ap = h >= 12 ? 'pm' : 'am';
      h = h % 12 || 12;
      return String(d.getDate()).padStart(2, '0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear()
        + ', ' + h + ':' + m + ' ' + ap;
    },
    resultDisplay(id) {
      if (id === 'Won') return 'Project Won';
      if (id === 'Lost') return 'Project Lost';
      if (!id || id === 'Open' || !CLOSED.has(id)) return 'Open';
      return RESULT_OPTIONS.find(o => o.id === id)?.name || id;
    },
    resultTone(id) {
      if (id === 'Won') return 'ir-tone-green';
      if (id === 'Lost') return 'ir-tone-red';
      return 'ir-tone-muted';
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
    saveResult() {
      this.resultErr = '';
      if (this.resultForm.result === 'Other' && !String(this.resultForm.other || '').trim()) {
        this.resultErr = 'Please write the result.';
        return;
      }
      const row = this.rows.find(r => r.id === this.resultForm.id);
      if (row) {
        row.result = this.resultForm.result;
        row.resultOther = this.resultForm.result === 'Other' ? String(this.resultForm.other).trim() : '';
        row.last_update = new Date().toLocaleDateString('en-CA');
        const note = 'Inquiry result updated to ' + this.resultDisplay(row.result) + '.';
        row.updates = [{ when: this.fmtNow(), by: this.currentActor, text: note }, ...(row.updates || [])];
      }
      this.resultOpen = false;
      if (this.$root && this.$root.addToast) this.$root.addToast('Inquiry result updated (preview only)');
    },

    hasRequirement(row) {
      if (!row) return false;
      const plain = String(row.requirement || '').trim();
      if (plain) return true;
      return !!this.htmlToPlain(row.requirementHtml || '').trim();
    },
    openRequirementView(row) {
      this.reqView = {
        id: row.id,
        subject: row.subject,
        company: row.company,
        html: row.requirementHtml || this.plainToHtml(row.requirement || ''),
        files: [...(row.files || [])],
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
      this.reqErr = '';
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
      const names = Array.from(e.target.files || []).map(f => f.name);
      this.reqForm.files = [...this.reqForm.files, ...names].slice(0, 10);
      e.target.value = '';
    },
    saveRequirement() {
      this.reqErr = '';
      const html = this.$refs.reqEditor ? this.$refs.reqEditor.innerHTML : this.reqForm.html;
      const plain = this.htmlToPlain(html);
      if (plain.length > 15000) {
        this.reqErr = 'Email is too large. Shorten it or attach the file.';
        return;
      }
      const row = this.rows.find(r => r.id === this.reqForm.id);
      if (row) {
        row.requirementHtml = html;
        row.requirement = plain;
        row.files = [...this.reqForm.files];
        row.last_update = new Date().toLocaleDateString('en-CA');
        row.updates = [{ when: this.fmtNow(), by: this.currentActor, text: 'Client email / requirement updated.' }, ...(row.updates || [])];
      }
      this.closeRequirement();
      if (this.$root && this.$root.addToast) this.$root.addToast('Requirement saved (preview only)');
    },

    openLastUpdate(row) {
      this.actForm = {
        id: row.id,
        subject: row.subject,
        company: row.company,
        owner: row.owner || (Array.isArray(row.assign_to) && row.assign_to[0]) || this.currentActor || '',
        workflow: '',
        other: '',
        note: '',
        assign_to: [...(row.assign_to || [])],
        due_date: row.due_date || '',
        files: [],
        history: [...(row.updates || [])],
      };
      this.actErr = '';
      this.actOpen = true;
    },
    closeActivity() {
      this.actOpen = false;
      this.actErr = '';
    },
    onActFiles(e) {
      const names = Array.from(e.target.files || []).map(f => f.name);
      this.actForm.files = [...this.actForm.files, ...names].slice(0, 10);
      e.target.value = '';
    },
    saveActivity() {
      this.actErr = '';
      if (!this.actForm.workflow) {
        this.actErr = 'Select an update type.';
        return;
      }
      if (this.actForm.workflow === 'Other' && !String(this.actForm.other || '').trim()) {
        this.actErr = 'Please write the update type.';
        return;
      }
      if (ASSIGN_WORKFLOWS.has(this.actForm.workflow)) {
        if (!this.actForm.assign_to.length) {
          this.actErr = 'Select at least one team member to assign.';
          return;
        }
        if (!this.actForm.due_date) {
          this.actErr = 'Due Date is required for assignment updates.';
          return;
        }
      }
      const note = String(this.actForm.note || '').trim();
      if (!note) { this.actErr = 'Write what you did, up to 3,000 characters.'; return; }
      if (note.length > 3000) { this.actErr = 'Write what you did, up to 3,000 characters.'; return; }

      const workflowLabel = this.actForm.workflow === 'Other'
        ? String(this.actForm.other).trim()
        : (UPDATE_TYPE_OPTIONS.find(o => o.id === this.actForm.workflow)?.name || this.actForm.workflow);

      const row = this.rows.find(r => r.id === this.actForm.id);
      const entry = {
        when: this.fmtNowTime(),
        by: this.actForm.owner || this.currentActor || '',
        workflow: workflowLabel,
        text: note,
        files: [...this.actForm.files],
      };
      if (row) {
        row.updates = [entry, ...(row.updates || [])];
        row.last_update = new Date().toLocaleDateString('en-CA');
        if (['Won', 'Lost', 'Email communication', 'Team assigned', 'Meeting done', 'Proposal submitted', 'Follow-up done', 'No client response', 'PM assigned', 'Other'].includes(this.actForm.workflow)) {
          row.result = this.actForm.workflow === 'Other' ? 'Other' : this.actForm.workflow;
          if (this.actForm.workflow === 'Other') row.resultOther = String(this.actForm.other).trim();
        }
        if (ASSIGN_WORKFLOWS.has(this.actForm.workflow)) {
          row.assign_to = [...this.actForm.assign_to];
          row.due_date = this.actForm.due_date;
          row.owner = this.actForm.owner || row.owner;
        }
        this.actForm.history = [...row.updates];
      }
      this.actForm.note = '';
      this.actForm.workflow = '';
      this.actForm.other = '';
      this.actForm.files = [];
      if (this.$root && this.$root.addToast) this.$root.addToast('Update saved (preview only)');
    },

    openRemark(row) {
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
    saveRemark() {
      this.rmkErr = '';
      const note = String(this.rmkForm.note || '').trim();
      if (!note) { this.rmkErr = 'Enter a remark, up to 3,000 characters.'; return; }
      if (this.rmkForm.role === 'Team' && !this.rmkForm.member) {
        this.rmkErr = 'Select your name for a Team Reply.';
        return;
      }
      const entry = {
        role: this.rmkForm.role,
        by: this.rmkForm.role === 'Team' ? this.rmkForm.member : '',
        when: this.fmtNow(),
        text: note,
      };
      const row = this.rows.find(r => r.id === this.rmkForm.id);
      if (row) {
        row.remarks = [entry, ...(row.remarks || [])];
        row.remark = note;
        this.rmkForm.history = [...row.remarks];
      }
      this.rmkForm.note = '';
      if (this.$root && this.$root.addToast) this.$root.addToast('Remark saved (preview only)');
    },

    ensureCompany(name) {
      const key = String(name || '').trim();
      if (!key) return null;
      let co = this.companies.find(c => c.company === key);
      if (!co) {
        const today = new Date().toLocaleDateString('en-CA');
        co = {
          id: 'c' + (Date.now()),
          company: key,
          contactType: 'Client',
          country: '', industry: '', website: '', person: '',
          emails: [], phone: '', services: [], notes: '', files: [], updates: [],
          foundBy: this.currentActor, handledBy: this.currentActor,
          addedOn: today, lastEdited: today,
        };
        this.companies.push(co);
      }
      return co;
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
      return this.rows.filter(r => r.company === co.company).map(r => r.subject);
    },
    linkedInquiryCount(co) {
      return this.linkedInquiryTitles(co).length;
    },
    openCompanyDetails(row) {
      this.cdRow = this.ensureCompany(row.company);
      this.cdOpen = true;
    },
    closeCompanyDetails() {
      this.cdOpen = false;
      this.cdRow = null;
    },
    editFromCompanyDetails() {
      const co = this.cdRow;
      this.closeCompanyDetails();
      if (co) this.openCompanyEdit({ company: co.company });
    },
    openCompanyEdit(row) {
      const co = this.ensureCompany(row.company);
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
      const names = Array.from(e.target.files || []).map(f => f.name);
      this.coForm.files = [...this.coForm.files, ...names].slice(0, 10);
      e.target.value = '';
    },
    saveCompanyEdit() {
      this.coErr = '';
      this.coServiceOpen = false;
      const name = String(this.coForm.company || '').trim();
      if (!name) { this.coErr = 'Company name is required.'; return; }
      const emails = this.coForm.emails.map(e => String(e.value || '').trim()).filter(Boolean).slice(0, 4);
      const co = this.companies.find(c => c.id === this.coForm.id) || this.ensureCompany(name);
      const oldName = co.company;
      Object.assign(co, {
        company: name,
        contactType: this.coForm.contactType || 'Client',
        country: String(this.coForm.country || '').trim(),
        industry: String(this.coForm.industry || '').trim(),
        website: String(this.coForm.website || '').trim(),
        person: String(this.coForm.person || '').trim(),
        emails,
        phone: String(this.coForm.phone || '').trim(),
        services: [...this.coForm.services],
        notes: String(this.coForm.notes || '').trim(),
        files: [...this.coForm.files],
        lastEdited: new Date().toLocaleDateString('en-CA'),
      });
      co.updates = [{ when: this.fmtNow(), by: this.currentActor, text: 'Record details updated.' }, ...(co.updates || [])];
      if (oldName !== name) {
        this.rows.forEach(r => { if (r.company === oldName) r.company = name; });
      }
      this.closeCompanyEdit();
      if (this.$root && this.$root.addToast) this.$root.addToast('Company updated (preview only)');
    },

    openAddInquiry() {
      this.addForm = {
        received: new Date().toLocaleDateString('en-CA'),
        company: '', subject: '', requirement: '', assign_to: [], due_date: '', result: 'Open',
      };
      this.addErr = '';
      this.addOpen = true;
    },
    closeAddInquiry() { this.addOpen = false; this.addErr = ''; },
    saveAddInquiry() {
      this.addErr = '';
      if (!String(this.addForm.company || '').trim() || !String(this.addForm.subject || '').trim()) {
        this.addErr = 'Company and Email Subject are required.';
        return;
      }
      const assignees = [...(this.addForm.assign_to || [])];
      const dueDate = String(this.addForm.due_date || '').trim();
      if (assignees.length && !dueDate) {
        this.addErr = 'Due Date is required when assigning team members.';
        return;
      }
      const nextId = Math.max(0, ...this.rows.map(r => r.id)) + 1;
      const received = this.addForm.received || new Date().toLocaleDateString('en-CA');
      let assignNote = 'Inquiry created.';
      if (assignees.length) {
        assignNote = 'Assigned to ' + assignees.join(', ')
          + (dueDate ? (' · Due ' + this.fmtDate(dueDate)) : '') + '.';
      }
      const companyName = String(this.addForm.company).trim();
      this.ensureCompany(companyName);
      this.rows.unshift({
        id: nextId,
        received,
        company: companyName,
        subject: String(this.addForm.subject).trim(),
        requirement: String(this.addForm.requirement || '').trim(),
        requirementHtml: '',
        files: [],
        last_update: received,
        updates: [{ when: this.fmtNow(), by: this.currentActor, text: assignNote }],
        result: 'Open',
        remarks: [],
        created_by: this.currentActor,
        initial_assignees: [...assignees],
        assign_to: assignees,
        due_date: dueDate,
      });
      this.closeAddInquiry();
      if (this.$root && this.$root.addToast) this.$root.addToast('Inquiry added (preview only — not saved to server)');
    },
  };
}
</script>
