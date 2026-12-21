<!-- ═══ ALPINE APP (Phase 2: sp-core.js + page-scoped boot seeds) ═════════════ -->
<script src="assets/js/fetch-session-guard.js?v=<?= (int)@filemtime(SP_PUBLIC . "/assets/js/fetch-session-guard.js") ?>"></script>
<script src="assets/js/sp-core.js?v=<?= (int)@filemtime(SP_PUBLIC . "/assets/js/sp-core.js") ?>"></script>
<script>
const ALL_STAGES   = <?= json_encode($allStages) ?>;
const ALL_OUTCOMES = <?= json_encode($allOutcomes) ?>;
// Exported from includes/functions.php so the Ownership picker, the dashboard and the report all
// read one definition of "closed" instead of three hand-copied variants that drift apart.
const CLOSED_OUTCOMES = <?= json_encode(CLOSED_OUTCOMES) ?>;
const CLOSED_STAGES   = <?= json_encode(CLOSED_STAGES) ?>;
const PROJECT_STATUSES = <?= json_encode(PROJECT_STATUSES) ?>;
const CLOSED_PROJECT_STATUSES = <?= json_encode(CLOSED_PROJECT_STATUSES) ?>;
window.__spCsrf = <?= json_encode(csrf_token()) ?>;
// Attachment limits, read from php.ini so the composer can reject a file before
// spending a minute uploading it only for PHP to discard the request.
window.__spUpload = {
  maxBytes: <?= (int)min(sp_ini_bytes('upload_max_filesize'), sp_ini_bytes('post_max_size')) ?>,
  maxLabel: <?= json_encode((string)ini_get('upload_max_filesize')) ?>,
  allowedExt: <?= json_encode(\App\Services\MessageService::ALLOWED_EXT) ?>
};
window.__spPage = <?= json_encode($spPage, JSON_HEX_TAG) ?>;
window.__spPageHrefs = <?= json_encode($spPageHrefs, JSON_HEX_TAG) ?>;
window.__spBoot = {
  inquiries: <?= !empty($spNeedInquiries) ? 'true' : 'false' ?>,
  followupsAll: <?= !empty($spNeedFollowupsAll) ? 'true' : 'false' ?>,
  clientNames: <?= !empty($spNeedClientNames) ? 'true' : 'false' ?>,
  journeyStats: <?= !empty($spNeedJourneyStats) ? 'true' : 'false' ?>,
  modals: <?= json_encode($spModalPacks ?? ['shell'], JSON_HEX_TAG) ?>
};

function workflowPreview(lines, resetOn = 'inq._open') {
  let observer;
  return {
    open: false,
    hasMore: false,
    init() {
      this.$watch(resetOn, () => { this.open = false; });
      this.$nextTick(() => {
        const body = this.$refs.previewBody;
        if (!body?.isConnected) return;
        observer = new ResizeObserver(() => {
          if (!body.clientWidth) return;
          const limit = parseFloat(getComputedStyle(body).lineHeight) * lines;
          this.hasMore = body.getBoundingClientRect().height > limit + 0.5;
          if (!this.hasMore) this.open = false;
        });
        observer.observe(body);
      });
    },
    destroy() { observer?.disconnect(); }
  };
}

