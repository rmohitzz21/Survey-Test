const assert = require('node:assert/strict');
const fs = require('node:fs');

function component(view, name) {
  const src = fs.readFileSync(__dirname + '/../views/' + view + '.php', 'utf8');
  const start = src.indexOf('function ' + name + '()');
  return Function(src.slice(start, src.indexOf('</script>', start)) + '\nreturn ' + name + '();')();
}

const leads = component('sales-team', 'salesTeamUi');
leads.view = 'sales_team';
leads.isAdmin = true;
leads.todayStr = '2024-03-01';
leads.rows = Array.from({length: 12}, (_, i) => leads.mapListRow({
  id: i + 1, contact_role: i < 10 ? 'Client' : 'Vendor', also_vendor: i === 0,
  created_by_account_id: i % 2 + 1, created_by_name: i % 2 ? 'Sam' : 'Ava',
  handled_by_name: 'Pat', company_name: 'Company ' + i
}));
assert.deepEqual(leads.summary, {companies:12, clients:10, vendors:2, freelancers:0});
leads.resetFilters();
leads.filters.period = 'yesterday';
assert.deepEqual(leads.leadRange, {from:'2024-02-29',to:'2024-02-29'});
leads.filters.period = 'today';
assert.deepEqual(leads.leadRange, {from:'2024-03-01',to:'2024-03-01'});
leads.filters.period = 'month';
leads.filters.leadMonth = '2024-02';
assert.deepEqual(leads.leadRange, {from:'2024-02-01',to:'2024-02-29'});
leads.filters.period = 'custom';
leads.filters.from = '2024-02-29';
assert.deepEqual(leads.leadRange, {from:'2024-02-29',to:'2024-03-01'});
leads.filters.period = 'day';
assert.deepEqual(leads.leadRange, {from:'2024-02-29',to:'2024-02-29'});
leads.resetFilters();
leads.view = 'vendors';
assert.deepEqual(leads.summary, {companies:3, clients:0, vendors:3, freelancers:0});
leads.openAddRecord();
assert.equal(leads.addForm.contactType, 'Vendor');
for (let i=0; i<5; i++) leads.addEmailField();
assert.equal(new Set(leads.addForm.emails.map(e => e.id)).size, 4);
assert.equal(leads.addForm.emails.length, 4);
assert.equal(leads.serviceGroups.flatMap(group => group[1]).length, 80);

const inquiries = component('new-inquiry', 'newInquiryUi');
inquiries.rows = [
  {company:'Atlas',subject:'Panel',result:'Open',created_by:'Sam',received:'2026-12-18'},
  {company:'North',subject:'Atlas survey',result:'Closed',created_by:'Ava'},
  {company:'South',subject:'Pricing',result:'Hold',created_by:'Ava'}
];
inquiries.filters.search = ' ATLas ';
assert.deepEqual(inquiries.summary, {open:1,closed:1,hold:0});
inquiries.filters.creator = 'Ava';
assert.equal(inquiries.filteredRows.length, 1);
inquiries.filters.result = 'Hold';
assert.equal(inquiries.filteredRows.length, 0);
inquiries.resetFilters();
assert.equal(inquiries.filteredRows.length, 3);
inquiries.filters.month = '2026-12';
assert.equal(inquiries.filteredRows.length, 1);
assert.equal(inquiries.monthOptions[0].v, '2026-12');
inquiries.resetFilters();
assert.equal(inquiries.filteredRows.length, 3);

async function checkPersonalSearch() {
  const member = component('sales-team', 'salesTeamUi');
  member.view = 'sales_team';
  member.isAdmin = false;
  member.todayStr = '2026-12-21';
  member.filters.period = 'today';
  let finish;
  member.api = (action, body) => {
    assert.equal(action, 'my_leads');
    assert.equal(body.from, member.todayStr);
    if (!body.email) return new Promise(resolve => { finish = resolve; });
    assert.equal(body.email, '@surveypacific.com');
    return {ok:true, data:{total:9, rows:[{id:3}]}};
  };
  const slow = member.reload();
  member.filters.name = '@surveypacific.com';
  await member.reload();
  finish({ok:true, data:{total:8, rows:[{id:7}]}});
  await slow;
  assert.equal(member.sharedCount, 9);
  assert.deepEqual(member.filteredRows.map(r=>r.id), [3]);
}

async function checkVerification() {
  const row = leads.mapListRow({id:42, contact_role:'Vendor', can_verify_vendor:true});
  leads.rows = [row];
  let calls = 0;
  leads.api = async (action, body) => {
    assert.equal(action, 'verify_vendor');
    assert.equal(body.id, 42);
    calls++;
    return {ok:true, vendor_verified:true};
  };
  await Promise.all([leads.verifyVendor(row), leads.verifyVendor(row)]);
  assert.equal(row.verified, true);
  assert.equal(row.verifying, false);
  await leads.verifyVendor(row);
  assert.equal(calls, 1);
  assert.equal(leads.mapListRow({vendor_verified:true}).verified, true);
}
Promise.all([checkPersonalSearch(), checkVerification()]).then(() => console.log('Register filters, personal search, vendor defaults and verification passed'))
  .catch(error => { console.error(error); process.exitCode = 1; });
