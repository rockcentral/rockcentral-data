const fs = require('node:fs');
const vm = require('node:vm');
const crypto = require('node:crypto');
const path = require('node:path');
const here = path.resolve(__dirname, '..');
const sources = [
  'anthony-calendar-sync.gs',
  'anthony-public-bridge.gs',
  'anthony-register-publisher-v050.gs',
  'anthony-progressive-workflow.gs'
];
const ctx = {
  Logger: {log:()=>{}},
  Utilities: {
    DigestAlgorithm:{SHA_256:'SHA_256'},
    computeDigest:(_,s)=>[...crypto.createHash('sha256').update(String(s)).digest()],
    formatDate:(d, tz, fmt)=>fmt==='yyyy-MM-dd'?
      new Intl.DateTimeFormat('en-CA',{timeZone:tz,year:'numeric',month:'2-digit',day:'2-digit'}).format(d):
      d.toISOString()
  },
  SpreadsheetApp: {flush:()=>{}},
};
vm.createContext(ctx);
for(const file of sources) vm.runInContext(fs.readFileSync(path.join(here,file),'utf8'),ctx,{filename:file});
for(const test of ['testAnthonyRegisterPublisher','testAnthonyProgressiveRules']){
  const res=vm.runInContext(test+'()',ctx);
  const fails=Object.entries(res).filter(([k,v])=>!v);
  console.log(test+': '+Object.keys(res).length+' checks, failures='+fails.length);
  if(fails.length)throw new Error(JSON.stringify(fails));
}
const extra = vm.runInContext(`(()=>{
 const v=Array(AW_SYNC.columns).fill('');
 v[AW_COL.key]='new-uid|slot:1';
 v[AW_COL.date]='2027-06-05';
 v[AW_COL.title]='Riverside Comedy Night';
 v[AW_COL.sync]='Active';
 v[AW_COL.review]='Needs review';
 v[AW_COL.publish]='No';
 v[AW_COL.bookingState]='Confirmed';
 const row={sheetRow:2,v};
 const writes={};
 const sheet={
   getRange:(r,c,rows,cols)=>({setValues:(a)=>writes.values=a[0],setValue:(v)=>writes.note=v}),
 };
 const approved=awProgApproveNew_(new Set(['new-uid|slot:1']),{rows:[row],sheet});
 if(approved.length!==1 || writes.values[0]!=='Approved'||writes.values[1]!=='Yes'||
 writes.values[3]!=='Venue TBC'||writes.values[4]!=='Location TBC'||
 writes.values[7]!=='Info soon') throw Error('Failed to publish known calendar gig');
 return approved[0].town;
})()`,ctx);
console.log('New and legacy unapproved gig fast-publication mock PASSED; town='+extra);
