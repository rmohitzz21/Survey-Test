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
      <thead><tr><th>Date</th><th>First login</th><th>Last logout</th><th>Daily hours</th></tr></thead>
      <tbody>
        <template x-for="day in sheet.days" :key="day.date">
          <tr>
            <th scope="row" x-text="dayLabel(day.date)"></th>
            <td x-text="day.firstLogin || '—'"></td>
            <td x-text="day.lastLogout || '—'"></td>
            <td class="attendance-day" x-text="hours(day.seconds)"></td>
          </tr>
        </template>
      </tbody>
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
.attendance-sheet :is(th,td)+:is(th,td){border-left:1px solid var(--edge)}
.attendance-sheet tbody tr:last-child :is(th,td){border-bottom:0}
.attendance-sheet thead{background:var(--head);font-size:12px}
.attendance-sheet p{color:var(--muted);margin-top:8px;font-size:12px}
.attendance-grid p{text-align:center;padding:24px}
.attendance-day{font-weight:650}
.attendance-sheet [role=alert]{color:#b45309}.dark-mode .attendance-sheet [role=alert]{color:#ffbf72}
</style>
<script>
function attendanceSheet() {
  return {
    month:new Date().toLocaleDateString('sv-SE',{timeZone:'Asia/Kolkata'}).slice(0,7),
    employee:'', people:[], sheet:{days:[],seconds:0}, problem:'', loading:false, serial:0, timer:null,
    dailyRow(day) {
      let firstLogin = null, lastLogout = null;
      for (const session of day.sessions) {
        if (!session.carried && (!firstLogin || session.in < firstLogin)) firstLogin = session.in;
        // Last activity and midnight splits are not recorded logouts.
        if (session.status === 'Signed out' && (!lastLogout || session.out > lastLogout)) lastLogout = session.out;
      }
      return {date:day.date, seconds:day.seconds, firstLogin, lastLogout};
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
        this.sheet={seconds:result.sheet.seconds, days:result.sheet.days.map(this.dailyRow)};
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
