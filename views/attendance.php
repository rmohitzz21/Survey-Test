<div x-show="view==='attendance'" x-cloak class="attendance-sheet" x-data="attendanceSheet()">
  <div class="attendance-bar">
    <label>Month <input type="month" x-model="month" @change="loadSheet()" min="2000-01" max="2099-12"></label>
    <label x-show="people.length">Employee
      <select x-model="employee" @change="loadSheet()">
        <template x-for="person in people" :key="person.id">
          <option :value="String(person.id)" x-text="person.name+' (#'+person.id+')'"></option>
        </template>
      </select>
    </label>
    <button type="button" @click="loadSheet()" :disabled="loading">Refresh</button>
    <div class="attendance-total">Monthly hours <strong x-text="hours(sheet.seconds)"></strong></div>
  </div>
  <p role="alert" x-show="problem" x-text="problem"></p>
  <div class="attendance-grid">
    <table aria-label="Monthly attendance">
      <thead><tr><th>Date</th><th>Login time</th><th>Logout time</th><th>Status</th><th>Session hours</th><th>Daily hours</th></tr></thead>
      <template x-for="day in sheet.days" :key="day.date">
        <tbody>
          <template x-for="(entry,index) in day.sessions" :key="index">
            <tr x-show="index===0 || expanded[day.date]"
                :class="index===0 ? (day.sessions.length>1 ? 'att-summary' : 'att-single') : 'att-details'"
                @click="if (index===0 && day.sessions.length>1) expanded[day.date]=!expanded[day.date]">
              <th scope="row">
                <template x-if="index===0 && day.sessions.length>1">
                  <button type="button" :aria-expanded="String(!!expanded[day.date])">
                    <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="m6 3 5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>
                    <span x-text="dayLabel(day.date)"></span>
                  </button>
                </template>
                <span x-show="index===0 && day.sessions.length===1" class="att-date" x-text="dayLabel(day.date)"></span>
              </th>
              <td x-text="entry.carried ? 'From previous day' : entry.in"></td>
              <td x-text="entry.out || '—'" :title="entry.status==='Last seen' ? 'Last activity time, no recorded logout' : ''"></td>
              <td><span :class="statusClass(entry)" x-text="entry.status"></span></td>
              <td x-text="hours(entry.duration)"></td>
              <td class="attendance-day" x-text="index===0 ? hours(day.seconds) : ''"></td>
            </tr>
          </template>
        </tbody>
      </template>
    </table>
    <p x-show="!sheet.days.length && !problem" x-text="loading ? 'Loading attendance…' : 'No attendance recorded this month.'"></p>
  </div>
</div>
<style>
.attendance-sheet{--paper:#fff;--edge:#dce4ec;--head:#edf2f7;--muted:#52657b;color:#1c3248;font-size:13px}
.dark-mode .attendance-sheet{--paper:#19232f;--edge:#39495b;--head:#243445;--muted:#b0c1d2;color:#e2ebf5}
.attendance-bar,.attendance-bar label,.attendance-total{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.attendance-bar{gap:12px;margin-bottom:12px}
.attendance-bar :is(input,select,button),.attendance-grid{border:1px solid var(--edge);background:var(--paper);border-radius:7px;color:inherit}
.attendance-bar :is(input,select,button){padding:6px 10px;max-width:100%;font:inherit}
.attendance-total{margin-left:auto}
.attendance-total strong{font-size:19px;font-variant-numeric:tabular-nums}
.attendance-grid{overflow:auto}
.attendance-sheet table{width:100%;text-align:left;white-space:nowrap;border-collapse:collapse;font-variant-numeric:tabular-nums}
.attendance-sheet :is(th,td){padding:8px 12px;border-bottom:1px solid var(--edge)}
.attendance-sheet thead{background:var(--head);font-size:12px}
.att-summary{cursor:pointer}
.att-summary:hover,.att-summary:focus-within{background:var(--head)}
.att-summary button{display:inline-flex;align-items:center;gap:8px;font-weight:650;color:inherit;padding:3px 0}
.att-summary button[aria-expanded=true] svg{transform:rotate(90deg)}
.att-date{padding-left:24px}
.att-details{color:var(--muted)}
.attendance-sheet p{color:var(--muted);margin-top:8px;font-size:12px}
.attendance-grid p{text-align:center;padding:24px}
.attendance-day,.att-active,.att-missing{font-weight:650}
.att-active{color:#10754f}.dark-mode .att-active{color:#6ce5bd}
.att-missing,.attendance-sheet [role=alert]{color:#b45309}.dark-mode .attendance-sheet :is(.att-missing,[role=alert]){color:#ffbf72}
</style>
<script>
function attendanceSheet() {
  return {
    month:new Date().toLocaleDateString('sv-SE',{timeZone:'Asia/Kolkata'}).slice(0,7),
    employee:'', people:[], sheet:{days:[],seconds:0}, problem:'', loading:false, serial:0, timer:null,
    expanded:{}, sheetKey:'',
    statusClass(entry) {
      return {'att-active':entry.status==='Signed in','att-missing':entry.status==='Last seen'};
    },
    init() {
      this.$watch('view', page => { if (page==='attendance') this.loadSheet(); });
      if (this.view==='attendance') this.loadSheet();
      this.timer=setInterval(()=>{ if (this.view==='attendance' && !document.hidden && !this.loading) this.loadSheet(); },60000);
    },
    destroy() { clearInterval(this.timer); },
    hours(seconds) {
      return [Math.floor(seconds/3600),Math.floor(seconds/60)%60,seconds%60].map(n=>String(n).padStart(2,'0')).join(':');
    },
    dayLabel(date) {
      return new Date(date+'T00:00:00').toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});
    },
    async loadSheet() {
      const request=++this.serial;
      this.loading=true;
      this.problem='';
      try {
        const params=new URLSearchParams({month:this.month});
        if (this.employee) params.set('account',this.employee);
        const response=await fetch('api/attendance.php?'+params);
        const result=await response.json();
        if (request!==this.serial) return;
        if (!result.ok) throw new Error(result.message);
        this.people=result.people;
        const key=result.account+'-'+result.month;
        if (this.sheetKey!==key) {
          this.sheetKey=key;
          this.expanded={};
        }
        this.sheet=result.sheet;
        await this.$nextTick();
        if (request===this.serial) this.employee=String(result.account);
      } catch (error) {
        if (request!==this.serial) return;
        this.problem=error.message;
        this.sheet={days:[],seconds:0};
      } finally {
        if (request===this.serial) this.loading=false;
      }
    }
  };
}
</script>
