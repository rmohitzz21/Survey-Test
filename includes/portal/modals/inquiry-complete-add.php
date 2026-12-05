<!-- Complete Inquiry Modal -->
<div x-show="completeInquiryFor" x-cloak @click.self="completeInquiryFor=null"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[700px] flex flex-col" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background:rgba(22,128,60,0.25)">
          <svg class="w-4 h-4 text-[#3DDC84]"><use href="#icon-check-circle"/></svg>
        </div>
        <div>
          <h2 class="text-[16px] font-bold text-white leading-tight">Set Project Status — Closed</h2>
          <p class="text-[11px] mt-0.5" style="color:rgba(255,255,255,0.55)" x-text="completeInquiryFor?(completeInquiryFor.id+' · '+completeInquiryFor.client):''"></p>
        </div>
      </div>
      <button @click="completeInquiryFor=null" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1 p-5">
      <p class="text-[12px] text-[#667085] mb-3">Closing requires Final Updated Status. Active, Hold, and Invoiced can be set from the dropdown without this step.</p>
      <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Final Updated Status <span class="text-[#B42318]">*</span></label>
      <textarea x-model="completeInquiryRemark" rows="4" placeholder="Summarize the final outcome of this inquiry…"
        @input="_completeInquiryErr=false"
        :class="_completeInquiryErr ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
        class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] resize-none"></textarea>
      <p x-show="_completeInquiryErr" class="text-[10px] font-semibold text-[#B42318] mt-0.5">Final Updated Status is required.</p>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="completeInquiryFor=null" :disabled="_completingInquiry" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors disabled:opacity-50">Cancel</button>
      <button type="button" @click="submitCompleteInquiry()" :disabled="_completingInquiry" class="flex items-center justify-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#16803C] text-white hover:bg-[#106430] transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
        <template x-if="_completingInquiry">
          <svg class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
        </template>
        <span x-text="_completingInquiry ? 'Saving…' : 'Set Closed'"></span>
      </button>
    </div>
  </div>
</div>

