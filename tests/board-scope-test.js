const assert = require('assert');

// Mirrors Client/Internal board scoping in includes/portal/app-script.php
const app = {
  todayStr: '2026-09-15',
  inqMonth: '2026-09',
  dashBoard: 'client', // 'client' | 'internal'
  view: 'dashboard',
  visibleInquiries: [],
  _inqDateKey(i) { return String(i.created_at || i.date || '').slice(0, 10); },
  isClosed(i) {
    return ['Payment Received', 'Inquiry Closed', 'Lost', 'Cancelled'].includes(i.outcome)
      || ['Payment Received', 'Project Closed', 'Proposal Lost', 'Closure'].includes(i.stage)
      || ['Closed', 'Invoiced'].includes(i.project_status || '');
  },
  isOverdueFor() { return false; },
  get boardInquiryType() {
    return this.dashBoard === 'internal' ? 'Internal Usage' : 'Client Project';
  },
  get boardScopedInquiries() {
    const type = this.boardInquiryType;
    return this.visibleInquiries.filter(i => (i.inquiry_type || 'Client Project') === type);
  },
  get boardCounts() {
    let client = 0, internal = 0;
    this.visibleInquiries.forEach(i => {
      if ((i.inquiry_type || 'Client Project') === 'Internal Usage') internal++;
      else client++;
    });
    return { client, internal };
  },
  get monthInquiries() {
    if (!this.inqMonth) return this.boardScopedInquiries;
    return this.boardScopedInquiries.filter(i => this._inqDateKey(i).slice(0, 7) === this.inqMonth);
  },
  get stats() {
    const v = this.monthInquiries;
    const isClosed = i => this.isClosed(i);
    const isInProgress = i => !isClosed(i) && i.stage !== 'Inquiry';
    return {
      total: v.length,
      inProgress: v.filter(isInProgress).length,
      done: v.filter(isClosed).length,
      overdue: 0,
    };
  },
  boardFromInquiryType(type) {
    return type === 'Internal Usage' ? 'internal' : 'client';
  },
};

app.visibleInquiries = [
  { id: 'C1', created_at: '2026-09-01 09:00', stage: 'Inquiry', outcome: '', inquiry_type: 'Client Project', project_status: 'Active' },
  { id: 'C2', created_at: '2026-09-02 09:00', stage: 'Quotation', outcome: '', inquiry_type: 'Client Project', project_status: 'Active' },
  { id: 'C3', created_at: '2026-09-03 09:00', stage: 'Inquiry', outcome: '', inquiry_type: 'Client Project', project_status: 'Closed' },
  { id: 'I1', created_at: '2026-09-04 09:00', stage: 'Inquiry', outcome: '', inquiry_type: 'Internal Usage', project_status: 'Active' },
  { id: 'I2', created_at: '2026-09-05 09:00', stage: 'Quotation', outcome: '', inquiry_type: 'Internal Usage', project_status: 'Active' },
  { id: 'I3', created_at: '2026-08-10 09:00', stage: 'Inquiry', outcome: '', inquiry_type: 'Internal Usage', project_status: 'Active' },
];

assert.strictEqual(app.boardCounts.client, 3, 'boardCounts.client');
assert.strictEqual(app.boardCounts.internal, 3, 'boardCounts.internal');

app.dashBoard = 'client';
assert.deepStrictEqual(
  app.boardScopedInquiries.map(i => i.id),
  ['C1', 'C2', 'C3'],
  'Client board excludes Internal Usage'
);
assert.strictEqual(app.stats.total, 3, 'Client September total');
assert.strictEqual(app.stats.inProgress, 1, 'Client in progress (C2)');
assert.strictEqual(app.stats.done, 1, 'Client closed (C3)');

const combinedSept = app.visibleInquiries.filter(i => i.created_at.startsWith('2026-09')).length;
assert.ok(app.stats.total !== combinedSept, 'Client totals ≠ combined month totals');
assert.strictEqual(combinedSept, 5, 'fixture has 5 September rows total');

app.dashBoard = 'internal';
assert.deepStrictEqual(
  app.boardScopedInquiries.map(i => i.id),
  ['I1', 'I2', 'I3'],
  'Internal board excludes Client Project'
);
assert.strictEqual(app.stats.total, 2, 'Internal September total (I3 is August)');
assert.deepStrictEqual(app.monthInquiries.map(i => i.id), ['I1', 'I2'], 'Internal month list');

app.inqMonth = '';
assert.deepStrictEqual(app.monthInquiries.map(i => i.id), ['I1', 'I2', 'I3'], 'Internal all months');

assert.strictEqual(app.boardFromInquiryType('Internal Usage'), 'internal');
assert.strictEqual(app.boardFromInquiryType('Client Project'), 'client');
assert.strictEqual(app.boardFromInquiryType(''), 'client');

console.log('board-scope-test: all passed');