function spApp() {
  return {
    // ── Seeded from PHP (heavy graphs may be [] on light pages) ──
    inquiries: <?= json_encode($inquiries, JSON_HEX_TAG) ?>,
    accounts:  <?= json_encode($accounts,  JSON_HEX_TAG) ?>,
    currentUserId: <?= json_encode((int)$user['id']) ?>,
    currentUser:  <?= json_encode($user['name'],  JSON_HEX_TAG) ?>,
    currentRole:  <?= json_encode($user['role'],  JSON_HEX_TAG) ?>,
    currentEmail: <?= json_encode($user['email'], JSON_HEX_TAG) ?>,
    viewGrantSubjects: <?= json_encode(array_values($viewGrantSubjects), JSON_HEX_TAG) ?>,
    canFilterEmployees: <?= $canFilterEmployees ? 'true' : 'false' ?>,

    // ── UI state ──
    view: <?= json_encode($spPage, JSON_HEX_TAG) ?>,
    collapsed: false,
    _mob: false,
    // Sidebar accordion groups (Work / Insight / Team). Messages & Announcements are top-level.
    navOpen: { work: true, insight: false, team: false },
    navViewGroup: {
      dashboard:'work', inquiries:'work', tasks:'work', attendance:'work', calendar:'work', reminders:'work', notes:'work', resources:'work',
      reports:'insight',
      teams:'team', leave:'team', warnings:'team', approvals:'team'
    },
    statFilter: '',
    // Launch Project | Internal Task (same page; scopes list + stats)
    dashBoard: 'client', // 'client' | 'internal'
    // false on Dashboard home (index.php); true when ?board=client|internal
    boardActive: false,
    journeyStats: <?= json_encode($journeyStats ?? [
        'companies' => 0,
        'sales_inquiries' => 0,
        'client_projects' => 0,
        'internal_tasks' => 0,
    ], JSON_HEX_TAG) ?>,
    notifsOpen: false,
    toasts: [],
    notifications: [],
    onlineIds: [],
    lastSeen: {},
    contacts: [],
    msgGroups: [],
    msgSearch: '',
    msgTab: 'chat', // chat | group
    msgThreadSearch: '',
    msgThreadSearchOpen: false,
    msgShowInfo: false,
    msgPending: [], // { id, file, name, size, previewUrl, isImage }
    msgDragOver: false,
    // Image viewer. items is snapshotted on open so an arriving message cannot
    // shuffle the strip under the arrow keys.
    lightbox: { open: false, items: [], idx: 0 },
    replyTo: null, // { id, sender, preview } — the message the composer is answering
    editingMsg: null, // { id, isGroup } — the composer is rewriting this one, not sending a new one
    _savingEdit: false,
    forwardOpen: false,
    forwardSrc: null, // { id, isGroup, preview }
    forwardAccountIds: [],
    forwardGroupIds: [],
    forwardSearch: '',
    _forwarding: false,
    activeContact: null,
    activeGroup: null, // { id, name, members?, ... }
    createGroupOpen: false,
    createGroupForm: { name: '', memberIds: [], errors: {} },
    createGroupSearch: '',
    _creatingGroup: false,
    msgGroupMenuOpen: false,
    editGroupOpen: false,
    editGroupName: '',
    addMembersOpen: false,
    addMembersIds: [],
    addMembersSearch: '',
    _savingGroupEdit: false,
    thread: [],
    threadLoading: false,
    messageText: '',
    unreadMessages: 0,
    _latestMessageId: 0,
    announcements: [],
    announcementText: '',
    annFiles: [], annEditFiles: [], annRemoved: [],
    _postingAnnouncement: false,
    _sendingAttachment: false,
    _msgPendingSeq: 0,
    annEditId: null,
    annEditText: '',
    _savingAnnouncement: false,
    unreadAnnouncements: 0,
    // ── Resources (shared docs) ──
    resources: [],
    resSearch: '',
    resTitle: '',
    resEditId: null,
    resEditTitle: '',
    _resUploading: false,
    // ── Notes (private) ──
    callNotes: [],
    noteSearch: '',
    noteForm: { title: '', body: '' },
    noteViewFor: null,
    noteEditId: null,
    noteEditTitle: '',
    noteEditBody: '',
    _noteSaving: false,
    leaves: [],
    leaveSummary: { entitlement: 18, taken: 0, pending: 0, remaining: 18, year: new Date().getFullYear() },
    leaveFilter: 'all',
    leaveTypeFilter: '',
    leaveUserFilter: '',
    leaveMonth: '', // empty = all months (so pending outside current month still show)
    leaveTypes: ['Casual Leave','WFH','Sick Leave','Emergency Leave','Half Day'],
    leaveAdvanceTypes: ['Casual Leave','WFH','Sick Leave'],
    leaveShortNoticeTypes: ['Emergency Leave'],
    leaveForm: { leaveType: 'Emergency Leave', startDate: new Date().toLocaleDateString('en-CA'), endDate: new Date().toLocaleDateString('en-CA'), reason: '' },
    leaveErr: '',
    leaveRejectFor: null,
    leaveRejectNote: '',
    pendingLeaves: 0,
    _leaveSaving: false,
    warnings: [],
    myWarnings: <?= json_encode($myWarnings) ?>,
    myDeduction: 0,
    warnStrike: 3,   // overwritten by api/warnings.php that file is the source of truth
    warnAmount: 500,
    warnUserFilter: '',
    warnForm: { accountId: '', reason: '' },
    warnErr: '',
    _warnSaving: false,
    // ── Teams ──
    teams: [],
    teamStatuses: ['Pending','In Progress','Done'], // overwritten by api/teams.php, the source of truth
    teamShowDone: false,   // board only — My tasks uses myWorkFilter chips instead
    myWorkFilter: 'open',  // open | overdue | done
    teamSelected: 0,       // which team's board is on screen; loadTeams() keeps it valid
    teamFormOpen: false,
    teamForm: { id: 0, name: '', description: '' }, // id 0 = creating a new team
    teamErr: '',
    teamMemberDraft: [],   // account ids the team form will save as the roster
    teamMemberSearch: '',
    teamFormLeadId: 0,     // the lead cannot be unticked out of their own team
    teamTaskFor: null,
    teamTaskForm: { assignedTo: '', title: '', requirement: '', due: '', dueTime: '' },
    teamTaskErr: '',
    _teamSaving: false,
    highlightedInq: null,
    highlightedStep: null,
    dueWarnOpen: false,
    dueWarnList: [],
    _dueWarned: {},
    reqPopup: { show: false, text: '', label: 'Email Subject', x: 0, y: 0 },

    // ── Filters ──
    search: '',
    employee: '',
    categoryFilter: '',
    clientFilter: '',
    typeFilter: '',
    dateFilter: '',
    inqMonth: '',  // '' = All months (default on login); pick a month to filter
    _autoMonth: new Date().toLocaleDateString('en-CA').slice(0,7), // last month the portal picked by itself
    _inqPage: 0,

    // ── Inquiry calendar (own view) ──
    calMonth: new Date().toLocaleDateString('en-CA').slice(0,7), // 'YYYY-MM'
    calDate: '',                                                 // '' | 'YYYY-MM-DD'
    // Admin / Manage Role viewers pick whose calendar to show; others stay on their own data (calUser '')
    calUser: <?= json_encode($canFilterEmployees ? (string)($user['name'] ?? '') : '', JSON_HEX_TAG) ?>,
    holidays: [],
    holManageList: [],
    holYearLoaded: 0,
    holManageYear: new Date().getFullYear(),
    holManageOpen: false,
    holFormOpen: false,
    holSaving: false,
    holErr: '',
    holDefaults: { festival: '#F79009', leave: '#7A5AF8', other: '#667085' },
    holForm: { id: 0, holiday_date: '', title: '', holiday_type: 'leave', color: '#7A5AF8' },
    _now: Date.now(),                                            // ticks every minute so Pending → Overdue flips live

    darkMode: localStorage.getItem('sp_theme')==='dark',
    toggleDarkMode(){ this.darkMode=!this.darkMode; localStorage.setItem('sp_theme', this.darkMode?'dark':'light'); },

    // ── Modals ──
    addInquiryOpen: false,
    editingInquiryId: null,
    launchingSalesInquiryId: null,
    _stepUploadFor: null,
    _stepUploadFiles: [],
    _stepUploading: false,
    _stageSaving: false,
    _addingInquiry: false,
    _inquirySave: '', // '' | 'saving' | 'saved'
    _taskSaving: false,
    _pollBase: { inquiry:'', pending:0, unread:0 },
    stageUpdateFor: null,
    addTaskFor: null,
    summaryFor: null,
    _reqExpanded: false,
    _summaryCellExpand: {},
    projectStatusMenuId: null,
    completeInquiryFor: null,
    adminRemarkFor: null,
    teamRemarkFor: null,
    completeInquiryRemark: '',
    _completeInquiryErr: false,
    _completingInquiry: false,

    // ── Follow-ups ──
    todayFollowUps: <?= json_encode($todayFollowUps, JSON_HEX_TAG) ?>,
    followUps: {},
    fuForm: { date: new Date().toLocaleDateString('en-CA'), time:'', note:'', assignedTo:'' },
    fuOpenFor: null,
    confirmDeleteAccount: null,

    // ── My Tasks view ──
    taskViewFilter: 'to_me', // 'to_me' | 'by_me'
    taskGroupsClosed: [],    // due-groups the user has folded away

    // ── Reminders view ──
    rmFollowUps: <?= json_encode($allFollowUps, JSON_HEX_TAG) ?>,
    rmFilter: 'all',
    // Admins are served the whole team's follow-ups (the calendar's user picker needs them);
    // the Reminders view stays personal.
    get rmMine() { return this.rmFollowUps.filter(f => this._fuBelongsTo(f, this.currentUser)); },
    get rmFiltered() {
      const today = new Date().toLocaleDateString('en-CA');
      return this.rmMine.filter(f => {
        if (this.rmFilter==='today')    return !f.completed && f.follow_up_date===today;
        if (this.rmFilter==='upcoming') return !f.completed && f.follow_up_date>today;
        if (this.rmFilter==='overdue')  return !f.completed && f.follow_up_date<today;
        if (this.rmFilter==='done')     return !!f.completed;
        return !f.completed; // 'all'  never show completed here, those live in History
      });
    },
    rmAddOpen: false,
    rmAddErr: '',
    rmAddForm: { inquiryId:'', note:'', date: new Date().toLocaleDateString('en-CA'), time:'', assignedTo:'' },
    // ── Reports ──
    rptUser: '',
    rptShowOverall: false, // admin secondary: overall team (people list is primary)
    rptSort: 'risk',     // risk | ontime | overdue | close | avgclose | name
    rptPeriod: 'month',
    // Office day for Internal Usage start checks (local clock).
    // First Internal of the day should be created before 11:30; 11:30+ counts as late.
    rptOfficeStartMins: 10 * 60 + 30, // 10:30
    rptLateStartMins:   11 * 60 + 30, // 11:30
    rptFrom: '',
    rptTo: '',
    rptVolumeBucket: 'auto', // auto | day | week | month | quarter | year
    customRoleFor: null,
    rptVolumeChart: null,
    rptPerfChart: null,

    // ── Member profile drawer ──
    profileFor: null,        // the account object being shown, null = closed
    profileDescEdit: false,
    profileDescDraft: '',

    // ── Team directory (Approvals view) ──
    acctSearch: '',
    acctStatusFilter: '',    // '' = everyone, else 'approved' | 'blocked' | 'rejected'
    get acctStats() {
      const s = { total: this.accounts.length, active: 0, pending: 0, blocked: 0 };
      this.accounts.forEach(a => {
        if      (a.status==='approved') s.active++;
        else if (a.status==='pending')  s.pending++;
        else if (a.status==='blocked')  s.blocked++;
      });
      return s;
    },
    // Pending sign-ups are excluded they have their own review card above the directory.
    // Search covers the role description too, so "who runs fieldwork QC" is findable.
    get acctRows() {
      const q = this.acctSearch.trim().toLowerCase();
      return this.accounts.filter(a => {
        if (a.status === 'pending') return false;
        if (this.acctStatusFilter && a.status !== this.acctStatusFilter) return false;
        if (!q) return true;
        return (a.name+' '+a.email+' '+(a.role||'')+' '+(a.role_description||'')).toLowerCase().includes(q);
      });
    },

    // ── Forms ──
    stageForm: { projectStatus:'Active', ownership:'Open', stageNum:1, stageStep:'', remark:'', deliveryDate:'', followUpDate:'', proposalValue:'', finalValue:'', finalRemark:'', _finalRemarkErr:false },
    taskForm:  { assignedTo:[], due: new Date().toLocaleDateString('en-CA'), dueTime:'', instruction:'', errors:{} },
    newUser:   { name:'', email:'', password:'', role:'Member', customRole:'', error:'', success:'', showPass:false, saving:false, copied:false },
    addInquiryForm: { inquiryType:'Client Project', date: new Date().toLocaleDateString('en-CA'), projectCategory:'', projectSubcategory:'', client:'', designation:'', company:'', country:'India', clientType:'New', requirement:'', assignTo:[], dueDate:'', dueTime:'', proposalValue:'', email:'', emailSecondary:'', phone:'', website:'', emailSubject:'', taskInstruction:'', createdBy:'', scheduleFollowUp:false, followUpNote:'', followUpDate: new Date().toLocaleDateString('en-CA'), followUpTime:'', followUpAssignedTo:'', errors:{} },
    projectCategories: [],
    _catDropOpen: false,
    _subcatDropOpen: false,
    _catConfirmRemoveId: null,
    catModal: { open: false, mode: 'category', parentId: '', name: '', saving: false, error: '' },
    _clientAcOpen: false,
    _allClientNames: <?= json_encode($_allClientNames, JSON_HEX_TAG) ?>,

    // ── Init ──
    init() {
      this.inquiries = this.inquiries.map(i => ({
        ...i,
        _open: false,
        _adminRemark: i.admin_remark || '',
        _adminRemarkSaving: false,
        _teamRemark: i.team_remark || '',
        _teamRemarkSaving: false,
        steps: (i.steps||[]).map(s => ({ ...s, _remark: s.remark||'', _saved: false, _remarkOpen: false, _instruction: s.instruction||'', _instrSaved: false }))
      }));
      this.addInquiryForm.createdBy = this.currentUser;
      this.loadProjectCategories();
      this.fetchNotifications();
      // Drop the mobile drawer once we are back at desktop width. Without this,
      // rotating a phone with the drawer open leaves body.sp-drawer-open applied,
      // and its touch-action:none blocks scrolling until the menu is toggled again.
      window.addEventListener('resize', () => { if (window.innerWidth >= 768) this._mob = false; });
      // Unlock Web Audio on first user gesture so due alerts can play later.
      const unlockAudio = () => {
        try {
          const Ctx = window.AudioContext || window.webkitAudioContext;
          if (!Ctx) return;
          if (!this._audioCtx || this._audioCtx.state === 'closed') this._audioCtx = new Ctx();
          if (this._audioCtx.state === 'suspended') this._audioCtx.resume();
        } catch (_) {}
        window.removeEventListener('pointerdown', unlockAudio);
        window.removeEventListener('keydown', unlockAudio);
      };
      window.addEventListener('pointerdown', unlockAudio, { once: true });
      window.addEventListener('keydown', unlockAudio, { once: true });
      setInterval(() => this.fetchNotifications(), 30000);
      // Clock + month roll every 30s; due-soon popup every 15s so it appears without a full refresh.
      setInterval(() => {
        this._now = Date.now();
        this._rollMonth(this.todayStr.slice(0,7));
      }, 30000);
      setInterval(() => {
        this._now = Date.now();
        this.checkDueWarnings();
      }, 15000);
      this.$nextTick(() => this.checkDueWarnings());
      // Catch dues that enter the window while the tab was in the background.
      document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
          this._now = Date.now();
          this.checkDueWarnings();
        }
      });
      this.$watch('view', () => {
        this.openNavForView(this.view);
        this.search=''; this._mob=false; this.statFilter=''; this.calDate=''; this.fuOpenFor=null; this._inqPage=0; this.msgSearch=''; this.noteSearch=''; this.noteViewFor=null; this.resSearch=''; this.resEditId=null;
        this.loadViewData();
        if (this.view !== 'messages') { this.clearMsgPending(); this.msgThreadSearch = ''; this.msgShowInfo = false; this.createGroupOpen = false; }
      });
      this.openNavForView(this.view);
      window.addEventListener('popstate', () => {
        const url = new URL(location.href);
        const page = Object.keys(window.__spPageHrefs).find(key =>
          new URL(window.__spPageHrefs[key], location.href).pathname === url.pathname);
        if (!page || url.searchParams.has('inq') || url.searchParams.has('q')) {
          location.reload();
          return;
        }
        this.showSidebarPage(page, url);
      });
      this.$watch('calMonth', () => { if (this.view==='calendar') this.loadHolidays(); });
      this.loadViewData();
      ['search','statFilter','categoryFilter','clientFilter','typeFilter','employee','dateFilter'].forEach(k => this.$watch(k, () => { this._inqPage=0; }));
      this._startPolling();
      // Deep-link / query seeds (index.php?inq= redirects to inquiries.php in boot)
      try {
        const params = new URLSearchParams(window.location.search);
        const boardParam = (params.get('board') || '').toLowerCase();
        if (boardParam === 'internal' || boardParam === 'client') {
          this.dashBoard = boardParam;
          this.boardActive = true;
        } else if (this.view === 'inquiries') {
          this.boardActive = true;
        } else {
          this.boardActive = false;
        }
        const emp = params.get('employee');
        if (emp) this.employee = emp;
        const deepId = params.get('inq');
        if (deepId) {
          this.$nextTick(() => {
            this.goToInquiry(deepId);
            const clean = new URL(window.location.href);
            clean.searchParams.delete('inq');
            if ((this.view === 'dashboard' || this.view === 'inquiries') && this.boardActive) {
              clean.searchParams.set('board', this.dashBoard);
            }
            window.history.replaceState({}, '', clean.pathname + clean.search + clean.hash);
          });
        } else if (this.view === 'dashboard' || this.view === 'inquiries') {
          this.syncBoardUrl();
        }
      } catch (_) {}
      this.$watch('addInquiryForm.client', name => {
        const t = (name||'').trim().toLowerCase();
        if (t.length < 2) { this.addInquiryForm._clientExists = false; return; }
        const match = this.inquiries.find(i => i.client.toLowerCase() === t);
        if (match) {
          this.addInquiryForm._clientExists = true;
          if (!this.addInquiryForm.designation.trim())    this.addInquiryForm.designation    = match.designation     || '';
          if (!this.addInquiryForm.company.trim())        this.addInquiryForm.company        = match.company         || '';
          if (!this.addInquiryForm.country)               this.addInquiryForm.country        = match.country         || 'India';
          if (!this.addInquiryForm.phone.trim())          this.addInquiryForm.phone          = match.phone           || '';
          if (!this.addInquiryForm.emailSecondary.trim()) this.addInquiryForm.emailSecondary = match.secondary_email || '';
          if (!this.addInquiryForm.website.trim())        this.addInquiryForm.website        = match.website         || '';
          const prev = match.client_type || 'New';
          this.addInquiryForm.clientType = prev === 'New' ? 'Repeat' : prev;
        } else {
          this.addInquiryForm._clientExists = false;
        }
      });
    },

    navigateSidebar(event, page) {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const url = new URL(event.currentTarget.href);
      if (url.origin !== location.origin) return;
      event.preventDefault();
      if (url.href !== location.href) history.pushState({}, '', url);
      this.showSidebarPage(page, url);
    },
    showSidebarPage(page, url) {
      this.view = page;
      window.__spPage = page;
      this._mob = false;
      if (page === 'dashboard') {
        this.setDashBoard(url.searchParams.get('board'));
        this.employee = url.searchParams.get('employee') || '';
      } else if (page === 'inquiries') {
        this.setDashBoard(url.searchParams.get('board') || 'client');
        this.employee = url.searchParams.get('employee') || '';
      }
      document.title = this.viewTitle + ' — Survey Pacific Work Journey';
      this.$nextTick(() => document.querySelector('.sp-main-scroll')?.scrollTo(0, 0));
    },

    toggleMenu() {
      if (window.innerWidth < 768) this._mob = !this._mob;
      else this.collapsed = !this.collapsed;
    },
    toggleNavGroup(key) {
      this.navOpen[key] = !this.navOpen[key];
    },
    openNavForView(viewId) {
      const g = this.navViewGroup[viewId];
      if (g) this.navOpen[g] = true;
    },
    navGroupHasActive(key) {
      return Object.keys(this.navViewGroup).some(v => this.navViewGroup[v] === key && this.view === v);
    },

    async _startPolling() {
      const changed = (a, b) => a !== b;
      const poll = async () => {
        try {
          const d = await fetch('api/ping.php').then(r=>r.json());
          if (typeof d.frozen === 'boolean') window.spSetFrozen(d.frozen);
          if (d.csrf) window.__spCsrf = d.csrf;
          if (!d.ok) return;
          this.onlineIds = (d.onlineIds || []).map(Number);
          this.lastSeen  = d.lastSeen || {};
          // First run: set baseline silently
          if (!this._pollBase.initialized) {
            this._pollBase = {
              initialized: true, latestUnreadId:d.latestUnreadId, inquiry: d.latestInquiry, step: d.latestStep, stepUpd: d.latestStepUpd,
              att: d.latestAtt, inqAtt: d.latestInqAtt,
              history: d.latestHistory, fu: d.latestFollowUp, fuCompleted: d.latestFuCompleted,
              pending: d.pendingApprovals, unread: d.unreadNotifications, unreadMsg: d.unreadMessages, unreadAnn: d.unreadAnnouncements, pendingLeaves: d.pendingLeaves || 0
            };
            this.unreadMessages = d.unreadMessages;
            this.unreadAnnouncements = d.unreadAnnouncements;
            this.pendingLeaves = d.pendingLeaves || 0;
            return;
          }
          // Any inquiry-level change: new inquiry, stage update, step add/update, any attachment, follow-up change
          const needsRefresh =
            changed(d.latestInquiry,    this._pollBase.inquiry)  ||
            changed(d.latestStep,       this._pollBase.step)      ||
            changed(d.latestStepUpd,    this._pollBase.stepUpd)   ||
            changed(d.latestAtt,        this._pollBase.att)        ||
            changed(d.latestInqAtt,     this._pollBase.inqAtt)     ||
            changed(d.latestHistory,    this._pollBase.history);
          if (needsRefresh) {
            const isNewInquiry = changed(d.latestInquiry, this._pollBase.inquiry);
            this._pollBase.inquiry = d.latestInquiry;
            this._pollBase.step    = d.latestStep;
            this._pollBase.stepUpd = d.latestStepUpd;
            this._pollBase.att     = d.latestAtt;
            this._pollBase.inqAtt  = d.latestInqAtt;
            this._pollBase.history = d.latestHistory;
            await this.refreshInquiries();
            if (isNewInquiry) this.addToast('New inquiry received', 'info');
          }
          // Follow-up added or completed  invalidate followUps cache so strips refresh on next open
          if (changed(d.latestFollowUp, this._pollBase.fu) || changed(d.latestFuCompleted, this._pollBase.fuCompleted)) {
            this._pollBase.fu          = d.latestFollowUp;
            this._pollBase.fuCompleted = d.latestFuCompleted;
            this.followUps = {}; // clear cache  strips reload lazily on next expand
          }
          // New pending approval request
          if (d.pendingApprovals > this._pollBase.pending) {
            this._pollBase.pending = d.pendingApprovals;
            const r = await fetch('api/accounts.php').then(r=>r.json());
            if (r.ok) this.accounts = r.data;
            this.addToast('New user approval request', 'info');
          } else {
            this._pollBase.pending = d.pendingApprovals;
          }
          // A new alert can replace a read one without changing the count.
          if (d.latestUnreadId !== this._pollBase.latestUnreadId || d.unreadNotifications !== this._pollBase.unread) {
            await this.fetchNotifications();
            this._pollBase.latestUnreadId = d.latestUnreadId;
            this._pollBase.unread = d.unreadNotifications;
          }
          // New messages — badge + soft realtime (also when unread count unchanged)
          const latestMsg = Number(d.latestMessageId || 0);
          const msgChanged = d.unreadMessages !== this._pollBase.unreadMsg
            || (latestMsg > 0 && latestMsg !== this._latestMessageId);
          if (d.unreadMessages !== this._pollBase.unreadMsg) {
            this._pollBase.unreadMsg = d.unreadMessages;
            this.unreadMessages = d.unreadMessages;
          }
          if (msgChanged) {
            if (latestMsg > 0) this._latestMessageId = latestMsg;
            if (this.view === 'messages') {
              await this.refreshContacts();
              await this.refreshGroups();
              await this.pollOpenThread();
            }
          }
          // New announcements  live-refresh the feed if it's open, badge otherwise
          if (d.unreadAnnouncements !== this._pollBase.unreadAnn) {
            this._pollBase.unreadAnn = d.unreadAnnouncements;
            if (this.view === 'announcements') await this.loadAnnouncements();
            else this.unreadAnnouncements = d.unreadAnnouncements;
          }
          const pendingLeaves = d.pendingLeaves || 0;
          if (pendingLeaves !== this._pollBase.pendingLeaves) {
            const was = this._pollBase.pendingLeaves;
            this._pollBase.pendingLeaves = pendingLeaves;
            this.pendingLeaves = pendingLeaves;
            if (this.view === 'leave') await this.loadLeaves();
            else if (pendingLeaves > was) this.addToast('New leave request', 'info');
          }
        } catch(e) { /* silent  offline or server busy */ }
      };
      await poll(); // immediate first ping to set baseline
      // ponytail: self-rescheduling timeout instead of setInterval so the delay can adapt each tick
      const schedule = () => {
        const fast = this.view === 'messages' || this.view === 'announcements';
        setTimeout(async () => { await poll(); schedule(); }, fast ? 3000 : 10000);
      };
      schedule();
    },

    _remap(data) {
      return data.map(i => {
        const old = this.inquiries.find(x => x.id === i.id);
        return {
          ...i,
          _open: old?._open || false,
          _adminRemark: old?._adminRemark ?? i.admin_remark ?? '',
          _adminRemarkSaving: false,
          _teamRemark: old?._teamRemark ?? i.team_remark ?? '',
          _teamRemarkSaving: false,
          history: old?.history || [],
          _historyLoaded: old?._historyLoaded || false,
          steps: (i.steps||[]).map(s => {
            const os = (old?.steps||[]).find(x => x.id === s.id);
            const reassigned = os && os.assigned_to !== s.assigned_to;
            return { ...s, _remark: reassigned ? (s.remark || '') : (os?._remark ?? s.remark ?? ''), _saved: os?._saved || false, _remarkOpen: os?._remarkOpen || false, _instruction: s.instruction||'', _instrSaved: false };
          })
        };
      });
    },

    // ── Computed ──
    get isAdmin()      { return this.currentRole==='Master Admin'||this.currentRole==='Admin'; },
    get isMasterAdmin(){ return this.currentRole==='Master Admin'; },
    get isClient()     { return this.currentRole==='Client'; },
    get pendingCount() { return this.accounts.filter(a=>a.status==='pending').length; },
    get unreadCount()  { return this.notifications.filter(n=>!n.is_read).length; },
    isOnline(id) {
      return this.onlineIds.some(x => Number(x) === Number(id));
    },
    lastSeenLabel(id) {
      const ts = this.lastSeen[id] || this.lastSeen[String(id)];
      if (!ts) return 'Offline';
      const t = new Date(String(ts).replace(' ','T')).getTime();
      if (!t) return 'Offline';
      const mins = Math.round((Date.now() - t) / 60000);
      if (mins < 1)  return 'Last seen just now';
      if (mins < 60) return 'Last seen '+mins+'m ago';
      const hrs = Math.round(mins / 60);
      if (hrs < 24)  return 'Last seen '+hrs+'h ago';
      return 'Last seen '+new Date(t).toLocaleDateString([], {day:'2-digit', month:'short'});
    },
    /**
     * People you can assign work to: yourself first and shown as "Me", then
     * everyone else A–Z. Picking yourself is the commonest case, and your own
     * name in a list of colleagues is easy to miss.
     * _label/_sub are display only — _value stays the real name the DB stores.
     */
    get assignableAccounts() {
      return this.accounts
        .filter(a => a.status === 'approved')
        .map(a => {
          const isMe = a.id === this.currentUserId;
          return {
            ...a,
            _isMe: isMe,
            _label: isMe ? 'Me' : a.name,
            _sub: isMe ? a.name + ' · ' + a.role : a.role,
          };
        })
        .sort((x, y) => (y._isMe - x._isMe) || x.name.localeCompare(y.name));
    },
    /** "Me" for yourself, the plain name for everyone else. */
    assigneeLabel(name) {
      return name === this.currentUser ? 'Me' : name;
    },
    /** Same rule for a team's own member list (keyed by account_id, not name). */
    assignableMembers(team) {
      return ((team && team.members) || [])
        .map(m => ({ ...m, _isMe: Number(m.account_id) === this.currentUserId }))
        .map(m => ({ ...m, _label: m._isMe ? 'Me · ' + m.name : m.name }))
        .sort((x, y) => (y._isMe - x._isMe) || String(x.name).localeCompare(String(y.name)));
    },

    /**
     * Fetch whatever the current page needs. Called once at boot and again on
     * every view change, so a page works whether it was navigated to or loaded
     * directly by URL — which is the only way in since the multi-page split.
     */
    loadViewData() {
      switch (this.view) {
        case 'resources':     this.loadResources(); break;
        case 'announcements': this.loadAnnouncements(); break;
        case 'leave':         this.loadLeaves(); break;
        case 'warnings':      this.loadWarnings(); break;
        case 'teams':         this.loadTeams(); break;
        case 'calendar':      this.loadHolidays(); break;
        case 'notes':         this.loadNotes(); break;
        case 'messages':      this.refreshContacts(); this.refreshGroups(); break;
      }
    },

    get messagingContacts() {
      const summaryById = {};
      this.contacts.forEach(c => summaryById[c.account_id] = c);
      return this.accounts
        .filter(a => a.id !== this.currentUserId && a.status === 'approved')
        .filter(a => !this.isClient || a.role !== 'Client')
        .map(a => {
          const s = summaryById[a.id];
          return { ...a, unread: s ? s.unread : 0, last_at: s ? s.last_at : '', last_body: s ? s.last_body : '',
                   _lastTime: this._fmtMsgListTime(s && s.last_at),
                   _lastFull: s && s.last_at ? this._fmtMsgFull(s.last_at) : '',
                   online: this.isOnline(a.id),
                   _initials: a.name.split(' ').slice(0,2).map(w=>w[0]||'').join('').toUpperCase() };
        })
        // Plain roster order. The chat list re-ranks by recency below; the member
        // pickers (create group / add members) want a predictable A–Z list.
        .sort((x, y) => x.name.localeCompare(y.name));
    },
    /**
     * Newest conversation first — whoever last sent or received sits on top.
     * last_at is 'YYYY-MM-DD HH:MM:SS', so it sorts lexically; contacts and groups
     * with no history yet ('' / null) fall below and keep their roster order,
     * which .sort() preserves because it is stable.
     * Shared so the Chat and Group tabs rank the same way.
     */
    _byRecency(a, b) {
      const x = a.last_at || '', y = b.last_at || '';
      if (x && y) return x < y ? 1 : x > y ? -1 : 0;
      return x ? -1 : (y ? 1 : 0);
    },
    get filteredContacts() {
      const q = this.msgSearch.trim().toLowerCase();
      // Copy before sorting — sorting the reactive source in place re-triggers the getter.
      const list = q
        ? this.messagingContacts.filter(c => c.name.toLowerCase().includes(q) || c.role.toLowerCase().includes(q)
            || String(c.last_body || '').toLowerCase().includes(q))
        : [...this.messagingContacts];
      return list.sort(this._byRecency);
    },
    get filteredGroups() {
      const q = this.msgSearch.trim().toLowerCase();
      const list = q
        ? (this.msgGroups || []).filter(g => String(g.name || '').toLowerCase().includes(q)
            || String(g.last_body || '').toLowerCase().includes(q))
        : [...(this.msgGroups || [])];
      return list.sort(this._byRecency);
    },
    get filteredThread() {
      const q = this.msgThreadSearch.trim().toLowerCase();
      if (!q) return this.thread;
      return this.thread.filter(m => {
        if (String(m.body || '').toLowerCase().includes(q)) return true;
        if (String(m.sender_name || '').toLowerCase().includes(q)) return true;
        return (m._files || []).some(f => String(f).toLowerCase().includes(q));
      });
    },
    get msgHasOpenChat() {
      return !!(this.activeContact || this.activeGroup);
    },
    get activeChatSharedFiles() {
      const out = [];
      const isGroup = !!this.activeGroup;
      this.thread.forEach(m => {
        (m._files || []).forEach(f => {
          out.push({
            msgId: m.id,
            name: f,
            isImage: this.isMsgImage(f),
            at: m.created_at,
            isGroup,
          });
        });
      });
      return out.slice().reverse();
    },
    get createGroupMemberOptions() {
      const q = (this.createGroupSearch || '').trim().toLowerCase();
      const list = this.messagingContacts;
      if (!q) return list;
      return list.filter(c => c.name.toLowerCase().includes(q) || String(c.role || '').toLowerCase().includes(q));
    },
    get createGroupSelectedCount() {
      return (this.createGroupForm.memberIds || []).length;
    },
    get canDeleteActiveGroup() {
      return !!this.isAdmin;
    },
    get addMembersOptions() {
      const existing = new Set((this.activeGroup?.members || []).map(m => Number(m.id)));
      const q = (this.addMembersSearch || '').trim().toLowerCase();
      return this.messagingContacts.filter(c => {
        if (existing.has(Number(c.id))) return false;
        if (!q) return true;
        return c.name.toLowerCase().includes(q) || String(c.role || '').toLowerCase().includes(q);
      });
    },

    get viewingEmployee() { return !!this.employee && this.employee !== this.currentUser; },
    // Admin → every approved staff name; grant holders → only their subjects (+ self for clarity)
    get employeeFilterNames() {
      if (this.isAdmin) {
        return this.accounts.filter(a => a.status==='approved' && a.role!=='Client').map(a => a.name);
      }
      const names = [this.currentUser, ...(this.viewGrantSubjects||[])];
      return [...new Set(names.filter(Boolean))];
    },
    // Calendar picker: same people as employee filter — includes granted users with zero inquiries
    get calUserOptions() {
      return this.employeeFilterNames;
    },

    /** Distinct client names on the active board (for Launch Project filter). */
    get clientFilterNames() {
      const names = [];
      const seen = new Set();
      this.boardScopedInquiries.forEach(i => {
        const n = String(i.client || '').trim();
        if (!n) return;
        const key = n.toLowerCase();
        if (seen.has(key)) return;
        seen.add(key);
        names.push(n);
      });
      return names.sort((a, b) => a.localeCompare(b, undefined, { sensitivity: 'base' }));
    },

    get viewTitle() {
      if (this.view === 'dashboard' && !this.boardActive) return 'Dashboard';
      if ((this.view === 'dashboard' && this.boardActive) || this.view === 'inquiries') {
        return this.dashBoard === 'internal' ? 'Internal Task' : 'Launch Project';
      }
      return {dashboard:'Dashboard',tasks:'My Tasks',approvals:'User Management',reminders:'Reminders',reports:'Reports',messages:'Chat',attendance:'Attendance',calendar:'Inquiry Calendar',announcements:'Announcements',leave:'Leave',warnings:'Warnings',teams:'Teams',notes:'My Diary',resources:'Company Document',sales_team:'Company Register',vendors:'Vendor Register',new_inquiry:'Inquiry Register',data:'Data'}[this.view]||'';
    },

    get isLaunchProjectBoard() {
      return ((this.view === 'dashboard' && this.boardActive) || this.view === 'inquiries') && this.dashBoard === 'client';
    },

    get boardCreateLabel() {
      if (!this.boardActive || (this.view !== 'dashboard' && this.view !== 'inquiries')) return '';
      return this.dashBoard === 'internal' ? 'Internal Task' : 'Launch Project';
    },

    get boardInquiryType() {
      return this.dashBoard === 'internal' ? 'Internal Usage' : 'Client Project';
    },

    /** Visible inquiries limited to the active Client/Internal board (dashboard list). */
    get boardScopedInquiries() {
      const type = this.boardInquiryType;
      return this.visibleInquiries.filter(i => (i.inquiry_type || 'Client Project') === type);
    },

    get boardCounts() {
      let client = 0, internal = 0;
      this.visibleInquiries.forEach(i => {
        if ((i.inquiry_type || 'Client Project') === 'Internal Usage') internal++;
        else if ((i.inquiry_type || 'Client Project') === 'Client Project') client++;
      });
      return { client, internal };
    },

    get filteredNotes() {
      const q = (this.noteSearch || '').trim().toLowerCase();
      if (!q) return this.callNotes;
      return this.callNotes.filter(n =>
        (n.title || '').toLowerCase().includes(q) || (n.body || '').toLowerCase().includes(q)
      );
    },

    get clientSuggestions() {
      const q = (this.addInquiryForm.client || '').trim().toLowerCase();
      if (q.length < 1) return [];
      return this._allClientNames.filter(c => c.toLowerCase().includes(q)).slice(0, 6);
    },

    get clientCheck() {
      const name = this.addInquiryForm.client.trim();
      const type = this.addInquiryForm.clientType;
      if (name.length < 2) return null;
      const exists = this.inquiries.some(i => i.client.toLowerCase() === name.toLowerCase());
      if (type === 'New') {
        return exists
          ? { kind:'warning', text:'A client named "'+name+'" already exists in records. Consider changing the type to "Existing" or "Repeat".' }
          : { kind:'success', text:'Client is new no existing records found.' };
      }
      return exists
        ? { kind:'info', text:'Client found in existing records.' }
        : { kind:'warning', text:'No records found for "'+name+'". If this is a new client, change the type to "New".' };
    },

    // Owner, creator, or assigned on any step the one definition of "this user's inquiry"
    _inqBelongsTo(inq, name) {
      return inq.current_owner===name || inq.created_by===name
          || (inq.steps||[]).some(s => s.assigned_to===name || s.assigned_by===name);
    },

    _fuBelongsTo(fu, name) { return fu.assigned_to===name || fu.created_by===name; },

    get visibleInquiries() {
      if (this.isAdmin) return this.inquiries;
      // Server already filters by role + view grants; mirror here for client-side stats
      const allowed = new Set([this.currentUser, ...(this.viewGrantSubjects||[])]);
      return this.inquiries.filter(inq => {
        if (allowed.has(inq.created_by) || allowed.has(inq.current_owner)) return true;
        return (inq.steps||[]).some(s => allowed.has(s.assigned_to) || allowed.has(s.assigned_by));
      });
    },

    // Midnight rollover for a tab left open across a month boundary. Only moves the scope when the
    // user is still sitting on the month the portal picked itself a hand-picked month, or
    // "All months", is never stomped mid-session.
    _rollMonth(nowMonth) {
      if (nowMonth === this._autoMonth) return;
      if (this.inqMonth === this._autoMonth) this.inqMonth = nowMonth;
      // Calendar rolls on the same guard; a day picked in the old month is no longer on the grid
      if (this.calMonth === this._autoMonth) { this.calMonth = nowMonth; this.calDate = ''; }
      this._autoMonth = nowMonth;
    },

    // Rows for the month dropdown: every month that has inquiries on the active board.
    get monthTabs() {
      const cur = this.todayStr.slice(0,7);
      const counts = { [cur]: 0 }, open = {}; // current month always listed, even on day one
      this.boardScopedInquiries.forEach(i => {
        const k = this._inqDateKey(i).slice(0,7);
        if (!k) return;
        counts[k] = (counts[k] || 0) + 1;
        if (!this.isClosed(i)) open[k] = (open[k] || 0) + 1;
      });
      return Object.keys(counts).sort().reverse()
        .map(k => ({ key:k, count:counts[k], open:open[k] || 0, label:this.monthLabel(k) }));
    },

    // Safety net for the strict month boundary: unclosed inquiries parked in months other than
    // the one on screen. Surfaced on the dropdown so August's leftovers can't be forgotten.
    get otherMonthsOpen() {
      if (!this.inqMonth) return 0; // "All months" already shows everything
      return this.monthTabs.reduce((n, m) => n + (m.key === this.inqMonth ? 0 : m.open), 0);
    },

    // Portal shows one month at a time on the active Client/Internal board.
    get monthInquiries() {
      if (!this.inqMonth) return this.boardScopedInquiries;
      return this.boardScopedInquiries.filter(i => this._inqDateKey(i).slice(0,7) === this.inqMonth);
    },

    get filtered() {
      // Split once, not per row. Multiple words are ANDed, so "asha proposal" finds the inquiry
      // Asha owns that is at proposal stage order and field don't matter.
      const terms = this.search ? this.search.toLowerCase().split(/\s+/).filter(Boolean) : null;
      const onDash = this.view === 'dashboard' || this.view === 'inquiries';
      return this.monthInquiries.filter(inq => {
        const isClosed = i => this.isClosed(i);
        const isInvoiced = i => (i.project_status || '') === 'Invoiced';
        if (this.statFilter==='active'     && (isClosed(inq) || (inq.project_status || 'Active') !== 'Active')) return false;
        if (this.statFilter==='done'       && (!isClosed(inq) || isInvoiced(inq))) return false;
        if (this.statFilter==='invoiced'   && !isInvoiced(inq))      return false;
        if (this.statFilter==='received'   && (isClosed(inq) || inq.stage!=='Inquiry')) return false;
        if (this.statFilter==='inProgress' && (isClosed(inq) || inq.stage==='Inquiry')) return false;
        // Drill-down must match the card above it — an inquiry someone else owns is not my overdue.
        if (this.statFilter==='overdue'    && !this.isOverdueFor(inq, this.overdueSubject)) return false;
        if (this.employee && !this._inqBelongsTo(inq, this.employee)) return false;
        if (this.clientFilter && String(inq.client || '').trim() !== this.clientFilter) return false;
        if (this.categoryFilter && inq.project_category!==this.categoryFilter) return false;
        // Dashboard board owns type; typeFilter only for non-board contexts.
        if (!onDash && this.typeFilter && inq.inquiry_type!==this.typeFilter) return false;
        if (this.dateFilter==='today' && !this._isCreatedToday(inq)) return false;
        if (terms) {
          const hay = this._haystack(inq);
          if (!terms.every(t => hay.includes(t))) return false;
        }
        return true;
      });
    },

    get pagedInqs() {
      const s = this._inqPage * 15;
      return this.filtered.slice(s, s + 15);
    },

    // Compact page list: 1 … 4 5 6 … 48 — never dump every page into the footer.
    get inqPageList() {
      const total = Math.ceil(this.filtered.length / 15);
      if (total <= 1) return [];
      if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
      const cur = this._inqPage + 1;
      const set = new Set([1, total, cur, cur - 1, cur + 1, cur - 2, cur + 2]);
      const pages = [...set].filter(p => p >= 1 && p <= total).sort((a, b) => a - b);
      const out = [];
      let prev = 0;
      pages.forEach(p => {
        if (prev && p - prev > 1) out.push('...');
        out.push(p);
        prev = p;
      });
      return out;
    },

    get stats() {
      const v = this.monthInquiries;
      // Closed: Stage 5 steps OR Stage 4 lost path "Inquiry Closed" OR legacy closed
      const isClosed = i => this.isClosed(i);
      const isInvoiced = i => (i.project_status || '') === 'Invoiced';
      const isActive = i => !isClosed(i) && (i.project_status || 'Active') === 'Active';
      // Inquiry Received: Stage 1, not yet actioned
      const isReceived = i => !isClosed(i) && i.stage==='Inquiry';
      // In Progress: Stages 2-4 active (not closed, past initial receipt)
      const isInProgress = i => !isClosed(i) && i.stage!=='Inquiry';
      return {
        total:      v.length,
        active:     v.filter(isActive).length,
        received:   v.filter(isReceived).length,
        inProgress: v.filter(isInProgress).length,
        done:       v.filter(i => isClosed(i) && !isInvoiced(i)).length,
        invoiced:   v.filter(isInvoiced).length,
        overdue:    v.filter(i=>this.isOverdueFor(i, this.overdueSubject)).length,
      };
    },

    get chips() {
      const sfLabel = {active:'Active Projects',received:'Inquiry Received',inProgress:'In Progress',done:'Closed',invoiced:'Invoiced',overdue:'Overdue'};
      return [
        this.statFilter  && { label:'Filter: '+(sfLabel[this.statFilter]||this.statFilter), clear:()=>this.statFilter='' },
        this.employee    && { label:'Employee: '+this.employee,   clear:()=>this.employee='' },
        this.clientFilter && { label:'Client: '+this.clientFilter, clear:()=>this.clientFilter='' },
        this.categoryFilter && { label:'Category: '+this.categoryFilter, clear:()=>this.categoryFilter='' },
        (this.view !== 'dashboard' && this.view !== 'inquiries') && this.typeFilter && { label:'Type: '+this.typeFilter, clear:()=>this.typeFilter='' },
        this.dateFilter  && { label:'Created: Today',             clear:()=>this.dateFilter='' },
        this.inqMonth && { label:'Month: '+this.monthLabel(this.inqMonth), clear:()=>this.inqMonth='' },
      ].filter(Boolean);
    },

    setDashBoard(board) {
      const raw = (board || '').toLowerCase();
      if (raw !== 'internal' && raw !== 'client') {
        // Dashboard home — no board in URL
        this.boardActive = false;
        this.statFilter = '';
        this.typeFilter = '';
        this.clientFilter = '';
        this._inqPage = 0;
        this.syncBoardUrl();
        return;
      }
      const next = raw === 'internal' ? 'internal' : 'client';
      const same = this.boardActive && this.dashBoard === next;
      this.boardActive = true;
      if (!same) {
        this.dashBoard = next;
        this.statFilter = '';
        this.typeFilter = '';
        this.clientFilter = '';
        this._inqPage = 0;
        // Keep month when it has rows on the new board; otherwise fall back to All months.
        if (this.inqMonth && this.monthInquiries.length === 0) {
          this.inqMonth = '';
        }
      }
      this.syncBoardUrl();
    },

    syncBoardUrl() {
      try {
        if (this.view !== 'dashboard' && this.view !== 'inquiries') return;
        const u = new URL(window.location.href);
        if (this.boardActive) {
          u.searchParams.set('board', this.dashBoard);
        } else {
          u.searchParams.delete('board');
        }
        window.history.replaceState({}, '', u.pathname + u.search + u.hash);
      } catch (_) {}
    },

    boardFromInquiryType(type) {
      return type === 'Internal Usage' ? 'internal' : 'client';
    },

    get customRoles() {
      const std = ['Client','Member','Master Admin'];
      return [...new Set(this.accounts.map(a=>a.role).filter(r=>!std.includes(r)))];
    },

    // Both lists skip closed inquiries: once an inquiry is won, lost or paid, its leftover steps
    // are not work anyone still owes, so they drop off My Tasks instead of nagging forever.
    get tasksAssignedToMe() {
      const out = [];
      this.inquiries.forEach(inq => {
        if (this.isClosed(inq)) return;
        (inq.steps||[]).forEach(step => {
          if (step.assigned_to===this.currentUser && !['Done','Completed','Cancelled'].includes(step.status))
            out.push({ inq, step });
        });
      });
      return out;
    },
    get tasksAssignedByMe() {
      const out = [];
      this.inquiries.forEach(inq => {
        if (this.isClosed(inq)) return;
        (inq.steps||[]).forEach(step => {
          if (step.assigned_by===this.currentUser && step.assigned_to!==this.currentUser && !['Done','Completed','Cancelled'].includes(step.status))
            out.push({ inq, step });
        });
      });
      return out;
    },

    // A step keeps date and time in one string: "01 Sep 2026 · 02:30 PM".
    stepDueDate(step) { return String(step.due || '').split('·')[0].trim(); },

    // Rows written before the due column was widened lost their AM/PM to truncation ("· 02:30 ").
    // The server reads those as end of day, so hide the fragment here rather than show a half-time
    // that nothing honours. Same test as due_ts() in includes/functions.php keep them in step.
    stepDueTime(step) {
      const t = (String(step.due || '').split('·')[1] || '').trim();
      return /^\d{1,2}:\d{2}\s*[AP]M$/i.test(t) ? t.toUpperCase() : '';
    },

    // Due state for a task card. Reuses the server's `overdue` flag as the single source of truth
    // for lateness (it already accounts for status and the parent inquiry) and only adds the
    // "today" distinction, which a plain overdue/not-overdue split cannot express.
    stepDueState(step) {
      if (!step.due || step.due === 'TBD') return 'none';
      if (step.overdue) return 'overdue';
      const d = this.inqDateToIso(this.stepDueDate(step));
      if (!d) return 'none';
      return d === this.officeDate() ? 'today' : 'upcoming';
    },

    stepDueLabel(step) {
      const raw = this.stepDueDate(step);
      switch (this.stepDueState(step)) {
        case 'none':  return 'No due date';
        case 'today': return 'Due today';
        case 'overdue': {
          const days = Math.round((new Date(this.todayStr) - new Date(raw)) / 86400000);
          return days <= 0 ? 'Overdue' : days + (days === 1 ? ' day overdue' : ' days overdue');
        }
        default: return 'Due ' + raw;
      }
    },
    toggleTaskGroup(key) {
      this.taskGroupsClosed = this.taskGroupsClosed.includes(key)
        ? this.taskGroupsClosed.filter(k => k !== key)
        : [...this.taskGroupsClosed, key];
    },

    // The list as report sections. myTasks is already urgency-sorted, so bucketing keeps that
    // order inside each group and empty groups simply don't render.
    get myTaskGroups() {
      const labels = { overdue:'Overdue', today:'Due today', upcoming:'Upcoming', none:'No due date' };
      return ['overdue','today','upcoming','none']
        .map(k => ({ key:k, label:labels[k], items:this.myTasks.filter(t => this.stepDueState(t.step) === k) }))
        .filter(g => g.items.length);
    },

    // Most urgent first a task list sorted by inquiry id makes you hunt for what's actually late.
    get myTasks() {
      const rank = { overdue:0, today:1, upcoming:2, none:3 };
      const ts   = s => { const d = new Date(this.stepDueDate(s)); return isNaN(d) ? Infinity : d.getTime(); };
      const list = this.taskViewFilter==='by_me' ? this.tasksAssignedByMe : this.tasksAssignedToMe;
      return [...list].sort((a,b) =>
        rank[this.stepDueState(a.step)] - rank[this.stepDueState(b.step)] || ts(a.step) - ts(b.step));
    },

    get teamWorkload() {
      const counts = {};
      this.visibleInquiries.forEach(inq => {
        (inq.steps||[]).forEach(s => {
          if (s.status !== 'Done' && s.status !== 'Cancelled' && s.assigned_to)
            counts[s.assigned_to] = (counts[s.assigned_to]||0) + 1;
        });
      });
      return Object.entries(counts).map(([name,tasks])=>({name,tasks})).sort((a,b)=>b.tasks-a.tasks);
    },


    // ── Helpers ──
    resetFilters() { this.search=''; this.employee=''; this.clientFilter=''; this.categoryFilter=''; this.typeFilter=''; this.statFilter=''; this.dateFilter=''; this.inqMonth=''; this._inqPage=0; },

    initials(name) { return (name||'').split(' ').slice(0,2).map(w=>w[0]).join('').toUpperCase(); },

    stageLabel(stage) {
      const n = {'Inquiry':1,'Communication / Proposal':2,'Decision':3,'Project Execution':4,'Closure':5};
      const label = {'Closure':'Closed'};
      return n[stage] ? 'S'+n[stage]+' · '+(label[stage]||stage) : stage;
    },
    stageClass(stage) {
      const m={ 
        'Inquiry':'bg-[#EEF4FF] text-[#175CD3]',
        'Communication / Proposal':'bg-[#F4F3FF] text-[#5925DC]',
        'Decision':'bg-[#FFF6ED] text-[#C4320A]',
        'Project Execution':'bg-[#EFF8FF] text-[#026AA2]',
        'Closure':'bg-[#ECFDF3] text-[#166534]',
        // legacy
        'Inquiry Received':'bg-[#EEF4FF] text-[#175CD3]',
        'Proposal Sent':'bg-[#F4F3FF] text-[#5925DC]',
        'Proposal Won':'bg-[#ECFDF3] text-[#16803C]','Proposal Lost':'bg-[#FEF3F2] text-[#B42318]',
        'Invoice Sent':'bg-[#FFF7ED] text-[#C2410C]',
        'Payment Received':'bg-[#ECFDF3] text-[#166534]','Project Closed':'bg-[#ECFDF3] text-[#166534]',
      };
      return m[stage]||'bg-[#F2F4F7] text-[#667085]';
    },

    outcomeClass(outcome) {
      const m={
        'Inquiry Received':'bg-[#EEF4FF] text-[#175CD3]',
        'Inquiry Created':'bg-[#EEF4FF] text-[#175CD3]',
        'Initial Communication':'bg-[#EFF8FF] text-[#026AA2]',
        'Proposal Submitted':'bg-[#F4F3FF] text-[#5925DC]',
        'Follow-up Sent':'bg-[#F4F3FF] text-[#5925DC]',
        'Awaiting Client Response':'bg-[#FFFAEB] text-[#B54708]',
        'Project Won':'bg-[#ECFDF3] text-[#16803C]',
        'Project Lost':'bg-[#FEF3F2] text-[#B42318]',
        'Questionnaire':'bg-[#EFF8FF] text-[#026AA2]',
        'Link Testing':'bg-[#EFF8FF] text-[#026AA2]',
        'Field Work':'bg-[#EFF8FF] text-[#026AA2]',
        'Project Delivered':'bg-[#F0FDF4] text-[#15803D]',
        'Invoice Sent':'bg-[#FFF7ED] text-[#C2410C]',
        'Payment Received':'bg-[#ECFDF3] text-[#166534]',
        'Inquiry Closed':'bg-[#ECFDF3] text-[#166534]',
        // legacy
        'In Progress':'bg-[#EFF8FF] text-[#026AA2]',
        'Won':'bg-[#ECFDF3] text-[#16803C]',
        'Lost':'bg-[#FEF3F2] text-[#B42318]',
        'No Reply':'bg-[#FFFAEB] text-[#B54708]',
        'On Hold':'bg-[#F2F4F7] text-[#344054]',
        'Cancelled':'bg-[#F2F4F7] text-[#667085]',
      };
      return m[outcome]||'bg-[#F2F4F7] text-[#667085]';
    },

    // Project Status drives closed vs open stage-type lists (replaces Ownership Open/Closed).
    get currentStageSteps() {
      return this.isClosedProjectStatus(this.stageForm.projectStatus)
        ? ALL_OUTCOMES.filter(o =>  CLOSED_OUTCOMES.includes(o))
        : ALL_OUTCOMES.filter(o => !CLOSED_OUTCOMES.includes(o));
    },

    // Which pipeline step an outcome belongs to. Drives the read-only stepper and the `stage`
    // column, so the two can never disagree about where an inquiry sits.
    stageNumOf(outcome) {
      const n = {
        'Inquiry Received':1,'Inquiry Created':1,'In Progress':1,
        'Initial Communication':2,'Proposal Submitted':2,'Follow-up Sent':2,'Awaiting Client Response':2,'No Reply':2,'On Hold':2,
        'Project Won':3,'Project Lost':3,'Won':3,'Lost':3,'Cancelled':3,
        'Questionnaire':4,'Link Testing':4,'Field Work':4,'Project Delivered':4,'Invoice Sent':4,
        'Project Won and Started':4,'Project Running':4,'Project Completed':4,
        'Payment Received':5,'Inquiry Closed':5,'Completed':5,
      };
      return n[outcome] || 1;
    },

    onProjectStatusInStage() {
      if (!this.currentStageSteps.includes(this.stageForm.stageStep)) this.stageForm.stageStep = '';
      this.syncStageNum();
    },
    syncStageNum() {
      this.stageForm.stageNum = this.stageForm.stageStep ? this.stageNumOf(this.stageForm.stageStep)
                                                         : (this.isClosedProjectStatus(this.stageForm.projectStatus) ? 5 : 1);
    },

    stepStatusClass(status) {
      const m={
        'New':'bg-[#EEF4FF] text-[#175CD3]',
        'Pending':'bg-[#FFFAEB] text-[#B54708]',
        'In Progress':'bg-[#EFF8FF] text-[#026AA2]',
        'Completed':'bg-[#ECFDF3] text-[#16803C]',
        'Done':'bg-[#ECFDF3] text-[#16803C]',
        'Other':'bg-[#F4F3FF] text-[#5925DC]',
        'Rejected':'bg-[#FEF3F2] text-[#B42318]',
        'Cancelled':'bg-[#F2F4F7] text-[#667085]',
      };
      return m[status]||'bg-[#F2F4F7] text-[#667085]';
    },

    // P1/P8: Dynamic status options assigners/admins can approve(Done) or reject
    stepStatusOptions(step) {
      return ['In Progress','Pending','Completed','Other'];
    },

    roleBadge(role) {
      if (role==='Master Admin') return '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#5925DC]">⚑ Master Admin</span>';
      if (role==='Admin')        return '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#175CD3]">⚑ Admin</span>';
      if (role==='Client')       return '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#B54708]">◉ Client</span>';
      if (role==='Member')       return '<span class="text-[10px] font-semibold text-[#344054]">Member</span>';
      const safe = role.replace(/[<>&"]/g, c=>({'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;'}[c]));
      return '<span class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#667085] bg-[#F2F4F7] px-1.5 py-0.5 rounded-[4px]">◈ '+safe+'</span>';
    },

    statusPill(status) {
      if (status==='approved') return '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#ECFDF3] text-[#16803C]">✓ Active</span>';
      if (status==='rejected') return '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FEF3F2] text-[#B42318]">✕ Rejected</span>';
      if (status==='blocked')  return '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#F2F4F7] text-[#344054]">⊘ Blocked</span>';
      return '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FFFAEB] text-[#B54708]">◴ Pending</span>';
    },

    canDeleteStep(step) { return this.isAdmin || step.assigned_by===this.currentUser; },

    // ── Toasts ──
    addToast(msg, type='success') {
      const id = Date.now();
      this.toasts.push({ id, msg, type });
      setTimeout(()=>{ this.toasts=this.toasts.filter(t=>t.id!==id); }, 4000);
    },

    // ── API helpers ──
    async api(url, body) {
      // ponytail: base64-encode HTML strings so ModSecurity WAF doesn't flag <tags> as XSS
      const _b64 = s => btoa(encodeURIComponent(s).replace(/%([0-9A-F]{2})/g, (_, p) => String.fromCharCode('0x'+p)));
      const safe = Object.fromEntries(Object.entries(body).map(([k,v]) => [k, typeof v==='string' && /</.test(v) ? '__b64__'+_b64(v) : v]));
      try {
        const r = await fetch(url, { method:'POST', headers: spHeaders(true), body: JSON.stringify(safe) });
        const text = await r.text();
        try {
          const res = JSON.parse(text.replace(/^﻿/, ''));
          if (res.expired) { window.location.href = 'login.php'; return res; }
          return res;
        } catch {
          console.error('Non-JSON response from '+url+':', text.slice(0,300));
          return { ok:false, message:'Server error. ('+(text.replace(/^﻿/,'').slice(0,120)||'empty response')+')' };
        }
      } catch (err) {
        console.error('Fetch failed:', err);
        return { ok:false, message:'Network error: '+err.message };
      }
    },

    async refreshInquiries() {
      try {
        const text = await fetch('api/inquiries.php').then(r => r.text());
        const d = JSON.parse(text.replace(/^﻿/, ''));
        if (d.ok && Array.isArray(d.data)) {
          this.inquiries = this._remap(d.data);
          this.$nextTick(() => this.checkDueWarnings());
        }
      } catch(e) { console.error('refreshInquiries failed:', e); }
    },

    // ── Stage Update ──
    async openStageUpdate(inq) {
      this.stageUpdateFor = inq;
      if (!inq._historyLoaded) {
        const d = await this.api('api/inquiry.php', { action:'load_history', id:inq.id });
        if (d.ok) { inq.history = d.data; inq._historyLoaded = true; }
      }
      // Map current outcome → stageNum
      const numMap = {
        'Inquiry Received':1,'Inquiry Created':1,
        'Initial Communication':2,'Proposal Submitted':2,'Follow-up Sent':2,'Awaiting Client Response':2,
        'Project Won':3,'Project Lost':3,
        'Questionnaire':4,'Link Testing':4,'Field Work':4,'Project Delivered':4,'Invoice Sent':4,
        'Payment Received':5,'Inquiry Closed':5,
        // legacy
        'In Progress':1,'Won':3,'Project Won and Started':4,'Project Running':4,'Project Completed':4,
        'Lost':3,'No Reply':2,'On Hold':2,'Cancelled':3,
      };
      this.stageForm = {
        projectStatus: inq.project_status || (this.isClosed(inq) ? 'Closed' : 'Active'),
        ownership: this.isClosed(inq) ? 'Closed' : 'Open',
        stageNum: numMap[inq.outcome] || 1,
        stageStep: inq.outcome || '',
        remark: '',
        deliveryDate: inq.delivery_date || '',
        followUpDate: inq.follow_up_date || '',
        proposalValue: inq.proposal_value || '',
        finalValue: inq.final_value || '',
        finalRemark: '',
        _finalRemarkErr: false,
      };
    },
    async saveStageUpdate() {
      if (!this.stageUpdateFor || this._stageSaving) return;
      if (!this.stageForm.stageStep) { this.addToast('Please select a Stage Type','error'); return; }
      if (!this.stageForm.finalRemark.trim()) { this.stageForm._finalRemarkErr=true; this.addToast('Final Updated Status is required','error'); return; }
      if (this.stageForm.projectStatus === 'Closed' && this.openSteps(this.stageUpdateFor).length > 0) {
        this.addToast('Cannot set Closed while tasks are still open','error');
        return;
      }
      this._stageSaving = true;
      const stageLabels = {1:'Inquiry',2:'Communication / Proposal',3:'Decision',4:'Project Execution',5:'Closure'};
      const stage = this.isClosedProjectStatus(this.stageForm.projectStatus)
        ? 'Closure'
        : stageLabels[this.stageNumOf(this.stageForm.stageStep)] || 'Inquiry';
      const payload = {
        stage,
        outcome: this.stageForm.stageStep,
        projectStatus: this.stageForm.projectStatus || 'Active',
        outcome_reason: '',
        remark: this.stageForm.remark,
        deliveryDate: this.stageForm.deliveryDate,
        followUpDate: this.stageForm.followUpDate,
        proposalValue: this.stageForm.proposalValue,
        finalValue: this.stageForm.finalValue,
        finalRemark: this.stageForm.finalRemark,
      };
      const d = await this.api('api/inquiry.php', { action:'stage_update', id:this.stageUpdateFor.id, ...payload });
      this._stageSaving = false;
      if (d.ok) { this.inquiries = this._remap(d.data); this.stageUpdateFor=null; this.addToast('Stage updated'); }
      else this.addToast(d.message,'error');
    },

    // ── Closed check — hides "Complete Inquiry" once the inquiry is closed ──
    // Was a hand-copied list missing the 'Completed' / 'Project Lost' outcomes and the
    // 'Cancelled' stage, so those closures still offered a Complete button. Delegate to
    // isClosed(), which reads the CLOSED_OUTCOMES / CLOSED_STAGES injected from PHP.
    isInquiryClosed(inq) { return this.isClosed(inq); },

    // Tasks still owing work — mirrors SETTLED_STEP_STATUSES in includes/functions.php.
    // The server enforces this; here it only greys the button out before you click it.
    openSteps(inq) {
      return (inq.steps || []).filter(s => !['Done','Completed','Rejected','Cancelled'].includes(s.status));
    },

    toggleProjectStatusMenu(inq) {
      if (!inq) return;
      this.projectStatusMenuId = this.projectStatusMenuId === inq.id ? null : inq.id;
    },
    /** Complete Inquiry dropdown: Active/Hold/Invoiced apply now; Closed opens remark modal. */
    async pickCompleteInquiryStatus(inq, status) {
      this.projectStatusMenuId = null;
      if (!inq || !status) return;
      if (status === (inq.project_status || 'Active')) return;
      if (status === 'Closed') {
        if (this.openSteps(inq).length > 0) {
          this.addToast('Cannot set Closed while tasks are still open', 'error');
          return;
        }
        this.openCompleteInquiry(inq);
        return;
      }
      await this.setProjectStatus(inq, status);
    },
    // ── Quick complete: remark then set Project Status = Closed ──
    openCompleteInquiry(inq) {
      this.completeInquiryFor = inq;
      this.completeInquiryRemark = '';
      this._completeInquiryErr = false;
    },
    async submitCompleteInquiry() {
      if (!this.completeInquiryFor || this._completingInquiry) return;
      const remark = this.completeInquiryRemark.trim();
      if (!remark) { this._completeInquiryErr = true; return; }
      this._completingInquiry = true;
      const d = await this.api('api/inquiry.php', {
        action: 'stage_update', id: this.completeInquiryFor.id,
        stage: 'Closure', outcome: 'Inquiry Closed', projectStatus: 'Closed',
        outcomeReason: remark, remark, finalRemark: remark,
      });
      this._completingInquiry = false;
      if (d.ok) { this.inquiries = this._remap(d.data); this.completeInquiryFor = null; this.addToast('Project status → Closed'); }
      else this.addToast(d.message||'Failed to complete inquiry','error');
    },

    // ── Add Task ──
    openAddTask(inq) {
      this.addTaskFor=inq;
      const today = new Date().toLocaleDateString('en-CA');
      this.taskForm={ assignedTo:[], due: today, dueTime:'', instruction:'', errors:{} };
      this.$nextTick(() => { if(this.$refs.taskFiles) this.$refs.taskFiles.value=''; });
    },
    async saveTask() {
      if (!this.addTaskFor || this._taskSaving) return;
      this.taskForm.errors = {};
      if (this.addTaskFor.inquiry_type === 'Internal Usage') {
        this.taskForm.due = this.officeDate();
      }
      if (!this.taskForm.assignedTo.length) this.taskForm.errors.assignedTo = 'Please select at least one user to assign to.';
      if (!this.taskForm.due)              this.taskForm.errors.due          = 'Due date is required.';
      if (!this.taskForm.dueTime)          this.taskForm.errors.dueTime      = 'Due time is required.';
      if (!this.stripHtml(this.taskForm.instruction).trim()) this.taskForm.errors.instruction = 'Task instruction is required.';
      if (Object.keys(this.taskForm.errors).length) return;
      this._taskSaving = true;
      try {
        const d = await this.api('api/inquiry.php', { action:'add_step', inquiryId:this.addTaskFor.id, ...this.taskForm });
        if (!d.ok) { this.addToast(d.message,'error'); return; }
        const files = this.$refs.taskFiles?.files;
        // One task per assignee, so every one of them needs the attachments \u2014
        // the first step alone would leave the others looking at an empty task.
        // ponytail: re-uploads per assignee; add a server-side fan-out copy if
        // big files to many people ever becomes common.
        const stepIds = d.stepIds?.length ? d.stepIds : (d.stepId ? [d.stepId] : []);
        if (files && files.length > 0 && stepIds.length) {
          let up = { ok: false };
          for (const sid of stepIds) {
            const fd = new FormData();
            fd.append('step_id', sid);
            for (const f of files) fd.append('files[]', f);
            up = await fetch('api/upload.php', { method:'POST', headers:spHeaders(false), body: fd })
              .then(r=>r.text()).then(t=>{try{return JSON.parse(t.replace(/^\uFEFF/,''))}catch{return {ok:false}}}).catch(()=>({ok:false}));
            if (!up.saved?.length) break; // first failure is the one worth reporting
          }
          await this.refreshInquiries();
          this.addTaskFor = null;
          if (up.saved?.length) this.addToast('Task added '+up.saved.length+' file(s) uploaded');
          else { this.addToast('Task added'); this.addToast(this._uploadError(up), 'error'); }
        } else {
          this.inquiries = this._remap(d.data);
          this.addTaskFor = null;
          this.addToast('Task added');
        }
        this.$nextTick(() => this.checkDueWarnings());
      } finally {
        this._taskSaving = false;
      }
    },

    // ── Step status ──
    async updateStepStatus(inquiryId, stepId, status) {
      const d = await this.api('api/inquiry.php', { action:'step_status', stepId, status });
      if (d.ok) { this.inquiries = this._remap(d.data); this.addToast('Status updated'); }
      else this.addToast(d.message||'Failed to update status','error');
    },

    // ── Step instruction ──
    async saveInstruction(stepId, instruction, step) {
      const d = await this.api('api/inquiry.php', { action:'step_instruction', stepId, instruction });
      if (d.ok) {
        step._instrSaved = true;
        setTimeout(() => { step._instrSaved = false; }, 2000);
        this.addToast('Instruction saved');
      } else {
        this.addToast(d.message||'Failed to save instruction','error');
      }
    },

    async saveRemark(inquiryId, stepId, remark, step) {
      const d = await this.api('api/inquiry.php', { action:'step_remark', stepId, remark });
      if (d.ok) {
        this.inquiries = this._remap(d.data);
        this.addToast('Remark saved');
      } else this.addToast(d.message,'error');
    },

    async autoSaveRemark(inquiryId, stepId, remark, step) {
      if (!(remark||'').trim()) return;
      const d = await this.api('api/inquiry.php', { action:'step_remark', stepId, remark });
      if (d.ok) {
        step._remarkSaved = true;
        setTimeout(() => { step._remarkSaved = false; }, 2000);
      }
    },

    async saveAdminRemark(inq) {
      inq._adminRemarkSaving = true;
      const d = await this.api('api/inquiry.php', { action:'admin_remark', inquiryId:inq.id, remark:inq._adminRemark });
      inq._adminRemarkSaving = false;
      if (d.ok) { this.inquiries = this._remap(d.data); this.adminRemarkFor = null; this.addToast('Admin remark saved'); }
      else this.addToast(d.message||'Failed to save remark','error');
    },

    async saveTeamRemark(inq) {
      inq._teamRemarkSaving = true;
      const d = await this.api('api/inquiry.php', { action:'team_remark', inquiryId:inq.id, remark:inq._teamRemark });
      inq._teamRemarkSaving = false;
      if (d.ok) { this.inquiries = this._remap(d.data); this.teamRemarkFor = null; this.addToast('Remark saved'); }
      else this.addToast(d.message||'Failed to save remark','error');
    },

    async deleteTeamRemark(inq) {
      if (!confirm('Delete this remark?')) return;
      const d = await this.api('api/inquiry.php', { action:'team_remark', inquiryId:inq.id, remark:'' });
      if (d.ok) { this.inquiries = this._remap(d.data); this.addToast('Remark deleted'); }
      else this.addToast(d.message||'Failed to delete remark','error');
    },

    // ── Delete step ──
    async deleteStep(inquiryId, stepId) {
      const d = await this.api('api/inquiry.php', { action:'delete_step', stepId });
      if (d.ok) { this.inquiries = this._remap(d.data); this.addToast('Step removed','info'); }
      else this.addToast(d.message||'Failed to delete step','error');
    },

    // ── Delete whole inquiry (Master Admin only) ──
    async deleteInquiry(inq) {
      if (!confirm(`Delete inquiry ${inq.id} (${inq.client})?\n\nThis will also delete all steps, history, and notifications. This cannot be undone.`)) return;
      const d = await this.api('api/inquiry.php', { action:'delete_inquiry', id: inq.id });
      if (d.ok) { this.inquiries = this._remap(d.data); this.addToast('Inquiry deleted','info'); }
      else this.addToast(d.message||'Failed to delete inquiry','error');
    },

    // ── Inquiry attachments ──
    async uploadInquiryFiles(inq, input) {
      if (!input.files || !input.files.length) return;
      const fd = new FormData();
      fd.append('inquiry_id', inq.id);
      for (const f of input.files) fd.append('files[]', f);
      const d = await fetch('api/upload.php', { method:'POST', headers:spHeaders(false), body: fd })
        .then(r=>r.text()).then(t=>{try{return JSON.parse(t.replace(/^﻿/,''))}catch{return {ok:false,message:'Server error'}}}).catch(()=>({ok:false,message:'Upload failed'}));
      input.value = '';
      if (d.ok && d.saved?.length) {
        this.inquiries = this._remap(d.data);
        this.addToast(d.saved.length+' file(s) uploaded');
        if (d.errors?.length) this.addToast(this._uploadError(d), 'error'); // partial success
      } else this.addToast(this._uploadError(d), 'error');
    },
    async deleteInquiryAttachment(inq, att) {
      const d = await this.api('api/inquiry.php', { action:'delete_inquiry_attachment', id: att.id });
      if (d.ok) { this.inquiries = this._remap(d.data); this.addToast('Attachment removed','info'); }
      else this.addToast(d.message,'error');
    },

    // ── Convert "28 Jul 2026" → "2026-07-28" for <input type="date"> ──
    toIsoDate(str) {
      if (!str || str === 'TBD') return '';
      const months = {Jan:'01',Feb:'02',Mar:'03',Apr:'04',May:'05',Jun:'06',Jul:'07',Aug:'08',Sep:'09',Oct:'10',Nov:'11',Dec:'12'};
      const m = str.match(/^(\d{1,2})\s+(\w{3})\s+(\d{4})/);
      if (!m) return '';
      return m[3]+'-'+(months[m[2]]||'01')+'-'+m[1].padStart(2,'0');
    },
    // ── Extract "03:30 PM" → "15:30" (H:i) from a due string like "28 Jul 2026 · 03:30 PM" ──
    toIsoTime(str) {
      if (!str) return '';
      const m = str.match(/·\s*(\d{1,2}):(\d{2})\s*([AP]M)/i);
      if (!m) return '';
      let h = parseInt(m[1]); const min = m[2]; const ap = m[3].toUpperCase();
      if (ap === 'PM' && h < 12) h += 12;
      if (ap === 'AM' && h === 12) h = 0;
      return h.toString().padStart(2,'0') + ':' + min;
    },
    stripHtml(html) { const d=document.createElement('div'); d.innerHTML=html||''; return d.textContent||d.innerText||''; },

    // One lowercase blob of everything a person might type looking for an inquiry: ids, names,
    // both date formats, contact details, stage/outcome, money, remarks, and every task on it.
    // Only built while the search box has text, so it costs nothing the rest of the time.
    _haystack(inq) {
      const steps = inq.steps || [];
      return [
        inq.id, inq.internal_task_code, this.shortInqId(inq.id), inq.date, inq.created_at, inq.inquiry_type, inq.project_category, inq.client, inq.designation,
        inq.company, inq.country, inq.client_type, inq.created_by, inq.current_owner,
        inq.due_date, inq.due_time, inq.delivery_date, inq.follow_up_date,
        inq.stage, inq.outcome, inq.outcome_reason, inq.proposal_value, inq.final_value,
        inq.email, inq.secondary_email, inq.phone, inq.website, inq.email_subject,
        inq.team_remark_by,
        this.stripHtml(inq.requirement || ''),
        this.stripHtml(inq.admin_remark || ''),
        this.stripHtml(inq.team_remark || ''),
        ...steps.flatMap(s => [s.assigned_to, s.assigned_by, s.status, this.stripHtml(s.instruction || '')]),
      ].filter(Boolean).join(' ').toLowerCase();
    },
    showReqPopup(e, html, label) {
      const r = e.currentTarget.getBoundingClientRect();
      const popupMaxH = 280;
      const x = Math.min(r.left, window.innerWidth - 320);
      let y = r.bottom + 6 + window.scrollY;
      const viewBottom = window.scrollY + window.innerHeight;
      if (y + popupMaxH > viewBottom) {
        // Not enough room below  flip above the row instead
        y = Math.max(window.scrollY + 8, r.top + window.scrollY - popupMaxH - 6);
      }
      this.reqPopup = { show: true, text: this.stripHtml(html), label: label || 'Email Subject', x, y };
    },
    hideReqPopup() { this.reqPopup.show = false; },
    // Display last 4 digits of inquiry id (e.g. SP-2026-041 → 0041). Full id stays in title/tooltip.
    shortInqId(id) {
      const parts = String(id || '').split('-');
      const last = parts[parts.length - 1] || String(id || '');
      const digits = last.replace(/\D/g, '');
      if (!digits) return id || '—';
      return digits.length >= 4 ? digits.slice(-4) : digits.padStart(4, '0');
    },
    linkify(html) {
      const sanitized = DOMPurify.sanitize(html||'', {ADD_ATTR:['target','rel']});
      const div = document.createElement('div');
      div.innerHTML = sanitized;
      const walk = node => {
        if (node.nodeType===3 && /https?:\/\//.test(node.textContent)) {
          const span = document.createElement('span');
          let offset = 0;
          for (const match of node.textContent.matchAll(/https?:\/\/[^\s<>"]+/g)) {
            span.append(node.textContent.slice(offset, match.index));
            const link = document.createElement('a');
            link.href = link.textContent = match[0];
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.style.cssText = 'color:#1268F3;text-decoration:underline;word-break:break-all';
            span.append(link);
            offset = match.index + match[0].length;
          }
          span.append(node.textContent.slice(offset));
          node.parentNode.replaceChild(span, node);
        } else if (node.nodeType===1 && node.tagName!=='A') {
          Array.from(node.childNodes).forEach(walk);
        }
      };
      Array.from(div.childNodes).forEach(walk);
      return div.innerHTML;
    },

    // ── Flatpickr helpers ──
    _fpCls: 'w-full text-[13px] border border-[#E4E7EC] rounded-[8px] pl-9 pr-3 py-2 focus:outline-none focus:border-[#1268F3] bg-white cursor-pointer caret-transparent',
    _fpClsSm: 'text-[11px] border border-[#E4E7EC] rounded-[6px] pl-6 pr-2 py-1.5 bg-white focus:outline-none focus:border-[#1268F3] text-[#344054] w-full cursor-pointer caret-transparent',
    _fpDate(el, get, set, wk, sm, opts={}) {
      const fp = flatpickr(el, {
        dateFormat: 'Y-m-d', altInput: true, altFormat: 'd M Y · D', allowInput: false,
        defaultDate: get() || null,
        altInputClass: sm ? this._fpClsSm : this._fpCls,
        onChange(d) { set(d[0] ? d[0].toLocaleDateString('en-CA') : '') },
        ...opts
      });
      this.$watch(wk, v => v ? fp.setDate(v, false) : fp.clear());
      return fp;
    },
    _fpTime(el, get, set, wk) {
      const toD = v => { if (!v || !/^\d{1,2}:\d{2}/.test(String(v))) return null; const [h,m]=String(v).split(':'); const d=new Date(); d.setHours(+h,+m,0,0); return d; };
      const commit = d => {
        if (!d || !d[0]) { set(''); return; }
        set(d[0].getHours().toString().padStart(2,'0') + ':' + d[0].getMinutes().toString().padStart(2,'0'));
      };
      const fp = flatpickr(el, {
        enableTime: true, noCalendar: true, dateFormat: 'h:i K', time_24hr: false, minuteIncrement: 1,
        allowInput: false, defaultDate: toD(get()),
        onChange: commit,
        onClose: commit,
      });
      this.$watch(wk, v => v ? fp.setDate(toD(v), false) : fp.clear());
      return fp;
    },

    // ── Update step due date (optionally with time) ──
    async updateStepDue(stepId, isoDate, inquiryId, dueTime = '') {
      const d = await this.api('api/inquiry.php', { action:'update_step_due', stepId, due: isoDate, dueTime });
      if (d.ok) {
        this.inquiries = this._remap(d.data);
        this.addToast('Due date updated');
        this.$nextTick(() => this.checkDueWarnings());
      }
      else this.addToast(d.message,'error');
    },

    // ── Reassign step ──
    async updateStepAssignee(stepId, assignedTo, inquiryId) {
      const d = await this.api('api/inquiry.php', { action:'update_step_assignee', stepId, assignedTo, inquiryId });
      if (d.ok) { this.inquiries = this._remap(d.data); this.addToast('Step reassigned'); }
      else this.addToast(d.message,'error');
    },

    // ── Upload files for an existing step ──
    async uploadStepFiles(stepId, files, inquiryId) {
      if (!files || files.length === 0) return;
      const fd = new FormData();
      fd.append('step_id', stepId);
      for (const f of files) fd.append('files[]', f);
      const d = await fetch('api/upload.php', { method:'POST', headers:spHeaders(false), body: fd })
        .then(r=>r.text()).then(t=>{try{return JSON.parse(t.replace(/^﻿/,''))}catch{return {ok:false,message:'Server error'}}}).catch(()=>({ok:false,message:'Upload failed'}));
      if (d.ok && d.saved?.length) {
        const inq = this.inquiries.find(i => i.id == inquiryId);
        if (inq) { const step = inq.steps.find(s => s.id == stepId); if (step) step.attachments = [...(step.attachments||[]), ...d.saved]; }
        this.addToast(d.saved.length+' file(s) uploaded');
      } else this.addToast(this._uploadError(d), 'error');
    },

    // The server now says *why* each file was dropped — a bad type, a size limit, an unwritable
    // uploads folder. Showing that beats the old guess of "check allowed types", which sent
    // people hunting the wrong problem when it was really a permission on the server.
    _uploadError(d) {
      if (d?.errors?.length) return d.errors.length === 1 ? d.errors[0]
        : d.errors[0] + ' (+' + (d.errors.length - 1) + ' more)';
      return d?.message || 'Upload failed';
    },

    openStepUpload(stepId, inquiryId) {
      this._stepUploadFor = { stepId, inquiryId };
      this._stepUploadFiles = [];
      this._stepUploading = false;
    },

    async submitStepUpload() {
      if (!this._stepUploadFor || !this._stepUploadFiles.length || this._stepUploading) return;
      this._stepUploading = true;
      try {
        await this.uploadStepFiles(this._stepUploadFor.stepId, this._stepUploadFiles, this._stepUploadFor.inquiryId);
        this._stepUploadFor = null;
        this._stepUploadFiles = [];
      } catch(e) {
        this.addToast('Upload failed','error');
      } finally {
        this._stepUploading = false;
      }
    },

    async deleteStepAttachment(stepId, filename, inquiryId) {
      if (!confirm('Remove this attachment?')) return;
      const d = await this.api('api/inquiry.php', { action:'delete_step_attachment', stepId, filename });
      if (d.ok) {
        const inq = this.inquiries.find(i => i.id == inquiryId);
        if (inq) { const step = inq.steps.find(s => s.id == stepId); if (step) step.attachments = (step.attachments||[]).filter(f => f !== filename); }
        this.addToast('Attachment removed','info');
      } else this.addToast(d.message||'Failed to remove attachment','error');
    },

    get summaryParts() {
      if (!this.summaryFor) return [];
      const inq = this.summaryFor;
      const parts = [];
      const who = inq.created_by || 'the team';
      const client = inq.client || '';
      const company = inq.company || '';
      const country = inq.country || '';
      const type = inq.client_type ? `${inq.client_type} client` : 'client';
      const location = [company, country].filter(Boolean).join(', ');
      const clientLine = client + (location ? ` (${location})` : '');
      parts.push({ type: 'intro', text: `On ${inq.date || ''}, ${who} created an inquiry for ${clientLine} a ${type}.` });
      (inq.steps || []).forEach((s, i) => {
        parts.push({
          type: 'task', num: i + 1,
          from: s.assigned_by || '', to: s.assigned_to || '',
          instr: this.stripHtml(s.instruction || '').trim().slice(0, 150) || 'No specific instruction.',
          status: s.status || 'New',
          remark: (s.remark || '').trim(),
        });
      });
      const stage = this.stageLabel(inq.stage || '');
      parts.push({ type: 'status', text: `Currently at ${stage}${inq.outcome ? ' · ' + inq.outcome : ''}, managed by ${inq.current_owner || ''}.` });
      return parts;
    },

    // ── Summary ──
    async openSummary(inq) {
      this.summaryFor = inq;
      this._reqExpanded = false;
      this._summaryCellExpand = {};
      // Closed inquiries often keep Final Updated Status on stage_history.final_remark;
      // load history once so Summary can show it when outcome_reason is empty.
      if (inq && this.isClosed(inq) && !inq._historyLoaded) {
        const d = await this.api('api/inquiry.php', { action: 'load_history', id: inq.id });
        if (d.ok) {
          inq.history = d.data || [];
          inq._historyLoaded = true;
          if (this.summaryFor && this.summaryFor.id === inq.id) {
            this.summaryFor = { ...inq };
          }
        }
      }
    },
    /** Final Updated Status text for Summary — inquiry field first, then latest history. */
    summaryFinalStatus(inq) {
      if (!inq) return '';
      const direct = String(inq.outcome_reason || '').trim();
      if (direct) return direct;
      const hist = inq.history || [];
      for (let i = hist.length - 1; i >= 0; i--) {
        const h = hist[i] || {};
        const text = String(h.final_remark || h.outcome_reason || h.remark || '').trim();
        if (text) return text;
      }
      return '';
    },
    wordCount(text) {
      const raw = String(text || '').replace(/\s+/g, ' ').trim();
      return raw ? raw.split(' ').length : 0;
    },
    truncateWords(text, maxWords = 6) {
      const raw = String(text || '').replace(/\s+/g, ' ').trim();
      if (!raw) return '';
      const words = raw.split(' ');
      if (words.length <= maxWords) return raw;
      return words.slice(0, maxWords).join(' ') + '…';
    },
    escapeHtml(text) {
      return String(text || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    },
    summaryCellKey(kind, id) { return kind + ':' + id; },
    summaryCellExpanded(kind, id) {
      return !!this._summaryCellExpand[this.summaryCellKey(kind, id)];
    },
    toggleSummaryCell(kind, id) {
      const k = this.summaryCellKey(kind, id);
      this._summaryCellExpand = { ...this._summaryCellExpand, [k]: !this._summaryCellExpand[k] };
    },

    // ── Add / Edit Inquiry ──
    openAddInquiry() {
      this.editingInquiryId = null;
      this.launchingSalesInquiryId = null;
      this._inquirySave = '';
      this.addInquiryForm = {
        inquiryType: this.boardInquiryType,
        date: new Date().toLocaleDateString('en-CA'),
        projectLaunchDate: new Date().toLocaleDateString('sv-SE', {timeZone:'Asia/Kolkata'}),
        projectEndDate: '',
        projectCategory: '',
        projectSubcategory: '',
        client: '',
        designation: '',
        company: '',
        country: 'India',
        clientType: 'New',
        requirement: '',
        assignTo: this.currentUser ? [this.currentUser] : [],
        dueDate: this.boardInquiryType === 'Internal Usage' ? this.officeDate() : '',
        dueTime: '',
        proposalValue: '',
        email: '',
        emailSecondary: '',
        phone: '',
        website: '',
        emailSubject: '',
        taskInstruction: '',
        createdBy: this.currentUser,
        scheduleFollowUp: false,
        followUpNote: '',
        followUpDate: new Date().toLocaleDateString('en-CA'),
        followUpTime: '',
        followUpAssignedTo: '',
        _files: null,
        errors: {},
      };
      this.addInquiryOpen = true;
    },
    closeAddInquiry() {
      this.addInquiryOpen = false;
      this.editingInquiryId = null;
      this.launchingSalesInquiryId = null;
      this._inquirySave = '';
      if (this.addInquiryForm) this.addInquiryForm.errors = {};
    },
    /**
     * From New Inquiry “Launch Project” column: switch to Launch Project board
     * and open the create form prefilled from the sales inquiry + company.
     */
    openLaunchFromSalesInquiry(payload) {
      const p = payload || {};
      const salesId = Number(p.salesInquiryId || 0);
      if (!salesId) {
        this.addToast('Sales inquiry is required to launch.', 'error');
        return;
      }
      this.editingInquiryId = null;
      this.launchingSalesInquiryId = salesId;
      this._inquirySave = '';
      this.view = 'dashboard';
      window.__spPage = 'dashboard';
      this.boardActive = true;
      this.dashBoard = 'client';
      try {
        const href = (window.__spPageHrefs && window.__spPageHrefs.dashboard) || 'index.php';
        const u = new URL(href, location.href);
        u.searchParams.set('board', 'client');
        history.pushState({}, '', u.pathname + u.search + u.hash);
      } catch (_) {}
      document.title = this.viewTitle + ' — Survey Pacific Work Journey';

      const dueIso = this.inqDateToIso(p.dueDate) || String(p.dueDate || '').slice(0, 10) || '';
      const dateIso = this.inqDateToIso(p.date) || String(p.date || '').slice(0, 10) || new Date().toLocaleDateString('en-CA');
      const code = p.salesCode || ('INQ-' + String(salesId).padStart(6, '0'));
      this.addInquiryForm = {
        inquiryType: 'Client Project',
        date: dateIso,
        projectLaunchDate: new Date().toLocaleDateString('sv-SE', {timeZone:'Asia/Kolkata'}),
        projectEndDate: '',
        projectCategory: p.projectCategory || '',
        projectSubcategory: p.projectSubcategory || '',
        client: p.client || '',
        designation: p.designation || '',
        company: p.company || '',
        country: p.country || 'India',
        clientType: p.clientType || 'Existing',
        requirement: p.requirement || '',
        assignTo: (Array.isArray(p.assignTo) && p.assignTo.length) ? [...p.assignTo] : (this.currentUser ? [this.currentUser] : []),
        dueDate: dueIso || (() => {
          const d = new Date();
          d.setDate(d.getDate() + 7);
          return d.toLocaleDateString('en-CA');
        })(),
        dueTime: '',
        proposalValue: p.proposalValue || '',
        email: p.email || '',
        emailSecondary: p.emailSecondary || '',
        phone: p.phone || '',
        website: p.website || '',
        emailSubject: p.emailSubject || '',
        taskInstruction: p.taskInstruction || ('Continue from sales inquiry ' + code + '.'),
        createdBy: this.currentUser,
        scheduleFollowUp: false,
        followUpNote: '',
        followUpDate: new Date().toLocaleDateString('en-CA'),
        followUpTime: '',
        followUpAssignedTo: '',
        _files: null,
        errors: {},
      };
      this.addInquiryOpen = true;
      this.$nextTick(() => document.querySelector('.sp-main-scroll')?.scrollTo(0, 0));
    },
    /** Parse stored inquiry dates ("07 Dec 2026" / ISO) into YYYY-MM-DD for flatpickr. */
    inqDateToIso(raw) {
      const s = String(raw || '').trim();
      if (!s) return '';
      if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.slice(0, 10);
      const m = s.match(/(\d{1,2})\s+([A-Za-z]{3})\s+(\d{4})/);
      if (!m) return '';
      const mon = { Jan:'01',Feb:'02',Mar:'03',Apr:'04',May:'05',Jun:'06',Jul:'07',Aug:'08',Sep:'09',Oct:'10',Nov:'11',Dec:'12' };
      const mm = mon[m[2]] || mon[m[2].slice(0,1).toUpperCase()+m[2].slice(1,3).toLowerCase()];
      if (!mm) return '';
      return m[3] + '-' + mm + '-' + String(m[1]).padStart(2, '0');
    },
    openEditInquiry(inq) {
      if (!inq || !inq.id || !this.isLaunchProjectBoard) return;
      if ((inq.inquiry_type || 'Client Project') === 'Internal Usage') {
        this.addToast('Edit is only available on Launch Project.', 'info');
        return;
      }
      this.editingInquiryId = inq.id;
      const dueRaw = String(inq.due_date || '').split('·')[0].trim();
      this.addInquiryForm = {
        inquiryType: 'Client Project',
        date: this.inqDateToIso(inq.date) || new Date().toLocaleDateString('en-CA'),
        projectLaunchDate: inq.project_launch_date || '',
        projectEndDate: inq.project_end_date || '',
        projectCategory: inq.project_category || '',
        projectSubcategory: inq.project_subcategory || '',
        client: inq.client || '',
        designation: inq.designation || '',
        company: inq.company || '',
        country: inq.country || 'India',
        clientType: inq.client_type || (inq.is_new ? 'New' : 'Repeat'),
        requirement: inq.requirement || '',
        assignTo: [],
        dueDate: this.inqDateToIso(dueRaw) || '',
        dueTime: inq.due_time || '',
        proposalValue: inq.proposal_value || '',
        email: inq.email || '',
        emailSecondary: inq.secondary_email || '',
        phone: inq.phone || '',
        website: inq.website || '',
        emailSubject: inq.email_subject || '',
        taskInstruction: '',
        createdBy: inq.created_by || this.currentUser,
        scheduleFollowUp: false,
        followUpNote: '',
        followUpDate: new Date().toLocaleDateString('en-CA'),
        followUpTime: '',
        followUpAssignedTo: '',
        _files: null,
        errors: {},
      };
      this.addInquiryOpen = true;
    },
    setInquiryType(type) {
      this.addInquiryForm.inquiryType = type;
      if (type === 'Internal Usage') {
        this.addInquiryForm.dueDate = this.officeDate();
        delete this.addInquiryForm.errors.dueDate;
      }
    },
    officeDate() {
      return new Date().toLocaleDateString('sv-SE', {timeZone:'Asia/Kolkata'});
    },
    todayLabel() {
      return new Date().toLocaleDateString([], { timeZone:'Asia/Kolkata', weekday:'short', day:'2-digit', month:'short', year:'numeric' });
    },
    async loadProjectCategories() {
      try {
        const d = await fetch('api/categories.php?action=list', { headers: spHeaders(true) }).then(r => r.json());
        if (d.ok && Array.isArray(d.data)) this.projectCategories = d.data;
      } catch (_) { /* keep empty until retry */ }
    },
    get topCategories() {
      return (this.projectCategories || []).filter(c => !c.parent_id);
    },
    get selectedCategoryRow() {
      const name = (this.addInquiryForm.projectCategory || '').trim().toLowerCase();
      if (!name) return null;
      return this.topCategories.find(c => String(c.name).toLowerCase() === name) || null;
    },
    get selectedSubcategories() {
      const parent = this.selectedCategoryRow;
      if (!parent) return [];
      return (this.projectCategories || []).filter(c => Number(c.parent_id || 0) === Number(parent.id));
    },
    get canRemoveSelectedCategory() {
      const row = this.selectedCategoryRow;
      return !!(row && Number(row.is_default) !== 1);
    },
    openCategoryModal(mode = 'category', parentId = null) {
      if (!this.isAdmin) { this.addToast('Only Admin can add project categories.', 'error'); return; }
      this._catDropOpen = false;
      this._subcatDropOpen = false;
      this._catConfirmRemoveId = null;
      const pid = parentId || (this.selectedCategoryRow ? String(this.selectedCategoryRow.id) : (this.topCategories[0] ? String(this.topCategories[0].id) : ''));
      this.catModal = {
        open: true,
        mode: mode === 'subcategory' ? 'subcategory' : 'category',
        parentId: pid,
        name: '',
        saving: false,
        error: '',
      };
      this.$nextTick(() => this.$refs.catModalInput?.focus());
    },
    async submitCategoryModal() {
      if (!this.isAdmin) { this.addToast('Only Admin can add project categories.', 'error'); return; }
      const name = (this.catModal.name || '').trim();
      const isSub = this.catModal.mode === 'subcategory';
      if (!name) {
        this.catModal.error = isSub ? 'Subcategory name is required.' : 'Category name is required.';
        return;
      }
      let parentId = null;
      if (isSub) {
        parentId = Number(this.catModal.parentId || 0);
        if (!parentId) {
          this.catModal.error = 'Please select a parent category.';
          return;
        }
      }
      this.catModal.saving = true;
      this.catModal.error = '';
      const d = await this.api('api/categories.php', { action: 'add', name, parent_id: parentId });
      this.catModal.saving = false;
      if (!d.ok) {
        this.catModal.error = d.message || 'Could not add category.';
        return;
      }
      const row = d.data;
      if (!this.projectCategories.some(c => String(c.id) === String(row.id))) {
        this.projectCategories = [...this.projectCategories, row]
          .sort((a, b) => (b.is_default - a.is_default) || String(a.name).localeCompare(String(b.name)));
      }
      if (isSub) {
        const parent = this.topCategories.find(c => Number(c.id) === Number(parentId));
        if (parent) this.addInquiryForm.projectCategory = parent.name;
        this.addInquiryForm.projectSubcategory = row.name;
      } else {
        this.addInquiryForm.projectCategory = row.name;
        this.addInquiryForm.projectSubcategory = '';
      }
      delete this.addInquiryForm.errors.projectCategory;
      this.catModal.open = false;
      this.addToast(d.existed ? ('Using existing “' + row.name + '”') : ('Added “' + row.name + '”'));
    },
    addProjectCategory() {
      this.openCategoryModal('category');
    },
    async removeProjectCategory(target = null) {
      if (!this.isAdmin) { this.addToast('Only Admin can remove project categories.', 'error'); return; }
      let row = target;
      if (!row) {
        const name = (this.addInquiryForm.projectCategory || '').trim();
        if (!name) { this.addToast('Select a category to remove.', 'error'); return; }
        row = (this.projectCategories || []).find(c => String(c.name).toLowerCase() === name.toLowerCase());
      }
      if (!row) { this.addToast('Category not found.', 'error'); return; }
      if (Number(row.is_default) === 1) {
        this.addToast('Built-in categories (Online / Offline) cannot be removed.', 'error');
        return;
      }
      this._catConfirmRemoveId = null;
      const d = await this.api('api/categories.php', { action:'remove', id: row.id, name: row.name });
      if (!d.ok) { this.addToast(d.message || 'Could not remove category.', 'error'); return; }
      if (Array.isArray(d.data)) this.projectCategories = d.data;
      else this.projectCategories = this.projectCategories.filter(c => String(c.id) !== String(row.id) && Number(c.parent_id || 0) !== Number(row.id));
      if (!row.parent_id && String(this.addInquiryForm.projectCategory || '').toLowerCase() === String(row.name).toLowerCase()) {
        this.addInquiryForm.projectCategory = '';
        this.addInquiryForm.projectSubcategory = '';
      } else if (row.parent_id && String(this.addInquiryForm.projectSubcategory || '').toLowerCase() === String(row.name).toLowerCase()) {
        this.addInquiryForm.projectSubcategory = '';
      }
      this.addToast(d.message || ('Removed “'+row.name+'”'));
    },
    async addInquiry() {
      this.addInquiryForm.errors = {};
      const e = this.addInquiryForm.errors;
      const isEdit = !!this.editingInquiryId;
      const isClientProject = this.addInquiryForm.inquiryType !== 'Internal Usage';
      if (!isClientProject) {
        this.addInquiryForm.dueDate = this.officeDate();
      }
      const {projectLaunchDate, projectEndDate} = this.addInquiryForm;
      if (isClientProject && projectEndDate && (!projectLaunchDate || projectEndDate < projectLaunchDate)) {
        e.projectEndDate = 'Choose a launch date on or before the end date.';
      }
      if (isClientProject && !this.addInquiryForm.client.trim())         e.client          = 'Client name is required.';
      if (isClientProject && !this.addInquiryForm.company.trim())        e.company         = 'Company is required.';
      if (!this.addInquiryForm.emailSubject.trim())                     e.emailSubject    = 'Email subject is required.';
      if (!this.stripHtml(this.addInquiryForm.requirement).trim())      e.requirement     = 'Requirement is required.';
      if (!isEdit) {
        if (!this.addInquiryForm.assignTo.length)                         e.assignTo        = 'Please select at least one user.';
        if (!this.stripHtml(this.addInquiryForm.taskInstruction).trim())  e.taskInstruction = 'Task instruction is required.';
        if (!this.addInquiryForm.dueDate)                                 e.dueDate         = 'Due date is required.';
        if (!this.isLaunchProjectBoard && !this.addInquiryForm.dueTime)   e.dueTime         = 'Due time is required.';
        if (!isClientProject && this.addInquiryForm.dueDate && this.addInquiryForm.dueDate !== this.officeDate()) {
          e.dueDate = 'Internal tasks can only be due today.';
        }
      }
      if (isClientProject && !this.addInquiryForm.country.trim())        e.country         = 'Country is required.';
      if (isClientProject && !this.addInquiryForm.website.trim())        e.website         = 'Website is required.';
      const em = this.addInquiryForm.email.trim();
      if (isClientProject && !em)                                        e.email           = 'Primary email is required.';
      else if (em && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(em))            e.email           = 'Enter a valid email address.';
      const em2 = this.addInquiryForm.emailSecondary.trim();
      if (em2 && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(em2)) e.emailSecondary = 'Enter a valid email address.';
      if (!isEdit && this.addInquiryForm.scheduleFollowUp) {
        if (!this.addInquiryForm.followUpNote.trim()) e.followUpNote = 'Follow-up note is required.';
        if (!this.addInquiryForm.followUpDate) e.followUpDate = 'Follow-up date is required.';
      }
      if (Object.keys(e).length) return;
      if (this._addingInquiry) return;
      this._addingInquiry = true;
      this._inquirySave = 'saving';
      const fmtDate = iso => { if (!iso) return ''; const [y,m,d]=iso.split('-'); const mon=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][+m-1]; return d+' '+mon+' '+y; };
      const body = {
        inquiryType: this.addInquiryForm.inquiryType,
        ...(isClientProject ? {projectLaunchDate, projectEndDate} : {}),
        projectCategory: this.addInquiryForm.projectCategory,
        projectSubcategory: this.addInquiryForm.projectCategory ? (this.addInquiryForm.projectSubcategory || '') : '',
        date: this.addInquiryForm.date ? fmtDate(this.addInquiryForm.date) : '',
        client: this.addInquiryForm.client.trim(),
        designation: this.addInquiryForm.designation.trim(),
        company: this.addInquiryForm.company.trim(),
        country: this.addInquiryForm.country || 'India',
        clientType: this.addInquiryForm.clientType,
        requirement: this.addInquiryForm.requirement.trim(),
        createdBy: this.addInquiryForm.createdBy || this.currentUser,
        assignTo: this.addInquiryForm.assignTo,
        dueDate: this.addInquiryForm.dueDate ? fmtDate(this.addInquiryForm.dueDate) : 'TBD',
        dueTime: this.isLaunchProjectBoard ? '' : this.addInquiryForm.dueTime,
        proposalValue: this.addInquiryForm.proposalValue.trim(),
        email: this.addInquiryForm.email.trim(),
        emailSecondary: this.addInquiryForm.emailSecondary.trim(),
        phone: this.addInquiryForm.phone.trim(),
        website: this.addInquiryForm.website.trim(),
        emailSubject: this.addInquiryForm.emailSubject.trim(),
        taskInstruction: this.addInquiryForm.taskInstruction.trim(),
        scheduleFollowUp: !isEdit && !!this.addInquiryForm.scheduleFollowUp,
        followUpNote: this.addInquiryForm.followUpNote.trim(),
        followUpDate: this.addInquiryForm.followUpDate || '',
        followUpTime: this.addInquiryForm.followUpTime || '',
        followUpAssignedTo: this.addInquiryForm.followUpAssignedTo || '',
      };
      if (isEdit) {
        body.action = 'update';
        body.id = this.editingInquiryId;
      } else if (this.launchingSalesInquiryId) {
        body.action = 'launch';
        body.id = this.launchingSalesInquiryId;
        body.sales_inquiry_id = this.launchingSalesInquiryId;
      }
      const scheduledFu = (!isEdit && this.addInquiryForm.scheduleFollowUp)
        ? {
            note: this.addInquiryForm.followUpNote.trim(),
            date: this.addInquiryForm.followUpDate,
            time: this.addInquiryForm.followUpTime || null,
            assignedTo: this.addInquiryForm.followUpAssignedTo || this.currentUser,
          }
        : null;
      const d = await this.api('api/inquiries.php', body);
      this._addingInquiry = false;
      if (d.ok) {
        this.fetchNotifications();
        this._inquirySave = 'saved';
        const files = this.addInquiryForm._files;
        const ni = d.inquiry || {};
        if (isEdit) {
          const idx = this.inquiries.findIndex(i => String(i.id) === String(d.id || this.editingInquiryId));
          if (idx >= 0) {
            const prev = this.inquiries[idx];
            const merged = {
              ...prev,
              ...ni,
              steps: prev.steps || ni.steps || [],
              attachments: prev.attachments || ni.attachments || [],
              history: prev.history || [],
              _historyLoaded: prev._historyLoaded || false,
              _open: prev._open,
              _adminRemark: ni.admin_remark ?? prev._adminRemark ?? '',
              _adminRemarkSaving: false,
              _teamRemark: ni.team_remark ?? prev._teamRemark ?? '',
              _teamRemarkSaving: false,
            };
            this.inquiries.splice(idx, 1, merged);
          }
          this.addToast((d.id || this.editingInquiryId) + ' updated');
          setTimeout(() => {
            this.closeAddInquiry();
            this.addInquiryForm = { inquiryType:'Client Project', date: new Date().toLocaleDateString('en-CA'), projectCategory:'', projectSubcategory:'', client:'', designation:'', company:'', country:'India', clientType:'New', requirement:'', assignTo:[], dueDate:'', dueTime:'', proposalValue:'', email:'', emailSecondary:'', phone:'', website:'', emailSubject:'', taskInstruction:'', createdBy:this.currentUser, scheduleFollowUp:false, followUpNote:'', followUpDate: new Date().toLocaleDateString('en-CA'), followUpTime:'', followUpAssignedTo:'', _files:null, errors:{} };
          }, 700);
          return;
        }
        // Append new inquiry (oldest-first order); skip duplicate on launch retry
        const mapped = { ...ni, _open:false, _adminRemark:ni.admin_remark||'', _adminRemarkSaving:false, _teamRemark:ni.team_remark||'', _teamRemarkSaving:false, history:[], _historyLoaded:false,
          steps:(ni.steps||[]).map(s=>({...s,_remark:s.remark||'',_saved:false,_remarkOpen:false,_instruction:s.instruction||'',_instrSaved:false})) };
        const already = this.inquiries.some(i => String(i.id) === String(d.id));
        if (!already) this.inquiries = [...this.inquiries, mapped];
        const fromSales = !!this.launchingSalesInquiryId;
        if (d.followUpId && scheduledFu) {
          this._pushDashboardFu({
            id: d.followUpId,
            inquiry_id: d.id,
            note: scheduledFu.note,
            follow_up_date: scheduledFu.date,
            follow_up_time: scheduledFu.time,
            assigned_to: scheduledFu.assignedTo,
            client: mapped.client || '',
            company: mapped.company || '',
            completed: 0,
            created_by: this.currentUser,
          });
        }
        const launchLabel = d.replayed
          ? ('Already added as ' + d.id)
          : (fromSales ? ('Added project ' + d.id) : ('Inquiry ' + d.id + ' created'));
        if (files && files.length) {
          const fd = new FormData();
          fd.append('inquiry_id', d.id);
          for (const f of files) fd.append('files[]', f);
          const up = await fetch('api/upload.php', { method:'POST', headers:spHeaders(false), body: fd }).then(r=>r.json()).catch(()=>({ok:false}));
          if (up.ok && up.saved?.length) { mapped.attachments = up.saved.map(f=>({filename:f})); this.addToast(launchLabel + ' + ' + up.saved.length + ' file(s) uploaded'+(d.followUpId?' + follow-up':'')); }
          else { this.addToast(launchLabel + (d.followUpId?' with follow-up':'')); this.addToast(this._uploadError(up), 'error'); }
        } else {
          this.addToast(launchLabel + (d.followUpId?' with follow-up':''));
        }
        this.$nextTick(() => this.checkDueWarnings());
        setTimeout(() => {
          this.closeAddInquiry();
          this.addInquiryForm = { inquiryType:'Client Project', date: new Date().toLocaleDateString('en-CA'), projectCategory:'', client:'', designation:'', company:'', country:'India', clientType:'New', requirement:'', assignTo:[], dueDate:'', dueTime:'', proposalValue:'', email:'', emailSecondary:'', phone:'', website:'', emailSubject:'', taskInstruction:'', createdBy:this.currentUser, scheduleFollowUp:false, followUpNote:'', followUpDate: new Date().toLocaleDateString('en-CA'), followUpTime:'', followUpAssignedTo:'', _files:null, errors:{} };
        }, 700);
        const newId = d.id;
        this.highlightedInq = newId;
        setTimeout(() => { this.highlightedInq = null; }, 3000);
        this.$nextTick(() => {
          const el = document.querySelector('[data-inq="'+newId+'"]');
          if (el) el.scrollIntoView({ behavior:'smooth', block:'start' });
        });
      } else {
        this._inquirySave = '';
        this.addInquiryForm.errors._api = d.message || (isEdit ? 'Failed to update project.' : 'Failed to create inquiry.');
      }
    },

    // ── Account actions ──
    async accountAction(action, id, name) {
      if (action === 'delete') this.accounts = this.accounts.filter(a => a.id !== id); // optimistic
      const d = await this.api('api/accounts.php', { action, id });
      if (d.ok) {
        const msgs = { approve:name+' approved access granted', reject:name+' rejected', block:name+' has been blocked', unblock:name+' has been unblocked', delete:name+' removed from the system' };
        this.addToast(msgs[action]||'Done', action==='delete'?'info':'success');
        if (d.data) this.accounts = d.data;
        if (action==='approve'||action==='reject') this.fetchNotifications();
      } else {
        this.addToast(d.message,'error');
        if (action === 'delete') { const r = await fetch('api/accounts.php').then(r=>r.json()); if(r.ok) this.accounts=r.data; } // restore on failure
      }
    },

    async changeRole(id, value, name) {
      if (value==='__custom__') { this.customRoleFor={ id, value:'' }; return; }
      const d = await this.api('api/accounts.php', { action:'role_change', id, role:value });
      if (d.ok) { this.addToast(name+' is now '+value); if (d.data) this.accounts=d.data; }
      else this.addToast(d.message,'error');
    },

    async saveCustomRole(id) {
      if (!this.customRoleFor?.value?.trim()) return;
      const role = this.customRoleFor.value.trim();
      const acct = this.accounts.find(a=>a.id===id);
      const d = await this.api('api/accounts.php', { action:'role_change', id, role });
      if (d.ok) { this.customRoleFor=null; this.addToast((acct?.name||'User')+' is now '+role); if (d.data) this.accounts=d.data; }
      else this.addToast(d.message,'error');
    },

    // ── Member profile drawer ──
    openProfile(a) { this.profileFor = a; this.profileDescEdit = false; this.profileDescDraft = a.role_description || ''; },

    // Report rows carry a name, not an account. Silently do nothing for a name with no account
    // (a legacy owner string) rather than opening an empty drawer.
    openProfileByName(name) {
      const a = this.accounts.find(x => x.name === name);
      if (a) this.openProfile(a);
    },

    // Plain text, one responsibility per line blank lines dropped so a stray newline
    // does not render an empty bullet.
    roleDescLines(desc) { return (desc||'').split('\n').map(s => s.trim()).filter(Boolean); },

    // Reports rows carry a name, not an account id.
    memberDesc(name) { return this.accounts.find(a => a.name===name)?.role_description || ''; },

    // Profile header figures. Reads the full `inquiries` list, not the month-scoped one a
    // profile describes the whole person, not just what landed this month.
    memberStats(name) {
      let inqs = 0, open = 0, closed = 0, tasks = 0;
      this.inquiries.forEach(i => {
        if ((i.current_owner || i.created_by) === name) {
          inqs++;
          this.isClosed(i) ? closed++ : open++;
        }
        (i.steps||[]).forEach(s => {
          if (s.assigned_to === name && !['Done','Completed','Cancelled'].includes(s.status)) tasks++;
        });
      });
      return { inqs, open, closed, tasks };
    },

    async saveRoleDescription() {
      const a = this.profileFor; if (!a) return;
      const d = await this.api('api/accounts.php', { action:'role_description', id:a.id, description:this.profileDescDraft });
      if (d.ok) {
        if (d.data) this.accounts = d.data;
        this.profileFor = this.accounts.find(x => x.id===a.id) || a;   // re-point at the refreshed row
        this.profileDescEdit = false;
        this.addToast('Role description updated');
      } else this.addToast(d.message,'error');
    },

    // ── Jump to an inquiry (and optionally a step) from My Tasks / notifs / reminders ──
    goToInquiry(inq, stepId = null) {
      const id = typeof inq === 'string' ? inq : inq?.id;
      const target = this.inquiries.find(i => i.id === id || (id && i.internal_task_code === id));
      if (!target) { this.addToast('Inquiry not found', 'error'); return; }
      const run = () => this.revealInquiry(target, stepId);
      if (this.view !== 'dashboard' && this.view !== 'inquiries') {
        const q = { inq: id };
        if (stepId != null && stepId !== '') q.step = String(stepId);
        spGoPage('inquiries', q);
        return;
      }
      run();
    },

    revealInquiry(target, stepId = null) {
      // Clear filters that would hide the row, then land on its creation month + page.
      this.search = '';
      this.statFilter = '';
      this.employee = '';
      this.categoryFilter = '';
      this.clientFilter = '';
      this.typeFilter = '';
      this.dateFilter = '';
      // Deep-link / jump: switch Client/Internal board so the row is on the active list.
      const nextBoard = this.boardFromInquiryType(target.inquiry_type || 'Client Project');
      if (!this.boardActive || this.dashBoard !== nextBoard) {
        this.boardActive = true;
        this.dashBoard = nextBoard;
        this._inqPage = 0;
        this.syncBoardUrl();
      }
      this.inqMonth = (this._inqDateKey(target) || '').slice(0, 7);
      this.highlightedInq = target.id;
      this.highlightedStep = stepId != null ? Number(stepId) || stepId : null;
      clearTimeout(this._hlInqTimer);
      clearTimeout(this._hlStepTimer);
      this._hlInqTimer = setTimeout(() => { this.highlightedInq = null; }, 4000);
      this._hlStepTimer = setTimeout(() => { this.highlightedStep = null; }, 6000);

      this.$nextTick(() => {
        const idx = this.filtered.findIndex(i => i.id === target.id);
        this._inqPage = idx >= 0 ? Math.floor(idx / 15) : 0;
        this.inquiries.forEach(i => { i._open = (i.id === target.id); });
        this.loadFollowUps(target);

        this.$nextTick(() => {
          setTimeout(() => {
            const stepEl = stepId != null
              ? document.querySelector('[data-step="'+String(stepId).replace(/"/g,'')+'"]')
              : null;
            const inqEl = document.querySelector('[data-inq="'+String(target.id).replace(/"/g,'')+'"]');
            const el = stepEl || inqEl;
            if (el) el.scrollIntoView({ behavior: 'smooth', block: stepEl ? 'center' : 'start' });
          }, 160);
        });
      });
    },

    openNotifInquiry(n) {
      // Remove from list immediately, delete from server
      if (!window.spFrozen) {
        this.notifications = this.notifications.filter(x => x.id !== n.id);
        fetch('api/notifications.php', { method:'POST', headers:spHeaders(true),
          body: JSON.stringify({ action:'dismiss', id: n.id }) });
      }
      this.notifsOpen = false;
      this.goToInquiry(n.inquiry_id);
    },
    async toggleNotifications() {
      this.notifsOpen = !this.notifsOpen;
      if (!this.notifsOpen) return;
      await this.fetchNotifications();
      if (this.notifsOpen) await this.markNotifsRead();
    },
    async fetchNotifications() {
      try {
        const text = await fetch('api/notifications.php').then(r=>r.text());
        const d = JSON.parse(text.replace(/^﻿/,''));
        if (d.ok) this.notifications = d.data;
      } catch { /* silent bell icon just stays as-is if server unreachable */ }
    },
    async markNotifsRead() {
      if (window.spFrozen) return;
      if (this.unreadCount === 0) return;
      this.notifications = this.notifications.map(n => ({...n, is_read: true}));
      await fetch('api/notifications.php', { method:'POST', headers:spHeaders(true), body: JSON.stringify({action:'mark_read'}) });
    },
    async clearAllNotifs() {
      this.notifications = [];
      await fetch('api/notifications.php', { method:'POST', headers:spHeaders(true), body: JSON.stringify({action:'clear_all'}) });
    },

    // ── Messages ──
    async refreshContacts() {
      try {
        const r = await fetch('api/messages.php?action=contacts').then(r=>r.json());
        if (r.ok) this.contacts = r.data;
        else this.addToast(r.message||'Could not load conversations','error');
      } catch { this.addToast('Could not load conversations','error'); }
    },
    _fmtTime(ts) {
      return new Date(String(ts).replace(' ','T')).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
    },
    _fmtMsgFull(ts) {
      const d = new Date(String(ts).replace(' ','T'));
      if (!d.getTime()) return '';
      return d.toLocaleString([], { weekday:'short', day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
    },
    _fmtMsgDay(ts) {
      const d = new Date(String(ts).replace(' ','T'));
      const today = new Date();
      const yday = new Date(); yday.setDate(today.getDate() - 1);
      const key = d.toLocaleDateString('en-CA');
      if (key === today.toLocaleDateString('en-CA')) return 'Today';
      if (key === yday.toLocaleDateString('en-CA')) return 'Yesterday';
      return d.toLocaleDateString([], { weekday:'short', day:'2-digit', month:'short', year:'numeric' });
    },
    /**
     * Stamp for a list of conversations / files, where rows span weeks.
     * A bare "03:28 PM" on a month-old chat reads as today, so only today keeps
     * the clock: then Yesterday, a weekday inside the past week, then a short
     * date (with the year once it is not this year). Hover gives the full stamp.
     */
    _fmtMsgListTime(ts) {
      if (!ts) return '';
      const d = new Date(String(ts).replace(' ', 'T'));
      if (!d.getTime()) return '';
      const day = this._fmtMsgDay(ts);
      if (day === 'Today') return this._fmtTime(ts);
      if (day === 'Yesterday') return 'Yesterday';
      const ageDays = (new Date().setHours(0, 0, 0, 0) - d.setHours(0, 0, 0, 0)) / 86400000;
      if (ageDays > 0 && ageDays < 7) return d.toLocaleDateString([], { weekday: 'short' });
      return d.toLocaleDateString([], d.getFullYear() === new Date().getFullYear()
        ? { day: '2-digit', month: 'short' }
        : { day: '2-digit', month: 'short', year: 'numeric' });
    },
    msgDayKey(ts) {
      return String(ts || '').slice(0, 10);
    },
    showMsgDaySep(idx) {
      const list = this.filteredThread;
      if (!list[idx]) return false;
      if (idx === 0) return true;
      return this.msgDayKey(list[idx].created_at) !== this.msgDayKey(list[idx - 1].created_at);
    },
    mapThreadRow(m) {
      const files = this.parseMsgAttachments(m.attachment);
      const row = {
        ...m,
        _time: this._fmtTime(m.created_at),
        _fullTime: this._fmtMsgFull(m.created_at),
        _files: files,
        _day: this._fmtMsgDay(m.created_at),
        _replySender: '',
        _replyPreview: '',
        _edited: !!m.edited_at,
        // Server sends the row but blanks its content; the bubble shows a tombstone.
        _deleted: !!m.deleted,
      };
      if (row._deleted) {
        return row;
      }
      if (m.reply_to_id) {
        const qFiles = this.parseMsgAttachments(m.reply_attachment);
        const qBody = String(m.reply_body || '').replace(/\s+/g, ' ').trim();
        row._replySender = Number(m.reply_sender_id) === this.currentUserId
          ? 'You' : (m.reply_sender_name || '');
        // reply_to_id survives the parent being deleted — the LEFT JOIN just comes back empty.
        row._replyPreview = qBody
          || (qFiles.length ? '📎 ' + (qFiles.length > 1 ? qFiles.length + ' files' : qFiles[0]) : '')
          || 'Message no longer available';
      }
      return row;
    },
    parseMsgAttachments(raw) {
      const s = String(raw || '').trim();
      if (!s) return [];
      if (s.startsWith('[')) {
        try {
          const arr = JSON.parse(s);
          if (Array.isArray(arr)) return arr.map(String).filter(Boolean);
        } catch (_) {}
      }
      return [s];
    },
    isMsgImage(name) {
      return /\.(jpe?g|png|gif|webp|bmp|svg)$/i.test(String(name || ''));
    },
    msgFileUrl(msgId, name, inline, isGroup) {
      const key = isGroup ? 'gmsg_id' : 'msg_id';
      const q = 'api/serve.php?' + key + '=' + encodeURIComponent(msgId) + '&file=' + encodeURIComponent(name);
      return inline ? q + '&inline=1' : q;
    },
    /** One-line summary of a message, for a reply chip / forward preview. */
    msgPreviewText(m) {
      const body = String(m && m.body || '').replace(/\s+/g, ' ').trim();
      if (body) return body;
      const files = (m && m._files) || [];
      if (!files.length) return '';
      return '📎 ' + (files.length > 1 ? files.length + ' files' : files[0]);
    },
    msgSenderLabel(m) {
      if (!m) return '';
      if (Number(m.sender_id) === this.currentUserId) return 'You';
      return m.sender_name || (this.activeContact && this.activeContact.name) || '';
    },
    /** Every image in the open thread, in order — the viewer's filmstrip. */
    get threadImages() {
      const isGroup = !!this.activeGroup;
      const out = [];
      this.thread.forEach(m => {
        (m._files || []).forEach(name => {
          if (!this.isMsgImage(name)) return;
          out.push({
            key: m.id + '|' + name,
            msgId: m.id,
            name,
            isGroup,
            src: this.msgFileUrl(m.id, name, true, isGroup),
            href: this.msgFileUrl(m.id, name, false, isGroup),
            sender: this.msgSenderLabel(m),
            when: this._fmtMsgFull(m.created_at),
            msg: m,
          });
        });
      });
      return out;
    },
    get lightboxItem() {
      return this.lightbox.items[this.lightbox.idx] || null;
    },
    openLightbox(m, name) {
      const items = this.threadImages;
      const idx = items.findIndex(x => x.msgId === m.id && x.name === name);
      if (idx < 0) return;
      this.lightbox = { open: true, items, idx };
    },
    closeLightbox() {
      this.lightbox = { open: false, items: [], idx: 0 };
    },
    stepLightbox(by) {
      const n = this.lightbox.items.length;
      if (n < 2) return;
      this.lightbox.idx = (this.lightbox.idx + by + n) % n;
    },
    /** Viewer → composer: quote this image's message and get out of the way. */
    replyFromLightbox() {
      const item = this.lightboxItem;
      if (!item) return;
      this.closeLightbox();
      this.startReply(item.msg);
    },
    forwardFromLightbox() {
      const item = this.lightboxItem;
      if (!item) return;
      this.closeLightbox();
      this.openForward(item.msg);
    },

    // ── Reply ──
    startReply(m) {
      if (!m) return;
      this.replyTo = { id: m.id, sender: this.msgSenderLabel(m), preview: this.msgPreviewText(m) };
      this.$nextTick(() => {
        const el = this.$refs.msgComposerInput;
        if (el) el.focus();
      });
    },
    cancelReply() {
      this.replyTo = null;
    },

    // ── Edit / delete ──
    // Mirrors MessagePolicy: authors rewrite their own words, admins may remove
    // (but never reword) anything in a conversation they can already see.
    canEditMsg(m) {
      return !!m && Number(m.sender_id) === this.currentUserId;
    },
    canDeleteMsg(m) {
      return !!m && (Number(m.sender_id) === this.currentUserId || !!this.isAdmin);
    },
    startEditMsg(m) {
      if (!this.canEditMsg(m)) return;
      this.replyTo = null;
      this.clearMsgPending();
      this.editingMsg = { id: m.id, isGroup: !!this.activeGroup };
      this.messageText = String(m.body || '');
      this.$nextTick(() => {
        const el = this.$refs.msgComposerInput;
        if (!el) return;
        el.focus();
        this.autosizeMsgComposer(el);
      });
    },
    cancelEditMsg() {
      this.editingMsg = null;
      this.messageText = '';
      this.$nextTick(() => this.autosizeMsgComposer(this.$refs.msgComposerInput));
    },
    async saveEditMsg() {
      if (!this.editingMsg || this._savingEdit) return;
      const body = String(this.messageText || '').replace(/\r\n?/g, '\n').trim();
      this._savingEdit = true;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({ action: 'editMessage', msgId: this.editingMsg.id, isGroup: this.editingMsg.isGroup, body }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      this._savingEdit = false;
      if (!r.ok) { this.addToast(r.message || 'Could not edit', 'error'); return; }
      this.editingMsg = null;
      this.messageText = '';
      this.autosizeMsgComposer(this.$refs.msgComposerInput);
      await this.refreshThread();
      if (this.activeGroup) await this.refreshGroups(); else await this.refreshContacts();
      this.addToast('Message updated');
    },
    async deleteMsg(m) {
      if (!this.canDeleteMsg(m)) return;
      const what = this.msgPreviewText(m) || 'this message';
      if (!confirm('Delete ' + (what.length > 40 ? what.slice(0, 40) + '…' : what) + '? This cannot be undone.')) return;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({ action: 'deleteMessage', msgId: m.id, isGroup: !!this.activeGroup }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      if (!r.ok) { this.addToast(r.message || 'Could not delete', 'error'); return; }
      if (this.editingMsg && this.editingMsg.id === m.id) this.cancelEditMsg();
      await this.refreshThread();
      if (this.activeGroup) await this.refreshGroups(); else await this.refreshContacts();
      this.addToast('Message deleted');
    },
    /** Remove a single file; the server drops the message too if nothing is left. */
    async deleteMsgAttachment(msgId, file, isGroup) {
      if (!confirm('Delete "' + file + '"? This cannot be undone.')) return;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({ action: 'deleteAttachment', msgId, file, isGroup: !!isGroup }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      if (!r.ok) { this.addToast(r.message || 'Could not delete', 'error'); return; }
      this.closeLightbox();
      await this.refreshThread();
      if (this.activeGroup) await this.refreshGroups(); else await this.refreshContacts();
      this.addToast(r.deleted ? 'Message deleted' : 'Attachment deleted');
    },
    deleteFromLightbox() {
      const item = this.lightboxItem;
      if (!item) return;
      this.deleteMsgAttachment(item.msgId, item.name, item.isGroup);
    },
    get canDeleteLightboxItem() {
      return !!this.lightboxItem && this.canDeleteMsg(this.lightboxItem.msg);
    },

    // ── Forward ──
    openForward(m) {
      if (!m) return;
      this.forwardSrc = { id: m.id, isGroup: !!this.activeGroup, preview: this.msgPreviewText(m) };
      this.forwardAccountIds = [];
      this.forwardGroupIds = [];
      this.forwardSearch = '';
      this.forwardOpen = true;
    },
    toggleForwardAccount(id) {
      const n = Number(id);
      this.forwardAccountIds = this.forwardAccountIds.includes(n)
        ? this.forwardAccountIds.filter(x => x !== n)
        : [...this.forwardAccountIds, n];
    },
    toggleForwardGroup(id) {
      const n = Number(id);
      this.forwardGroupIds = this.forwardGroupIds.includes(n)
        ? this.forwardGroupIds.filter(x => x !== n)
        : [...this.forwardGroupIds, n];
    },
    get forwardContactOptions() {
      const q = (this.forwardSearch || '').trim().toLowerCase();
      if (!q) return this.messagingContacts;
      return this.messagingContacts.filter(c => c.name.toLowerCase().includes(q)
        || String(c.role || '').toLowerCase().includes(q));
    },
    get forwardGroupOptions() {
      const q = (this.forwardSearch || '').trim().toLowerCase();
      const list = this.msgGroups || [];
      if (!q) return list;
      return list.filter(g => String(g.name || '').toLowerCase().includes(q));
    },
    get forwardTargetCount() {
      return this.forwardAccountIds.length + this.forwardGroupIds.length;
    },
    async submitForward() {
      if (!this.forwardSrc || !this.forwardTargetCount || this._forwarding) return;
      this._forwarding = true;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({
          action: 'forward',
          msgId: this.forwardSrc.id,
          fromGroup: this.forwardSrc.isGroup,
          toAccountIds: this.forwardAccountIds,
          toGroupIds: this.forwardGroupIds,
        }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      this._forwarding = false;
      if (!r.ok) { this.addToast(r.message || 'Could not forward', 'error'); return; }
      this.forwardOpen = false;
      await this.refreshContacts();
      await this.refreshGroups();
      // Forwarding into the chat you are already looking at should show up now.
      if (this.msgHasOpenChat) await this.pollOpenThread();
      this.addToast('Forwarded to ' + r.sent + ' chat' + (r.sent > 1 ? 's' : ''));
    },

    _scrollThreadToBottom(force) {
      const el = this.$refs.threadScroll;
      if (!el) return;
      const nearBottom = (el.scrollHeight - el.scrollTop - el.clientHeight) < 80;
      if (force || nearBottom) el.scrollTop = el.scrollHeight;
    },
    /**
     * Composer reset. Called at every "start fresh" point — the three conversation
     * switches and the tab switch — so the reply chip and the open viewer, which
     * both belong to the conversation being left, clear with the queued files.
     * An in-progress edit is abandoned here too — startEditMsg() calls this
     * before setting editingMsg, so it does not cancel itself.
     */
    clearMsgPending() {
      (this.msgPending || []).forEach(p => { if (p.previewUrl) URL.revokeObjectURL(p.previewUrl); });
      this.msgPending = [];
      this.replyTo = null;
      if (this.editingMsg) { this.editingMsg = null; this.messageText = ''; }
      if (this.lightbox.open) this.closeLightbox();
    },
    removeMsgPending(id) {
      const row = this.msgPending.find(p => p.id === id);
      if (row?.previewUrl) URL.revokeObjectURL(row.previewUrl);
      this.msgPending = this.msgPending.filter(p => p.id !== id);
    },
    queueMsgFiles(fileList) {
      let files = Array.from(fileList || []).filter(Boolean);
      if (!files.length) return;
      // Picker, paste and drop all land here — reject what the server would reject
      // anyway, now, instead of after a long upload. Drop has no accept filter at all.
      const lim = window.__spUpload || {};
      const allowed = lim.allowedExt || [];
      const rejected = [];
      files = files.filter(file => {
        const name = file.name || '';
        const ext = (name.split('.').pop() || '').toLowerCase();
        if (allowed.length && !allowed.includes(ext)) {
          rejected.push((name || 'That file') + ' — type not allowed');
          return false;
        }
        if (lim.maxBytes && file.size > lim.maxBytes) {
          rejected.push(name + ' is ' + this.formatMsgBytes(file.size) + ' — limit ' + (lim.maxLabel || ''));
          return false;
        }
        return true;
      });
      const queuedBytes = this.msgPending.reduce((n, p) => n + (p.size || 0), 0)
        + files.reduce((n, f) => n + (f.size || 0), 0);
      if (lim.maxBytes && queuedBytes > lim.maxBytes) {
        this.addToast('Those attachments total more than ' + (lim.maxLabel || 'the limit') + ' — send them in two messages.', 'error');
        return;
      }
      rejected.forEach(m => this.addToast(m, 'error'));
      if (!files.length) return;
      const next = [...this.msgPending];
      files.forEach(file => {
        const isImage = /^image\//i.test(file.type) || this.isMsgImage(file.name);
        next.push({
          id: ++this._msgPendingSeq,
          file,
          name: file.name || ('paste-' + Date.now() + '.png'),
          size: file.size || 0,
          isImage,
          previewUrl: isImage ? URL.createObjectURL(file) : '',
        });
      });
      this.msgPending = next;
    },
    openMsgFilePicker() {
      const el = this.$refs.chatFile || document.getElementById('msg-chat-file');
      if (!el) { this.addToast('Attachment picker unavailable — refresh the page', 'error'); return; }
      el.value = '';
      el.click();
    },
    onMsgFilePick(e) {
      const files = e.target.files;
      if (!files || !files.length) return;
      this.queueMsgFiles(files);
      e.target.value = '';
    },
    toggleMsgThreadSearch() {
      this.msgThreadSearchOpen = !this.msgThreadSearchOpen;
      if (!this.msgThreadSearchOpen) this.msgThreadSearch = '';
      else this.$nextTick(() => {
        const el = this.$refs.msgThreadSearchInput || document.getElementById('msg-thread-search');
        if (el) el.focus();
      });
    },
    onMsgPaste(e) {
      const cd = e.clipboardData;
      if (!cd) return;
      const files = [];
      // Prefer clipboard files list (screenshots / copied images)
      if (cd.files && cd.files.length) {
        Array.from(cd.files).forEach(f => {
          if (f && (/^image\//i.test(f.type) || this.isMsgImage(f.name))) files.push(f);
        });
      }
      if (!files.length && cd.items) {
        for (const item of cd.items) {
          if (item.kind === 'file' && /^image\//i.test(item.type)) {
            const f = item.getAsFile();
            if (!f) continue;
            const ext = (item.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
            files.push(new File([f], 'screenshot-' + Date.now() + '-' + files.length + '.' + ext, { type: f.type || item.type }));
          }
        }
      }
      if (!files.length) return;
      e.preventDefault();
      this.queueMsgFiles(files);
      this.addToast(files.length + ' image' + (files.length > 1 ? 's' : '') + ' ready to send', 'info');
    },
    onMsgDrop(e) {
      e.preventDefault();
      this.msgDragOver = false;
      if (e.dataTransfer?.files?.length) this.queueMsgFiles(e.dataTransfer.files);
    },
    // rows="1" + max-h-28 caps the box but nothing ever grew it, so the hint
    // "Enter = new line" wrote into a 1-line slot. ponytail: swap for CSS
    // field-sizing:content once Safari/Firefox ship it.
    autosizeMsgComposer(el) {
      if (!el) return;
      el.style.height = 'auto';
      el.style.height = Math.min(el.scrollHeight, 112) + 'px';
    },
    onMsgComposerKeydown(e) {
      // Enter = newline; Ctrl/Cmd+Enter = send
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
        e.preventDefault();
        this.sendComposer();
      }
    },
    formatMsgBytes(n) {
      const b = Number(n) || 0;
      if (b < 1024) return b + ' B';
      if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
      return (b / 1048576).toFixed(1) + ' MB';
    },
    setMsgTab(tab) {
      this.msgTab = tab === 'group' ? 'group' : 'chat';
      this.msgSearch = '';
      this.activeContact = null;
      this.activeGroup = null;
      this.thread = [];
      this.clearMsgPending();
      this.msgShowInfo = false;
      if (this.msgTab === 'group') this.refreshGroups();
      else this.refreshContacts();
    },
    openCreateGroup() {
      this.createGroupForm = { name: '', memberIds: [], errors: {} };
      this.createGroupSearch = '';
      this.createGroupOpen = true;
    },
    toggleCreateGroupMember(id) {
      const n = Number(id);
      const cur = this.createGroupForm.memberIds || [];
      if (cur.includes(n)) this.createGroupForm.memberIds = cur.filter(x => x !== n);
      else this.createGroupForm.memberIds = [...cur, n];
    },
    async createGroupSubmit() {
      const name = (this.createGroupForm.name || '').trim();
      const errors = {};
      if (!name) errors.name = 'Group name is required';
      this.createGroupForm.errors = errors;
      if (Object.keys(errors).length) return;
      this._creatingGroup = true;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({
          action: 'createGroup',
          name,
          memberIds: this.createGroupForm.memberIds || [],
        }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      this._creatingGroup = false;
      if (!r.ok) { this.addToast(r.message || 'Could not create group', 'error'); return; }
      this.createGroupOpen = false;
      this.msgTab = 'group';
      await this.refreshGroups();
      const g = (this.msgGroups || []).find(x => Number(x.id) === Number(r.id));
      if (g) await this.selectGroup(g);
      else await this.selectGroup({ id: r.id, name: r.name || name, member_count: r.member_count || 1, unread: 0 });
      this.addToast('Group created');
    },
    async refreshGroups() {
      try {
        const r = await fetch('api/messages.php?action=groups').then(r => r.json());
        if (r.ok) {
          this.msgGroups = (r.data || []).map(g => ({
            ...g,
            _lastTime: this._fmtMsgListTime(g.last_at),
            _lastFull: g.last_at ? this._fmtMsgFull(g.last_at) : '',
            _initials: g._initials || String(g.name || 'G').split(/\s+/).slice(0, 2).map(w => (w[0] || '').toUpperCase()).join(''),
          }));
        }
      } catch { /* silent */ }
    },
    async selectContact(c) {
      this.clearMsgPending();
      this.msgThreadSearch = '';
      this.msgThreadSearchOpen = false;
      this.msgShowInfo = false;
      this.activeGroup = null;
      this.activeContact = c;
      this.msgTab = 'chat';
      this.threadLoading = true;
      this.thread = [];
      let r;
      try { r = await fetch('api/messages.php?action=thread&withId='+c.id).then(r=>r.json()); }
      catch { this.threadLoading = false; this.addToast('Could not load thread','error'); return; }
      this.threadLoading = false;
      if (r.ok) {
        this.thread = (r.data || []).map(m => this.mapThreadRow(m));
        this.$nextTick(() => this._scrollThreadToBottom(true));
      } else this.addToast(r.message||'Could not load thread','error');
      const entry = this.contacts.find(x => x.account_id === c.id);
      if (entry && entry.unread) {
        this.unreadMessages = Math.max(0, this.unreadMessages - entry.unread);
        entry.unread = 0;
      }
    },
    async selectGroup(g) {
      this.clearMsgPending();
      this.msgThreadSearch = '';
      this.msgThreadSearchOpen = false;
      this.msgShowInfo = false;
      this.activeContact = null;
      this.activeGroup = g;
      this.msgTab = 'group';
      this.threadLoading = true;
      this.thread = [];
      let r;
      try { r = await fetch('api/messages.php?action=groupThread&groupId='+g.id).then(r=>r.json()); }
      catch { this.threadLoading = false; this.addToast('Could not load group','error'); return; }
      this.threadLoading = false;
      if (r.ok) {
        const data = r.data || {};
        const msgs = Array.isArray(data.messages) ? data.messages : (Array.isArray(r.data) ? r.data : []);
        this.thread = msgs.map(m => this.mapThreadRow(m));
        if (data.group) this.activeGroup = { ...g, ...data.group, members: data.members || [] };
        else this.activeGroup = { ...g, members: data.members || g.members || [] };
        this.$nextTick(() => this._scrollThreadToBottom(true));
        if (g.unread) {
          this.unreadMessages = Math.max(0, this.unreadMessages - Number(g.unread || 0));
          const row = (this.msgGroups || []).find(x => Number(x.id) === Number(g.id));
          if (row) row.unread = 0;
        }
      } else this.addToast(r.message||'Could not load group','error');
    },
    async refreshThread() {
      if (this.activeContact) await this.selectContact(this.activeContact);
      else if (this.activeGroup) await this.selectGroup(this.activeGroup);
    },
    async pollOpenThread() {
      if (this.activeContact) {
        const afterId = this.thread.length ? Number(this.thread[this.thread.length - 1].id) : 0;
        if (!afterId) { await this.selectContact(this.activeContact); return; }
        try {
          const r = await fetch('api/messages.php?action=thread&withId='+this.activeContact.id+'&afterId='+afterId).then(r=>r.json());
          if (r.ok && Array.isArray(r.data) && r.data.length) {
            this.thread = [...this.thread, ...r.data.map(m => this.mapThreadRow(m))];
            this.$nextTick(() => this._scrollThreadToBottom(false));
          }
        } catch { /* silent */ }
        return;
      }
      if (this.activeGroup) {
        const afterId = this.thread.length ? Number(this.thread[this.thread.length - 1].id) : 0;
        if (!afterId) { await this.selectGroup(this.activeGroup); return; }
        try {
          const r = await fetch('api/messages.php?action=groupThread&groupId='+this.activeGroup.id+'&afterId='+afterId).then(r=>r.json());
          if (r.ok) {
            const msgs = (r.data && r.data.messages) ? r.data.messages : [];
            if (msgs.length) {
              this.thread = [...this.thread, ...msgs.map(m => this.mapThreadRow(m))];
              this.$nextTick(() => this._scrollThreadToBottom(false));
            }
          }
        } catch { /* silent */ }
      }
    },
    async sendMessage() {
      await this.sendComposer();
    },
    async sendComposer() {
      if ((!this.activeContact && !this.activeGroup) || this._sendingAttachment) return;
      // Send doubles as Save while the composer is rewriting an existing message.
      if (this.editingMsg) { await this.saveEditMsg(); return; }
      // Preserve internal newlines — only trim edges for empty check
      const body = String(this.messageText || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n').trim();
      const pending = [...this.msgPending];
      if (!body && !pending.length) return;
      const isGroup = !!this.activeGroup;

      if (pending.length) {
        this._sendingAttachment = true;
        const action = isGroup ? 'sendGroupFile' : 'sendFile';
        const fd = new FormData();
        fd.append('action', action);
        fd.append('body', body);
        fd.append('csrf', window.__spCsrf || '');
        fd.append('_csrf', window.__spCsrf || '');
        if (this.replyTo) fd.append('replyTo', String(this.replyTo.id));
        if (isGroup) fd.append('groupId', String(this.activeGroup.id));
        else fd.append('receiverId', String(this.activeContact.id));
        pending.forEach(p => {
          const file = p.file instanceof File ? p.file : new File([p.file], p.name, { type: p.file?.type || 'application/octet-stream' });
          fd.append('files[]', file, p.name || file.name);
        });
        let r;
        try {
          const res = await fetch('api/messages.php?action='+encodeURIComponent(action), {
            method: 'POST',
            headers: spHeaders(false),
            body: fd,
          });
          const text = await res.text();
          try { r = JSON.parse(text.replace(/^\uFEFF/, '')); }
          catch { r = { ok: false, message: 'Server error sending files.' }; }
        } catch {
          this._sendingAttachment = false;
          this.addToast('Failed to send files','error');
          return;
        }
        this._sendingAttachment = false;
        if (r.ok) {
          this.messageText = '';
          this.autosizeMsgComposer(this.$refs.msgComposerInput);
          this.clearMsgPending();
          this.replyTo = null;
          await this.refreshThread();
          if (isGroup) await this.refreshGroups();
          else await this.refreshContacts();
        } else this.addToast(r.message||'Failed to send files','error');
        return;
      }

      this.messageText = '';
      this.autosizeMsgComposer(this.$refs.msgComposerInput);
      const replyTo = this.replyTo ? this.replyTo.id : 0;
      this.replyTo = null;
      const payload = isGroup
        ? { action: 'sendGroup', groupId: this.activeGroup.id, body, replyTo }
        : { action: 'send', receiverId: this.activeContact.id, body, replyTo };
      const r = await fetch('api/messages.php', { method:'POST', headers:spHeaders(true),
        body: JSON.stringify(payload) }).then(r=>r.json());
      if (r.ok) {
        await this.pollOpenThread();
        if (!this.thread.length || !this.thread.some(m => Number(m.id) === Number(r.id))) {
          await this.refreshThread();
        }
        if (isGroup) await this.refreshGroups();
        else await this.refreshContacts();
      } else {
        this.messageText = body;
        this.addToast(r.message||'Failed to send message','error');
      }
    },
    async sendChatAttachment(e) {
      this.onMsgFilePick(e);
    },
    closeMsgThread() {
      this.activeContact = null;
      this.activeGroup = null;
      this.clearMsgPending();
      this.msgShowInfo = false;
      this.msgGroupMenuOpen = false;
      this.msgThreadSearch = '';
      this.msgThreadSearchOpen = false;
      this.thread = [];
    },
    openEditGroup() {
      if (!this.activeGroup) return;
      this.msgGroupMenuOpen = false;
      this.editGroupName = this.activeGroup.name || '';
      this.editGroupOpen = true;
    },
    async saveEditGroup() {
      if (!this.activeGroup || this._savingGroupEdit) return;
      const name = (this.editGroupName || '').trim();
      if (!name) { this.addToast('Group name is required', 'error'); return; }
      this._savingGroupEdit = true;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({ action: 'renameGroup', groupId: this.activeGroup.id, name }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      this._savingGroupEdit = false;
      if (!r.ok) { this.addToast(r.message || 'Could not rename', 'error'); return; }
      this.activeGroup = { ...this.activeGroup, name: r.name || name };
      this.editGroupOpen = false;
      await this.refreshGroups();
      this.addToast('Group renamed');
    },
    openAddMembers() {
      if (!this.activeGroup) return;
      this.msgGroupMenuOpen = false;
      this.addMembersIds = [];
      this.addMembersSearch = '';
      this.addMembersOpen = true;
    },
    toggleAddMember(id) {
      const n = Number(id);
      const cur = this.addMembersIds || [];
      if (cur.includes(n)) this.addMembersIds = cur.filter(x => x !== n);
      else this.addMembersIds = [...cur, n];
    },
    async saveAddMembers() {
      if (!this.activeGroup || this._savingGroupEdit) return;
      if (!(this.addMembersIds || []).length) { this.addToast('Select at least one member', 'error'); return; }
      this._savingGroupEdit = true;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({ action: 'addGroupMembers', groupId: this.activeGroup.id, memberIds: this.addMembersIds }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      this._savingGroupEdit = false;
      if (!r.ok) { this.addToast(r.message || 'Could not add members', 'error'); return; }
      if (Array.isArray(r.members)) this.activeGroup = { ...this.activeGroup, members: r.members, member_count: r.members.length };
      this.addMembersOpen = false;
      await this.refreshGroups();
      this.addToast((r.added || 0) + ' member(s) added');
    },
    async deleteActiveGroup() {
      if (!this.activeGroup || !this.canDeleteActiveGroup) return;
      this.msgGroupMenuOpen = false;
      if (!confirm('Remove group “' + this.activeGroup.name + '”? This deletes all group messages.')) return;
      const id = this.activeGroup.id;
      const r = await fetch('api/messages.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({ action: 'deleteGroup', groupId: id }),
      }).then(r => r.json()).catch(() => ({ ok: false, message: 'Network error' }));
      if (!r.ok) { this.addToast(r.message || 'Could not remove group', 'error'); return; }
      this.closeMsgThread();
      await this.refreshGroups();
      this.addToast('Group removed');
    },

    // ── Announcements ──
    _fmtDate(ts) {
      return new Date(ts.replace(' ','T')).toLocaleString([], {day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'});
    },
    async loadAnnouncements() {
      // A server-side failure used to leave this list silently empty, which reads
      // as "no announcements" instead of "the request failed". Say which it is.
      let r;
      try {
        const res = await fetch('api/announcements.php?action=list');
        r = await res.json();
        if (!r.ok) { this.addToast(r.message || ('Could not load announcements (HTTP ' + res.status + ')'), 'error'); return; }
      } catch {
        this.addToast('Could not load announcements — check api/announcements.php', 'error');
        return;
      }
      this.announcements = r.data.map(a => ({ ...a, _time: this._fmtDate(a.created_at),
        _initials: a.created_by.split(' ').slice(0,2).map(w=>w[0]||'').join('').toUpperCase() }));
      if (window.spFrozen) return;
      this.unreadAnnouncements = 0;
      await fetch('api/announcements.php', { method:'POST', headers:spHeaders(true), body: JSON.stringify({action:'markSeen'}) });
    },
    pickAnnFiles(input, editing, existing) {
      const files = editing ? this.annEditFiles : this.annFiles;
      const selected = Array.from(input.files);
      input.value = '';
      if (existing + files.length + selected.length > 5 || selected.some(f => !f.size || f.size > 10485760)) {
        this.addToast('Choose up to 5 non-empty files, 10 MB each.', 'error');
        return;
      }
      files.push(...selected);
    },
    startEditAnnouncement(a) {
      this.annEditFiles = [];
      this.annRemoved = [];
      this.annEditId = a.id;
      this.annEditText = a.body || '';
    },
    postAnnouncement() { return this.submitAnnouncement(false); },
    saveAnnouncement() { return this.submitAnnouncement(true); },
    async submitAnnouncement(editing) {
      const body = (editing ? this.annEditText : this.announcementText).trim();
      const busy = editing ? '_savingAnnouncement' : '_postingAnnouncement';
      if (!body || this[busy]) return;
      this[busy] = true;
      try {
        const data = new FormData();
        data.append('action', editing ? 'edit' : 'post');
        data.append('body', body);
        if (editing) {
          data.append('id', this.annEditId);
          this.annRemoved.forEach(id => data.append('remove[]', id));
        }
        (editing ? this.annEditFiles : this.annFiles).forEach(file => data.append('files[]', file));
        const r = await fetch('api/announcements.php', {method:'POST', headers:spHeaders(false), body:data}).then(res=>res.json());
        if (!r.ok) return this.addToast(r.message || 'Unable to save announcement', 'error');
        if (editing) {
          this.annEditId = null;
          this.annEditFiles = [];
          this.annRemoved = [];
        } else {
          this.announcementText = '';
          this.annFiles = [];
        }
        await this.loadAnnouncements();
        this.addToast(editing ? 'Announcement updated' : 'Announcement posted');
      } catch {
        this.addToast('Could not save. Check your connection and the server upload limit.', 'error');
      } finally {
        this[busy] = false;
      }
    },
    async deleteAnnouncement(a) {
      if (!confirm('Delete this announcement?')) return;
      const r = await fetch('api/announcements.php', { method:'POST', headers:spHeaders(true),
        body: JSON.stringify({ action:'delete', id:a.id }) }).then(r=>r.json());
      if (r.ok) {
        if (this.annEditId === a.id) { this.annEditId = null; this.annEditText = ''; }
        this.announcements = this.announcements.filter(x => x.id !== a.id);
        this.addToast('Announcement deleted');
      } else this.addToast(r.message||'Failed to delete','error');
    },

    // ── Resources (shared docs — admin uploads, everyone downloads) ──
    get filteredResources() {
      const q = this.resSearch.trim().toLowerCase();
      if (!q) return this.resources;
      return this.resources.filter(r =>
        (r.title+' '+r.filename+' '+r.uploaded_by).toLowerCase().includes(q));
    },
    resSize(bytes) {
      if (!bytes) return '—';
      return bytes < 1024*1024 ? Math.max(1, Math.round(bytes/1024))+' KB'
                               : (bytes/1048576).toFixed(1)+' MB';
    },
    resCanView(r) {
      return ['pdf','jpg','jpeg','png','gif','txt'].includes(r.ext);
    },
    async loadResources() {
      let res, r;
      try {
        res = await fetch('api/resources.php?action=list');
        r = await res.json();
      } catch {
        this.addToast('Could not load documents — check api/resources.php', 'error');
        return;
      }
      if (!r.ok) { this.addToast(r.message || ('Could not load documents (HTTP ' + res.status + ')'), 'error'); return; }
      this.resources = r.data.map(x => ({ ...x, _time: this._fmtDate(x.created_at) }));
    },
    async uploadResources() {
      const input = this.$refs.resFiles;
      if (!input || !input.files.length) { this.addToast('Choose a file first','error'); return; }
      const fd = new FormData();
      fd.append('action', 'upload');
      fd.append('title', this.resTitle.trim());
      for (const f of input.files) fd.append('files[]', f);
      this._resUploading = true;
      const d = await fetch('api/resources.php', { method:'POST', headers:spHeaders(false), body: fd })
        .then(r=>r.json()).catch(()=>({ok:false,message:'Upload failed'}));
      this._resUploading = false;
      if (d.ok) {
        input.value = ''; this.resTitle = '';
        await this.loadResources();
        this.addToast(d.saved.length+' resource(s) added');
        if (d.errors?.length) this.addToast(this._uploadError(d), 'error'); // partial success
      } else this.addToast(this._uploadError(d), 'error');
    },
    async saveResourceTitle() {
      const title = this.resEditTitle.trim();
      if (!title || !this.resEditId) return;
      const d = await fetch('api/resources.php', { method:'POST', headers:spHeaders(true),
        body: JSON.stringify({ action:'rename', id:this.resEditId, title }) }).then(r=>r.json());
      if (d.ok) {
        const row = this.resources.find(x => x.id === this.resEditId);
        if (row) row.title = title;
        this.resEditId = null; this.resEditTitle = '';
        this.addToast('Resource renamed');
      } else this.addToast(d.message||'Failed to rename','error');
    },
    async deleteResource(r) {
      if (!confirm('Delete "'+r.title+'"?\n\nThe file will be removed for everyone.')) return;
      const d = await fetch('api/resources.php', { method:'POST', headers:spHeaders(true),
        body: JSON.stringify({ action:'delete', id:r.id }) }).then(r=>r.json());
      if (d.ok) {
        this.resources = this.resources.filter(x => x.id !== r.id);
        this.addToast('Resource deleted','info');
      } else this.addToast(d.message||'Failed to delete','error');
    },

    // ── Notes (private to signed-in user) ──
    // ponytail: length heuristic, not a DOM measure — matches the 4-line clamp closely
    // enough at card width. Swap for a scrollHeight check if the card size changes a lot.
    noteIsLong(n) {
      const b = n.body || '';
      return b.length > 150 || (b.match(/\n/g) || []).length >= 3;
    },
    _noteTime(n) {
      const ts = n.updated_at || n.created_at;
      if (!ts) return '';
      const label = n.updated_at && n.updated_at !== n.created_at ? 'Updated ' : '';
      return label + this._fmtDate(ts);
    },
    async loadNotes() {
      try {
        const res = await fetch('api/notes.php?action=list');
        const r = await res.json();
        if (r.ok) {
          this.callNotes = (Array.isArray(r.data) ? r.data : []).map(n => ({ ...n, _time: this._noteTime(n) }));
        } else this.addToast(r.message||('Failed to load notes (HTTP '+res.status+')'),'error');
      } catch (e) {
        this.addToast('Failed to load notes — check api/notes.php','error');
      }
    },
    focusNoteComposer() {
      this.noteEditId = null;
      this.$nextTick(() => {
        const el = this.$refs.noteComposer;
        if (el) {
          el.scrollIntoView({ behavior:'smooth', block:'nearest' });
          const input = el.querySelector('input');
          if (input) input.focus();
        }
      });
    },
    async saveNote() {
      const title = this.noteForm.title.trim();
      const body  = this.noteForm.body.trim();
      if (!title || !body) return;
      this._noteSaving = true;
      const r = await fetch('api/notes.php', { method:'POST', headers:spHeaders(true),
        body: JSON.stringify({ action:'create', title, body }) }).then(r=>r.json());
      this._noteSaving = false;
      if (r.ok) {
        this.noteForm = { title: '', body: '' };
        await this.loadNotes();
        this.addToast('Note saved');
      } else this.addToast(r.message||'Failed to save note','error');
    },
    startEditNote(n) {
      this.noteEditId = n.id;
      this.noteEditTitle = n.title || '';
      this.noteEditBody = n.body || '';
    },
    cancelEditNote() {
      this.noteEditId = null;
      this.noteEditTitle = '';
      this.noteEditBody = '';
    },
    async updateNote() {
      const title = this.noteEditTitle.trim();
      const body  = this.noteEditBody.trim();
      if (!title || !body || !this.noteEditId) return;
      this._noteSaving = true;
      const r = await fetch('api/notes.php', { method:'POST', headers:spHeaders(true),
        body: JSON.stringify({ action:'update', id:this.noteEditId, title, body }) }).then(r=>r.json());
      this._noteSaving = false;
      if (r.ok) {
        this.cancelEditNote();
        await this.loadNotes();
        this.addToast('Note updated');
      } else this.addToast(r.message||'Failed to update note','error');
    },
    async deleteNote(n) {
      if (!confirm('Delete this note? This cannot be undone.')) return;
      const r = await fetch('api/notes.php', { method:'POST', headers:spHeaders(true),
        body: JSON.stringify({ action:'delete', id:n.id }) }).then(r=>r.json());
      if (r.ok) {
        if (this.noteEditId === n.id) this.cancelEditNote();
        this.callNotes = this.callNotes.filter(x => x.id !== n.id);
        this.addToast('Note deleted');
      } else this.addToast(r.message||'Failed to delete note','error');
    },


    // ── Leave ──
    // Casual / WFH / Sick need ≥12h before leave start (midnight); otherwise only Emergency.
    leaveHasNotice(startDate) {
      if (!startDate) return false;
      const start = new Date(startDate + 'T00:00:00');
      if (isNaN(start.getTime())) return false;
      return (start.getTime() - Date.now()) >= 12 * 3600 * 1000;
    },
    get leaveRequestTypes() {
      return this.leaveHasNotice(this.leaveForm.startDate)
        ? this.leaveAdvanceTypes
        : this.leaveShortNoticeTypes;
    },
    get leaveNoticeHint() {
      return this.leaveHasNotice(this.leaveForm.startDate)
        ? 'Casual Leave, WFH and Sick Leave need at least 12 hours notice before the leave start.'
        : 'Less than 12 hours notice only Emergency Leave is available. Admin still confirms before it counts.';
    },
    onLeaveStartChange() {
      if (this.leaveForm.endDate && this.leaveForm.endDate < this.leaveForm.startDate) {
        this.leaveForm.endDate = this.leaveForm.startDate;
      }
      const allowed = this.leaveRequestTypes;
      if (!allowed.includes(this.leaveForm.leaveType)) {
        this.leaveForm.leaveType = allowed[0];
      }
    },
    get leaveDays() {
      const s = this.leaveForm.startDate, e = this.leaveForm.endDate;
      if (!s || !e) return 0;
      const a = new Date(s+'T00:00:00Z'), b = new Date(e+'T00:00:00Z');
      if (!(b >= a)) return 0;
      const span = (b - a) / 86400000 + 1;
      const mondayOffset = (a.getUTCDay() + 6) % 7;
      return span - Math.floor((span + mondayOffset) / 7);
    },
    get leaveDurationLabel() {
      const {startDate, endDate} = this.leaveForm;
      if (!startDate || !endDate) return 'Select dates to see duration';
      if (endDate < startDate) return 'End date cannot be before start date.';
      const days = this.leaveDays;
      if (!days) return 'Sunday is a non-working day. Select a working day.';
      return days + ' leave day' + (days === 1 ? '' : 's') + ' (Sundays excluded)';
    },
    get leaveUserOptions() {
      return [...new Set(this.leaves.map(r => r.name).filter(Boolean))].sort();
    },
    get filteredLeaves() {
      return this.leaves.filter(r => {
        if (this.leaveFilter !== 'all' && r.status !== this.leaveFilter) return false;
        if (this.leaveTypeFilter && (r.leave_type || 'Casual Leave') !== this.leaveTypeFilter) return false;
        if (this.leaveUserFilter && r.name !== this.leaveUserFilter) return false;
        if (this.isAdmin && this.leaveMonth) {
          const m = (r.start_date || '').slice(0, 7);
          // Keep pending visible even when month filter is set — matches sidebar badge.
          if (m && m !== this.leaveMonth && r.status !== 'pending') return false;
        }
        return true;
      });
    },
    leaveDateLabel(row) {
      if (!row) return '';
      const fmt = d => { const x = new Date(d+'T00:00:00'); return x.toLocaleDateString([], {day:'2-digit', month:'short', year:'numeric'}); };
      if ((row.leave_type || '') === 'Half Day' || row.start_date === row.end_date) return fmt(row.start_date);
      return fmt(row.start_date)+' – '+fmt(row.end_date);
    },
    leaveDaysLabel(days) {
      const n = Number(days);
      if (n === 0.5) return '0.5';
      return Number.isInteger(n) ? String(n) : String(n);
    },
    leaveSubmittedLabel(ts) {
      if (!ts) return '';
      const d = new Date(String(ts).replace(' ','T'));
      return d.toLocaleDateString([], {day:'2-digit', month:'short', year:'numeric'})
           + ', ' + d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
    },
    async loadLeaves() {
      try {
        const res = await fetch('api/leave.php?action=list');
        const r = await res.json();
        if (!r.ok) { this.addToast(r.message||('Could not load leave (HTTP '+res.status+')'),'error'); return; }
        this.leaveSummary = r.summary || this.leaveSummary;
        this.leaves = Array.isArray(r.data) ? r.data : [];
        this.pendingLeaves = r.pendingCount || 0;
        if (r.types && r.types.length) this.leaveTypes = r.types;
        if (r.advanceTypes && r.advanceTypes.length) this.leaveAdvanceTypes = r.advanceTypes;
        if (r.shortNoticeTypes && r.shortNoticeTypes.length) this.leaveShortNoticeTypes = r.shortNoticeTypes;
        this.leaveMonth = '';
        this.leaveFilter = 'all';
        this.leaveTypeFilter = '';
        this.leaveUserFilter = '';
        this.onLeaveStartChange();
      } catch (e) { this.addToast('Could not load leave — check api/leave.php','error'); }
    },
    openLeaveForm() {
      const today = new Date().toLocaleDateString('en-CA');
      this.leaveForm = { leaveType: 'Emergency Leave', startDate: today, endDate: today, reason: '' };
      this.onLeaveStartChange();
      this.leaveErr = '';
      this.$nextTick(() => {
        const el = this.$refs.leaveStart;
        if (el) { el.scrollIntoView({ behavior:'smooth', block:'center' }); el.focus(); }
      });
    },
    async submitLeave() {
      this.leaveErr = '';
      this.onLeaveStartChange();
      if (!this.leaveForm.leaveType) { this.leaveErr = 'Please select a leave type.'; return; }
      if (!this.leaveRequestTypes.includes(this.leaveForm.leaveType)) {
        this.leaveErr = this.leaveNoticeHint;
        return;
      }
      if (!this.leaveForm.startDate || !this.leaveForm.endDate) { this.leaveErr = 'Start and end dates are required.'; return; }
      if (!this.leaveDays) { this.leaveErr = 'Choose at least one working day. Sundays are excluded.'; return; }
      if (!this.leaveForm.reason.trim()) { this.leaveErr = 'Please add a reason for this leave.'; return; }
      if (this._leaveSaving) return;
      this._leaveSaving = true;
      const r = await this.api('api/leave.php', { action:'request', leaveType:this.leaveForm.leaveType, startDate:this.leaveForm.startDate, endDate:this.leaveForm.endDate, reason:this.leaveForm.reason.trim() });
      this._leaveSaving = false;
      if (r.ok) {
        const today = new Date().toLocaleDateString('en-CA');
        this.leaveForm = { leaveType: 'Emergency Leave', startDate: today, endDate: today, reason: '' };
        this.onLeaveStartChange();
        this.leaveErr = '';
        this.leaveFilter = 'all';
        await this.loadLeaves();
        this.addToast('Leave request submitted waiting for admin confirmation','success');
      } else this.leaveErr = r.message || 'Could not submit request.';
    },
    exportLeaveCSV() {
      const rows = this.filteredLeaves;
      if (!rows.length) { this.addToast('No leave rows to download','error'); return; }
      const hdr = ['Member','Type','From','To','Days','Reason','Status','Reviewed by','Requested'];
      const body = rows.map(r => [
        r.name, r.leave_type || 'Casual Leave', r.start_date, r.end_date, this.leaveDaysLabel(r.days),
        r.reason, r.status, r.reviewed_by || '', r.created_at || ''
      ]);
      const csv = '\uFEFF'+[hdr,...body].map(r=>r.map(c=>'"'+String(c||'').replace(/"/g,'""')+'"').join(',')).join('\n');
      const a = Object.assign(document.createElement('a'), { href:'data:text/csv;charset=utf-8,'+encodeURIComponent(csv), download:'leave-'+(this.leaveMonth||'all')+'.csv' });
      a.click();
    },
    openLeaveReject(row) {
      this.leaveRejectFor = row;
      this.leaveRejectNote = '';
    },
    async decideLeave(row, status) {
      if (!row) return;
      const note = status === 'rejected' ? (this.leaveRejectNote || '').trim() : '';
      const r = await this.api('api/leave.php', { action:'decide', id: row.id, status, note });
      if (r.ok) {
        this.leaveRejectFor = null;
        this.leaveRejectNote = '';
        await this.loadLeaves();
        this.addToast(status==='approved' ? 'Leave approved' : 'Leave declined', status==='approved'?'success':'info');
      } else this.addToast(r.message||'Could not update request','error');
    },
    async cancelLeave(row) {
      if (!confirm('Cancel this leave request?')) return;
      const r = await this.api('api/leave.php', { action:'cancel', id: row.id });
      if (r.ok) { await this.loadLeaves(); this.addToast('Request cancelled'); }
      else this.addToast(r.message||'Could not cancel','error');
    },

    // ── Warnings ──
    // Cycle label inside the strike window: warning 4 with strike 3 → "Warning 1 of 3".
    warnLevelStep(nth) {
      const s = this.warnStrike || 3;
      return ((Number(nth) - 1) % s) + 1;
    },
    warnLevelLabel(nth) {
      return 'Warning ' + this.warnLevelStep(nth) + ' of ' + (this.warnStrike || 3);
    },
    get warnableUsers() {
      return this.accounts.filter(a => a.status==='approved' && a.role!=='Client' && a.id!==this.currentUserId);
    },
    // Rows arrive newest-first, so the first one seen for a member is their highest number.
    // `_nth` is what makes a row read "warning 3 of 3" that is the row that costs ₹500.
    get warningsWithNth() {
      const total = {}, seen = {};
      this.warnings.forEach(r => total[r.name] = (total[r.name]||0)+1);
      return this.warnings.map(r => {
        seen[r.name] = (seen[r.name]||0)+1;
        return { ...r, _nth: total[r.name] - seen[r.name] + 1 };
      });
    },
    get warnSummary() {
      const total = {};
      this.warnings.forEach(r => total[r.name] = (total[r.name]||0)+1);
      return Object.entries(total)
        .map(([name,count]) => ({ name, count, deduction: Math.floor(count/this.warnStrike)*this.warnAmount }))
        .sort((a,b) => b.count - a.count || a.name.localeCompare(b.name));
    },
    get filteredWarnings() {
      const rows = this.warningsWithNth;
      return this.warnUserFilter ? rows.filter(r => r.name===this.warnUserFilter) : rows;
    },
    warnCountFor(name) {
      return this.warnings.filter(r => r.name===name).length;
    },
    async loadWarnings() {
      try {
        const res = await fetch('api/warnings.php?action=list');
        const r = await res.json();
        if (!r.ok) { this.addToast(r.message||('Could not load warnings (HTTP '+res.status+')'),'error'); return; }
        this.warnings    = Array.isArray(r.data) ? r.data : [];
        this.myWarnings  = r.myCount || 0;
        this.myDeduction = r.myDeduction || 0;
        this.warnStrike  = r.strike || this.warnStrike;
        this.warnAmount  = r.amount || this.warnAmount;
        this.warnUserFilter = '';
      } catch (e) { this.addToast('Could not load warnings — check api/warnings.php','error'); }
    },
    async issueWarning() {
      this.warnErr = '';
      if (!this.warnForm.accountId) { this.warnErr = 'Please pick a user to warn.'; return; }
      if (!this.warnForm.reason.trim()) { this.warnErr = 'Please write the reason for this warning.'; return; }
      if (this._warnSaving) return;
      this._warnSaving = true;
      const r = await this.api('api/warnings.php', { action:'issue', accountId:this.warnForm.accountId, reason:this.warnForm.reason.trim() });
      this._warnSaving = false;
      if (r.ok) {
        this.warnForm = { accountId:'', reason:'' };
        await this.loadWarnings();
        this.addToast(r.count % this.warnStrike === 0
          ? this.warnLevelLabel(r.count) + ' issued — ₹' + this.warnAmount + ' deduction applies'
          : this.warnLevelLabel(r.count) + ' issued',
          r.count % this.warnStrike === 0 ? 'error' : 'success');
      } else this.warnErr = r.message || 'Could not issue warning.';
    },
    async revokeWarning(row) {
      if (!confirm('Withdraw this warning? It stops counting towards the salary deduction.')) return;
      const r = await this.api('api/warnings.php', { action:'revoke', id: row.id });
      if (r.ok) { await this.loadWarnings(); this.addToast('Warning withdrawn'); }
      else this.addToast(r.message||'Could not withdraw warning','error');
    },

    // ── Teams ──
    // due_ts comes from PHP's due_ts() in seconds — the same parse the inquiry side uses —
    // while _now is in ms and ticks every minute, so Pending flips to Overdue without a reload.
    teamTaskState(t) {
      if (t.status === 'Done') return 'done';
      if (t.due_ts && t.due_ts * 1000 < this._now) return 'overdue';
      return t.status === 'In Progress' ? 'progress' : 'pending';
    },
    teamTaskPill(t) {
      const state = this.teamTaskState(t);
      if (state === 'done')     return { text: t.is_late ? 'Done · late' : 'Done',
                                         cls: t.is_late ? 'bg-[#FFFAEB] text-[#B54708]' : 'bg-[#ECFDF3] text-[#16803C]' };
      if (state === 'overdue')  return { text: 'Overdue',     cls: 'bg-[#FEF3F2] text-[#B42318]' };
      if (state === 'progress') return { text: 'In Progress', cls: 'bg-[#EEF4FF] text-[#175CD3]' };
      return { text: 'Pending', cls: 'bg-[#F2F4F7] text-[#344054]' };
    },
    // TBD sorts last — a task with no due date is not more urgent than one with a date.
    _teamByDue(a, b) { return (a.due_ts ?? Infinity) - (b.due_ts ?? Infinity); },
    // My tasks: overdue → in progress → pending → done, then soonest due within each bucket.
    _teamMySort(a, b) {
      const rank = { overdue: 0, progress: 1, pending: 2, done: 3 };
      const d = rank[this.teamTaskState(a)] - rank[this.teamTaskState(b)];
      return d || this._teamByDue(a, b);
    },
    // Relative due line for My tasks — calendar days from _now, date bit from API's due text.
    teamDueLabel(t) {
      if (!t.due_ts) return 'No due date';
      const dateBit = String(t.due || '').split(' · ')[0] || '';
      const dueDay = new Date(t.due_ts * 1000); dueDay.setHours(0, 0, 0, 0);
      const nowDay = new Date(this._now); nowDay.setHours(0, 0, 0, 0);
      const days = Math.round((dueDay - nowDay) / 86400000);
      if (t.status === 'Done') return dateBit ? ('Was due · ' + dateBit) : 'Completed';
      if (days < 0) {
        const n = Math.abs(days);
        return n + (n === 1 ? ' day late' : ' days late') + (dateBit ? ' · ' + dateBit : '');
      }
      if (days === 0) return 'Due today';
      if (days === 1) return 'Due tomorrow';
      return dateBit ? ('Due · ' + dateBit) : ('Due in ' + days + 'd');
    },
    teamTasksOf(team) {
      return team.tasks.filter(t => this.teamShowDone || t.status !== 'Done').sort(this._teamByDue);
    },
    get myTeamTasks() {
      const filter = this.myWorkFilter || 'open';
      return this.teams
        .flatMap(t => t.tasks.map(k => ({ ...k, _team: t.name })))
        .filter(k => {
          if (k.assigned_to !== this.currentUserId) return false;
          const state = this.teamTaskState(k);
          if (filter === 'done') return state === 'done';
          if (filter === 'overdue') return state === 'overdue';
          return state !== 'done';
        })
        .sort((a, b) => this._teamMySort(a, b));
    },
    get myOpenTeamTasks() {
      return this.teams.reduce((n, t) =>
        n + t.tasks.filter(k => k.assigned_to === this.currentUserId && k.status !== 'Done').length, 0);
    },
    get myOverdueTeamTasks() {
      return this.teams.reduce((n, t) =>
        n + t.tasks.filter(k => k.assigned_to === this.currentUserId && this.teamTaskState(k) === 'overdue').length, 0);
    },
    // Done count for the chip — independent of which filter is active.
    get myDoneTeamTasks() {
      return this.teams.reduce((n, t) =>
        n + t.tasks.filter(k => k.assigned_to === this.currentUserId && k.status === 'Done').length, 0);
    },
    // Lead first, then everyone else in the order the API sorted them (by name).
    teamRoster(team) {
      return [...team.members].sort((a, b) =>
        (Number(b.account_id) === team.lead_id) - (Number(a.account_id) === team.lead_id));
    },
    // Clients never join a team; a blocked or pending account cannot be given work.
    get teamCandidates() {
      return this.accounts.filter(a => a.status === 'approved' && a.role !== 'Client');
    },
    get teamPickList() {
      const q = this.teamMemberSearch.trim().toLowerCase();
      if (!q) return this.teamCandidates;
      return this.teamCandidates.filter(a =>
        (a.name + ' ' + a.role).toLowerCase().includes(q));
    },
    get selectedTeam() {
      return this.teams.find(t => t.id === this.teamSelected) || null;
    },
    // Open / overdue / done for one team, plus the same three as bar widths.
    // overdue is a SUBSET of open, so the bar splits open into overdue + the rest.
    teamStats(team) {
      const s = team.tasks.reduce((a, t) => {
        const state = this.teamTaskState(t);
        if (state === 'done') a.done++; else a.open++;
        if (state === 'overdue') a.overdue++;
        return a;
      }, { open: 0, overdue: 0, done: 0 });
      const total = team.tasks.length;
      const pc = n => total ? (n / total) * 100 : 0;
      s.total = total;
      s.pct = { done: pc(s.done), overdue: pc(s.overdue), open: pc(s.open - s.overdue) };
      return s;
    },
    // One colour per state, for the left accent on my work rows.
    teamTaskColor(t) {
      return { done: '#16803C', overdue: '#B42318', progress: '#1268F3', pending: '#D1D9E6' }[this.teamTaskState(t)];
    },
    teamOpenFor(team, accountId) {
      if (!team) return 0;
      return team.tasks.filter(t => t.assigned_to === Number(accountId) && t.status !== 'Done').length;
    },
    // toLocaleDateString('en-CA') is the one-liner that yields a local (not UTC) YYYY-MM-DD,
    // which is what <input type="date"> wants and what due_text() parses server-side.
    get teamDuePresets() {
      const day = n => { const d = new Date(); d.setDate(d.getDate() + n); return d.toLocaleDateString('en-CA'); };
      return [{ label: 'Today', date: day(0) }, { label: 'Tomorrow', date: day(1) }, { label: 'In a week', date: day(7) }];
    },

    async loadTeams() {
      try {
        const r = await fetch('api/teams.php?action=list').then(r => r.json());
        if (!r.ok) { this.addToast(r.message || 'Could not load teams', 'error'); return; }
        this.teams = r.teams || [];
        this.teamStatuses = r.statuses || this.teamStatuses;
        // Keep the board pointed at something real — the selected team may have just
        // been deleted, or this may be the first load.
        if (!this.teams.some(t => t.id === this.teamSelected))
          this.teamSelected = this.teams.length ? this.teams[0].id : 0;
      } catch { this.addToast('Could not load teams', 'error'); }
    },

    openTeamForm(team = null) {
      this.teamErr = '';
      this.teamMemberSearch = '';
      this.teamForm = team
        ? { id: team.id, name: team.name, description: team.description || '' }
        : { id: 0, name: '', description: '' };
      // A new team's lead is whoever is creating it — the server records that on insert.
      this.teamFormLeadId  = team ? Number(team.lead_id) : this.currentUserId;
      this.teamMemberDraft = team ? team.members.map(m => Number(m.account_id)) : [this.currentUserId];
      this.teamFormOpen = true;
    },
    // Two calls, because the API keeps the team row and its roster separate — and the
    // roster half can legitimately refuse (a dropped member with open tasks), so the
    // box stays open on that message with the name change already saved.
    async saveTeam() {
      if (this._teamSaving) return;
      this.teamErr = '';
      if (!this.teamForm.name.trim()) { this.teamErr = 'Please give the team a name.'; return; }
      this._teamSaving = true;
      const r = await this.api('api/teams.php', { action:'save_team', ...this.teamForm, name: this.teamForm.name.trim() });
      if (!r.ok) { this._teamSaving = false; this.teamErr = r.message || 'Could not save the team.'; return; }

      const creating = !this.teamForm.id;
      const m = await this.api('api/teams.php', { action:'set_members', id: r.id, members: this.teamMemberDraft });
      this._teamSaving = false;
      if (!m.ok) { this.teamForm.id = r.id; this.teamErr = m.message || 'Could not save the members.'; await this.loadTeams(); return; }

      this.teamFormOpen = false;
      this.teamSelected = r.id;   // a team you just made or edited is the one you want on screen
      await this.loadTeams();
      this.addToast(creating ? 'Team created — you are its lead' : 'Team updated');
    },
    async deleteTeam(team) {
      if (!confirm('Delete "'+team.name+'"? Its members and tasks go with it.')) return;
      const r = await this.api('api/teams.php', { action:'delete_team', id: team.id });
      if (r.ok) { await this.loadTeams(); this.addToast('Team deleted'); }
      else this.addToast(r.message || 'Could not delete the team', 'error');
    },

    openTeamTask(team) {
      this.teamTaskErr = '';
      this.teamTaskForm = { assignedTo:'', title:'', requirement:'', due: new Date().toLocaleDateString('en-CA'), dueTime:'' };
      this.teamTaskFor = team;
    },
    async assignTeamTask() {
      if (this._teamSaving) return;
      this.teamTaskErr = '';
      if (!this.teamTaskForm.assignedTo)     { this.teamTaskErr = 'Pick who this task is for.'; return; }
      if (!this.teamTaskForm.title.trim())   { this.teamTaskErr = 'Please write what the task is.'; return; }
      this._teamSaving = true;
      const r = await this.api('api/teams.php', { action:'assign_task', teamId: this.teamTaskFor.id,
        ...this.teamTaskForm, title: this.teamTaskForm.title.trim() });
      this._teamSaving = false;
      if (!r.ok) { this.teamTaskErr = r.message || 'Could not assign the task.'; return; }
      this.teamTaskFor = null;
      await this.loadTeams();
      this.addToast('Task assigned');
    },
    async setTeamTaskStatus(task, status) {
      const r = await this.api('api/teams.php', { action:'task_status', id: task.id, status });
      if (r.ok) { await this.loadTeams(); this.addToast(status === 'Done' ? 'Task completed' : 'Status updated'); }
      else { await this.loadTeams(); this.addToast(r.message || 'Could not update the task', 'error'); }
    },
    async setTeamTaskRemark(task, remark) {
      if ((task.remark || '') === remark) return;
      const r = await this.api('api/teams.php', { action:'task_status', id: task.id, status: task.status, remark });
      if (r.ok) { await this.loadTeams(); this.addToast('Remark saved'); }
      else this.addToast(r.message || 'Could not save the remark', 'error');
    },
    async deleteTeamTask(task) {
      if (!confirm('Remove "'+task.title+'" from this team?')) return;
      const r = await this.api('api/teams.php', { action:'delete_task', id: task.id });
      if (r.ok) { await this.loadTeams(); this.addToast('Task removed'); }
      else this.addToast(r.message || 'Could not remove the task', 'error');
    },

    // ── Follow-ups ──
    toggleInquiry(inq) {
      const opening = !inq._open;
      if (opening) this.inquiries.forEach(i => { if (i !== inq) i._open = false; });
      inq._open = opening;
      if (inq._open) this.loadFollowUps(inq);
    },

    inqRowStyle(inq, i) {
      const d = this.darkMode;
      let bg = i % 2 === 1 ? (d ? '#1B222B' : '#F8FAFC') : (d ? '#151B23' : '#ffffff');
      if (inq._open) bg = d ? '#16223A' : '#EFF6FF';
      if (inq._open) {
        return 'border:2px solid #1268F3;margin:2px 0;background:' + bg + ';box-shadow:0 4px 16px rgba(18,104,243,0.18)';
      }
      let style = 'border-bottom:1px solid ' + (d ? '#2A323D' : '#E4E7EC') + ';background:' + bg;
      if (this.highlightedInq === inq.id) style += ';box-shadow:inset 3px 0 0 #1268F3';
      return style;
    },

    async loadFollowUps(inq) {
      if (this.followUps[inq.id] !== undefined) return;
      this.followUps = { ...this.followUps, [inq.id]: null };
      const r = await fetch('api/followup.php', {method:'POST',headers:spHeaders(true),body:JSON.stringify({action:'load',inquiryId:inq.id})}).then(r=>r.json()).catch(()=>({ok:false,data:[]}));
      this.followUps = { ...this.followUps, [inq.id]: r.ok ? r.data : [] };
    },

    openFuForm(inq) {
      this.fuOpenFor = inq;
      this.fuForm = { date: new Date().toLocaleDateString('en-CA'), time:'', note:'', assignedTo:'' };
    },

    async addFollowUp(inq) {
      if (!inq) return;
      if (!this.fuForm.note.trim() || !this.fuForm.date) { this.addToast('Note and date are required','error'); return; }
      const assignedTo = this.fuForm.assignedTo || this.currentUser;
      const r = await this.api('api/followup.php',{action:'add',inquiryId:inq.id,note:this.fuForm.note,date:this.fuForm.date,time:this.fuForm.time||null,assignedTo});
      if (r.ok) {
        this.fuOpenFor = null;
        const fu = {id:r.id,inquiry_id:inq.id,note:this.fuForm.note,follow_up_date:this.fuForm.date,follow_up_time:this.fuForm.time||null,assigned_to:assignedTo,client:inq.client||'',company:inq.company||'',completed:0,created_by:this.currentUser};
        this._pushDashboardFu(fu);
        delete this.followUps[inq.id];
        await this.loadFollowUps(inq);
        this.addToast('Follow-up scheduled','success');
      } else this.addToast(r.message||'Error','error');
    },

    _pushDashboardFu(fu) {
      this.rmFollowUps = [...this.rmFollowUps, fu];
      const today = new Date().toLocaleDateString('en-CA');
      if (!fu.completed && fu.assigned_to === this.currentUser && fu.follow_up_date <= today) {
        this.todayFollowUps = [fu, ...this.todayFollowUps];
      }
    },

    async completeFollowUp(fu, inq) {
      const r = await fetch('api/followup.php',{method:'POST',headers:spHeaders(true),body:JSON.stringify({action:'complete',id:fu.id})}).then(r=>r.json());
      if (r.ok) {
        this.todayFollowUps = this.todayFollowUps.filter(f=>f.id!==fu.id);
        this.rmFollowUps = this.rmFollowUps.map(f=>f.id===fu.id?{...f,completed:1}:f);
        delete this.followUps[inq.id];
        await this.loadFollowUps(inq);
        this.addToast('Follow-up completed','success');
      }
    },

    async deleteFollowUp(fu, inq) {
      const r = await fetch('api/followup.php',{method:'POST',headers:spHeaders(true),body:JSON.stringify({action:'delete',id:fu.id})}).then(r=>r.json());
      if (r.ok) {
        this.todayFollowUps = this.todayFollowUps.filter(f=>f.id!==fu.id);
        delete this.followUps[inq.id];
        await this.loadFollowUps(inq);
      }
    },

    async completeFuDashboard(fu) {
      const r = await fetch('api/followup.php',{method:'POST',headers:spHeaders(true),body:JSON.stringify({action:'complete',id:fu.id})}).then(r=>r.json());
      if (r.ok) {
        this.todayFollowUps = this.todayFollowUps.filter(f=>f.id!==fu.id);
        this.rmFollowUps = this.rmFollowUps.map(f=>f.id===fu.id?{...f,completed:1}:f);
        if (Array.isArray(this.followUps[fu.inquiry_id])) {
          const f = this.followUps[fu.inquiry_id].find(f=>f.id===fu.id);
          if (f) f.completed = 1;
        }
        this.addToast('Follow-up completed','success');
      }
    },

    openFuInquiry(fu) {
      this.goToInquiry(fu.inquiry_id);
    },

    fuTimeLabel(t) {
      if (!t) return '';
      const [h,m] = t.split(':').map(Number);
      return ((h%12)||12)+':'+(m<10?'0':'')+m+' '+(h>=12?'PM':'AM');
    },

    get todayStr() { return new Date().toLocaleDateString('en-CA'); },

    // 'YYYY-MM-DD' the inquiry was created on created_at is authoritative, inq.date is the fallback
    _inqDateKey(inq) {
      if (inq.created_at) return String(inq.created_at).slice(0,10);
      const d = new Date(inq.date);
      return isNaN(d) ? '' : d.toLocaleDateString('en-CA');
    },

    _isCreatedToday(inq) { return this._inqDateKey(inq) === this.todayStr; },

    // ── Inquiry calendar ──

    // { 'YYYY-MM-DD': count } across every inquiry this user can see recomputes
    // automatically when one is added, so no separate calendar fetch is needed.
    // calUser picker: Admin + Manage Role grant holders. Empty calUser = all visible (rare).
    get calSrcInquiries() {
      if (!this.calUser) return this.visibleInquiries;
      // Only allow switching to self / granted subjects (or anyone if admin)
      if (!this.isAdmin && !(this.calUserOptions || []).includes(this.calUser)) {
        return this.visibleInquiries.filter(i => this._inqBelongsTo(i, this.currentUser));
      }
      return this.visibleInquiries.filter(i => this._inqBelongsTo(i, this.calUser));
    },
    get calSrcFollowUps() {
      if (!this.calUser) return this.rmFollowUps;
      if (!this.isAdmin && !(this.calUserOptions || []).includes(this.calUser)) {
        return this.rmFollowUps.filter(f => this._fuBelongsTo(f, this.currentUser));
      }
      return this.rmFollowUps.filter(f => this._fuBelongsTo(f, this.calUser));
    },

    get calCounts() {
      const m = {};
      this.calSrcInquiries.forEach(i => { const k = this._inqDateKey(i); if (k) m[k] = (m[k]||0) + 1; });
      return m;
    },

    // { 'YYYY-MM-DD': count } of open follow-ups same rmFollowUps the Reminders view uses
    get calFuCounts() {
      const m = {};
      this.calSrcFollowUps.forEach(f => { if (!f.completed && f.follow_up_date) m[f.follow_up_date] = (m[f.follow_up_date]||0) + 1; });
      return m;
    },

    // Month grid: leading nulls pad to the first weekday, then one cell per day
    get calCells() {
      const [y, mo] = this.calMonth.split('-').map(Number);
      const counts  = this.calCounts;
      const fu      = this.calFuCounts;
      const byDate  = {};
      (this.holidays || []).forEach(h => { if (h.holiday_date) byDate[h.holiday_date] = h; });
      const cells   = Array.from({ length: new Date(y, mo-1, 1).getDay() }, () => null);
      for (let d = 1; d <= new Date(y, mo, 0).getDate(); d++) {
        const key = this.calMonth + '-' + String(d).padStart(2,'0');
        const dow = new Date(y, mo-1, d).getDay(); // 0=Sun … 6=Sat
        cells.push({
          key, day: d, count: counts[key] || 0, fu: fu[key] || 0,
          isSun: dow === 0, isSat: dow === 6,
          holiday: byDate[key] || null,
        });
      }
      return cells;
    },

    calCellTitle(c) {
      if (!c) return '';
      const parts = [c.key];
      if (c.isSun) parts.push('Sunday holiday');
      if (c.holiday) parts.push(c.holiday.title + ' (' + c.holiday.holiday_type + ')');
      parts.push(c.count + (c.count === 1 ? ' inquiry' : ' inquiries') + ' created');
      parts.push(c.fu + (c.fu === 1 ? ' follow-up' : ' follow-ups') + ' due');
      return parts.join(' — ');
    },

    async loadHolidays() {
      const year = parseInt(String(this.calMonth || '').slice(0, 4), 10) || new Date().getFullYear();
      try {
        const res = await fetch('api/holidays.php?action=list&year=' + year);
        const r = await res.json();
        if (!r.ok) { this.addToast(r.message || ('Could not load holidays (HTTP ' + res.status + ')'), 'error'); return; }
        this.holidays = r.data || [];
        this.holYearLoaded = year;
        if (r.defaults) this.holDefaults = r.defaults;
        // Keep manage list in sync when viewing the same year
        if (this.holManageYear === year) this.holManageList = r.data || [];
      } catch {
        this.addToast('Could not load holidays — check api/holidays.php', 'error');
      }
    },

    async loadHolManageList() {
      const year = parseInt(this.holManageYear, 10) || new Date().getFullYear();
      try {
        const r = await fetch('api/holidays.php?action=list&year=' + year).then(r => r.json());
        if (r.ok) {
          this.holManageList = r.data || [];
          if (r.defaults) this.holDefaults = r.defaults;
          // Keep calendar colors in sync when managing the displayed year
          const calY = parseInt(String(this.calMonth || '').slice(0, 4), 10);
          if (calY === year) {
            this.holidays = r.data || [];
            this.holYearLoaded = year;
          }
        }
      } catch (_) {}
    },

    holToggleManage() {
      if (this.holManageOpen) {
        this.holManageOpen = false;
        this.holFormOpen = false;
        this.holErr = '';
        return;
      }
      const calY = parseInt(String(this.calMonth || '').slice(0, 4), 10) || new Date().getFullYear();
      this.holManageYear = calY;
      this.holManageOpen = true;
      this.holFormOpen = false;
      this.holErr = '';
      this.loadHolManageList();
    },

    holShiftYear(n) {
      this.holSetYear((parseInt(this.holManageYear, 10) || new Date().getFullYear()) + n);
    },

    holSetYear(y) {
      const year = Math.max(2000, Math.min(2100, parseInt(y, 10) || new Date().getFullYear()));
      this.holManageYear = year;
      this.holFormOpen = false;
      this.holErr = '';
      this.loadHolManageList();
    },

    holResetForm() {
      if (!this.holManageOpen) {
        this.holToggleManage();
        return;
      }
      const y = String(this.holManageYear || new Date().getFullYear());
      let date = this.calDate && String(this.calDate).startsWith(y) ? this.calDate : (y + '-01-01');
      this.holForm = {
        id: 0,
        holiday_date: date,
        title: '',
        holiday_type: 'leave',
        color: this.holDefaults.leave || '#7A5AF8',
      };
      this.holErr = '';
      this.holFormOpen = true;
    },

    holEdit(h) {
      this.holForm = {
        id: h.id,
        holiday_date: h.holiday_date,
        title: h.title,
        holiday_type: h.holiday_type || 'leave',
        color: h.color || this.holDefaults[h.holiday_type] || '#7A5AF8',
      };
      this.holErr = '';
      this.holFormOpen = true;
      this.holManageOpen = true;
    },

    async holSave() {
      if (this.holSaving) return;
      this.holErr = '';
      if (!this.holForm.holiday_date || !String(this.holForm.title || '').trim()) {
        this.holErr = 'Date and title are required';
        return;
      }
      // Keep the saved date inside the year being managed
      const y = String(this.holManageYear);
      if (!String(this.holForm.holiday_date).startsWith(y)) {
        this.holErr = 'Pick a date in ' + y;
        return;
      }
      this.holSaving = true;
      const wasUpdate = !!this.holForm.id;
      try {
        const r = await fetch('api/holidays.php', {
          method: 'POST', headers: spHeaders(true),
          body: JSON.stringify({
            action: 'save',
            id: this.holForm.id || 0,
            holiday_date: this.holForm.holiday_date,
            title: String(this.holForm.title).trim(),
            holiday_type: this.holForm.holiday_type,
            color: this.holForm.color,
          }),
        }).then(r => r.json());
        if (!r.ok) { this.holErr = r.error || 'Save failed'; return; }
        this.holFormOpen = false;
        await this.loadHolManageList();
        await this.loadHolidays();
        this.addToast(wasUpdate ? 'Holiday updated' : 'Holiday added');
      } catch (_) {
        this.holErr = 'Network error';
      } finally {
        this.holSaving = false;
      }
    },

    async holDelete(h) {
      if (!h?.id || !confirm('Delete "' + h.title + '" on ' + h.holiday_date + '?')) return;
      const r = await fetch('api/holidays.php', {
        method: 'POST', headers: spHeaders(true),
        body: JSON.stringify({ action: 'delete', id: h.id }),
      }).then(r => r.json()).catch(() => ({ ok: false }));
      if (r.ok) {
        await this.loadHolManageList();
        await this.loadHolidays();
        this.addToast('Holiday removed');
      } else {
        this.addToast(r.error || 'Delete failed', 'error');
      }
    },

    monthLabel(m) {
      const [y, mo] = m.split('-').map(Number);
      return new Date(y, mo-1, 1).toLocaleDateString([], { month:'long', year:'numeric' });
    },

    get calMonthLabel() {
      const [y, mo] = this.calMonth.split('-').map(Number);
      return new Date(y, mo-1, 1).toLocaleDateString([], { month:'long', year:'numeric' });
    },

    get calDateLabel() {
      if (!this.calDate) return '';
      const [y, m, d] = this.calDate.split('-').map(Number);
      return new Date(y, m-1, d).toLocaleDateString([], { weekday:'short', day:'2-digit', month:'short', year:'numeric' });
    },

    // When the inquiry was created — date+time for month view, time-only when a day is selected.
    calCreatedLabel(inq) {
      const raw = String(inq.created_at || '');
      const dateKey = this._inqDateKey(inq);
      const timePart = raw.length >= 16 ? raw.slice(11, 16) : '';
      const timeLabel = timePart ? this.fuTimeLabel(timePart) : '';
      if (this.calDate) return timeLabel || '—';
      if (!dateKey) return timeLabel || '—';
      const [y, m, d] = dateKey.split('-').map(Number);
      const day = new Date(y, m-1, d).toLocaleDateString([], { day:'2-digit', month:'short' });
      return timeLabel ? (day + ' · ' + timeLabel) : day;
    },

    // Selected day, or the whole displayed month when no day is picked
    get calInquiries() {
      const prefix = this.calDate || this.calMonth;
      // newest first; no created_at (date-only fallback) sorts to the end of its day
      const key = i => String(i.created_at || this._inqDateKey(i)); // 'Y-m-d H:i:s' > 'Y-m-d' → no-time sorts last in its day
      return this.calSrcInquiries.filter(i => this._inqDateKey(i).startsWith(prefix))
                 .sort((a,b) => key(b).localeCompare(key(a)));
    },

    // Follow-ups due on the selected day, or across the displayed month. Earliest first —
    // this is a to-do list, unlike the inquiry list above it.
    get calFollowUps() {
      const prefix = this.calDate || this.calMonth;
      const key = f => f.follow_up_date + ' ' + (f.follow_up_time || '23:59');
      return this.calSrcFollowUps.filter(f => String(f.follow_up_date||'').startsWith(prefix))
                 .sort((a,b) => (a.completed - b.completed) || key(a).localeCompare(key(b)));
    },

    get calMonthTotal() {
      return this.calSrcInquiries.filter(i => this._inqDateKey(i).startsWith(this.calMonth)).length;
    },

    calShift(n) {
      const [y, mo] = this.calMonth.split('-').map(Number);
      const d = new Date(y, mo-1+n, 1);
      this.calMonth = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0');
    },

    // ── Due date / time ──

    isClosedProjectStatus(status) {
      return CLOSED_PROJECT_STATUSES.includes(status || '');
    },
    /** Active/Hold/Invoiced always; Closed only when no open tasks (2A). */
    projectStatusOptions(inq) {
      const base = ['Active', 'Hold', 'Invoiced'];
      if (!inq || this.openSteps(inq).length === 0) {
        return ['Active', 'Hold', 'Closed', 'Invoiced'];
      }
      return base;
    },
    projectStatusClass(status) {
      const s = status || 'Active';
      return s === 'Closed'   ? 'bg-[#ECFDF3] text-[#16803C]'
           : s === 'Invoiced' ? 'bg-[#F4F3FF] text-[#5925DC]'
           : s === 'Hold'     ? 'bg-[#FFFAEB] text-[#B54708]'
                              : 'bg-[#EFF8FF] text-[#1268F3]';
    },
    async setProjectStatus(inq, status) {
      if (!inq || !status || status === (inq.project_status || 'Active')) return;
      if (status === 'Closed' && this.openSteps(inq).length > 0) {
        this.addToast('Cannot set Closed while tasks are still open','error');
        return;
      }
      const d = await this.api('api/inquiry.php', {
        action: 'project_status', id: inq.id, projectStatus: status,
      });
      if (d.ok) {
        this.inquiries = this._remap(d.data);
        this.addToast('Project status → ' + status);
      } else {
        this.addToast(d.message || 'Could not update project status', 'error');
      }
    },

    // Closed = project_status Closed/Invoiced (1A). Legacy stage/outcome only if status missing.
    isClosed(i) {
      const ps = (i || {}).project_status;
      if (ps) return CLOSED_PROJECT_STATUSES.includes(ps);
      return CLOSED_OUTCOMES.includes((i||{}).outcome) || CLOSED_STAGES.includes((i||{}).stage);
    },

    // The API stores deadlines in India time, independent of the browser's zone.
    deadlineTs(date, time) {
      const iso = this.inqDateToIso(date);
      if (!iso) return null;
      const m = String(time || '23:59').match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*(AM|PM)?$/i);
      if (!m) return null;
      const hour = m[3] ? Number(m[1]) % 12 + (/pm/i.test(m[3]) ? 12 : 0) : Number(m[1]);
      const ts = Date.parse(iso + 'T' + String(hour).padStart(2,'0') + ':' + m[2] + ':00+05:30');
      return Number.isFinite(ts) ? ts : null;
    },
    dueTs(inq) {
      return this.deadlineTs(inq.due_date, inq.due_time);
    },
    stepDueTs(step) {
      if (!step?.due) return null;
      return this.deadlineTs(this.stepDueDate(step), this.stepDueTime(step));
    },

    // Popup + soft chime when a task/inquiry due for you is within 5 minutes.
    // Runs on a timer (no page refresh needed) and after inquiry data reloads.
    checkDueWarnings() {
      const now = Date.now();
      this._now = now;
      const windowMs = 5 * 60 * 1000;
      const fresh = [];
      const stepWarnInqIds = new Set();
      const push = (key, item) => {
        if (this._dueWarned[key]) return;
        this._dueWarned[key] = true;
        fresh.push(item);
      };

      // Prefer step warnings; inquiry-level is skipped when a matching open step is also due soon.
      (this.inquiries || []).forEach(inq => {
        if (this.isClosed(inq)) return;
        (inq.steps || []).forEach(step => {
          if (step.assigned_to !== this.currentUser) return;
          if (['Done','Completed','Cancelled','Rejected'].includes(step.status)) return;
          const sts = this.stepDueTs(step);
          if (sts == null) return;
          const left = sts - now;
          if (left > 0 && left <= windowMs) {
            stepWarnInqIds.add(inq.id);
            push('step:'+step.id, {
              key: 'step:'+step.id,
              id: inq.id,
              label: (inq.client || inq.id) + ' · step',
              mins: Math.max(1, Math.ceil(left / 60000)),
              kind: 'task',
              stepId: step.id,
              dueAt: sts
            });
          }
        });
      });

      (this.inquiries || []).forEach(inq => {
        if (this.isClosed(inq)) return;
        if (stepWarnInqIds.has(inq.id)) return;
        const involved = inq.current_owner === this.currentUser
          || inq.created_by === this.currentUser
          || (inq.steps || []).some(s => s.assigned_to === this.currentUser && !['Done','Completed','Cancelled','Rejected'].includes(s.status));
        if (!involved) return;

        const its = this.dueTs(inq);
        if (its == null) return;
        const left = its - now;
        if (left > 0 && left <= windowMs) {
          push('inq:'+inq.id, {
            key: 'inq:'+inq.id,
            id: inq.id,
            label: inq.client || inq.id,
            mins: Math.max(1, Math.ceil(left / 60000)),
            kind: 'inquiry',
            dueAt: its
          });
        }
      });

      // Keep countdown fresh on already-open rows.
      if (this.dueWarnOpen && (this.dueWarnList || []).length) {
        this.dueWarnList = this.dueWarnList
          .map(item => {
            const left = (item.dueAt || 0) - now;
            if (left <= 0) return null;
            return { ...item, mins: Math.max(1, Math.ceil(left / 60000)) };
          })
          .filter(Boolean);
        if (!this.dueWarnList.length && !fresh.length) {
          this.dueWarnOpen = false;
          return;
        }
      }

      if (!fresh.length) return;
      this.dueWarnList = [...fresh, ...(this.dueWarnList || [])].slice(0, 8);
      this.dueWarnOpen = true;
      this.playDueAlertSound();
    },

    playDueAlertSound() {
      try {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        if (!this._audioCtx || this._audioCtx.state === 'closed') this._audioCtx = new Ctx();
        const ctx = this._audioCtx;
        const run = () => {
          const beep = (freq, start, dur, vol=0.28) => {
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.type = 'triangle';
            o.frequency.setValueAtTime(freq, start);
            g.gain.setValueAtTime(0.0001, start);
            g.gain.exponentialRampToValueAtTime(vol, start + 0.03);
            g.gain.exponentialRampToValueAtTime(0.0001, start + dur);
            o.connect(g); g.connect(ctx.destination);
            o.start(start); o.stop(start + dur + 0.05);
          };
          const t0 = ctx.currentTime + 0.02;
          beep(740, t0, 0.22, 0.32);
          beep(990, t0 + 0.28, 0.26, 0.36);
          beep(1180, t0 + 0.58, 0.32, 0.4);
        };
        if (ctx.state === 'suspended') ctx.resume().then(run).catch(() => {});
        else run();
      } catch (_) { /* browsers may block audio until a click */ }
    },

    dismissDueWarn() {
      this.dueWarnOpen = false;
      this.dueWarnList = [];
      // Keep _dueWarned so the same items do not pop again until reload / new due window.
    },

    openDueWarnItem(item) {
      const id = item && item.id;
      const stepId = item && item.stepId ? item.stepId : null;
      this.dismissDueWarn();
      if (id) this.goToInquiry(id, stepId);
    },

    // 'completed' | 'overdue' | 'pending' | 'none'
    dueStatus(inq) {
      if (this.isClosed(inq)) return 'completed';
      const ts = this.dueTs(inq);
      if (ts === null) return 'none';
      return ts < this._now ? 'overdue' : 'pending';
    },

    isOverdue(inq) { return this.dueStatus(inq) === 'overdue'; },

    // ── Whose miss is an overdue inquiry? ──
    // isOverdue() is a fact about the inquiry; it says nothing about blame. The inquiry's own
    // due date is the owner's to meet — the creator, or whoever it is currently parked with.
    // A step assignee who delivered on time does not own the inquiry's miss, so it must never
    // land in their overdue card, list, report or chart. Same key rptTeamStats uses for its
    // inquiry columns, so every surface agrees on who owes what.
    inqOwner(inq) { return inq.current_owner || inq.created_by || ''; },
    // `who` empty = nobody in particular (admin looking at the whole team) → count everything.
    isOverdueFor(inq, who) {
      if (!this.isOverdue(inq)) return false;
      return !who || this.inqOwner(inq) === who;
    },
    // Whose numbers the dashboard cards are showing: an admin sees the team, a member themselves.
    get overdueSubject() { return this.isAdmin ? '' : this.currentUser; },
    // Same, for the Reports view — an admin narrowed to one person sees only that person's misses.
    get rptSubject() { return this.isAdmin ? (this.rptUser || '') : this.currentUser; },

    dueLabel(inq) {
      if (!inq.due_date || inq.due_date === 'TBD') return 'TBD';
      return inq.due_date + (inq.due_time ? ' · ' + this.fuTimeLabel(inq.due_time) : '');
    },
    dueDateOnly(inq) {
      if (!inq.due_date || inq.due_date === 'TBD') return 'TBD';
      return inq.due_date;
    },
    // When the inquiry was generated (created_at), fallback to stored date string.
    inqCreatedDate(inq) {
      if (inq.created_at) {
        const raw = String(inq.created_at).replace(' ', 'T');
        const d = new Date(raw);
        if (!isNaN(d)) return d.toLocaleDateString([], { day: 'numeric', month: 'short', year: 'numeric' });
      }
      return inq.date || '—';
    },
    inqCreatedTime(inq) {
      if (!inq.created_at) return '';
      const hhmm = String(inq.created_at).slice(11, 16);
      return /^\d{2}:\d{2}$/.test(hhmm) ? this.fuTimeLabel(hhmm) : '';
    },

    // Pill text. Before the due date it stays a plain "Pending" a "6h left" countdown was tried
    // and dropped as noise. Once late it says how late, off _now, which ticks every minute.
    dueCountdown(inq) {
      const st = this.dueStatus(inq);
      if (st === 'completed') return 'Completed';
      if (st === 'none')      return '';
      if (st !== 'overdue')   return 'Pending';
      const mins = Math.floor((this._now - this.dueTs(inq)) / 60000);
      const days = Math.floor(mins / 1440);
      const amt  = mins < 60   ? Math.max(mins, 1) + 'm'
                 : mins < 1440 ? Math.floor(mins / 60) + 'h'
                 : days + (days === 1 ? ' day' : ' days');
      return amt + ' overdue';
    },


    fuStatus(fu) {
      const t = new Date().toLocaleDateString('en-CA');
      if (fu.completed) return 'done';
      if (fu.follow_up_date < t)  return 'overdue';
      if (fu.follow_up_date === t) return 'today';
      return 'upcoming';
    },

    async rmComplete(fu) {
      const r = await fetch('api/followup.php',{method:'POST',headers:spHeaders(true),body:JSON.stringify({action:'complete',id:fu.id})}).then(r=>r.json());
      if (r.ok) {
        const f = this.rmFollowUps.find(f=>f.id===fu.id);
        if (f) f.completed = 1; // keep in list  shows under History filter
        this.todayFollowUps = this.todayFollowUps.filter(f=>f.id!==fu.id);
        if (Array.isArray(this.followUps[fu.inquiry_id])) {
          const fi = this.followUps[fu.inquiry_id].find(f=>f.id===fu.id);
          if (fi) fi.completed = 1;
        }
        this.rmFilter = 'done'; // jump to History so user sees the completed row
        this.addToast('Moved to History','success');
      }
    },

    async rmDel(fu) {
      const r = await fetch('api/followup.php',{method:'POST',headers:spHeaders(true),body:JSON.stringify({action:'delete',id:fu.id})}).then(r=>r.json());
      if (r.ok) {
        this.rmFollowUps = this.rmFollowUps.filter(f=>f.id!==fu.id);
        this.todayFollowUps = this.todayFollowUps.filter(f=>f.id!==fu.id);
      }
    },

    async rmAdd() {
      this.rmAddErr = '';
      if (!this.rmAddForm.inquiryId) { this.rmAddErr='Select an inquiry.'; return; }
      if (!this.rmAddForm.note.trim()) { this.rmAddErr='Note is required.'; return; }
      if (!this.rmAddForm.date) { this.rmAddErr='Date is required.'; return; }
      const assignedTo = this.rmAddForm.assignedTo || this.currentUser;
      const body = { action:'add', inquiryId:this.rmAddForm.inquiryId, note:this.rmAddForm.note, date:this.rmAddForm.date, time:this.rmAddForm.time||null, assignedTo };
      const r = await fetch('api/followup.php',{method:'POST',headers:spHeaders(true),body:JSON.stringify(body)}).then(r=>r.json());
      if (r.ok) {
        const inq = this.inquiries.find(i=>i.id===this.rmAddForm.inquiryId)||{};
        this._pushDashboardFu({id:r.id,inquiry_id:this.rmAddForm.inquiryId,note:this.rmAddForm.note,follow_up_date:this.rmAddForm.date,follow_up_time:this.rmAddForm.time||null,assigned_to:assignedTo,client:inq.client||'',company:inq.company||'',completed:0,created_by:this.currentUser});
        delete this.followUps[this.rmAddForm.inquiryId];
        this.rmAddOpen = false;
        this.rmAddForm = {inquiryId:'',note:'',date:new Date().toLocaleDateString('en-CA'),time:'',assignedTo:''};
        this.addToast('Follow-up scheduled','success');
      } else this.rmAddErr = r.message||'Error';
    },
    

    // ── Reports ──────────────────────────────────────────────────────────────────
    // `back` = how many periods to step back: 0 is the current window, 1 the one immediately
    // before it. "This month" and "last month" come from this one path so the KPI deltas cannot
    // drift from the figures they are compared against.
    // toLocaleDateString('en-CA') not toISOString() the latter converts to UTC and returns
    // yesterday at 2 AM IST.
    rptRange(back = 0) {
      const t = new Date(); t.setHours(0,0,0,0);
      const fmt = d => d.toLocaleDateString('en-CA');
      const p = this.rptPeriod;
      if (p==='today')   { const d=new Date(t); d.setDate(t.getDate()-back); return [fmt(d),fmt(d)]; }
      if (p==='week')    { const s=new Date(t); s.setDate(t.getDate()-t.getDay()-back*7);
                           const e=new Date(s); e.setDate(s.getDate()+6);
                           return [fmt(s), fmt(back ? e : t)]; }
      if (p==='month')   { const s=new Date(t.getFullYear(), t.getMonth()-back, 1);
                           const e=new Date(t.getFullYear(), t.getMonth()-back+1, 0);
                           return [fmt(s), fmt(back ? e : t)]; }
      if (p==='quarter') { const q=Math.floor(t.getMonth()/3);
                           const s=new Date(t.getFullYear(), (q-back)*3, 1);
                           const e=new Date(t.getFullYear(), (q-back)*3+3, 0);
                           return [fmt(s), fmt(back ? e : t)]; }
      if (p==='year')    { const s=new Date(t.getFullYear()-back, 0, 1);
                           const e=new Date(t.getFullYear()-back, 11, 31);
                           return [fmt(s), fmt(back ? e : t)]; }
      if (p==='custom')  {
        if (!back) return [this.rptFrom, this.rptTo];
        // Shift the custom window back by its own length so the comparison is like-for-like
        if (!this.rptFrom || !this.rptTo) return ['',''];
        const a=new Date(this.rptFrom), b=new Date(this.rptTo);
        const days=Math.round((b-a)/86400000)+1;
        // back=1 is the window immediately before; back=n steps n whole windows back, which the
        // on-time trend needs. Stepping only one window regardless of `back` would have drawn the
        // same point six times.
        const pe=new Date(a); pe.setDate(a.getDate()-1-(back-1)*days);
        const ps=new Date(pe); ps.setDate(pe.getDate()-days+1);
        return [fmt(ps), fmt(pe)];
      }
      return ['',''];   // 'all' no window, so no previous window either
    },
    get rptDateRange() { return this.rptRange(0); },
    get rptPeriodLabel() {
      return {today:'Today',week:'This Week',month:'This Month',quarter:'This Quarter',year:'This Year',all:'All Time',custom:'Custom Range'}[this.rptPeriod]||'';
    },
    // Plain-language scope line under the page title — "My inquiries · This Month" alone
    // was too cryptic for both members and admins.
    get rptScopeTitle() {
      if (this.isAdmin && !this.rptUser && !this.rptShowOverall) return 'People · ' + this.rptPeriodLabel;
      const who = this.rptUser ? this.rptUser
                : (this.isAdmin ? 'Overall team' : 'My inquiries');
      return who + ' · ' + this.rptPeriodLabel;
    },
    get rptScopeHint() {
      if (this.rptUser) return 'Overdue, pending, late closes, and time to close for this person.';
      if (this.isAdmin && this.rptShowOverall) return 'Team-wide totals. Pick a person for the full user report.';
      if (this.isAdmin) return 'Choose a person to open their report. Overall team is secondary.';
      return 'Your overdue, pending, late closes, and time to close.';
    },
    openRptUser(name) {
      this.rptUser = name || '';
      this.rptShowOverall = false;
      this._scheduleRptCharts();
    },
    openRptOverall() {
      this.rptUser = '';
      this.rptShowOverall = true;
      this._scheduleRptCharts();
    },
    openRptPeople() {
      this.rptUser = '';
      this.rptShowOverall = false;
      try { if (this.rptVolumeChart) { this.rptVolumeChart.destroy(); this.rptVolumeChart = null; } } catch (e) {}
      try { if (this.rptPerfChart) { this.rptPerfChart.destroy(); this.rptPerfChart = null; } } catch (e) {}
    },
    // Alpine x-if mounts canvases one tick after rptUser flips — retry until they are in the DOM.
    _scheduleRptCharts() {
      clearTimeout(this._rptChartTimer);
      this._rptChartTimer = setTimeout(() => this.initRptCharts(0), 60);
    },
    get rptRangeText() {
      if (this.rptPeriod === 'all') return 'All dates';
      const [from, to] = this.rptDateRange;
      if (!from && !to) return '';
      const fmt = iso => {
        if (!iso) return '';
        const d = new Date(iso + 'T00:00:00');
        if (isNaN(d)) return iso;
        return d.toLocaleDateString([], { day:'numeric', month:'short', year:'numeric' });
      };
      if (from === to) return fmt(from);
      return fmt(from) + ' – ' + fmt(to);
    },
    get rptSummary() {
      // Inquiry numbers come from what the subject owns; task numbers from every inquiry they
      // touch (their own steps on someone else's inquiry still count as their work).
      const rows = this.rptOwnedInquiries;
      let open = 0, closed = 0, overdue = 0, lateClosed = 0, pending = 0;
      let tasks = 0, taskMiss = 0;
      let closeSumMs = 0, closeN = 0;
      let overdueHrs = 0, pendingHrs = 0;
      let clientN = 0, internalN = 0, internalLateStart = 0, internalOnTimeStart = 0, internalEarlyStart = 0;
      let lateStartMinsSum = 0;
      const who = this.rptSubject;
      const now = this._now || Date.now();
      const office = this.rptOfficeStartMins;
      const lateCut = this.rptLateStartMins;
      rows.forEach(i => {
        const isInternal = (i.inquiry_type || '') === 'Internal Usage';
        if (isInternal) {
          internalN++;
          const mins = this._rptCreatedClockMins(i);
          if (mins != null) {
            if (mins >= lateCut) {
              internalLateStart++;
              lateStartMinsSum += (mins - lateCut);
            } else if (mins < office) {
              internalEarlyStart++;
            } else {
              internalOnTimeStart++;
            }
          }
        } else {
          clientN++;
        }
        if (this.isClosed(i)) {
          closed++;
          if (i.late) lateClosed++;
          const c0 = this._rptCreatedTs(i), c1 = this._rptClosedTs(i);
          if (c0 != null && c1 != null && c1 >= c0) { closeSumMs += (c1 - c0); closeN++; }
        } else {
          open++;
          const dts = this.dueTs(i);
          if (this.isOverdue(i)) {
            overdue++;
            if (dts != null) overdueHrs += Math.max(0, (now - dts) / 3600000);
          } else {
            pending++;
            if (dts != null && dts > now) pendingHrs += (dts - now) / 3600000;
          }
        }
      });

      // Tasks are counted off the involvement scope: the subject's steps live on other
      // people's inquiries too, and those are still the subject's own delivery record.
      this.rptInquiries.forEach(i => {
        (i.steps || []).forEach(s => {
          if (!s.assigned_to) return;
          if (who && s.assigned_to !== who) return;
          tasks++;
          if (s.overdue || s.late) taskMiss++;
        });
      });
      // Previous period must be scoped the same way as `rows`, or the delta compares the
      // subject's own inquiries against every inquiry they touched.
      const prev = this._rptScope(this.rptPeriod === 'all' ? null : this.rptRange(1));
      const prevTotal = (who ? prev.filter(i => this.inqOwner(i) === who) : prev).length;
      const deltaPct = prevTotal === 0
        ? (rows.length > 0 ? 100 : null)
        : Math.round(((rows.length - prevTotal) / prevTotal) * 100);
      // Time usage ≈ time spent closing work + hours already late (open overdue).
      const usageMs = closeSumMs + (overdueHrs * 3600000);
      return {
        total: rows.length,
        open, closed, overdue, pending, lateClosed,
        onTrack: pending,
        tasks,
        onTimePct: tasks ? Math.round((tasks - taskMiss) / tasks * 100) : null,
        deltaPct,
        closedPct: rows.length ? Math.round((closed / rows.length) * 100) : 0,
        overduePct: rows.length ? Math.round((overdue / rows.length) * 100) : 0,
        avgCloseMs: closeN ? Math.round(closeSumMs / closeN) : null,
        avgCloseLabel: closeN ? this._rptFmtDuration(closeSumMs / closeN) : '—',
        totalCloseLabel: closeN ? this._rptFmtDuration(closeSumMs) : '—',
        usageLabel: (closeN || overdueHrs) ? this._rptFmtDuration(usageMs) : '—',
        overdueHrs: Math.round(overdueHrs),
        pendingHrs: Math.round(pendingHrs),
        overdueHrsLabel: this._rptFmtHours(overdueHrs),
        pendingHrsLabel: this._rptFmtHours(pendingHrs),
        closeSample: closeN,
        clientN, internalN, internalLateStart, internalOnTimeStart, internalEarlyStart,
        avgLateStartLabel: internalLateStart
          ? this._rptFmtDuration((lateStartMinsSum / internalLateStart) * 60000)
          : '—',
        closedOnTime: Math.max(0, closed - lateClosed),
      };
    },

    // Doughnut slices for the focused user (or overall): status mix of inquiries in scope.
    get rptPerfPie() {
      const s = this.rptSummary;
      const slices = [
        { key: 'ontime',  label: 'Closed on time', value: s.closedOnTime || 0, color: '#16803C' },
        { key: 'late',    label: 'Late closed',    value: s.lateClosed || 0,   color: '#D97706' },
        { key: 'pending', label: 'Pending',        value: s.pending || 0,      color: '#1268F3' },
        { key: 'overdue', label: 'Overdue',        value: s.overdue || 0,      color: '#B42318' },
      ].filter(x => x.value > 0);
      const total = slices.reduce((n, x) => n + x.value, 0);
      return {
        total,
        slices: slices.map(x => ({
          ...x,
          pct: total ? Math.round((x.value / total) * 100) : 0,
        })),
      };
    },

    _rptCreatedTs(inq) {
      if (inq?.created_at) {
        const t = new Date(String(inq.created_at).replace(' ', 'T')).getTime();
        if (!isNaN(t)) return t;
      }
      const day = this._rptParseDay(inq?.date || '');
      if (!day) return null;
      const t = new Date(day + 'T12:00:00').getTime();
      return isNaN(t) ? null : t;
    },
    // Minutes from local midnight for create time. Needs a real clock (created_at);
    // date-only rows cannot be scored for Internal late-start.
    _rptCreatedClockMins(inq) {
      if (!inq?.created_at) return null;
      const d = new Date(String(inq.created_at).replace(' ', 'T'));
      if (isNaN(d.getTime())) return null;
      return d.getHours() * 60 + d.getMinutes();
    },
    // Internal Usage must be created before 11:30; 11:30 and later = late start.
    _rptIsInternalLateStart(inq) {
      if ((inq?.inquiry_type || '') !== 'Internal Usage') return false;
      const mins = this._rptCreatedClockMins(inq);
      return mins != null && mins >= this.rptLateStartMins;
    },
    _rptFmtClock(mins) {
      if (mins == null || !isFinite(mins)) return '—';
      const h = Math.floor(mins / 60), m = mins % 60;
      const ampm = h >= 12 ? 'PM' : 'AM';
      const h12 = ((h + 11) % 12) + 1;
      return h12 + ':' + String(m).padStart(2, '0') + ' ' + ampm;
    },
    _rptClosedTs(inq) {
      if (!inq?.closed_at) return null;
      const t = new Date(String(inq.closed_at).replace(' ', 'T')).getTime();
      return isNaN(t) ? null : t;
    },
    _rptFmtDuration(ms) {
      if (ms == null || !isFinite(ms) || ms < 0) return '—';
      const mins = Math.round(ms / 60000);
      if (mins < 60) return mins + 'm';
      const hrs = Math.round(ms / 3600000);
      if (hrs < 48) return hrs + 'h';
      const d = Math.floor(hrs / 24), h = hrs % 24;
      return h ? (d + 'd ' + h + 'h') : (d + 'd');
    },
    _rptFmtHours(hrs) {
      if (hrs == null || !isFinite(hrs) || hrs <= 0) return '—';
      const h = Math.round(hrs);
      if (h < 48) return h + 'h';
      const d = Math.floor(h / 24), rh = h % 24;
      return rh ? (d + 'd ' + rh + 'h') : (d + 'd');
    },

    // Overdue inquiries first, then closed-late — actionable list for admin & member.
    get rptAttention() {
      const rows = this.rptOwnedInquiries;
      const overdue = rows.filter(i => !this.isClosed(i) && this.isOverdue(i))
        .sort((a, b) => (this.dueTs(a) || 0) - (this.dueTs(b) || 0))
        .map(i => ({ i, kind: 'overdue' }));
      const late = rows.filter(i => this.isClosed(i) && i.late)
        .map(i => ({ i, kind: 'late' }));
      return [...overdue, ...late].slice(0, 25);
    },
    // Same definition as isClosed(). It used to carry its own copy that also counted 'No Reply'
    // as closed a client going quiet is not a closure, and the report disagreed with the
    // dashboard on the same inquiry.
    _rptClosed(i) { return this.isClosed(i); },
    get rptInquiries() {
      return this._rptScope(this.rptPeriod==='all' ? null : this.rptDateRange);
    },
    // Every inquiry the subject is involved in — created, owns, or has a task on. Right for
    // workload questions ("what am I touching?"), wrong for performance ones.
    //
    // An inquiry's own deadline is the owner's to meet, so closed / late-closed / overdue /
    // pending / hours / avg-close must all be counted from THIS list, not the one above. B
    // finishing their task on time then appearing in A's late closure was exactly that
    // mistake: B stays in scope through the completed task, so every unguarded counter
    // picked them up. Scoping once here beats guarding each counter and missing one.
    get rptOwnedInquiries() {
      const who = this.rptSubject;
      if (!who) return this.rptInquiries;            // admin, whole team — count everything once
      return this.rptInquiries.filter(i => this.inqOwner(i) === who);
    },
    // Inquiry columns key off the owner; task columns off each step's assignee, so a missed
    // deadline lands on whoever actually owed the work. `overdue` = still open past due,
    // `late` = submitted after due a late submit clears overdue, so both must be counted.
    // The inquiries the report covers, for an arbitrary window. rptInquiries is this with the
    // current window; the KPI row reuses it for the previous one.
    _rptScope(range) {
      let v = this.isAdmin ? this.inquiries : this.visibleInquiries;
      if (this.isAdmin && this.rptUser)
        v = v.filter(i => i.created_by===this.rptUser || i.current_owner===this.rptUser
                       || (i.steps||[]).some(s=>s.assigned_to===this.rptUser));
      if (!range) return v;
      const [from,to] = range;
      if (!from && !to) return v;
      return v.filter(i => {
        const d = (i.created_at||i.date||'').slice(0,10);
        return d && (!from||d>=from) && (!to||d<=to);
      });
    },

    get rptTeamStats() {
      const map = {}, row = k => map[k] || (map[k] = {
        name: k, inqs: 0, active: 0, pending: 0, closed: 0, lateClosed: 0,
        tasksOD: 0, inqLate: 0, tasks: 0, taskOD: 0, taskLate: 0,
        closeSumMs: 0, closeN: 0, overdueHrs: 0, pendingHrs: 0,
        internalN: 0, internalLateStart: 0,
      });
      const now = this._now || Date.now();
      // People directory needs every approved member for the period — use unscoped-by-user rows.
      const scope = this.isAdmin && !this.rptUser
        ? this._rptScope(this.rptPeriod === 'all' ? null : this.rptDateRange)
        : this.rptInquiries;
      scope.forEach(i => {
        const key = i.current_owner || i.created_by;
        if (key) {
          const m = row(key);
          m.inqs++;
          if ((i.inquiry_type || '') === 'Internal Usage') {
            m.internalN++;
            if (this._rptIsInternalLateStart(i)) m.internalLateStart++;
          }
          if (this._rptClosed(i)) {
            m.closed++;
            if (i.late) { m.lateClosed++; m.inqLate++; }
            const c0 = this._rptCreatedTs(i), c1 = this._rptClosedTs(i);
            if (c0 != null && c1 != null && c1 >= c0) { m.closeSumMs += (c1 - c0); m.closeN++; }
          } else {
            m.active++;
            const dts = this.dueTs(i);
            if (this.isOverdue(i)) {
              m.tasksOD++;
              if (dts != null) m.overdueHrs += Math.max(0, (now - dts) / 3600000);
            } else {
              m.pending++;
              if (dts != null && dts > now) m.pendingHrs += (dts - now) / 3600000;
            }
          }
        }
        (i.steps || []).forEach(s => {
          if (!s.assigned_to) return;
          const m = row(s.assigned_to);
          m.tasks++;
          if (s.overdue) m.taskOD++;
          else if (s.late) m.taskLate++;
        });
      });
      const rows = Object.values(map).map(m => ({
        ...m,
        avgCloseMs: m.closeN ? Math.round(m.closeSumMs / m.closeN) : null,
        avgCloseLabel: m.closeN ? this._rptFmtDuration(m.closeSumMs / m.closeN) : '—',
        overdueHrsLabel: this._rptFmtHours(m.overdueHrs),
        pendingHrsLabel: this._rptFmtHours(m.pendingHrs),
        onTimePct: m.tasks ? Math.round((m.tasks - m.taskOD - m.taskLate) / m.tasks * 100) : null,
        closePct: m.inqs ? Math.round(m.closed / m.inqs * 100) : 0,
      }));
      const sorters = {
        risk:    (a,b) => (b.taskOD + b.taskLate + b.tasksOD + b.inqLate + b.internalLateStart) - (a.taskOD + a.taskLate + a.tasksOD + a.inqLate + a.internalLateStart) || b.inqs - a.inqs,
        ontime:  (a,b) => this._onTimePct(b) - this._onTimePct(a),
        overdue: (a,b) => b.tasksOD - a.tasksOD || b.taskOD - a.taskOD,
        close:   (a,b) => (b.inqs ? b.closed / b.inqs : 0) - (a.inqs ? a.closed / a.inqs : 0),
        avgclose:(a,b) => (b.avgCloseMs || 0) - (a.avgCloseMs || 0),
        name:    (a,b) => a.name.localeCompare(b.name),
      };
      return rows.sort(sorters[this.rptSort] || sorters.risk);
    },
    // Admin people directory: every approved account + period snapshot (zeros if idle).
    get rptPeople() {
      const byName = {};
      this.rptTeamStats.forEach(r => { byName[r.name] = r; });
      const empty = name => ({
        name, inqs: 0, pending: 0, tasksOD: 0, closed: 0, lateClosed: 0,
        internalN: 0, internalLateStart: 0, avgCloseLabel: '—',
        overdueHrsLabel: '—', pendingHrsLabel: '—', onTimePct: null,
      });
      const people = (this.accounts || [])
        .filter(a => a.status === 'approved' && a.role !== 'Client')
        .map(a => byName[a.name] || empty(a.name));
      // Include orphan owners who appear in data but not in accounts.
      Object.keys(byName).forEach(n => {
        if (!people.some(p => p.name === n)) people.push(byName[n]);
      });
      return people.sort((a, b) =>
        (b.tasksOD + b.lateClosed + b.internalLateStart) - (a.tasksOD + a.lateClosed + a.internalLateStart)
        || b.inqs - a.inqs
        || a.name.localeCompare(b.name));
    },
    // Internal Usage created at/after 11:30 — actionable list on the user report.
    get rptInternalLate() {
      return this.rptOwnedInquiries
        .filter(i => this._rptIsInternalLateStart(i))
        .sort((a, b) => (this._rptCreatedTs(b) || 0) - (this._rptCreatedTs(a) || 0))
        .slice(0, 25)
        .map(i => {
          const mins = this._rptCreatedClockMins(i);
          return { i, createdLabel: this._rptFmtClock(mins), minsPast: mins != null ? mins - this.rptLateStartMins : 0 };
        });
    },
    get rptLateClosed() {
      return this.rptOwnedInquiries
        .filter(i => this.isClosed(i) && i.late)
        .sort((a, b) => (this._rptClosedTs(b) || 0) - (this._rptClosedTs(a) || 0))
        .slice(0, 25);
    },
    // Share of a member's tasks delivered on or before the due date. -1 for "no tasks" so those
    // rows sort last rather than tying with a genuine 0%.
    _onTimePct(m) { return m.tasks ? Math.round((m.tasks-m.taskOD-m.taskLate)/m.tasks*100) : -1; },

    // Inquiry volume series for the grouped bar chart.
    // Bucket: user pick (Daily/Weekly/Monthly/Quarterly/Yearly) or Auto from the window.
    get rptVolumeSeries() {
      const [from, to] = this.rptDateRange;
      // Owner-scoped: the bars read as "this person's work over time", and its overdue bar
      // has to agree with the Overdue card above it.
      const inqs = this.rptOwnedInquiries;
      if (!inqs.length) return [];
      const dates = inqs.map(i => (i.created_at || i.date || '').slice(0, 10)).filter(Boolean).sort();
      const start = from || dates[0], end = to || dates[dates.length - 1];
      if (!start || !end) return [];
      const d0 = new Date(start + 'T00:00:00'), last = new Date(end + 'T00:00:00');
      if (isNaN(d0) || isNaN(last) || last < d0) return [];
      const span = Math.round((last - d0) / 86400000) + 1;
      const pick = this.rptVolumeBucket || 'auto';
      const mode = pick !== 'auto' ? pick
        : (span <= 14 ? 'day' : (span <= 92 ? 'week' : (span <= 370 ? 'month' : 'quarter')));
      const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      const fmtDay = d => d.toLocaleDateString('en-CA');
      const buckets = [];
      const cur = new Date(d0);

      // Align the cursor to the start of the chosen period (still clipped to the window).
      if (mode === 'week') {
        // Keep starting at d0 — week buckets roll forward 7 days from range start.
      } else if (mode === 'month') {
        cur.setDate(1);
        if (cur < d0) cur.setTime(d0.getTime());
      } else if (mode === 'quarter') {
        cur.setMonth(Math.floor(cur.getMonth() / 3) * 3, 1);
        if (cur < d0) cur.setTime(d0.getTime());
      } else if (mode === 'year') {
        cur.setMonth(0, 1);
        if (cur < d0) cur.setTime(d0.getTime());
      }

      let guard = 0;
      while (cur <= last && guard++ < 800) {
        let lo, hi, label, key;
        if (mode === 'day') {
          lo = hi = fmtDay(cur);
          key = lo;
          label = cur.getDate() + ' ' + monthNames[cur.getMonth()];
          cur.setDate(cur.getDate() + 1);
        } else if (mode === 'week') {
          lo = fmtDay(cur);
          const endW = new Date(cur); endW.setDate(cur.getDate() + 6);
          if (endW > last) endW.setTime(last.getTime());
          hi = fmtDay(endW);
          key = lo;
          label = cur.getDate() + ' ' + monthNames[cur.getMonth()];
          cur.setDate(cur.getDate() + 7);
        } else if (mode === 'month') {
          const mStart = new Date(cur.getFullYear(), cur.getMonth(), 1);
          const mEnd = new Date(cur.getFullYear(), cur.getMonth() + 1, 0);
          lo = fmtDay(mStart < d0 ? d0 : mStart);
          hi = fmtDay(mEnd > last ? last : mEnd);
          key = cur.getFullYear() + '-' + String(cur.getMonth() + 1).padStart(2, '0');
          label = monthNames[cur.getMonth()] + " '" + String(cur.getFullYear()).slice(2);
          cur.setMonth(cur.getMonth() + 1, 1);
        } else if (mode === 'quarter') {
          const q = Math.floor(cur.getMonth() / 3);
          const qStart = new Date(cur.getFullYear(), q * 3, 1);
          const qEnd = new Date(cur.getFullYear(), q * 3 + 3, 0);
          lo = fmtDay(qStart < d0 ? d0 : qStart);
          hi = fmtDay(qEnd > last ? last : qEnd);
          key = cur.getFullYear() + '-Q' + (q + 1);
          label = 'Q' + (q + 1) + ' ' + cur.getFullYear();
          cur.setMonth(q * 3 + 3, 1);
        } else { // year
          const yStart = new Date(cur.getFullYear(), 0, 1);
          const yEnd = new Date(cur.getFullYear(), 11, 31);
          lo = fmtDay(yStart < d0 ? d0 : yStart);
          hi = fmtDay(yEnd > last ? last : yEnd);
          key = String(cur.getFullYear());
          label = String(cur.getFullYear());
          cur.setFullYear(cur.getFullYear() + 1, 0, 1);
        }
        if (lo > hi) continue;
        const created = inqs.filter(i => {
          const k = (i.created_at || i.date || '').slice(0, 10);
          return k && k >= lo && k <= hi;
        }).length;
        const closed = inqs.filter(i => {
          if (!this.isClosed(i)) return false;
          const k = (i.closed_at || i.created_at || i.date || '').slice(0, 10);
          return k && k >= lo && k <= hi;
        }).length;
        const overdue = inqs.filter(i => {
          if (this.isClosed(i) || !this.isOverdueFor(i, this.rptSubject)) return false;
          const k = (i.created_at || i.date || '').slice(0, 10);
          return k && k >= lo && k <= hi;
        }).length;
        buckets.push({ key, label, mode, created, closed, overdue });
      }
      return buckets;
    },
    get rptVolumeMax() {
      const s = this.rptVolumeSeries;
      if (!s.length) return 1;
      return Math.max(1, ...s.map(d => Math.max(d.created, d.closed, d.overdue)));
    },
    get rptVolumeBucketHint() {
      const pick = this.rptVolumeBucket || 'auto';
      if (pick !== 'auto') {
        return { day:'Daily', week:'Weekly', month:'Monthly', quarter:'Quarterly', year:'Yearly' }[pick] || '';
      }
      const s = this.rptVolumeSeries;
      if (!s.length) return '';
      return { day:'Daily', week:'Weekly', month:'Monthly', quarter:'Quarterly', year:'Yearly' }[s[0].mode] || '';
    },

    // Stage mix for the donut — cumulative % so conic-gradient segments meet exactly.
    // Owner-scoped so the donut's slice count matches the summary cards beside it.
    get rptStageDist() {
      const rows = this.rptOwnedInquiries;
      const counts = {};
      rows.forEach(i => {
        const s = i.stage || 'Other';
        counts[s] = (counts[s] || 0) + 1;
      });
      const total = rows.length;
      if (!total) return [];
      const palette = ['#175CD3','#5925DC','#C4320A','#026AA2','#16803C','#B54708','#344054','#7A5AF8','#DD2590'];
      const known = (typeof ALL_STAGES !== 'undefined' ? ALL_STAGES : []).filter(s => counts[s]);
      const rest = Object.keys(counts).filter(s => !known.includes(s)).sort();
      let acc = 0, idx = 0;
      return [...known, ...rest].map(name => {
        const count = counts[name];
        const start = Math.round((acc / total) * 100);
        acc += count;
        const end = Math.round((acc / total) * 100);
        return {
          name, count,
          pct: Math.round((count / total) * 100),
          start, end,
          color: palette[idx++ % palette.length],
        };
      });
    },
    get rptStageConic() {
      const parts = this.rptStageDist;
      if (!parts.length) return '#F2F4F7 0% 100%';
      return parts.map(p => p.color + ' ' + p.start + '% ' + p.end + '%').join(', ');
    },

    // Parse a step/team due string into YYYY-MM-DD (local). Accepts ISO prefix or "01 Sep 2026…".
    _rptParseDay(raw) {
      if (!raw) return '';
      const s = String(raw).trim();
      if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.slice(0, 10);
      const m = s.match(/(\d{1,2})\s+(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+(\d{4})/i);
      if (!m) return '';
      const months = {jan:0,feb:1,mar:2,apr:3,may:4,jun:5,jul:6,aug:7,sep:8,oct:9,nov:10,dec:11};
      const d = new Date(Number(m[3]), months[m[2].slice(0,3).toLowerCase()], Number(m[1]));
      return isNaN(d) ? '' : d.toLocaleDateString('en-CA');
    },

    initRptCharts(attempt = 0) {
      if (typeof Chart === 'undefined' || this.view !== 'reports') return;
      if (this.isAdmin && !this.rptUser && !this.rptShowOverall) return; // people list — no charts

      const needPie = this.rptPerfPie.total > 0;
      const needVol = this.rptVolumeSeries.length > 0;
      const pieEl = document.getElementById('rpt-perf-chart');
      const volEl = document.getElementById('rpt-volume-chart');
      const pieReady = !needPie || (pieEl && pieEl.isConnected && pieEl.clientWidth > 0);
      const volReady = !needVol || (volEl && volEl.isConnected && volEl.clientWidth > 0);

      if ((!pieReady || !volReady) && attempt < 20) {
        clearTimeout(this._rptChartTimer);
        this._rptChartTimer = setTimeout(() => this.initRptCharts(attempt + 1), 50);
        return;
      }

      try { if (this.rptVolumeChart) { this.rptVolumeChart.destroy(); this.rptVolumeChart = null; } } catch (e) {}
      try { if (this.rptPerfChart) { this.rptPerfChart.destroy(); this.rptPerfChart = null; } } catch (e) {}

      const pie = this.rptPerfPie;
      if (pieEl && pie.total > 0) {
        this.rptPerfChart = new Chart(pieEl, {
          type: 'doughnut',
          data: {
            labels: pie.slices.map(s => s.label),
            datasets: [{
              data: pie.slices.map(s => s.value),
              backgroundColor: pie.slices.map(s => s.color),
              hoverBackgroundColor: pie.slices.map(s => s.color),
              borderWidth: 2,
              borderColor: '#ffffff',
              hoverOffset: 4,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            animation: { duration: 700, easing: 'easeOutQuart' },
            plugins: {
              legend: { display: false },
              tooltip: {
                backgroundColor: '#fff',
                titleColor: '#344054',
                titleFont: { weight: '700', size: 12 },
                bodyColor: '#172B3A',
                bodyFont: { weight: '600', size: 11 },
                borderColor: '#E4E7EC',
                borderWidth: 1,
                padding: 10,
                cornerRadius: 8,
                displayColors: true,
                boxPadding: 4,
                callbacks: {
                  label: (ctx) => {
                    const v = ctx.raw || 0;
                    const pct = pie.total ? Math.round((v / pie.total) * 100) : 0;
                    return ' ' + v + ' · ' + pct + '%';
                  },
                },
              },
            },
          },
        });
        try { this.rptPerfChart.resize(); } catch (e) {}
      }

      if (!volEl || !needVol) return;
      const series = this.rptVolumeSeries;
      const tick = { color: '#98A2B3', font: { size: 10, family: 'Inter, system-ui, sans-serif', weight: '600' } };
      const barRadius = { topLeft: 4, topRight: 4, bottomLeft: 0, bottomRight: 0 };
      this.rptVolumeChart = new Chart(volEl, {
        type: 'bar',
        data: {
          labels: series.map(d => d.label),
          datasets: [
            {
              label: 'Created',
              data: series.map(d => d.created),
              backgroundColor: '#1268F3',
              hoverBackgroundColor: '#0f55d6',
              borderRadius: barRadius,
              borderSkipped: false,
              maxBarThickness: 28,
            },
            {
              label: 'Closed',
              data: series.map(d => d.closed),
              backgroundColor: '#16803C',
              hoverBackgroundColor: '#126b32',
              borderRadius: barRadius,
              borderSkipped: false,
              maxBarThickness: 28,
            },
            {
              label: 'Overdue',
              data: series.map(d => d.overdue),
              backgroundColor: '#B42318',
              hoverBackgroundColor: '#912018',
              borderRadius: barRadius,
              borderSkipped: false,
              maxBarThickness: 28,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          animation: { duration: 750, easing: 'easeOutQuart' },
          datasets: {
            bar: {
              categoryPercentage: 0.72,
              barPercentage: 0.85,
            },
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#fff',
              titleColor: '#344054',
              titleFont: { weight: '700', size: 12 },
              bodyColor: '#172B3A',
              bodyFont: { weight: '600', size: 11 },
              borderColor: '#E4E7EC',
              borderWidth: 1,
              padding: 10,
              cornerRadius: 8,
              displayColors: true,
              boxPadding: 4,
              callbacks: {
                title: (items) => {
                  const i = items[0]?.dataIndex;
                  if (i == null || !series[i]) return '';
                  const b = series[i];
                  return b.mode === 'month' ? b.label : (b.label + ' · ' + (b.mode === 'week' ? 'week' : 'day'));
                },
              },
            },
          },
          scales: {
            x: {
              stacked: false,
              grid: { display: false },
              ticks: {
                ...tick,
                maxRotation: 0,
                autoSkip: true,
                maxTicksLimit: series.length > 16 ? 10 : 16,
              },
              border: { display: false },
            },
            y: {
              stacked: false,
              beginAtZero: true,
              grace: '8%',
              grid: { color: '#F2F4F7', drawBorder: false },
              ticks: { ...tick, precision: 0 },
              border: { display: false },
            },
          },
        },
      });
      try { this.rptVolumeChart.resize(); } catch (e) {}
    },

    rptOpenInquiry(i) {
      if (this.view !== 'dashboard' && this.view !== 'inquiries') {
        spGoPage('inquiries', { inq: i.id || '', q: i.client || String(i.id) });
        return;
      }
      this.resetFilters();
      this.inqMonth = '';
      this.search = i.client || String(i.id);
      if (i.id) this.goToInquiry(i.id);
    },

    exportRptCSV() {
      // Owner-scoped, so the exported rows add up to the summary line above them.
      const inqs = this.rptOwnedInquiries;
      const s = this.rptSummary;
      if (!inqs.length && !(this.isAdmin && this.rptShowOverall && !this.rptUser && this.rptTeamStats.length)) {
        this.addToast('No data to export', 'error'); return;
      }
      const today = new Date().toLocaleDateString('en-CA');
      const esc = c => '"' + String(c ?? '').replace(/"/g, '""') + '"';
      const line = r => r.map(esc).join(',');
      const out = [];

      out.push(line(['Scope', this.rptScopeTitle || '']));
      out.push(line(['Period', this.rptRangeText || this.rptPeriod || '']));
      out.push(line(['Created', s.total, 'Pending', s.pending, 'Overdue', s.overdue, 'Late closed', s.lateClosed, 'Closed', s.closed]));
      out.push(line(['Avg close', s.avgCloseLabel, 'Time usage', s.usageLabel, 'Overdue hrs', s.overdueHrsLabel, 'Pending hrs left', s.pendingHrsLabel]));
      out.push(line(['Client', s.clientN, 'Internal', s.internalN, 'Internal late start (>=11:30)', s.internalLateStart, 'Avg late by', s.avgLateStartLabel]));
      out.push('');

      if (this.isAdmin && this.rptShowOverall && !this.rptUser) {
        out.push(line(['Team performance']));
        out.push(line(['Member','Created','Pending','Overdue','Late closed','Avg close','Overdue hrs','Pending hrs left']));
        this.rptTeamStats.forEach(emp => {
          out.push(line([
            emp.name, emp.inqs, emp.pending, emp.tasksOD, emp.lateClosed,
            emp.avgCloseLabel, emp.overdueHrsLabel, emp.pendingHrsLabel,
          ]));
        });
        out.push('');
      }

      if (inqs.length) {
        out.push(line(['Inquiries']));
        out.push(line(['ID','Client','Company','Stage','Outcome','Owner','Created','Due Date','Status','Tasks Overdue','Tasks Late','Late By']));
        inqs.forEach(i => {
          out.push(line([
            i.id, i.client, i.company, i.stage, i.outcome || '', i.current_owner || i.created_by,
            (i.date || i.created_at || '').slice(0, 10), i.due_date || '',
            this.isClosed(i) ? (i.late ? 'Closed (Late)' : 'Closed') : (this.isOverdue(i) ? 'Overdue' : 'Pending'),
            (i.steps || []).filter(s => s.overdue).map(s => s.assigned_to).join('; '),
            (i.steps || []).filter(s => !s.overdue && s.late).map(s => s.assigned_to).join('; '),
            i.late ? (i.closed_at || '').slice(0, 16) : '',
          ]));
        });
      }

      const a = Object.assign(document.createElement('a'), {
        href: 'data:text/csv;charset=utf-8,' + encodeURIComponent(out.join('\n')),
        download: 'sp-report-' + today + '.csv',
      });
      document.body.appendChild(a); a.click(); a.remove();
      this.addToast('Report exported as CSV', 'success');
    },

    get newUserRole() {
      return this.newUser.role==='__custom__' ? this.newUser.customRole.trim() : this.newUser.role;
    },

    // Per-field messages. An untouched field returns nothing don't shout before they type.
    // The server still re-validates; this only shortens the round trip.
    get newUserErr() {
      const u = this.newUser, e = {};
      const email = u.email.trim().toLowerCase();
      if (u.name && u.name.trim().length < 2) e.name = 'Enter their full name.';
      if (email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) e.email = 'That does not look like an email address.';
      else if (email && this.accounts.some(a => (a.email||'').toLowerCase() === email)) e.email = 'An account with this email already exists.';
      if (u.password && u.password.length < 6) e.pass = 'Too short minimum 6 characters.';
      return e;
    },
    get newUserReady() {
      const u = this.newUser;
      return !!u.name.trim() && !!u.email.trim() && u.password.length >= 6
          && !!this.newUserRole && Object.keys(this.newUserErr).length === 0;
    },

    // crypto.getRandomValues, not Math.random this ends up being someone real account password.
    // Alphabet drops look-alikes (I l 1 O 0) because this gets read aloud or retyped by hand.
    genPassword() {
      const all = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%*?";
      const buf = new Uint32Array(14);
      crypto.getRandomValues(buf);
      this.newUser.password = Array.from(buf, n => all[n % all.length]).join('');
      this.newUser.showPass = true;
      this.newUser.copied   = false;
    },
    async copyNewPassword() {
      if (!this.newUser.password) return;
      try {
        await navigator.clipboard.writeText(this.newUser.password);
        this.newUser.copied = true;
        setTimeout(() => { this.newUser.copied = false; }, 2000);
      } catch { this.addToast('Could not copy select the field and copy manually','error'); }
    },

    async directAddUser() {
      if (this.newUser.saving) return;
      this.newUser.error=''; this.newUser.success='';
      if (!this.newUser.name.trim()) return this.newUser.error='Full name is required.';
      if (!this.newUser.email.includes('@')) return this.newUser.error='Enter a valid email.';
      if (this.newUser.password.length<6) return this.newUser.error='Password must be at least 6 characters.';
      const role = this.newUserRole;
      if (!role) return this.newUser.error='Enter a custom role name.';
      this.newUser.saving = true;
      try {
        const d = await this.api('api/accounts.php', { action:'direct_add', name:this.newUser.name, email:this.newUser.email, password:this.newUser.password, role });
        if (d.ok) {
          this.newUser.success=d.message; this.newUser.name=''; this.newUser.email=''; this.newUser.password=''; this.newUser.role='Member'; this.newUser.customRole=''; this.newUser.showPass=false; this.newUser.copied=false;
          this.addToast(d.message);
          if (d.data) this.accounts=d.data;
        } else this.newUser.error=d.message;
      } finally { this.newUser.saving = false; }
    },
  }
}
</script>