<!-- Add Inquiry Modal -->
<div x-show="addInquiryOpen" x-cloak @click.self="addInquiryOpen=false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(7,29,43,0.60);backdrop-filter:blur(4px)">
  <div class="bg-white rounded-[14px] w-full max-w-[980px] flex flex-col min-h-0" style="box-shadow:0 20px 60px rgba(7,29,43,0.18);max-height:90vh">
    <div class="flex items-center justify-between px-5 py-4 rounded-t-[14px] shrink-0" style="background:#071D2B">
      <div>
        <h2 class="text-[17px] font-bold text-white leading-tight" x-text="boardCreateLabel || 'Add Inquiry'">Add Inquiry</h2>
      </div>
      <button @click="addInquiryOpen=false;addInquiryForm.errors={}" class="hover:text-white transition-colors ml-4 text-xl" style="color:rgba(255,255,255,0.5)">✕</button>
    </div>
    <div class="overflow-y-auto flex-1 min-h-0 p-5 space-y-5">
      <!-- Inquiry Details -->
      <div>
        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] pb-1.5 border-b border-[#E4E7EC] mb-3" x-text="isLaunchProjectBoard ? 'Project Details' : 'Inquiry Details'">Inquiry Details</div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1" x-text="isLaunchProjectBoard ? 'Project ID' : 'Inquiry ID'">Inquiry ID</label>
            <?php
              $nextIdParts = explode('-', (string)$nextId);
              $nextIdTail  = preg_replace('/\D/', '', (string)end($nextIdParts));
              $nextIdShort = $nextIdTail === '' ? $nextId : (strlen($nextIdTail) >= 4 ? substr($nextIdTail, -4) : str_pad($nextIdTail, 4, '0', STR_PAD_LEFT));
            ?>
            <input type="text" value="<?= htmlspecialchars($nextIdShort) ?>" title="<?= htmlspecialchars($nextId) ?>" readonly class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none bg-[#F7F8FA] text-[#667085] cursor-not-allowed" />
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Inquiry Date</label>
            <div class="relative">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-[#98A2B3]"><svg xmlns="http://www.w3.org/2000/svg" class="w-[14px] h-[14px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
              <input type="text" placeholder="Select date" class="hidden" x-init="_fpDate($el,()=>addInquiryForm.date,v=>addInquiryForm.date=v,'addInquiryForm.date',false,{minDate:'today'})" />
            </div>
          </div>
        </div>
      </div>
      <!-- Inquiry Type -->
      <div x-show="!isLaunchProjectBoard">
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Inquiry Type</label>
        <div class="inline-flex rounded-[8px] border border-[#E4E7EC] p-0.5 bg-[#F7F8FA]">
          <button type="button" @click="setInquiryType('Client Project')"
            :class="addInquiryForm.inquiryType==='Client Project' ? 'bg-white shadow-sm text-[#175CD3]' : 'text-[#667085]'"
            class="px-3 py-1.5 rounded-[7px] text-[12px] font-semibold transition-colors">Client Project</button>
          <button type="button" @click="setInquiryType('Internal Usage')"
            :class="addInquiryForm.inquiryType==='Internal Usage' ? 'bg-white shadow-sm text-[#175CD3]' : 'text-[#667085]'"
            class="px-3 py-1.5 rounded-[7px] text-[12px] font-semibold transition-colors">Internal Usage</button>
        </div>
      </div>
      <!-- Project Category — dropdown list + × on custom rows; + Add category at bottom -->
      <div class="relative max-w-xs" @keydown.escape.window="_catDropOpen=false">
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Project Category</label>
        <button type="button"
          @click="_catDropOpen=!_catDropOpen"
          :class="addInquiryForm.errors.projectCategory ? 'border-[#B42318]' : (_catDropOpen ? 'border-[#1268F3]' : 'border-[#E4E7EC]')"
          class="w-full text-left text-[13px] border rounded-[8px] px-3 py-2 bg-white focus:outline-none flex items-center justify-between gap-2 cursor-pointer">
          <span class="truncate" :class="addInquiryForm.projectCategory ? 'text-[#172B3A] font-semibold' : 'text-[#98A2B3]'"
                x-text="addInquiryForm.projectCategory || 'Select category'"></span>
          <svg class="w-3.5 h-3.5 text-[#667085] shrink-0 transition-transform" :class="_catDropOpen && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
        </button>

        <div x-show="_catDropOpen" x-cloak @click.outside="_catDropOpen=false"
             class="absolute z-40 left-0 right-0 mt-1.5 bg-white border border-[#E4E7EC] rounded-[10px] shadow-lg overflow-hidden anim-fade">
          <div class="max-h-48 overflow-y-auto py-1">
            <button type="button"
              @click="addInquiryForm.projectCategory=''; delete addInquiryForm.errors.projectCategory; _catDropOpen=false"
              class="w-full text-left px-3 py-2 text-[12px] font-semibold text-[#98A2B3] hover:bg-[#F8FAFC]">
              Select category
            </button>
            <template x-for="c in projectCategories" :key="c.id">
              <div class="group flex items-center gap-1 pl-1 pr-1"
                   :class="addInquiryForm.projectCategory===c.name && 'bg-[#EEF4FF]'">
                <button type="button"
                  @click="addInquiryForm.projectCategory=c.name; delete addInquiryForm.errors.projectCategory; _catDropOpen=false"
                  class="flex-1 min-w-0 text-left px-2 py-2 text-[13px] font-semibold rounded-[7px] hover:bg-[#F5F8FF]"
                  :class="addInquiryForm.projectCategory===c.name ? 'text-[#175CD3]' : 'text-[#172B3A]'">
                  <span class="truncate block" x-text="c.name"></span>
                </button>
                <!-- × only on custom categories (Admin) — Online / Offline stay -->
                <button type="button" x-show="isAdmin && Number(c.is_default)!==1"
                  @click.stop="removeProjectCategory(c)"
                  class="shrink-0 w-7 h-7 mr-0.5 inline-flex items-center justify-center rounded-[7px] text-[#98A2B3] hover:text-[#B42318] hover:bg-[#FEF3F2] transition-colors"
                  title="Remove category" aria-label="Remove category">
                  <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
              </div>
            </template>
            <div x-show="!projectCategories.length" class="px-3 py-3 text-[12px] text-[#98A2B3]">No categories yet</div>
          </div>
          <div x-show="isAdmin" class="border-t border-[#E4E7EC] bg-[#F8FAFC] p-1.5">
            <button type="button" @click="addProjectCategory()"
                    class="w-full flex items-center gap-2 px-2.5 py-2 rounded-[7px] text-[12px] font-bold text-[#1268F3] hover:bg-[#EEF4FF]">
              <span class="text-[14px] leading-none">+</span> Add category
            </button>
          </div>
        </div>
        <p x-show="addInquiryForm.errors.projectCategory" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.projectCategory"></p>
      </div>
      <div x-show="addInquiryForm.inquiryType==='Client Project'" class="space-y-5">
      <!-- Client Details -->
      <div>
        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] pb-1.5 border-b border-[#E4E7EC] mb-3">Client Details</div>
        <div class="grid grid-cols-4 gap-3">
          <div class="relative">
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Client Name *</label>
            <input type="text" x-model="addInquiryForm.client" placeholder="Full name"
              :class="addInquiryForm.errors.client ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              @focus="_clientAcOpen=true"
              @blur="setTimeout(()=>_clientAcOpen=false, 180)"
              @input="if(addInquiryForm.client.trim()) delete addInquiryForm.errors.client"
              class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
            <!-- Suggestions dropdown -->
            <div x-show="_clientAcOpen && clientSuggestions.length > 0"
                 class="absolute left-0 right-0 top-full mt-1 bg-white border border-[#E4E7EC] rounded-[10px] py-1 z-50 overflow-hidden"
                 style="box-shadow:0 8px 24px rgba(7,29,43,0.10)">
              <template x-for="s in clientSuggestions" :key="s">
                <button type="button"
                        @mousedown.prevent="addInquiryForm.client=s; _clientAcOpen=false"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left hover:bg-[#F5F8FF] transition-colors">
                  <svg class="w-3.5 h-3.5 text-[#98A2B3] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                  <span class="text-[12px] font-semibold text-[#172B3A]" x-text="s"></span>
                </button>
              </template>
            </div>
            <p x-show="addInquiryForm.errors.client" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.client"></p>
            <p x-show="addInquiryForm._clientExists && !addInquiryForm.errors.client" class="text-[10px] font-semibold text-[#B54708] mt-0.5">⚠ Existing client fields auto-filled, type set to Repeat</p>
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Designation</label>
            <input type="text" x-model="addInquiryForm.designation" placeholder="e.g. Manager, Director"
              class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Client Company *</label>
            <input type="text" x-model="addInquiryForm.company" placeholder="Company name"
              :class="addInquiryForm.errors.company ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
            <p x-show="addInquiryForm.errors.company" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.company"></p>
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Client Type *</label>
            <select x-model="addInquiryForm.clientType" class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white cursor-pointer">
              <option>New</option><option>Existing</option><option>Repeat</option>
            </select>
          </div>
          <!-- Client check message -->
          <div class="col-span-4" x-show="clientCheck">
            <div x-show="clientCheck?.kind==='success'" class="flex items-center gap-2 text-[11px] font-semibold text-[#16803C] bg-[#ECFDF3] border border-[#BBF7D0] rounded-[8px] px-3 py-2">
              <svg class="w-3.5 h-3.5 shrink-0"><use href="#icon-check-circle"/></svg>
              <span x-text="clientCheck?.text"></span>
            </div>
            <div x-show="clientCheck?.kind==='warning'" class="flex items-center gap-2 text-[11px] font-semibold text-[#B54708] bg-[#FFFAEB] border border-[#FEF0C7] rounded-[8px] px-3 py-2">
              <svg class="w-3.5 h-3.5 shrink-0"><use href="#icon-alert-circle"/></svg>
              <span x-text="clientCheck?.text"></span>
            </div>
            <div x-show="clientCheck?.kind==='info'" class="flex items-center gap-2 text-[11px] font-semibold text-[#026AA2] bg-[#EFF8FF] border border-[#BAE6FD] rounded-[8px] px-3 py-2">
              <svg class="w-3.5 h-3.5 shrink-0"><use href="#icon-check-circle"/></svg>
              <span x-text="clientCheck?.text"></span>
            </div>
          </div>

          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Primary Email *</label>
            <input type="email" x-model="addInquiryForm.email" placeholder="email@company.com"
              :class="addInquiryForm.errors.email ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              @blur="if(addInquiryForm.email.trim()&&/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(addInquiryForm.email.trim())) delete addInquiryForm.errors.email"
              class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
            <p x-show="addInquiryForm.errors.email" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.email"></p>
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Secondary Email</label>
            <input type="email" x-model="addInquiryForm.emailSecondary" placeholder="alt@company.com"
              :class="addInquiryForm.errors.emailSecondary ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              @blur="if(!addInquiryForm.emailSecondary.trim()||/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(addInquiryForm.emailSecondary.trim())) delete addInquiryForm.errors.emailSecondary"
              class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
            <p x-show="addInquiryForm.errors.emailSecondary" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.emailSecondary"></p>
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Phone</label>
            <input type="tel" x-model="addInquiryForm.phone" placeholder="+XX XXXX XXXXXX" class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Country *</label>
            <input type="text" list="sp-countries" x-model="addInquiryForm.country" placeholder="Type country name…"
              :class="addInquiryForm.errors.country ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
            <datalist id="sp-countries">
              <option>Afghanistan</option><option>Albania</option><option>Algeria</option><option>Andorra</option><option>Angola</option><option>Antigua and Barbuda</option><option>Argentina</option><option>Armenia</option><option>Australia</option><option>Austria</option><option>Azerbaijan</option><option>Bahamas</option><option>Bahrain</option><option>Bangladesh</option><option>Barbados</option><option>Belarus</option><option>Belgium</option><option>Belize</option><option>Benin</option><option>Bhutan</option><option>Bolivia</option><option>Bosnia and Herzegovina</option><option>Botswana</option><option>Brazil</option><option>Brunei</option><option>Bulgaria</option><option>Burkina Faso</option><option>Burundi</option><option>Cabo Verde</option><option>Cambodia</option><option>Cameroon</option><option>Canada</option><option>Central African Republic</option><option>Chad</option><option>Chile</option><option>China</option><option>Colombia</option><option>Comoros</option><option>Congo, Democratic Republic of the</option><option>Congo, Republic of the</option><option>Costa Rica</option><option>Côte d'Ivoire</option><option>Croatia</option><option>Cuba</option><option>Cyprus</option><option>Czechia</option><option>Denmark</option><option>Djibouti</option><option>Dominica</option><option>Dominican Republic</option><option>Ecuador</option><option>Egypt</option><option>El Salvador</option><option>Equatorial Guinea</option><option>Eritrea</option><option>Estonia</option><option>Eswatini</option><option>Ethiopia</option><option>Fiji</option><option>Finland</option><option>France</option><option>Gabon</option><option>Gambia</option><option>Georgia</option><option>Germany</option><option>Ghana</option><option>Greece</option><option>Grenada</option><option>Guatemala</option><option>Guinea</option><option>Guinea-Bissau</option><option>Guyana</option><option>Haiti</option><option>Honduras</option><option>Hungary</option><option>Iceland</option><option>India</option><option>Indonesia</option><option>Iran</option><option>Iraq</option><option>Ireland</option><option>Israel</option><option>Italy</option><option>Jamaica</option><option>Japan</option><option>Jordan</option><option>Kazakhstan</option><option>Kenya</option><option>Kiribati</option><option>Kuwait</option><option>Kyrgyzstan</option><option>Laos</option><option>Latvia</option><option>Lebanon</option><option>Lesotho</option><option>Liberia</option><option>Libya</option><option>Liechtenstein</option><option>Lithuania</option><option>Luxembourg</option><option>Madagascar</option><option>Malawi</option><option>Malaysia</option><option>Maldives</option><option>Mali</option><option>Malta</option><option>Marshall Islands</option><option>Mauritania</option><option>Mauritius</option><option>Mexico</option><option>Micronesia</option><option>Moldova</option><option>Monaco</option><option>Mongolia</option><option>Montenegro</option><option>Morocco</option><option>Mozambique</option><option>Myanmar</option><option>Namibia</option><option>Nauru</option><option>Nepal</option><option>Netherlands</option><option>New Zealand</option><option>Nicaragua</option><option>Niger</option><option>Nigeria</option><option>North Korea</option><option>North Macedonia</option><option>Norway</option><option>Oman</option><option>Pakistan</option><option>Palau</option><option>Panama</option><option>Papua New Guinea</option><option>Paraguay</option><option>Peru</option><option>Philippines</option><option>Poland</option><option>Portugal</option><option>Qatar</option><option>Romania</option><option>Russia</option><option>Rwanda</option><option>Saint Kitts and Nevis</option><option>Saint Lucia</option><option>Saint Vincent and the Grenadines</option><option>Samoa</option><option>San Marino</option><option>São Tomé and Príncipe</option><option>Saudi Arabia</option><option>Senegal</option><option>Serbia</option><option>Seychelles</option><option>Sierra Leone</option><option>Singapore</option><option>Slovakia</option><option>Slovenia</option><option>Solomon Islands</option><option>Somalia</option><option>South Africa</option><option>South Korea</option><option>South Sudan</option><option>Spain</option><option>Sri Lanka</option><option>Sudan</option><option>Suriname</option><option>Sweden</option><option>Switzerland</option><option>Syria</option><option>Taiwan</option><option>Tajikistan</option><option>Tanzania</option><option>Thailand</option><option>Timor-Leste</option><option>Togo</option><option>Tonga</option><option>Trinidad and Tobago</option><option>Tunisia</option><option>Türkiye</option><option>Turkmenistan</option><option>Tuvalu</option><option>Uganda</option><option>Ukraine</option><option>United Arab Emirates</option><option>United Kingdom</option><option>United States</option><option>Uruguay</option><option>Uzbekistan</option><option>Vanuatu</option><option>Vatican City</option><option>Venezuela</option><option>Vietnam</option><option>Yemen</option><option>Zambia</option><option>Zimbabwe</option>
            </datalist>
            <p x-show="addInquiryForm.errors.country" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.country"></p>
          </div>
          <div class="col-span-3">
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Client Website *</label>
            <input type="url" x-model="addInquiryForm.website" placeholder="https://www.company.com"
              :class="addInquiryForm.errors.website ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
            <p x-show="addInquiryForm.errors.website" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.website"></p>
          </div>
          <div x-show="!isLaunchProjectBoard">
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Created By</label>
            <input type="text" :value="currentUser" readonly class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-[#F7F8FA] text-[#667085] cursor-not-allowed" />
          </div>
        </div>
      </div>
      </div><!-- /Client Project fields -->
      <!-- Email Subject -->
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Email Subject <span class="text-[#B42318]">*</span></label>
        <input type="text" x-model="addInquiryForm.emailSubject" placeholder="e.g. Re: Survey Requirement for Q3 Project"
          :class="addInquiryForm.errors.emailSubject ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
          @input="if(addInquiryForm.emailSubject.trim()) delete addInquiryForm.errors.emailSubject"
          class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
        <p x-show="addInquiryForm.errors.emailSubject" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.emailSubject"></p>
      </div>
      <!-- Requirement -->
      <div>
        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] pb-1.5 border-b border-[#E4E7EC] mb-3" x-text="addInquiryForm.inquiryType==='Internal Usage' ? 'Requirement *' : (isLaunchProjectBoard ? 'Project Requirement *' : 'Client Requirement *')"></div>
        <div :class="addInquiryForm.errors.requirement ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
             class="border rounded-[8px] overflow-hidden focus-within:border-[#1268F3] transition-colors bg-white">
          <div class="flex items-center gap-0.5 px-2 py-1.5 border-b border-[#E4E7EC] bg-[#F8FAFC]">
            <button type="button" @mousedown.prevent="document.execCommand('bold')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] font-extrabold text-[#344054] hover:bg-[#E4E7EC] transition-colors">B</button>
            <button type="button" @mousedown.prevent="document.execCommand('italic')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] italic text-[#344054] hover:bg-[#E4E7EC] transition-colors">I</button>
            <button type="button" @mousedown.prevent="document.execCommand('underline')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] underline text-[#344054] hover:bg-[#E4E7EC] transition-colors">U</button>
            <span class="w-px h-4 bg-[#E4E7EC] mx-1"></span>
            <button type="button" @mousedown.prevent="document.execCommand('insertUnorderedList')" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">• List</button>
            <button type="button" @mousedown.prevent="document.execCommand('insertOrderedList')" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">1. List</button>
            <span class="w-px h-4 bg-[#E4E7EC] mx-1"></span>
            <button type="button" @mousedown.prevent="const u=prompt('Enter link URL:');if(u)document.execCommand('createLink',false,u)" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Link</button>
            <button type="button" @mousedown.prevent="$refs.reqEd.innerHTML='';addInquiryForm.requirement='';delete addInquiryForm.errors.requirement" class="px-2 h-7 flex items-center rounded text-[12px] text-[#B42318] hover:bg-[#FEF3F2] transition-colors">Clear</button>
          </div>
          <div contenteditable="true" x-ref="reqEd"
               x-init="$el.innerHTML=addInquiryForm.requirement||'';$el.addEventListener('input',()=>{addInquiryForm.requirement=$el.innerHTML;if(stripHtml(addInquiryForm.requirement).trim())delete addInquiryForm.errors.requirement});$watch('addInquiryOpen',()=>{$nextTick(()=>{$el.innerHTML=addInquiryForm.requirement||''})})"
               @paste.prevent="document.execCommand('insertText',false,$event.clipboardData.getData('text/plain'))"
               data-placeholder="Paste full email chain or describe the requirement in detail…"
               class="min-h-[140px] p-3 text-[13px] text-[#172B3A] focus:outline-none leading-relaxed rich-editor"></div>
        </div>
        <p x-show="addInquiryForm.errors.requirement" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.requirement"></p>
      </div>
      <!-- First Task Assignment -->
      <div>
        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] pb-1.5 border-b border-[#E4E7EC] mb-3">First Task Assignment</div>
        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Assign First Task To *</label>
            <?php
              $spApModel = 'addInquiryForm.assignTo';
              $spApError = 'addInquiryForm.errors.assignTo';
              require __DIR__ . '/../_part_assignee_picker.php';
            ?>
            <p x-show="addInquiryForm.errors.assignTo" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.assignTo"></p>
          </div>
          <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Due Date *</label>
            <template x-if="addInquiryForm.inquiryType==='Internal Usage'">
              <div>
                <div class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-[#F7F8FA] text-[#344054] font-semibold flex items-center gap-2">
                  <svg class="w-3.5 h-3.5 text-[#98A2B3]"><use href="#icon-calendar"/></svg>
                  <span x-text="todayLabel()"></span>
                  <span class="text-[10px] font-bold text-[#175CD3] bg-[#EEF4FF] rounded-full px-2 py-0.5 ml-auto">Today only</span>
                </div>
                <p class="text-[10px] text-[#667085] mt-1">Internal tasks are same-day. Pick any time today.</p>
              </div>
            </template>
            <template x-if="addInquiryForm.inquiryType!=='Internal Usage'">
              <div>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-[#98A2B3]"><svg xmlns="http://www.w3.org/2000/svg" class="w-[14px] h-[14px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
                  <input type="text" placeholder="Select date" class="hidden"
                    x-init="_fpDate($el,()=>addInquiryForm.dueDate,v=>{addInquiryForm.dueDate=v;if(v)delete addInquiryForm.errors.dueDate},'addInquiryForm.dueDate',false,{minDate:'today'})" />
                </div>
                <p class="text-[10px] text-[#667085] mt-1">Client projects can run across future days.</p>
              </div>
            </template>
            <p x-show="addInquiryForm.errors.dueDate" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.dueDate"></p>
          </div>
          <div x-show="!isLaunchProjectBoard">
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Due Time *</label>
            <input type="time" x-model="addInquiryForm.dueTime"
              :class="addInquiryForm.errors.dueTime ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
              class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white text-[#344054]" />
            <p x-show="addInquiryForm.errors.dueTime" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.dueTime"></p>
          </div>
          <div class="col-span-3">
            <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Task Instruction *</label>
            <div :class="addInquiryForm.errors.taskInstruction ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
                 class="border rounded-[8px] overflow-hidden focus-within:border-[#1268F3] transition-colors bg-white">
              <div class="flex items-center gap-0.5 px-2 py-1.5 border-b border-[#E4E7EC] bg-[#F8FAFC]">
                <button type="button" @mousedown.prevent="document.execCommand('bold')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] font-extrabold text-[#344054] hover:bg-[#E4E7EC] transition-colors">B</button>
                <button type="button" @mousedown.prevent="document.execCommand('italic')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] italic text-[#344054] hover:bg-[#E4E7EC] transition-colors">I</button>
                <button type="button" @mousedown.prevent="document.execCommand('underline')" class="w-7 h-7 flex items-center justify-center rounded text-[13px] underline text-[#344054] hover:bg-[#E4E7EC] transition-colors">U</button>
                <span class="w-px h-4 bg-[#E4E7EC] mx-1"></span>
                <button type="button" @mousedown.prevent="document.execCommand('insertUnorderedList')" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">• List</button>
                <button type="button" @mousedown.prevent="document.execCommand('insertOrderedList')" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">1. List</button>
                <span class="w-px h-4 bg-[#E4E7EC] mx-1"></span>
                <button type="button" @mousedown.prevent="const u=prompt('Enter link URL:');if(u)document.execCommand('createLink',false,u)" class="px-2 h-7 flex items-center rounded text-[12px] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Link</button>
                <button type="button" @mousedown.prevent="$refs.taskInstrEd2.innerHTML='';addInquiryForm.taskInstruction='';delete addInquiryForm.errors.taskInstruction" class="px-2 h-7 flex items-center rounded text-[12px] text-[#B42318] hover:bg-[#FEF3F2] transition-colors">Clear</button>
              </div>
              <div contenteditable="true" x-ref="taskInstrEd2"
                   x-init="$el.innerHTML=addInquiryForm.taskInstruction||'';$el.addEventListener('input',()=>{addInquiryForm.taskInstruction=$el.innerHTML;if(stripHtml(addInquiryForm.taskInstruction).trim())delete addInquiryForm.errors.taskInstruction});$watch('addInquiryOpen',()=>{$nextTick(()=>{$el.innerHTML=addInquiryForm.taskInstruction||''})})"
                   @paste.prevent="document.execCommand('insertText',false,$event.clipboardData.getData('text/plain'))"
                   data-placeholder="What should the assignee do first?"
                   class="min-h-[100px] p-3 text-[13px] text-[#172B3A] focus:outline-none leading-relaxed rich-editor"></div>
            </div>
            <p x-show="addInquiryForm.errors.taskInstruction" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.taskInstruction"></p>
          </div>
        </div>
      </div>
      <!-- Optional follow-up / reminder at create time (Reminders view remains available) -->
      <div>
        <div class="rounded-[10px] border border-[#E4E7EC] bg-[#F8FAFC] p-3.5 space-y-3">
          <label class="flex items-start gap-2.5 cursor-pointer select-none">
            <span class="inline-flex h-4 w-3.5 shrink-0 items-center justify-center">
              <input type="checkbox" x-model="addInquiryForm.scheduleFollowUp"
                     class="w-3.5 h-3.5 cursor-pointer accent-[#1268F3]"
                     @change="if(!addInquiryForm.scheduleFollowUp){ delete addInquiryForm.errors.followUpNote; delete addInquiryForm.errors.followUpDate; }" />
            </span>
            <span class="min-w-0">
              <span class="block text-[12px] font-bold text-[#172B3A] leading-4">Schedule follow-up / reminder</span>
              <span class="block text-[10px] text-[#667085] mt-0.5 leading-snug">Optional — creates the same Reminders follow-up without leaving this form.</span>
            </span>
          </label>
          <div x-show="addInquiryForm.scheduleFollowUp" x-cloak class="space-y-3 pt-3 border-t border-[#E4E7EC]">
            <div>
              <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Note <span class="text-[#B42318]">*</span></label>
              <input type="text" x-model="addInquiryForm.followUpNote" placeholder="e.g. Call client for proposal feedback"
                     :class="addInquiryForm.errors.followUpNote ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
                     @input="if(addInquiryForm.followUpNote.trim()) delete addInquiryForm.errors.followUpNote"
                     class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
              <p x-show="addInquiryForm.errors.followUpNote" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.followUpNote"></p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Date <span class="text-[#B42318]">*</span></label>
                <input type="date" x-model="addInquiryForm.followUpDate"
                       :class="addInquiryForm.errors.followUpDate ? 'border-[#B42318]' : 'border-[#E4E7EC]'"
                       @change="if(addInquiryForm.followUpDate) delete addInquiryForm.errors.followUpDate"
                       class="w-full text-[13px] border rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
                <p x-show="addInquiryForm.errors.followUpDate" class="text-[10px] font-semibold text-[#B42318] mt-0.5" x-text="addInquiryForm.errors.followUpDate"></p>
              </div>
              <div>
                <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Time <span class="font-normal normal-case text-[#98A2B3]">(optional)</span></label>
                <input type="time" x-model="addInquiryForm.followUpTime"
                       class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white" />
              </div>
            </div>
            <div>
              <label class="block text-[10px] font-bold uppercase tracking-[0.04em] text-[#667085] mb-1">Assigned To</label>
              <select x-model="addInquiryForm.followUpAssignedTo"
                      class="w-full text-[13px] border border-[#E4E7EC] rounded-[8px] px-3 py-2 bg-white focus:outline-none focus:border-[#1268F3] cursor-pointer">
                <option value="">Me (<?= htmlspecialchars($user['name']) ?>)</option>
                <template x-for="a in assignableAccounts.filter(a=>!a._isMe)" :key="'fu-'+a.id">
                  <option :value="a.name" x-text="a.name"></option>
                </template>
              </select>
            </div>
          </div>
        </div>
      </div>
      <!-- Attachments -->
      <div>
        <div class="text-[10px] font-bold uppercase tracking-[0.06em] text-[#667085] pb-1.5 border-b border-[#E4E7EC] mb-3">Attachments</div>
        <label class="flex items-center justify-center gap-2 w-full text-[12px] font-semibold text-[#344054] border border-dashed border-[#D1D9E6] rounded-[8px] px-4 py-3 cursor-pointer hover:border-[#1268F3] hover:text-[#175CD3] hover:bg-[#F8FAFC] transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
          Choose Files
          <input type="file" multiple x-ref="inqFiles" class="sr-only" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.zip,.csv,.txt"
            @change="Array.from($event.target.files).forEach(f=>{if(!addInquiryForm._files)addInquiryForm._files=[];addInquiryForm._files.push(f)})" />
        </label>
        <template x-if="addInquiryForm._files && addInquiryForm._files.length">
          <div class="mt-2.5 flex flex-wrap gap-1.5">
            <template x-for="(f,i) in (addInquiryForm._files||[])" :key="i">
              <span class="inline-flex items-center gap-1 text-[11px] font-medium text-[#344054] bg-[#F2F4F7] rounded-[5px] px-2 py-0.5">
                <span x-text="f.name.length>22?f.name.slice(0,22)+'…':f.name"></span>
                <button type="button" @click="addInquiryForm._files=addInquiryForm._files.filter((_,j)=>j!==i)" class="text-[#98A2B3] hover:text-[#B42318] ml-0.5">✕</button>
              </span>
            </template>
          </div>
        </template>
        <p class="text-[10px] text-[#98A2B3] mt-2">PDF, Word, Excel, images, ZIP max 10 MB each</p>
      </div>
      <div x-show="addInquiryForm.errors._api" class="text-[11px] text-[#B42318] font-semibold" x-text="addInquiryForm.errors._api"></div>
    </div>
    <div class="border-t border-[#E4E7EC] px-5 py-3.5 flex justify-end gap-2 shrink-0 rounded-b-[14px] bg-white">
      <button @click="addInquiryOpen=false;addInquiryForm.errors={}" class="text-[12px] font-bold px-4 py-2 rounded-[8px] bg-[#F2F4F7] text-[#344054] hover:bg-[#E4E7EC] transition-colors">Cancel</button>
      <button @click="addInquiry()" :disabled="_addingInquiry"
        :class="_inquirySave==='saved' ? 'bg-[#16803C] hover:bg-[#16803C]' : 'bg-[#1268F3] hover:bg-[#0f55d6]'"
        class="flex items-center gap-1.5 text-[12px] font-bold px-4 py-2 rounded-[8px] text-white transition-colors disabled:cursor-not-allowed">
        <template x-if="_inquirySave==='saving'">
          <span class="flex items-center gap-1.5"><svg class="w-3 h-3 spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>Saving…</span>
        </template>
        <template x-if="_inquirySave==='saved'">
          <span class="flex items-center gap-1.5">✓ Saved!</span>
        </template>
        <template x-if="_inquirySave===''">
          <span class="flex items-center gap-1.5"><span x-text="boardCreateLabel || 'Save Inquiry'">Save Inquiry</span> <svg class="w-3 h-3"><use href="#icon-arrow-right"/></svg></span>
        </template>
      </button>
    </div>
  </div>
</div>

