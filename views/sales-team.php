<?php
/** Sales Team — static Company Register UI (filters, Email Result modal, Add Record). */
?>
    <!-- ── SALES TEAM = Company Register (aligned to Inquiry Register) ───── -->
    <div x-show="view==='sales_team'" x-cloak class="register-view min-w-0"
         x-data="salesTeamUi()"
         @sp-open-add-record.window="openAddRecord()"
         style="font-family:'Segoe UI',Arial,sans-serif;color:var(--register-text, #192c40)">

      <!-- Summary stats -->
      <div class="cr-summary">
        <span><b x-text="summary.companies"></b>Companies</span>
        <span><b x-text="summary.clients"></b>Clients</span>
        <span><b x-text="summary.vendors"></b>Vendors</span>
        <span><b x-text="summary.freelancers"></b>Freelancers</span>
      </div>

      <!-- Filters — one row, Reset at end (same as register) -->
      <div class="cr-filters">
        <select x-model="filters.role" class="cr-filter">
          <option value="">All companies</option>
          <option value="Client">Client</option>
          <option value="Vendor">Vendor</option>
          <option value="Freelancer">Freelancer</option>
        </select>
        <select x-model="filters.country" class="cr-filter">
          <option value="">All countries</option>
          <template x-for="c in countryOptions" :key="c"><option :value="c" x-text="c"></option></template>
        </select>
        <select x-model="filters.owner" class="cr-filter">
          <option value="">All team members</option>
          <template x-for="m in teamMembers" :key="m"><option :value="m" x-text="m"></option></template>
        </select>
        <select x-model="filters.result" class="cr-filter">
          <option value="">All results</option>
          <template x-for="r in resultFilterOptions" :key="r.id">
            <option :value="r.id" x-text="r.name"></option>
          </template>
        </select>
        <select x-model="filters.month" class="cr-filter">
          <option value="">All months</option>
          <template x-for="m in monthOptions" :key="m.v">
            <option :value="m.v" x-text="m.l"></option>
          </template>
        </select>
        <button type="button" @click="resetFilters()" class="cr-reset">Reset</button>
      </div>

      <!-- Table wrap (register-scroll Excel look) -->
      <div class="cr-table-wrap sp-hscroll overflow-x-auto">
        <table class="cr-table">
          <thead>
            <tr>
              <th style="width:25%">Company Name</th>
              <th style="width:12%">Country</th>
              <th style="width:19%">Industry</th>
              <th style="width:17%">Website</th>
              <th style="width:19%">Primary Email ID</th>
              <th style="width:8%">Email Result</th>
            </tr>
          </thead>
          <tbody>
            <template x-for="row in filteredRows" :key="row.id">
              <tr>
                <td><button type="button" class="cr-company" @click="openCompanyDetails(row)" x-text="row.company"></button></td>
                <td x-text="row.country || '—'"></td>
                <td :class="!row.industry ? 'cr-muted' : ''" x-text="row.industry || 'Not added'"></td>
                <td>
                  <a x-show="row.website" :href="websiteHref(row.website)" target="_blank" rel="noopener" class="cr-link" x-text="row.website"></a>
                  <span x-show="!row.website" class="cr-muted">—</span>
                </td>
                <td x-text="row.email || '—'"></td>
                <td>
                  <button type="button" @click="openEmailResult(row)" class="cr-result" :class="resultTone(row.result)" x-text="resultLabel(row.result)"></button>
                </td>
              </tr>
            </template>
            <tr x-show="filteredRows.length===0">
              <td colspan="6" class="cr-empty">No companies match these filters.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <style>
        /* Exact tokens from Inquiry Register company view */
        .cr-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;background:var(--register-surface, #fff);border:1px solid var(--register-line, #e2e8ef);border-radius:12px;padding:0;margin:0 0 18px;box-shadow:0 3px 12px #142c4403}
        .cr-summary>span{display:flex;align-items:center;gap:14px;padding:18px 22px;font-size:13px;color:var(--register-muted, #708094)}
        .cr-summary>span+span{border-left:1px solid var(--register-line, #e8edf3)}
        .cr-summary b{font-size:24px;letter-spacing:-.8px;font-weight:600;line-height:1;color:var(--register-text, #172c43);margin:0;font-variant-numeric:tabular-nums}

        .cr-filters{display:flex;flex-wrap:nowrap;align-items:center;gap:10px;margin:0 0 16px;overflow-x:auto;padding-bottom:2px}
        .cr-filter{flex:0 0 auto;width:148px;min-height:40px;padding:8px 10px;font:600 14px/1.5 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:5px;cursor:pointer}
        .cr-filter:focus{outline:2px solid var(--register-focus, #adc2ee);outline-offset:1px}
        .cr-reset{flex:0 0 auto;min-height:40px;padding:8px 14px;font:600 14px/1.5 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d9e0e8);border-radius:6px;cursor:pointer;white-space:nowrap}
        .cr-reset:hover{background:var(--register-raised, #f3f6fa)}

        .cr-table-wrap{border:1px solid var(--register-line, #bcc7c0);border-top:2px solid var(--register-green, #217346);border-radius:0;box-shadow:none;background:var(--register-surface, #fff)}
        .cr-table{width:100%;min-width:900px;border-collapse:collapse;table-layout:fixed;font-size:12px;font-family:"Segoe UI",Arial,sans-serif}
        .cr-table th{background:var(--register-raised, #edf0ed);color:var(--register-text, #253b2d);border-bottom:1px solid var(--register-line, #b8c3bb);border-right:1px solid var(--register-line, #c8d0ca);font-size:12px;font-weight:600;letter-spacing:0;padding:4px 10px;line-height:20px;height:32px;white-space:nowrap;text-align:left}
        .cr-table td{background:var(--register-surface, #fff);color:var(--register-text, #26352d);border-right:1px solid var(--register-line, #d5dcd7);border-bottom:1px solid var(--register-line, #d5dcd7);padding:4px 10px;line-height:18px;height:32px;vertical-align:middle;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:12px;font-weight:400}
        .cr-table tr:hover td{background:var(--register-raised, #f7faf8)}
        .cr-company{border:0;background:transparent;padding:0;min-height:0;font-size:12px;font-weight:400;line-height:18px;color:var(--register-green, #1a5433);cursor:pointer;text-align:left;font-family:inherit;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .cr-company:hover{color:var(--register-green, #174a31)}
        .cr-link{color:var(--register-link, #245f99);text-decoration:none;font-size:12px;font-weight:400}
        .cr-link:hover{color:var(--register-link, #174666);text-decoration:underline}
        .cr-result{border:0;background:transparent;padding:0;min-height:0;font-size:12px;font-weight:400;line-height:18px;cursor:pointer;text-align:left;font-family:inherit;text-decoration:none}
        .cr-result:hover{background:var(--register-raised, #edf3f7);color:var(--register-link, #174666);border-radius:3px}
        .cr-muted{color:var(--register-muted, #98a2b3);font-size:12px;font-weight:400}
        .cr-empty{padding:28px 12px!important;text-align:center!important;color:var(--register-muted, #6a7685);white-space:normal!important}
        .cr-tone-green{color:var(--register-green, #17663b)}
        .cr-tone-red{color:var(--register-red, #a3373b)}
        .cr-tone-amber{color:var(--register-amber, #8c621c)}
        .cr-tone-blue{color:var(--register-link, #245f99)}
        .cr-tone-muted{color:var(--register-muted, #6a7685)}
        @media(max-width:720px){
          .cr-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
          .cr-summary>span{padding:16px 12px;font-size:12px}
          .cr-summary b{font-size:23px}
          .cr-filters{flex-wrap:wrap}
          .cr-filter{width:auto;flex:1 1 130px}
        }
      </style>

      <!-- ═══ Update Email Result modal ══════════════════════════════════════ -->
      <div x-show="resultOpen" x-cloak @click.self="resultOpen=false"
           class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
        <div class="bg-white rounded-[14px] w-full max-w-[440px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18)"
             @click.stop>
          <div class="flex items-center justify-between px-5 py-4 border-b border-[#E4E7EC] shrink-0">
            <div>
              <h2 class="text-[16px] font-bold text-[#172B3A]">Update Email Result</h2>
              <p class="text-[12px] text-[#667085] mt-0.5" x-text="resultForm.company"></p>
            </div>
            <button type="button" @click="resultOpen=false"
                    class="text-[11px] font-bold px-3 py-1.5 rounded-[8px] border border-[#E4E7EC] text-[#344054] hover:bg-[#F9FAFB]">Close</button>
          </div>
          <div class="p-5 space-y-4">
            <div>
              <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Email Result</label>
              <select x-model="resultForm.result"
                      class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2.5 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer">
                <template x-for="opt in emailResultOptions" :key="opt.id">
                  <option :value="opt.id" x-text="opt.name"></option>
                </template>
              </select>
            </div>
            <div x-show="resultForm.result==='Other'">
              <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Please write</label>
              <textarea x-model="resultForm.other" rows="3" maxlength="1000" placeholder="Write the result here"
                        class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white resize-none"></textarea>
            </div>
            <p x-show="resultErr" class="text-[12px] font-semibold text-[#B42318]" x-text="resultErr"></p>
            <div class="flex justify-end">
              <button type="button" @click="saveEmailResult()"
                      class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#1268F3] text-white hover:bg-[#0f55d6] transition-colors">Save</button>
            </div>
          </div>
        </div>
      </div>

      <!-- ═══ Company Details ══════════════════════════════════════════════ -->
      <div x-show="detailsOpen" x-cloak
           class="fixed inset-0 z-50 flex items-center justify-center p-4"
           style="background:#10223866;backdrop-filter:blur(4px)"
           @click.self="closeCompanyDetails()"
           @keydown.escape.window="detailsOpen && closeCompanyDetails()">
        <div class="cd-dialog" @click.stop role="dialog" aria-modal="true">
          <div class="cd-head">
            <h2>Company Details</h2>
            <button type="button" class="cd-close" @click="closeCompanyDetails()">Close</button>
          </div>
          <div class="cd-body" x-show="detailsRow">
            <h3 class="cd-title" x-text="detailsRow?.company"></h3>

            <div class="cd-grid">
              <div><span>Country</span><p x-text="detailVal(detailsRow?.country)"></p></div>
              <div><span>Industry</span><p x-text="detailVal(detailsRow?.industry)"></p></div>
              <div><span>Contact type</span><p x-text="detailVal(detailsRow?.role)"></p></div>
              <div><span>Can also work as vendor</span><p x-text="vendorLabel(detailsRow)"></p></div>
              <div><span>Person name</span><p x-text="detailVal(detailsRow?.person)"></p></div>
              <div><span>Contact number</span><p x-text="detailVal(detailsRow?.phone)"></p></div>
            </div>

            <section class="cd-section">
              <h4>Website</h4>
              <a x-show="detailsRow?.website" :href="websiteHref(detailsRow?.website)" target="_blank" rel="noopener" class="cd-link" x-text="detailsRow?.website"></a>
              <p class="cd-sub" x-show="!detailsRow?.website">Not added</p>
            </section>

            <section class="cd-section">
              <h4>Email addresses</h4>
              <template x-for="(em, ei) in detailEmails(detailsRow)" :key="ei">
                <div class="cd-email">
                  <span x-text="'Email ID ' + (ei + 1)"></span>
                  <a x-show="em" :href="'mailto:' + em" class="cd-link" x-text="em"></a>
                  <span class="cd-sub" x-show="!em">Not added</span>
                </div>
              </template>
            </section>

            <section class="cd-section">
              <h4>Services</h4>
              <div class="cd-tags" x-show="(detailsRow?.services || []).length">
                <template x-for="svc in (detailsRow?.services || [])" :key="svc">
                  <span x-text="svc"></span>
                </template>
              </div>
              <p class="cd-sub" x-show="!(detailsRow?.services || []).length">Not added</p>
            </section>

            <section class="cd-section">
              <h4>Record details</h4>
              <div class="cd-grid">
                <div><span>Company found by</span><p x-text="detailVal(detailsRow?.foundBy || detailsRow?.owner)"></p></div>
                <div><span>Handled by</span><p x-text="detailVal(detailsRow?.owner)"></p></div>
                <div><span>Added on</span><p x-text="fmtDetailDate(detailsRow?.addedOn || detailsRow?.month)"></p></div>
                <div><span>Last edited</span><p x-text="fmtDetailDate(detailsRow?.lastEdited || detailsRow?.addedOn || detailsRow?.month)"></p></div>
              </div>
            </section>

            <section class="cd-section">
              <h4>Notes</h4>
              <p class="cd-note" x-text="detailVal(detailsRow?.notes)"></p>
            </section>

            <details class="cd-fold" :open="detailsUpdatesOpen" @toggle="detailsUpdatesOpen = $event.target.open">
              <summary x-text="'Company updates (' + ((detailsRow?.updates || []).length) + ')'"></summary>
              <template x-for="(u, ui) in (detailsRow?.updates || [])" :key="ui">
                <article>
                  <time x-text="u.when + (u.by ? (' · ' + u.by) : '')"></time>
                  <p x-text="u.text"></p>
                </article>
              </template>
              <p class="cd-sub" x-show="!(detailsRow?.updates || []).length">No updates recorded.</p>
            </details>

            <details class="cd-fold" :open="detailsInquiriesOpen" @toggle="detailsInquiriesOpen = $event.target.open">
              <summary x-text="'Linked inquiries (' + ((detailsRow?.linkedInquiries || []).length) + ')'"></summary>
              <template x-for="(inq, ii) in (detailsRow?.linkedInquiries || [])" :key="ii">
                <article><p x-text="inq"></p></article>
              </template>
              <p class="cd-sub" x-show="!(detailsRow?.linkedInquiries || []).length">No linked inquiries.</p>
            </details>
          </div>
          <div class="cd-foot">
            <button type="button" class="cd-edit" @click="editFromDetails()">Edit Details</button>
          </div>
        </div>
        <style>
          .cd-dialog{width:min(710px,calc(100vw - 22px));max-height:92dvh;display:flex;flex-direction:column;background:var(--register-surface, #fff);border:1px solid var(--register-line, #dce2e8);border-radius:8px;box-shadow:0 24px 70px #10233826;font-family:"Segoe UI",Arial,sans-serif;color:var(--register-text, #233345);overflow:hidden}
          .cd-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 14px;background:var(--register-raised, #fbfcfd);border-bottom:1px solid var(--register-line, #e6eaef);flex-shrink:0}
          .cd-head h2{margin:0;font-size:15px;font-weight:600;line-height:1.4;color:var(--register-text, #192c40)}
          .cd-close{min-height:25px;padding:3px 9px;font:600 10px/1 "Segoe UI",Arial,sans-serif;color:var(--register-muted, #6e7e91);background:var(--register-surface, #fff);border:1px solid var(--register-line, #e0e5eb);border-radius:6px;cursor:pointer}
          .cd-body{padding:10px 14px;overflow:auto;flex:1;min-height:0}
          .cd-title{margin:0 0 9px;font-size:16px;line-height:1.35;font-weight:600;color:var(--register-text, #192c40)}
          .cd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px 18px;margin:0}
          .cd-grid>div{display:grid;grid-template-columns:110px minmax(0,1fr);align-items:baseline;gap:7px}
          .cd-grid span{font-size:10px;line-height:1.4;color:var(--register-muted, #81909c)}
          .cd-grid p{font-size:12px;line-height:1.4;margin:0;overflow-wrap:anywhere;color:var(--register-text, #233345)}
          .cd-section{padding:7px 0;border-top:1px solid var(--register-line, #e9edf1)}
          .cd-section h4{margin:0 0 4px;font-size:11px;line-height:1.4;font-weight:600;color:var(--register-text, #192c40)}
          .cd-link{font-size:12px;line-height:1.4;color:var(--register-link, #285d84);text-decoration:none;overflow-wrap:anywhere}
          .cd-link:hover{text-decoration:underline}
          .cd-sub{margin:0;font-size:11px;line-height:1.4;color:var(--register-muted, #6a7685)}
          .cd-email{display:grid;grid-template-columns:66px minmax(0,1fr);gap:8px;padding:3px 0;align-items:baseline}
          .cd-email>span:first-child{font-size:10px;line-height:1.4;color:var(--register-muted, #7c8e9e)}
          .cd-tags{display:flex;gap:4px;flex-wrap:wrap}
          .cd-tags span{font-size:10px;padding:2px 5px;background:var(--register-raised, #f2f5f8);border:1px solid var(--register-line, #e2e8ed);border-radius:3px;color:var(--register-text, #405b70)}
          .cd-note{margin:0;font-size:12px;line-height:1.4;white-space:pre-wrap;color:var(--register-text, #233345)}
          .cd-fold{border-top:1px solid var(--register-line, #e5ebf0);padding:6px 0}
          .cd-fold summary{font-size:11px;cursor:pointer;color:var(--register-text, #4e687d);font-weight:500}
          .cd-fold article{padding:5px 0;border-bottom:1px solid var(--register-line, #eef1f4)}
          .cd-fold time{font-size:11px;color:var(--register-muted, #8291a0)}
          .cd-fold p{font-size:11px;line-height:1.4;margin:2px 0;color:var(--register-text, #334c61)}
          .cd-foot{display:flex;justify-content:flex-end;padding:10px 14px;border-top:1px solid var(--register-line, #e6eaef);flex-shrink:0;background:var(--register-surface, #fff)}
          .cd-edit{min-height:27px;padding:4px 12px;font:600 11px/1 "Segoe UI",Arial,sans-serif;background:var(--register-primary, #18334b);border:1px solid var(--register-line, #18334b);border-radius:5px;color:#fff;cursor:pointer}
          .cd-edit:hover{background:var(--register-primary-hover, #294b67)}
          @media(max-width:600px){
            .cd-grid{grid-template-columns:1fr;gap:5px}
            .cd-grid>div{grid-template-columns:120px minmax(0,1fr)}
          }
        </style>
      </div>

      <!-- ═══ Add / Edit Record form ═══════════════════════════════════════ -->
      <div x-show="addOpen" x-cloak
           class="fixed inset-0 z-50 flex items-center justify-center p-4"
           style="background:#10263f78;backdrop-filter:blur(4px)"
           @click.self="closeAddRecord()"
           @keydown.escape.window="addOpen && closeAddRecord()">
        <div class="ar-dialog" @click.stop role="dialog" aria-modal="true" aria-labelledby="ar-title">
          <div class="ar-head">
            <h2 id="ar-title" x-text="editingId ? 'Edit Record' : 'Add Record'"></h2>
            <button type="button" class="ar-close" @click="closeAddRecord()">Close</button>
          </div>

          <form class="ar-body" @submit.prevent="saveAddRecord()">
            <div class="ar-grid ar-grid-3">
              <label class="ar-field"><span>Contact type</span>
                <input type="text" x-model="addForm.contactType" placeholder="Client" list="ar-contact-types" autocomplete="off">
                <datalist id="ar-contact-types">
                  <option value="Client"></option>
                  <option value="Vendor"></option>
                  <option value="Freelancer"></option>
                </datalist>
              </label>
              <label class="ar-field"><span>Company name</span>
                <input type="text" x-model="addForm.company" autocomplete="organization">
              </label>
              <label class="ar-field"><span>Country</span>
                <input type="text" x-model="addForm.country" autocomplete="country-name">
              </label>
            </div>

            <div class="ar-grid ar-grid-3">
              <label class="ar-field"><span>Industry</span>
                <input type="text" x-model="addForm.industry">
              </label>
              <label class="ar-field"><span>Website</span>
                <input type="text" x-model="addForm.website" placeholder="company.com">
              </label>
              <label class="ar-field"><span>Person name</span>
                <input type="text" x-model="addForm.person" autocomplete="name">
              </label>
            </div>

            <div class="ar-grid ar-grid-2">
              <template x-for="(em, ei) in addForm.emails" :key="em.id">
                <label class="ar-field">
                  <span x-text="ei === 0 ? 'Email ID 1' : ('Email ID ' + (ei + 1) + ' (optional)')"></span>
                  <input type="email" x-model="em.value" maxlength="200" :placeholder="ei === 0 ? '' : 'optional'">
                </label>
              </template>
            </div>
            <button type="button" class="ar-link" x-show="addForm.emails.length < 4" @click="addEmailField()">Add email</button>

            <div class="ar-grid ar-grid-3">
              <label class="ar-field"><span>Contact number (optional)</span>
                <input type="text" x-model="addForm.phone" autocomplete="tel">
              </label>
            </div>

            <div class="ar-service" @click.outside="servicePickerOpen=false">
              <button type="button" class="ar-service-btn" @click="servicePickerOpen=!servicePickerOpen">
                <span>Service list</span>
                <span class="ar-service-pill" x-text="addForm.services.length ? (addForm.services.length + ' selected') : 'Select multiple'"></span>
              </button>
              <div class="ar-service-menu" x-show="servicePickerOpen" x-cloak @click.stop>
                <div class="ar-service-cols">
                  <template x-for="grp in serviceGroups" :key="grp[0]">
                    <fieldset>
                      <legend x-text="grp[0]"></legend>
                      <template x-for="svc in grp[1]" :key="svc">
                        <label class="ar-svc">
                          <input type="checkbox" :checked="addForm.services.includes(svc)" @change="toggleService(svc)">
                          <span x-text="svc"></span>
                        </label>
                      </template>
                    </fieldset>
                  </template>
                </div>
              </div>
            </div>

            <label class="ar-check" x-show="!editingId || addForm.contactType === 'Client'">
              <input type="checkbox" x-model="addForm.alsoVendor">
              <span>Can also work as a vendor</span>
            </label>

            <label class="ar-field"><span>Notes</span>
              <textarea x-model="addForm.notes" rows="3"></textarea>
            </label>

            <div>
              <div class="ar-label">Attachments</div>
              <label class="ar-drop">
                <input type="file" multiple class="ar-file"
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.eml,.msg"
                       @change="onAddFiles($event)">
                <span>Drop files here or <b>browse</b></span>
              </label>
              <p class="ar-hint">PDF, Excel, Word, images or email files. Up to 10 files, 10 MB each.</p>
              <p class="ar-hint" x-text="addForm.files.length ? (addForm.files.length + ' file(s) attached') : 'No files attached.'"></p>
            </div>

            <p class="ar-err" x-show="addErr" x-text="addErr"></p>
          </form>

          <div class="ar-foot-wrap">
            <div class="ar-foot">
              <button type="button" class="ar-btn" @click="closeAddRecord()">Cancel</button>
              <button type="button" class="ar-btn ar-btn-primary" @click="saveAddRecord()">Save Record</button>
            </div>
            <div class="ar-history" x-show="editingId" x-cloak>
              <button type="button" class="ar-history-toggle" @click="historyOpen=!historyOpen">
                <span>Previous updates</span>
                <svg class="ar-history-chevron" :class="historyOpen ? 'ar-history-open' : ''" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
              </button>
              <div class="ar-history-body" x-show="historyOpen" x-cloak>
                <template x-for="(item, hi) in addForm.updates" :key="hi">
                  <div class="ar-history-item">
                    <div class="ar-history-meta" x-text="item.when + (item.by ? (' · ' + item.by) : '')"></div>
                    <div class="ar-history-text" x-text="item.text"></div>
                  </div>
                </template>
                <p class="ar-hint" x-show="!addForm.updates.length">No previous updates.</p>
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
          .ar-check{display:flex;align-items:center;gap:8px;font:500 14px/1.2 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);cursor:pointer}
          .ar-check input{width:16px;height:16px;accent-color:#2457c5}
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
            .ar-grid-3,.ar-grid-2,.ar-service-cols{grid-template-columns:1fr}
            .ar-head,.ar-body,.ar-foot,.ar-history-toggle,.ar-history-body{padding-left:14px;padding-right:14px}
          }
        </style>
      </div>

    </div><!-- /sales_team -->

<script>
function salesTeamUi() {
  const EMAIL_RESULT_OPTIONS = [
    { id: 'Not contacted', name: 'Not Emailed' },
    { id: 'Email sent', name: 'Email Sent' },
    { id: 'Response received', name: 'Receive a response' },
    { id: 'No reply yet', name: 'No Response' },
    { id: 'Invalid email', name: 'Invalid Email' },
    { id: 'Opt-Out', name: 'Opt-Out' },
    { id: 'Not interested', name: 'Not Interested' },
    { id: 'Other', name: 'Other( Write Please)' },
  ];
  const RESULT_LABELS = {
    'Not contacted': 'Not Emailed',
    'Email sent': 'Email Sent',
    'No reply yet': 'No Response',
    'Interested': 'Interested',
    'Future India work': 'Future work',
    'Reciprocal partnership': 'Partnership',
    'Ready project': 'Inquiry received',
    'Project won': 'Won',
    'Project lost': 'Lost',
    'Not interested': 'Not Interested',
    'Invalid email': 'Invalid Email',
    'Other': 'Other',
    'Response received': 'Receive a response',
    'Opt-Out': 'Opt-Out',
  };
  const SERVICE_GROUPS = [
    ['Research studies', ['Market Research', 'Quantitative Research', 'Qualitative Research', 'B2B Research']],
    ['Surveys', ['Online Surveys & Panels', 'CATI / Telephone Surveys', 'Face-to-Face / CAPI', 'Mixed-Mode Surveys']],
    ['Qualitative fieldwork', ['Focus Groups', 'In-Depth Interviews', 'Online Research Communities']],
    ['Analysis & reporting', ['Quantitative Analysis', 'Qualitative Analysis', 'Report Writing', 'Dashboards & Visualisation']],
    ['Language & data support', ['Translation & Localisation', 'Data Cleaning', 'Coding & Tabulation']],
  ];

  // Demo seed aligned to Company Register look (10 / 6 / 6 / 0 with duals)
  const seed = [
    { id: 1,  company: 'Oakline Financial Research (Demo)', country: 'India', industry: 'Financial Services', website: 'https://company10.example', email: 'research@company10.example', emails: ['research@company10.example', 'projects@company10.example', 'sales@company10.example', 'operations@company10.example'], person: 'Kavya Rao', phone: '00000 00000', notes: 'Fictional company for previewing the register.', result: 'Project lost', role: 'Client', services: ['Data Cleaning', 'In-Depth Interviews', 'Market Research'], owner: 'Parthiv', foundBy: 'Parthiv', addedOn: '2026-11-18', lastEdited: '2026-11-18', month: '2026-03', alsoVendor: false, files: [], updates: [{ when: '18 Nov 2026', by: 'Parthiv', text: 'Demo company profile prepared for register preview.' }], linkedInquiries: ['India senior business leaders survey (Example)'] },
    { id: 2,  company: 'Coastal Retail Group (Demo)', country: 'Australia', industry: 'Retail & E-commerce', website: 'https://company8.example', email: 'research@company8.example', emails: ['research@company8.example'], person: 'Mia Thompson', phone: '', notes: '', result: 'Not interested', role: 'Client', services: ['Online Surveys & Panels'], owner: 'Rahul Mehta', month: '2026-02', alsoVendor: true, files: [], updates: [{ when: '18 Feb 2026', by: 'Rahul Mehta', text: 'Client replied Not Interested.' }] },
    { id: 3,  company: 'Atlas Mobility Studies (Demo)', country: 'Germany', industry: 'Automotive', website: 'https://company7.example', email: 'research@company7.example', emails: ['research@company7.example', 'ops@company7.example'], person: 'Lukas Weber', phone: '00000 70007', notes: '', result: 'Ready project', role: 'Client', services: ['Market Research'], owner: 'Amit Verma', month: '2026-01', alsoVendor: false, files: [], updates: [{ when: '12 Jan 2026', by: 'Amit Verma', text: 'Inquiry received — ready project.' }] },
    { id: 4,  company: 'Straits Digital Research (Demo)', country: 'Singapore', industry: 'Technology & Software', website: 'https://company6.example', email: 'research@company6.example', emails: ['research@company6.example'], person: 'Wei Ling', phone: '', notes: '', result: 'Reciprocal partnership', role: 'Vendor', services: ['Quantitative Research'], owner: 'Sneha Patil', month: '2025-12', alsoVendor: false, files: [], updates: [{ when: '20 Dec 2025', by: 'Sneha Patil', text: 'Partnership discussion started.' }] },
    { id: 5,  company: 'Brightpath Learning (Demo)', country: 'India', industry: 'Education', website: 'https://company5.example', email: 'research@company5.example', emails: ['research@company5.example'], person: 'Karan Mehta', phone: '', notes: '', result: 'Project won', role: 'Client', services: ['Qualitative Research'], owner: 'Priya Shah', month: '2026-03', alsoVendor: false, files: [], updates: [{ when: '01 Mar 2026', by: 'Priya Shah', text: 'Project Won.' }] },
    { id: 6,  company: 'Harbor Health Insights (Demo)', country: 'United Kingdom', industry: 'Healthcare & Pharmaceuticals', website: 'https://company4.example', email: 'research@company4.example', emails: ['research@company4.example', 'projects@company4.example'], person: 'Emily Clarke', phone: '00000 40004', notes: '', result: 'Future India work', role: 'Vendor', services: ['CATI / Telephone Surveys', 'Market Research'], owner: 'Rahul Mehta', month: '2026-02', alsoVendor: false, files: [], updates: [{ when: '15 Feb 2026', by: 'Rahul Mehta', text: 'Flagged for future India work.' }] },
    { id: 7,  company: 'Nordic Fieldwork AS', country: 'Norway', industry: 'Market Research', website: 'https://nordicfield.example', email: 'partners@nordicfield.example', emails: ['partners@nordicfield.example'], person: 'Ingrid Solberg', phone: '', notes: '', result: 'No reply yet', role: 'Vendor', services: ['Face-to-Face / CAPI'], owner: 'Sneha Patil', month: '2026-01', alsoVendor: false, files: [], updates: [{ when: '28 Jan 2026', by: 'Sneha Patil', text: 'First email sent — awaiting reply.' }] },
    { id: 8,  company: 'Pacific Sample Co', country: 'Australia', industry: 'Market Research', website: 'https://pacificsample.example', email: 'hello@pacificsample.example', emails: ['hello@pacificsample.example'], person: 'Tom Harris', phone: '', notes: '', result: 'Not contacted', role: 'Client', services: ['Online Surveys & Panels'], owner: 'Amit Verma', month: '2025-11', alsoVendor: true, files: [], updates: [] },
    { id: 9,  company: 'Northbridge Fieldwork (Demo)', country: 'United Kingdom', industry: 'Market Research', website: 'https://company2.example', email: 'research@company2.example', emails: ['research@company2.example', 'projects@company2.example', 'sales@company2.example', 'operations@company2.example'], person: 'James Carter', phone: '00000 00000', notes: '', result: 'Email sent', role: 'Vendor', services: ['Market Research', 'Quantitative Research', 'Online Surveys & Panels'], owner: 'Priya Shah', month: '2026-03', alsoVendor: false, files: [], updates: [{ when: '04 Dec 2026', by: 'Priya Shah', text: 'Company profile updated with additional emails and services.' }, { when: '20 Nov 2026', by: 'Rahul Mehta', text: 'Initial vendor record created.' }] },
    { id: 10, company: 'Vista Panel Group (Demo)', country: 'Singapore', industry: 'Market Research', website: 'https://company3.example', email: 'research@company3.example', emails: ['research@company3.example'], person: 'Aisha Tan', phone: '', notes: '', result: 'Not contacted', role: 'Client', services: ['Report Writing'], owner: 'Rahul Mehta', month: '2026-02', alsoVendor: false, files: [], updates: [] },
  ];

  return {
    rows: seed,
    filters: { role: '', country: '', owner: '', result: '', month: '' },
    teamMembers: ['Priya Shah', 'Rahul Mehta', 'Amit Verma', 'Sneha Patil'],
    serviceGroups: SERVICE_GROUPS,
    emailResultOptions: EMAIL_RESULT_OPTIONS,
    resultFilterOptions: [
      ...EMAIL_RESULT_OPTIONS,
      { id: 'Future India work', name: 'Future work' },
      { id: 'Reciprocal partnership', name: 'Partnership' },
      { id: 'Ready project', name: 'Inquiry received' },
      { id: 'Project won', name: 'Won' },
      { id: 'Project lost', name: 'Lost' },
      { id: 'Interested', name: 'Interested' },
    ],
    monthOptions: [
      { v: '2026-03', l: 'Mar 2026' },
      { v: '2026-02', l: 'Feb 2026' },
      { v: '2026-01', l: 'Jan 2026' },
      { v: '2025-12', l: 'Dec 2025' },
      { v: '2025-11', l: 'Nov 2025' },
      { v: '2025-10', l: 'Oct 2025' },
    ],
    resultOpen: false,
    resultErr: '',
    resultForm: { id: null, company: '', result: 'Not contacted', other: '' },
    detailsOpen: false,
    detailsRow: null,
    detailsUpdatesOpen: false,
    detailsInquiriesOpen: false,
    addOpen: false,
    addErr: '',
    editingId: null,
    historyOpen: false,
    servicePickerOpen: false,
    _emailSeq: 1,
    addForm: {
      contactType: 'Client', company: '', country: '', industry: '', website: '', person: '',
      emails: [{ id: 1, value: '' }], phone: '', services: [], alsoVendor: false, notes: '', files: [], updates: [],
    },

    get countryOptions() {
      return [...new Set(this.rows.map(r => r.country).filter(Boolean))].sort();
    },
    isClient(r) { return r.role === 'Client' || !!r.alsoVendor; },
    isVendor(r) { return r.role === 'Vendor' || !!r.alsoVendor; },
    isFreelancer(r) { return r.role === 'Freelancer'; },
    get filteredRows() {
      const f = this.filters;
      return this.rows.filter(r => {
        if (f.role === 'Client' && !this.isClient(r)) return false;
        if (f.role === 'Vendor' && !this.isVendor(r)) return false;
        if (f.role === 'Freelancer' && !this.isFreelancer(r)) return false;
        if (f.country && r.country !== f.country) return false;
        if (f.owner && r.owner !== f.owner) return false;
        if (f.result && r.result !== f.result) return false;
        if (f.month && r.month !== f.month) return false;
        return true;
      });
    },
    get summary() {
      const list = this.filteredRows;
      return {
        companies: list.length,
        clients: list.filter(r => this.isClient(r)).length,
        vendors: list.filter(r => this.isVendor(r)).length,
        freelancers: list.filter(r => this.isFreelancer(r)).length,
      };
    },

    resetFilters() {
      this.filters = { role: '', country: '', owner: '', result: '', month: '' };
    },
    resultLabel(id) {
      return RESULT_LABELS[id] || id || 'Not Emailed';
    },
    resultTone(id) {
      // Match register statusTag tones
      if (['Won', 'Project won', 'Ready project'].includes(id)) return 'cr-tone-green';
      if (['Lost', 'Project lost', 'Not interested', 'Invalid email', 'Opt-Out'].includes(id)) return 'cr-tone-red';
      if (id === 'Future India work') return 'cr-tone-amber';
      if (id === 'Reciprocal partnership' || id === 'Response received' || id === 'Email sent') return 'cr-tone-blue';
      return 'cr-tone-muted';
    },
    websiteHref(w) {
      if (!w) return '#';
      return /^https?:\/\//i.test(w) ? w : ('https://' + w);
    },
    openEmailResult(row) {
      this.resultForm = {
        id: row.id,
        company: row.company,
        result: EMAIL_RESULT_OPTIONS.some(o => o.id === row.result) ? row.result : 'Not contacted',
        other: row.emailResultNote || '',
      };
      this.resultErr = '';
      this.resultOpen = true;
    },
    saveEmailResult() {
      this.resultErr = '';
      if (this.resultForm.result === 'Other' && !String(this.resultForm.other || '').trim()) {
        this.resultErr = 'Please write the result.';
        return;
      }
      const row = this.rows.find(r => r.id === this.resultForm.id);
      if (row) {
        row.result = this.resultForm.result;
        row.emailResultNote = this.resultForm.result === 'Other' ? String(this.resultForm.other).trim() : '';
      }
      this.resultOpen = false;
      if (typeof Alpine !== 'undefined' && this.$root && this.$root.addToast) {
        this.$root.addToast('Email result updated (preview only)');
      }
    },
    detailVal(v) {
      const s = String(v || '').trim();
      return s || 'Not added';
    },
    vendorLabel(row) {
      if (!row) return 'Not added';
      if (row.role === 'Client') return row.alsoVendor ? 'Yes' : 'No';
      return row.role || 'Not added';
    },
    detailEmails(row) {
      if (!row) return ['', '', '', ''];
      const list = Array.isArray(row.emails) && row.emails.length
        ? row.emails.map(e => String(e || '').trim())
        : [String(row.email || '').trim()].filter(Boolean);
      const out = list.slice(0, 4);
      while (out.length < 4) out.push('');
      return out;
    },
    fmtDetailDate(value) {
      if (!value) return 'Not added';
      const raw = String(value);
      if (/^\d{4}-\d{2}$/.test(raw)) {
        const [y, m] = raw.split('-');
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return months[Number(m) - 1] + ' ' + y;
      }
      const d = new Date(raw.slice(0, 10) + 'T00:00:00');
      if (Number.isNaN(d.getTime())) return raw;
      const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      return String(d.getDate()).padStart(2, '0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
    },
    openCompanyDetails(row) {
      this.detailsRow = row;
      this.detailsUpdatesOpen = false;
      this.detailsInquiriesOpen = false;
      this.detailsOpen = true;
    },
    closeCompanyDetails() {
      this.detailsOpen = false;
      this.detailsRow = null;
      this.detailsUpdatesOpen = false;
      this.detailsInquiriesOpen = false;
    },
    editFromDetails() {
      const row = this.detailsRow;
      this.closeCompanyDetails();
      if (row) this.openEditRecord(row);
    },
    blankAddForm() {
      this._emailSeq = 1;
      return {
        contactType: 'Client', company: '', country: '', industry: '', website: '', person: '',
        emails: [{ id: 1, value: '' }], phone: '', services: [], alsoVendor: false, notes: '', files: [], updates: [],
      };
    },
    emailsFromRow(row) {
      const list = Array.isArray(row.emails) && row.emails.length
        ? row.emails.map(e => String(e || '').trim()).filter(Boolean)
        : [String(row.email || '').trim()].filter(Boolean);
      const capped = list.slice(0, 4);
      if (!capped.length) capped.push('');
      this._emailSeq = 0;
      return capped.map(value => {
        this._emailSeq += 1;
        return { id: this._emailSeq, value };
      });
    },
    openAddRecord() {
      this.editingId = null;
      this.historyOpen = false;
      this.addForm = this.blankAddForm();
      this.servicePickerOpen = false;
      this.addErr = '';
      this.addOpen = true;
    },
    openEditRecord(row) {
      this.editingId = row.id;
      this.historyOpen = false;
      this._emailSeq = 0;
      this.addForm = {
        contactType: row.role || 'Client',
        company: row.company || '',
        country: row.country || '',
        industry: row.industry || '',
        website: row.website || '',
        person: row.person || '',
        emails: this.emailsFromRow(row),
        phone: row.phone || '',
        services: [...(row.services || [])],
        alsoVendor: !!row.alsoVendor,
        notes: row.notes || '',
        files: [...(row.files || [])],
        updates: [...(row.updates || [])],
      };
      this.servicePickerOpen = false;
      this.addErr = '';
      this.addOpen = true;
    },
    closeAddRecord() {
      this.addOpen = false;
      this.editingId = null;
      this.historyOpen = false;
      this.servicePickerOpen = false;
      this.addErr = '';
    },
    addEmailField() {
      if (this.addForm.emails.length >= 4) return;
      this._emailSeq += 1;
      this.addForm.emails.push({ id: this._emailSeq, value: '' });
    },
    toggleService(svc) {
      const i = this.addForm.services.indexOf(svc);
      if (i >= 0) this.addForm.services.splice(i, 1);
      else this.addForm.services.push(svc);
    },
    onAddFiles(e) {
      const files = Array.from(e.target.files || []);
      const names = files.slice(0, 10).map(f => f.name);
      this.addForm.files = [...this.addForm.files, ...names].slice(0, 10);
      e.target.value = '';
    },
    fmtUpdateWhen() {
      const d = new Date();
      const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      return String(d.getDate()).padStart(2, '0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
    },
    saveAddRecord() {
      this.addErr = '';
      this.servicePickerOpen = false;
      if (!String(this.addForm.company || '').trim()) {
        this.addErr = 'Company name is required.';
        return;
      }
      const emails = this.addForm.emails.map(e => String(e.value || '').trim()).filter(Boolean).slice(0, 4);
      const email = emails[0] || '';
      const payload = {
        company: String(this.addForm.company).trim(),
        country: String(this.addForm.country || '').trim(),
        industry: String(this.addForm.industry || '').trim(),
        website: String(this.addForm.website || '').trim(),
        email,
        emails,
        role: this.addForm.contactType || 'Client',
        services: [...this.addForm.services],
        alsoVendor: !!this.addForm.alsoVendor,
        person: String(this.addForm.person || '').trim(),
        phone: String(this.addForm.phone || '').trim(),
        notes: String(this.addForm.notes || '').trim(),
        files: [...(this.addForm.files || [])],
      };

      if (this.editingId) {
        const row = this.rows.find(r => r.id === this.editingId);
        if (row) {
          Object.assign(row, payload);
          row.lastEdited = new Date().toLocaleDateString('en-CA');
          const updates = Array.isArray(row.updates) ? row.updates : [];
          updates.unshift({
            when: this.fmtUpdateWhen(),
            by: this.teamMembers[0] || 'Team',
            text: 'Record details updated.',
          });
          row.updates = updates;
        }
        this.closeAddRecord();
        if (this.$root && this.$root.addToast) {
          this.$root.addToast('Record updated (preview only — not saved to server)');
        }
        return;
      }

      const nextId = Math.max(0, ...this.rows.map(r => r.id)) + 1;
      const now = new Date();
      const month = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
      this.rows.unshift({
        id: nextId,
        ...payload,
        result: 'Not contacted',
        owner: this.teamMembers[0] || 'Team',
        month,
        updates: [],
      });
      this.closeAddRecord();
      if (this.$root && this.$root.addToast) {
        this.$root.addToast('Record added (preview only — not saved to server)');
      }
    },
  };
}
</script>
