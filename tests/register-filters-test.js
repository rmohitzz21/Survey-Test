const assert = require('node:assert/strict');
const fs = require('node:fs');

function component(view, name) {
  const src = fs.readFileSync(__dirname + '/../views/' + view + '.php', 'utf8');
  const start = src.indexOf('function ' + name + '()');
  return Function(src.slice(start, src.indexOf('</script>', start)) + '\nreturn ' + name + '();')();
}

const leads = component('sales-team', 'salesTeamUi');
leads.view = 'sales_team';
leads.rows = Array.from({length: 12}, (_, i) => leads.mapListRow({
  id: i + 1, contact_role: i < 10 ? 'Client' : 'Vendor', also_vendor: i === 0,
  created_by_account_id: i % 2 + 1, created_by_name: i % 2 ? 'Sam' : 'Ava',
  handled_by_name: 'Pat', company_name: 'Company ' + i
}));
assert.deepEqual(leads.summary, {companies:12, clients:10, vendors:2, freelancers:0});
assert.deepEqual(leads.creatorCounts.map(c => c.count), [6,6]);
leads.filters.creator = '1';
assert.equal(leads.summary.companies, 6);
leads.filters.name = ' COMPANY 11 ';
assert.equal(leads.summary.companies, 0);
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
checkVerification().then(() => console.log('Register filters, vendor defaults and verification passed'))
  .catch(error => { console.error(error); process.exitCode = 1; });
