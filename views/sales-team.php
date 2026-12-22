<?php
/** Company Register — lead statistics, filters, outreach and lead forms. */
?>
    <!-- ── SALES TEAM = Company Register (aligned to Inquiry Register) ───── -->
    <div x-show="view==='sales_team' || view==='vendors'" x-cloak class="register-view min-w-0"
         x-data="salesTeamUi()"
         @sp-open-add-record.window="openAddRecord()"
         style="font-family:'Segoe UI',Arial,sans-serif;color:var(--register-text, #192c40)">

      <div x-show="vendorMode" class="cr-summary" role="group" aria-label="Filtered vendor statistics" aria-live="polite">
        <span><b x-text="summary.companies"></b>Total contacts</span>
        <span><b x-text="summary.vendors"></b>Vendors</span>
        <span><b x-text="summary.freelancers"></b>Freelancers</span>
      </div>

      <div x-show="personalLeads" class="lead-summary" aria-live="polite">
        <span>Leads I shared <b x-text="loading || loadError || !leadRange ? '—' : sharedCount"></b></span>
        <span x-show="!loading && !loadError && leadRange && sharedCount"
              x-text="filters.name.trim() ? leadMatches + ' matching' : 'Showing your latest lead in this period'"></span>
      </div>
      <div class="reg-toolbar">
        <div class="reg-controls" :class="{'reg-vendors': vendorMode}">
          <div class="reg-choice reg-month" x-show="vendorMode">
            <svg aria-hidden="true"><use href="#icon-calendar"/></svg>
            <select x-model="filters.month" aria-label="Month created">
              <option value="">All months</option>
              <template x-for="m in monthOptions" :key="m.v">
                <option :value="m.v" x-text="m.l"></option>
              </template>
            </select>
            <span class="reg-count" aria-live="polite" x-text="filteredRows.length" title="Matching records"></span>
            <svg aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </div>
          <div class="reg-choice lead-period" x-show="!vendorMode">
            <select x-model="filters.period" aria-label="Lead creation period">
              <option value="">All time</option>
              <option value="today">Today</option>
              <option value="yesterday">Yesterday</option>
              <option value="day">Specific day</option>
              <option value="month">Monthly</option>
              <option value="custom">Custom range</option>
            </select>
            <svg aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </div>
          <label class="lead-date" x-show="!vendorMode && filters.period==='month'">Month<input type="month" x-model="filters.leadMonth"></label>
          <label class="lead-date" x-show="!vendorMode && ['day','custom'].includes(filters.period)">
            <span x-text="filters.period==='day' ? 'Date' : 'From'"></span><input type="date" x-model="filters.from">
          </label>
          <label class="lead-date" x-show="!vendorMode && filters.period==='custom'">To<input type="date" x-model="filters.to" :min="filters.from"></label>
          <div class="lead-search-group" :class="{'with-upload': !vendorMode && isAdmin}">
          <div x-show="!vendorMode && isAdmin" x-cloak style="flex:none">
            <input type="file" hidden style="display:none" multiple accept=".xlsx,.csv" x-ref="leadFiles"
                   @change="importLeads($event.target)">
            <button type="button" style="padding:0 12px;white-space:nowrap" :disabled="importing"
                    title="Choose Excel (.xlsx) or CSV files with an Email column"
                    @click="$refs.leadFiles.click()" x-text="importing ? 'Importing…' : 'Upload Excel'">Upload Excel</button>
          </div>
          <div class="reg-search">
            <svg aria-hidden="true"><use href="#icon-search"/></svg>
            <input type="search" x-model="filters.name"
                   :aria-label="vendorMode ? 'Search vendors by company, contact, email, country or website' : (personalLeads ? 'Search my leads by email or domain' : 'Search company, contact, email or domain')"
                   :placeholder="vendorMode ? 'Search vendors by name, email, country or website…' : (personalLeads ? 'Email or @surveypacific.com' : 'Company, contact, email or @domain…')">
          </div>
          </div>
          <div class="reg-choice" x-show="!personalLeads">
            <select x-model="filters.creator" aria-label="Created by and record count">
              <option value="">All creators</option>
              <template x-for="c in creatorCounts" :key="c.id">
                <option :value="c.id" x-text="c.name + ' (' + c.count + ')'"></option>
              </template>
            </select>
            <svg aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </div>
          <div class="reg-choice" x-show="!vendorMode && !personalLeads">
            <select x-model="filters.result" aria-label="Email result">
              <option value="">All results</option>
              <template x-for="r in emailResultOptions" :key="r.id">
                <option :value="r.id" x-text="r.name"></option>
              </template>
            </select>
            <svg aria-hidden="true"><use href="#icon-chevron-down"/></svg>
          </div>
          <div class="reg-reset"><button type="button" @click="resetFilters()">Reset</button></div>
          <small x-show="!vendorMode && !leadRange" role="alert">Choose a valid date or range.</small>
        </div>
        <div x-show="!vendorMode && importNotice" x-cloak role="status" style="padding:10px 4px;font-size:13px" x-text="importNotice"></div>
      </div>

      <!-- Table wrap (register-scroll Excel look) -->
      <div x-ref="leadTable" class="cr-table-wrap sp-hscroll overflow-x-auto">
        <table class="cr-table">
          <thead>
            <tr>
              <th scope="col" style="width:28%">Company Name</th>
              <th scope="col" style="width:24%">Website URL</th>
              <th scope="col">Primary Email</th>
              <th x-show="!vendorMode" scope="col" style="width:18%">Email Result</th>
              <th x-show="vendorMode" scope="col" style="width:150px">Verification</th>
            </tr>
          </thead>
          <tbody>
            <template x-for="row in filteredRows" :key="row.id">
              <tr>
                <td><button type="button" class="cr-company" @click="openCompanyDetails(row)" x-text="row.company"></button></td>
                <td :title="row.website">
                  <a x-show="row.website" :href="websiteHref(row.website)" target="_blank" rel="noopener noreferrer" class="cr-link" x-text="row.website"></a>
                  <span x-show="!row.website">—</span>
                </td>
                <td :title="row.email" x-text="row.email || '—'"></td>
                <td x-show="!vendorMode">
                  <button type="button" @click="openEmailResult(row)" class="cr-result" :class="resultTone(row.result)" x-text="resultLabel(row.result)"></button>
                </td>
                <td x-show="vendorMode" aria-live="polite">
                  <span x-show="row.verified" class="cr-verified">✓ Verified</span>
                  <button type="button" x-show="!row.verified && row.canVerify" class="cr-verify"
                          :disabled="row.verifying" @click="verifyVendor(row)"
                          :aria-label="'Mark as Verified: ' + row.company"
                          x-text="row.verifying ? 'Saving…' : 'Mark as Verified'"></button>
                  <span x-show="!row.verified && !row.canVerify" class="cr-muted">Unverified</span>
                </td>
              </tr>
            </template>
            <tr x-show="filteredRows.length===0">
              <td colspan="4" class="cr-empty" x-text="loading ? 'Loading…' : (loadError || (personalLeads ? (filters.name.trim() ? 'No matches. Enter a full email or @domain.com.' : 'No leads shared in this period.') : ((!vendorMode || registerRows.length) ? 'No records match these filters.' : (vendorMode ? 'No vendors yet. Use Add Vendor to create one.' : 'No companies yet. Use Add Lead to create one.'))))"></td>
            </tr>
          </tbody>
        </table>
      </div>

      <nav class="lead-pages" x-show="!vendorMode && !loadError && leadMatches > 0" aria-label="Lead pages">
        <span aria-live="polite" x-text="(1 + (leadPage-1)*pageSize) + ' - ' + Math.min(leadPage*pageSize,leadMatches) + ' of ' + leadMatches.toLocaleString()"></span>
        <div x-show="leadPages > 1">
          <button type="button" :disabled="loading || leadPage <= 1" @click="goToPage(leadPage-1)">Previous</button>
          <label>Page <input type="number" min="1" :max="leadPages" :value="leadPage" :disabled="loading"
            @change="goToPage($event.target.value); $event.target.value=leadPage" @keydown.enter.prevent="$event.target.blur()">
            of <span x-text="leadPages"></span></label>
          <button type="button" :disabled="loading || leadPage >= leadPages" @click="goToPage(leadPage+1)">Next</button>
        </div>
      </nav>

      <style>
        .lead-pages,.lead-pages>div{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
        .lead-pages{justify-content:space-between;margin:12px 0;font-size:13px;color:var(--register-text,#172c43)}
        .lead-pages :is(button,input){border:1px solid var(--register-line,#d6dde6);border-radius:6px;background:var(--register-surface,#fff);padding:6px 9px;color:inherit}
        .lead-pages input{width:64px;text-align:center;padding-inline:3px}
        .lead-pages button:disabled{opacity:.45;cursor:default}
        .lead-pages button:enabled:hover{border-color:currentColor}
        /* Exact tokens from Inquiry Register company view */

        .lead-search-group{display:contents}
        .lead-search-group.with-upload{display:flex;align-items:center;gap:8px;flex:1 1 335px;min-width:0}
        .lead-search-group.with-upload .reg-search{order:0;flex:1 1 auto}
        @container (max-width:820px){
          .lead-search-group.with-upload{order:-1;flex-basis:100%;grid-column:1/-1}
        }
        .lead-summary,.lead-summary>span,.reg-controls .lead-date{display:flex;align-items:center;gap:8px}
        .lead-summary{flex-wrap:wrap;gap:6px 16px;margin-bottom:10px;color:var(--register-muted,#52667a);font-size:12px}
        .lead-summary>span:first-child{font-size:14px;font-weight:600;color:var(--register-text,#172c43)}
        .lead-summary b{padding:2px 9px;border-radius:20px;background:var(--register-surface,#fff);border:1px solid var(--register-line,#d6dde6);font-variant-numeric:tabular-nums}
        .reg-controls .lead-date{font-size:12px;font-weight:600;color:var(--reg-muted);min-width:0}
        .reg-controls .lead-date input{padding:0 8px;width:auto;max-width:100%;color-scheme:inherit}
        @container (max-width:560px){
          .reg-controls .lead-date{flex-direction:column;align-items:stretch;gap:4px}
          .reg-controls .lead-period{grid-column:1/-1}
        }
        .cr-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1px;background:var(--register-line,#e2e8ef);border:1px solid var(--register-line,#e2e8ef);border-radius:12px;overflow:hidden;margin-bottom:18px}
        .cr-summary>span{display:flex;align-items:center;flex-wrap:wrap;gap:10px;padding:16px 18px;font-size:13px;color:var(--register-muted,#52667a);background:var(--register-surface,#fff)}
        .cr-summary b{font-size:24px;font-weight:600;line-height:1;color:var(--register-text,#172c43);font-variant-numeric:tabular-nums}
        .cr-filter.cr-search{flex:1 1 250px;min-width:0;max-width:360px;cursor:text}
        .cr-filter{flex:0 0 auto;width:auto;max-width:100%;min-height:30px;padding:3px 8px;font:500 12px/1.5 "Segoe UI",Arial,sans-serif;color:var(--register-text, #192c40);background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:5px;cursor:pointer}
        .cr-filter:focus{outline:2px solid var(--register-focus, #adc2ee);outline-offset:1px}

        .cr-table-wrap{border:1px solid var(--register-line, #bcc7c0);border-top:2px solid var(--register-green, #217346);border-radius:0;box-shadow:none;background:var(--register-surface, #fff)}
        .cr-table{width:100%;min-width:620px;border-collapse:collapse;table-layout:fixed;font-size:12px;font-family:"Segoe UI",Arial,sans-serif}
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
        .cr-verify,.cr-verified{display:inline-flex;align-items:center;border-radius:5px;padding:3px 9px;font:600 12px/18px "Segoe UI",Arial,sans-serif}
        .cr-verify{background:#155bc1;color:#fff;border:0;cursor:pointer}
        .cr-verify:hover{background:#10499d}
        .cr-verify:disabled{opacity:.7;cursor:wait}
        .cr-verified{background:#dcfce7;color:#166534}
        .dark-mode .cr-verified{background:#143e34;color:#83edc0}
        .cr-tone-red{color:var(--register-red, #a3373b)}
        .cr-tone-amber{color:var(--register-amber, #8c621c)}
        .cr-tone-blue{color:var(--register-link, #245f99)}
        .cr-tone-muted{color:var(--register-muted, #6a7685)}
        @media(max-width:720px){
          .cr-summary>span{padding:10px 4px;gap:6px;flex-direction:column;justify-content:center;font-size:12px;text-align:center}
          .cr-filter.cr-search{flex-basis:100%;max-width:100%}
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
              <div><span>Contact type *</span><p x-text="contactTypeLabel(detailsRow?.role)"></p></div>
              <div><span>Can also work as vendor</span><p x-text="vendorLabel(detailsRow)"></p></div>
              <div><span>Contact number</span><p x-text="detailVal(detailsRow?.phone)"></p></div>
            </div>

            <section class="cd-section">
              <h4>Website URL</h4>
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
        <div class="ar-dialog register-entry-dialog" @click.stop role="dialog" aria-modal="true" aria-labelledby="ar-title">
          <div class="ar-head register-entry-head">
            <h2 id="ar-title" x-text="editingId ? 'Edit Record' : (vendorMode ? 'Add Vendor' : 'Add Lead')"></h2>
            <button type="button" class="ar-close register-entry-close" aria-label="Close form" @click="closeAddRecord()">✕</button>
          </div>

          <form id="sales-record-form" class="ar-body" @submit.prevent="saveAddRecord()">
            <template x-if="vendorMode && !editingId">
              <div class="ar-grid ar-grid-2">
                <label class="ar-field"><span>Contact type *</span>
                  <select x-model="addForm.contactType" required>
                    <option value="Vendor">Vendor</option>
                    <option value="Freelancer">Freelance</option>
                  </select>
                </label>
                <label class="ar-field"><span>Country</span>
                  <input type="text" x-model="addForm.country" list="vendor-countries" maxlength="100" autocomplete="country-name" placeholder="Select or type a country">
                  <datalist id="vendor-countries">
                    <template x-for="country in countryChoices" :key="country"><option :value="country"></option></template>
                  </datalist>
                </label>
              </div>
            </template>
            <div class="ar-grid ar-grid-2">
              <label class="ar-field"><span>Company name *</span>
                <input type="text" x-model="addForm.company" required maxlength="150" autocomplete="organization">
              </label>
              <label class="ar-field"><span>Website URL<span x-show="!editingId"> *</span></span>
                <input :type="!editingId && !vendorMode ? 'url' : 'text'" inputmode="url" autocomplete="url" :required="!editingId" maxlength="255" x-model="addForm.website" :placeholder="vendorMode ? 'company.com' : 'https://company.com'">
              </label>
            </div>

            <div class="ar-grid ar-grid-2">
              <template x-for="(em, ei) in addForm.emails" :key="em.id">
                <label class="ar-field">
                  <span x-text="ei === 0 ? 'Primary email *' : (ei === 1 ? 'Secondary email (optional)' : 'Email ID ' + (ei + 1))"></span>
                  <input type="email" x-model="em.value" :required="ei === 0" maxlength="150" :placeholder="ei === 0 ? '' : 'optional'">
                </label>
              </template>
            </div>
            <p class="ar-hint">Each email address must be unique across leads, vendors and freelancers.</p>
            <template x-if="editingId">
              <div>
                <div class="ar-grid ar-grid-3">
              <label class="ar-field"><span>Contact type</span>
                <select x-model="addForm.contactType" required>
                  <option value="Client">Client</option>
                  <option value="Vendor">Vendor</option>
                  <option value="Freelancer">Freelance</option>
                </select>
              </label>
              <label class="ar-field"><span>Country</span>
                <input type="text" x-model="addForm.country" list="sales-record-countries" autocomplete="country-name" placeholder="Select or type a country">
                <datalist id="sales-record-countries">
                  <template x-for="country in countryChoices" :key="country">
                    <option :value="country"></option>
                  </template>
                </datalist>
              </label>
              <label class="ar-field"><span>Industry</span>
                <input type="text" x-model="addForm.industry" list="sales-record-industries" maxlength="120" placeholder="Select or add an industry">
                <datalist id="sales-record-industries">
                  <template x-for="industry in industryChoices" :key="industry">
                    <option :value="industry"></option>
                  </template>
                </datalist>
                <span role="status" x-show="industryChoicesError" x-text="industryChoicesError"></span>
              </label>
                </div>
              </div>
            </template>
            <button type="button" class="ar-link" x-show="(editingId || vendorMode) && addForm.emails.length < 4" @click="addEmailField()">Add email (up to 4)</button>

            <div class="ar-grid ar-grid-3" x-show="editingId">
              <label class="ar-field"><span>Contact number (optional)</span>
                <input type="text" x-model="addForm.phone" autocomplete="tel">
              </label>
            </div>

            <div class="ar-service" x-show="editingId || vendorMode" @click.outside="servicePickerOpen=false">
              <button type="button" class="ar-service-btn" :aria-expanded="servicePickerOpen" @click="servicePickerOpen=!servicePickerOpen">
                <span>Service list</span>
                <span class="ar-service-pill" x-text="addForm.services.length ? (addForm.services.length + ' selected') : 'Select multiple'"></span>
              </button>
              <div class="ar-service-menu" x-show="servicePickerOpen" x-cloak @click.stop>
                <input type="search" x-model="serviceSearch" aria-label="Search services" placeholder="Search services"
                       class="cr-filter cr-search w-full mb-2" @keydown.enter.prevent>
                <p x-show="!matchingServices.length" class="text-xs">No matching services.</p>
                <div class="ar-service-cols">
                  <template x-for="grp in matchingServices" :key="grp[0]">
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

            <label class="ar-field" x-show="editingId || vendorMode">
              <span>Other services (optional, separate with commas)</span>
              <input type="text" x-model="addForm.otherServices">
            </label>

            <label class="ar-check" x-show="editingId && addForm.contactType === 'Client'">
              <input type="checkbox" x-model="addForm.alsoVendor">
              <span>Can also work as a vendor</span>
            </label>

            <label class="ar-field" x-show="editingId"><span>Notes</span>
              <textarea x-model="addForm.notes" rows="3"></textarea>
            </label>

            <div x-show="editingId || vendorMode">
              <div class="ar-label" x-text="editingId ? 'Attachments' : 'Attachment (optional)'"></div>
              <label class="ar-drop">
                <input type="file" :multiple="!!editingId" class="ar-file"
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.eml,.msg"
                       @change="onAddFiles($event)">
                <span>Drop here or <b>browse</b></span>
              </label>
              <p class="ar-hint">PDF, Excel, Word, images or email files. <span x-text="editingId ? 'Up to 10 files, 10 MB each.' : 'One file up to 10 MB.'"></span></p>
              <p class="ar-hint" x-text="addForm.files.join(', ') || 'No files attached.'"></p>
              <button type="button" class="ar-link" x-show="!editingId && addForm.pendingFiles.length" @click="addForm.files=[]; addForm.pendingFiles=[]">Clear selection</button>
            </div>
          </form>

          <div class="ar-foot-wrap">
            <div class="ar-foot register-entry-footer">
              <p class="ar-err" role="alert" x-show="addErr" x-text="addErr"></p>
              <button type="button" class="ar-btn" @click="closeAddRecord()">Cancel</button>
              <button type="submit" form="sales-record-form" class="ar-btn ar-btn-primary register-entry-save" :disabled="saving" x-text="vendorMode && !editingId ? 'Add Vendor' : 'Save Record'"></button>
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
          .ar-service-menu{margin-top:4px;background:var(--register-surface, #fff);border:1px solid var(--register-line, #d6dde6);border-radius:8px;padding:12px}
          .ar-service-cols{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px;max-height:40vh;overflow:auto}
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
    { id: 'Opt-Out', name: 'Opt-Out' },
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
  // ISO 3166-1 region codes. DisplayNames supplies the English labels.
  const COUNTRY_CODES = (
    'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ ' +
    'CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR ' +
    'GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP ' +
    'KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ ' +
    'NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW ' +
    'SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ ' +
    'UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW'
  ).split(' ');
  const regionNames = typeof Intl.DisplayNames === 'function' ? new Intl.DisplayNames(['en'], { type: 'region' }) : null;
  const COUNTRY_NAMES = regionNames ? COUNTRY_CODES.map(code => regionNames.of(code)) : [];

  const SERVICE_GROUPS = [
    ["Research studies", ["Market Research", "Quantitative Research", "Qualitative Research", "Social & Public Research", "Environmental Research", "Brand Research", "Customer Experience Research", "B2B Research"]],
    ["Planning & design", ["Research Design", "Questionnaire Design", "Sample Planning", "Desk Research", "Screener Design", "Discussion Guide Design", "Pilot Studies", "Quota Planning"]],
    ["Surveys", ["Online Surveys & Panels", "CATI / Telephone Surveys", "Face-to-Face / CAPI", "Mixed-Mode Surveys", "Intercept Surveys", "Longitudinal Surveys", "Employee Surveys", "Customer Satisfaction Surveys"]],
    ["Qualitative fieldwork", ["Focus Groups", "In-Depth Interviews", "Diary Studies", "Ethnography & Observation", "Online Research Communities", "Online Focus Groups", "Shop-Along Interviews", "Home Visits"]],
    ["Recruitment & operations", ["Participant Recruitment", "Consumer Recruitment", "B2B Recruitment", "Healthcare Recruitment", "Specialist Audience Recruitment", "Respondent Verification", "Interview Scheduling", "Incentive Management"]],
    ["Product & retail", ["Product Testing", "Concept Testing", "Packaging Testing", "Central Location Testing", "Home Use Testing", "Sensory Testing", "Mystery Shopping", "Retail Audits"]],
    ["UX & digital research", ["UX / Usability Testing", "Remote Usability Testing", "Moderated Usability Testing", "Unmoderated Usability Testing", "Prototype Testing", "Website & App Research", "Customer Journey Research", "Accessibility Research"]],
    ["Survey programming", ["Survey Programming", "Questionnaire Scripting", "Complex Routing", "Survey Quota Setup", "Survey Hosting", "Mobile Survey Design", "Survey Testing & QA", "Data Export Setup"]],
    ["Language & data support", ["Translation & Localisation", "Transcription", "Interpretation", "Back Translation", "Data Cleaning", "Coding & Tabulation", "Open-Ended Coding", "Survey Weighting"]],
    ["Analysis & reporting", ["Quantitative Analysis", "Qualitative Analysis", "Report Writing", "Dashboards & Visualisation", "Social Listening", "Statistical Analysis", "Research Presentations", "Multi-Country Coordination"]],
  ];
  const STANDARD_SERVICES = new Set(SERVICE_GROUPS.flatMap(([, services]) => services));

  return {
    rows: [],
    loading: false,
    loadError: '',
    saving: false,
    filters: { name: '', creator: '', result: '', month: '', period:'', from:'', to:'', leadMonth:'' },
    leadPage: 1, leadPages: 1, pageSize: 25, leadMatches: 0, leadCreators: [],
    sharedCount: 0, requestId: 0, searchTimer: null, lastLeadQuery: null,
    importing: false, importNotice: '',
    async importLeads(input) {
      const files = Array.from(input.files);
      input.value = '';
      if (this.importing || !files.length || this.vendorMode || !this.isAdmin) return;
      if (files.length > 5 || files.reduce((sum, f) => sum + f.size, 0) > 5242880) {
        this.importNotice = 'Choose up to 5 files, 5 MB total.';
        return;
      }
      if (!confirm('Import email addresses from ' + files.length + ' file(s)?\n\nUse an Email column on the first sheet. Duplicates and common personal email providers are skipped. New companies use the email domain and are marked “Email sent”. No messages will be sent.')) return;
      this.importing = true;
      this.importNotice = 'Checking email addresses against the register…';
      try {
        const body = new FormData();
        body.append('action', 'import_leads');
        files.forEach(file => body.append('leads[]', file));
        const response = await fetch('api/companies.php', {method:'POST', headers:spHeaders(false), body});
        const result = await response.json();
        if (!result.ok) {
          this.importNotice = result.message || 'Unable to import the selected files.';
          return;
        }
        const s = result.data;
        this.importNotice = s.added + ' of ' + s.total + ' emails added · ' + s.companies + ' new companies · ' +
          s.duplicates + ' duplicates · ' + s.invalid + ' invalid · ' + s.personal + ' personal · ' + s.unmatched + ' unmatched or full';
        await this.reload(1);
      } catch {
        this.importNotice = 'Could not confirm the import. Refresh the register before retrying.';
      } finally {
        this.importing = false;
      }
    },
    serviceGroups: SERVICE_GROUPS,
    serviceSearch: '',
    get matchingServices() {
      const query = this.serviceSearch.trim().toLowerCase();
      if (!query) return this.serviceGroups;
      return this.serviceGroups.map(([group, services]) => [
        group, services.filter(service => (group + ' ' + service).toLowerCase().includes(query))
      ]).filter(([, services]) => services.length);
    },
    emailResultOptions: EMAIL_RESULT_OPTIONS,
    resultOpen: false,
    resultErr: '',
    resultForm: { id: null, company: '', result: 'Email sent' },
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
      emails: [{ id: 1, value: '' }], phone: '', services: [], otherServices: '', alsoVendor: false, notes: '',
      files: [], pendingFiles: [], updates: [],
    },

    init() {
      this.resetFilters();
      this.$watch('filters', () => {
        if (this.view !== 'sales_team') return;
        if (this.lastLeadQuery === JSON.stringify(this.filters)) return;
        this.lastLeadQuery = null;
        this.leadPage = 1;
        this.leadMatches = 0;
        clearTimeout(this.searchTimer);
        this.requestId++;
        this.rows = [];
        this.loading = true;
        this.searchTimer = setTimeout(() => this.reload(), 250);
      });
      this.$watch('servicePickerOpen', open => { if (!open) this.serviceSearch = ''; });
      // Parent spApp exposes `view` on the Alpine scope chain (not $root — that is the DOM node).
      this.$watch('view', page => {
        clearTimeout(this.searchTimer);
        this.requestId++;
        this.rows = [];
        this.addOpen = this.detailsOpen = this.resultOpen = false;
        if (page === 'sales_team' || page === 'vendors') {
          this.resetFilters();
          this.reload();
        }
      });
      if (this.view === 'sales_team' || this.vendorMode) this.reload();
    },

    get vendorMode() { return this.view === 'vendors'; },
    get personalLeads() { return this.view === 'sales_team' && !this.isAdmin; },
    get leadRange() {
      const f = this.filters;
      if (!f.period) return {from:'', to:''};
      if (f.period === 'today') return {from:this.todayStr, to:this.todayStr};
      if (f.period === 'yesterday') {
        const day = new Date(this.todayStr + 'T00:00:00Z');
        day.setUTCDate(day.getUTCDate()-1);
        const date = day.toISOString().slice(0,10);
        return {from:date, to:date};
      }
      if (f.period === 'month') {
        if (!f.leadMonth) return null;
        const [y,m] = f.leadMonth.split('-').map(Number);
        return {from:f.leadMonth+'-01', to:new Date(Date.UTC(y,m,0)).toISOString().slice(0,10)};
      }
      const to = f.period === 'day' ? f.from : f.to;
      return f.from && to && f.from <= to ? {from:f.from, to} : null;
    },
    get registerRows() {
      return this.vendorMode
        ? this.rows.filter(r => r.role === 'Vendor' || r.role === 'Freelancer' || r.alsoVendor)
        : this.rows;
    },
    get monthOptions() {
      const set = new Set(this.registerRows.map(r => r.month).filter(Boolean));
      return [...set].sort().reverse().map(v => {
        const [y, m] = v.split('-');
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return { v, l: (months[Number(m) - 1] || m) + ' ' + y };
      });
    },
    industryChoices: [],
    industryChoicesError: '',
    async loadIndustryChoices() {
      this.industryChoicesError = '';
      try {
        const response = await this.api('industries', {});
        if (!response.ok || !Array.isArray(response.data)) throw new Error('Industry lookup failed');
        this.industryChoices = response.data;
      } catch (_) {
        this.industryChoicesError = 'Industry suggestions could not load. You can still type an industry.';
      }
    },
    get countryChoices() {
      return [...new Set([...COUNTRY_NAMES, ...this.countryOptions])]
        .sort((a, b) => a.localeCompare(b, 'en'));
    },
    get countryOptions() {
      return [...new Set(this.rows.map(r => r.country).filter(Boolean))].sort();
    },
    // Keep all creator choices available when one creator is selected.
    get creatorRows() {
      const f = this.filters;
      const name = f.name.trim().toLowerCase();
      return this.registerRows.filter(r => {
        if (name && ![r.company, r.person, r.email, r.secondaryEmail, r.country, r.website]
            .some(value => (value || '').toLowerCase().includes(name))) return false;
        if (f.result && r.result !== f.result) return false;
        if (f.month && r.month !== f.month) return false;
        return true;
      });
    },
    get creatorCounts() {
      if (!this.vendorMode) return this.leadCreators;
      const counts = new Map();
      for (const row of this.registerRows) {
        const id = row.creatorId;
        if (!counts.has(id)) counts.set(id, {id, name: row.foundBy || 'Unknown creator', count: 0});
      }
      for (const row of this.creatorRows) counts.get(row.creatorId).count++;
      return [...counts.values()].sort((a,b) => b.count - a.count || a.name.localeCompare(b.name));
    },
    get filteredRows() {
      if (!this.vendorMode) return this.rows;
      const id = this.filters.creator;
      return id ? this.creatorRows.filter(row => row.creatorId === id) : this.creatorRows;
    },
    get summary() {
      const list = this.filteredRows;
      return {
        companies: list.length,
        clients: this.vendorMode ? 0 : list.filter(r => r.role === 'Client').length,
        vendors: list.filter(r => r.role === 'Vendor' || (this.vendorMode && r.role === 'Client' && r.alsoVendor)).length,
        freelancers: list.filter(r => r.role === 'Freelancer').length,
      };
    },

    toast(msg, type) {
      if (this.addToast) this.addToast(msg, type || 'success');
    },
    async api(action, body) {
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
    async verifyVendor(row) {
      if (!this.vendorMode || !row.canVerify || row.verified || row.verifying) return;
      row.verifying = true;
      try {
        const response = await this.api('verify_vendor', {id:row.id});
        if (!response.ok || !response.vendor_verified) {
          this.toast(response.message || 'Could not verify this vendor.', 'error');
          return;
        }
        row.verified = true;
        const current = this.rows.find(item => item.id === row.id);
        if (current) current.verified = true;
      } catch (_) {
        this.toast('Could not verify this vendor. Please try again.', 'error');
      } finally {
        row.verifying = false;
      }
    },
    mapListRow(c) {
      const created = String(c.created_at || '').slice(0, 10);
      return {
        id: c.id,
        code: c.code || '',
        company: c.company_name,
        verified: !!c.vendor_verified,
        canVerify: !!c.can_verify_vendor,
        verifying: false,
        country: c.country || '',
        industry: c.industry || '',
        website: c.website || '',
        email: c.primary_email || '',
        secondaryEmail: c.secondary_email || '',
        emails: c.emails || (c.primary_email ? [c.primary_email] : []),
        result: c.outreach_result || 'Not contacted',
        role: c.contact_role || 'Client',
        alsoVendor: !!c.also_vendor,
        owner: c.handled_by_name || c.created_by_name || '',
        foundBy: c.created_by_name || '',
        creatorId: String(c.created_by_account_id || c.created_by_name || 'unknown'),
        person: c.contact_person || '',
        phone: c.phone || '',
        notes: c.notes || '',
        services: c.services || [],
        files: (c.files || []).map(f => f.name || f),
        fileRows: c.files || [],
        updates: (c.updates || []).map(u => ({ when: u.when, by: u.by, text: u.text })),
        linkedInquiries: c.linked_inquiries || [],
        addedOn: created,
        lastEdited: String(c.updated_at || '').slice(0, 10),
        month: created ? created.slice(0, 7) : '',
      };
    },
    mapDetail(c) {
      const row = this.mapListRow(c);
      row.emails = c.emails || [];
      row.services = c.services || [];
      row.files = (c.files || []).map(f => f.name || f);
      row.fileRows = c.files || [];
      row.updates = (c.updates || []).map(u => ({ when: u.when, by: u.by, text: u.text }));
      row.person = c.contact_person || '';
      row.phone = c.phone || '';
      row.notes = c.notes || '';
      return row;
    },
    async goToPage(value) {
      const page = Math.max(1, Math.min(this.leadPages, Math.trunc(Number(value)) || 1));
      if (this.loading || page === this.leadPage) return;
      await this.reload(page);
      const table = this.$refs.leadTable;
      if (table) {
        table.scrollTop = 0;
        if (table.getBoundingClientRect().top < 0) table.scrollIntoView({block:'start'});
      }
    },
    async reload(page = this.leadPage) {
      clearTimeout(this.searchTimer);
      const seq = ++this.requestId;
      const personal = this.personalLeads;
      const vendor = this.vendorMode;
      this.lastLeadQuery = !vendor ? JSON.stringify(this.filters) : null;
      this.loading = true;
      this.loadError = '';
      try {
        if (!vendor && !this.leadRange) {
          this.sharedCount = 0;
          this.rows = [];
          return;
        }
        const d = vendor
          ? await this.api('list', {role:'vendor_register'})
          : await this.api(personal ? 'my_leads' : 'lead_page', {
              page, email:this.filters.name.trim(), ...this.leadRange,
              creator:this.filters.creator, result:this.filters.result
            });
        if (seq !== this.requestId) return;
        if (!d.ok) {
          this.loadError = d.message || 'Could not load companies.';
          this.rows = [];
          return;
        }
        this.sharedCount = personal ? d.data.total : 0;
        if (!vendor) {
          this.leadPage = d.data.page;
          this.leadPages = d.data.pages;
          this.pageSize = d.data.size;
          this.leadMatches = d.data.matches;
          this.leadCreators = d.data.creators || [];
        }
        this.rows = (vendor ? d.data : d.data.rows).map(c => this.mapListRow(c));
      } catch (e) {
        if (seq !== this.requestId) return;
        this.loadError = 'Could not load companies.';
        this.rows = [];
      } finally {
        if (seq === this.requestId) this.loading = false;
      }
    },
    resetFilters() {
      this.leadPage = 1;
      this.lastLeadQuery = null;
      const today = this.todayStr || '';
      this.filters = { name: '', creator: '', result: '', month: '', period:'', from:today, to:today, leadMonth:today.slice(0,7) };
    },
    resultLabel(id) { return RESULT_LABELS[id] || id || 'Not Emailed'; },
    resultTone(id) {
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
        result: EMAIL_RESULT_OPTIONS.some(o => o.id === row.result) ? row.result : 'Email sent',
      };
      this.resultErr = '';
      this.resultOpen = true;
    },
    async saveEmailResult() {
      this.resultErr = '';
      this.saving = true;
      try {
        const d = await this.api('outreach', {
          id: this.resultForm.id,
          result: this.resultForm.result,
        });
        if (!d.ok) {
          this.resultErr = d.message || 'Could not save result.';
          return;
        }
        const row = this.rows.find(r => r.id === this.resultForm.id);
        if (row) row.result = d.outreach_result;
        this.resultOpen = false;
        if (this.filters.result) await this.reload();
        this.toast('Email result updated');
      } finally {
        this.saving = false;
      }
    },
    detailVal(v) {
      const s = String(v || '').trim();
      return s || 'Not added';
    },
    contactTypeLabel(v) {
      const s = String(v || '').trim();
      if (!s) return 'Not added';
      return s === 'Freelancer' ? 'Freelance' : s;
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
    async openCompanyDetails(row) {
      this.detailsOpen = true;
      this.detailsUpdatesOpen = false;
      this.detailsInquiriesOpen = false;
      this.detailsRow = row;
      const d = await this.api('detail', { id: row.id });
      if (d.ok && d.data) {
        this.detailsRow = this.mapDetail(d.data);
        const i = this.rows.findIndex(r => r.id === row.id);
        if (i >= 0) this.rows[i] = { ...this.rows[i], ...this.detailsRow };
      }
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
      this._emailSeq = this.vendorMode ? 1 : 2;
      return {
        contactType: this.vendorMode ? 'Vendor' : 'Client', company: '', country: '', industry: '', website: '', person: '',
        emails: Array.from({length: this._emailSeq}, (_, i) => ({id:i+1, value:''})), phone: '', services: [], otherServices: '', alsoVendor: false, notes: '',
        files: [], pendingFiles: [], updates: [],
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
    async openEditRecord(row) {
      void this.loadIndustryChoices();
      this.editingId = row.id;
      this.historyOpen = false;
      this.addErr = '';
      this.servicePickerOpen = false;
      this.addOpen = true;
      const d = await this.api('detail', { id: row.id });
      const src = (d.ok && d.data) ? this.mapDetail(d.data) : row;
      this.addForm = {
        contactType: src.role || 'Client',
        company: src.company || '',
        country: src.country || '',
        industry: src.industry || '',
        website: src.website || '',
        person: src.person || '',
        emails: this.emailsFromRow(src),
        phone: src.phone || '',
        services: (src.services || []).filter(name => STANDARD_SERVICES.has(name)),
        otherServices: (src.services || []).filter(name => !STANDARD_SERVICES.has(name)).join(', '),
        alsoVendor: !!src.alsoVendor,
        notes: src.notes || '',
        files: [...(src.files || [])],
        pendingFiles: [],
        updates: [...(src.updates || [])],
      };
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
      if (!files.length) return;
      e.target.value = '';
      if (!this.editingId && this.vendorMode) {
        if (files.length !== 1 || files[0].size > 10 * 1024 * 1024) {
          this.addErr = 'Choose one attachment up to 10 MB.';
          return;
        }
        this.addErr = '';
        this.addForm.pendingFiles = [];
        this.addForm.files = [];
      }
      const room = 10 - this.addForm.files.length;
      files.slice(0, Math.max(0, room)).forEach(f => {
        this.addForm.pendingFiles.push(f);
        this.addForm.files.push(f.name);
      });
    },
    async saveAddRecord() {
      if (this.saving) return;
      this.addErr = '';
      this.servicePickerOpen = false;
      if (!String(this.addForm.company || '').trim()) {
        this.addErr = 'Company name is required.';
        return;
      }
      if (!this.editingId && !this.addForm.website.trim()) {
        this.addErr = 'Website URL is required.';
        return;
      }
      if (!this.editingId && !this.vendorMode && !this.addForm.website.trim().toLowerCase().startsWith('https://')) {
        this.addErr = 'Enter a website starting with https://';
        return;
      }
      const emails = this.addForm.emails.map(e => String(e.value || '').trim()).filter(Boolean).slice(0, 4);
      if (!this.addForm.emails[0]?.value.trim()) {
        this.addErr = 'Primary email is required.';
        return;
      }
      if (new Set(emails.map(email => email.toLowerCase())).size !== emails.length) {
        this.addErr = 'Each email address must be different.';
        return;
      }
      const body = {
        company: String(this.addForm.company).trim(),
        contactType: this.editingId || this.vendorMode ? this.addForm.contactType : 'Client',
        country: String(this.addForm.country || '').trim(),
        industry: String(this.addForm.industry || '').trim(),
        website: String(this.addForm.website || '').trim(),
        person: String(this.addForm.person || '').trim(),
        phone: String(this.addForm.phone || '').trim(),
        notes: String(this.addForm.notes || '').trim(),
        emails,
        services: [...this.addForm.services, ...this.addForm.otherServices.split(',').map(name => name.trim()).filter(Boolean)],
        alsoVendor: !!this.addForm.alsoVendor,
      };
      const wasEdit = !!this.editingId;
      if (!wasEdit && this.vendorMode) body.outreach_result = 'Not contacted';
      this.saving = true;
      try {
        const d = wasEdit
          ? await this.api('update', { id: this.editingId, ...body })
          : await this.api('create', body);
        if (!d.ok) {
          this.addErr = d.message || 'Could not save record.';
          return;
        }
        const id = d.id || this.editingId;
        const uploaded = !this.addForm.pendingFiles.length || (id && await this.uploadPendingFiles(id).catch(() => false));
        if (!wasEdit && !this.vendorMode) this.resetFilters();
        await this.reload();
        this.closeAddRecord();
        if (uploaded) this.toast(wasEdit ? 'Record updated' : 'Record added');
        else this.toast('Record saved. Check attachments in Edit Record before retrying the upload.', 'error');
      } catch (_) {
        this.addErr = 'Could not confirm the save. Check the Company Register before retrying.';
      } finally {
        this.saving = false;
      }
    },
    async uploadPendingFiles(companyId) {
      const fd = new FormData();
      fd.append('action', 'upload');
      fd.append('id', String(companyId));
      this.addForm.pendingFiles.forEach(f => fd.append('files[]', f));
      const res = await fetch('api/companies.php', { method: 'POST', headers: spHeaders(false), body: fd });
      const d = await res.json().catch(() => ({ ok: false }));
      return d.ok && !d.errors?.length;
    },
  };
}
</script>
