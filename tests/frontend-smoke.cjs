// This is a lightweight rendering test for the client JavaScript.
// It is not a replacement for browser and Laravel integration tests.
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const assert = require('node:assert/strict');
const root=path.resolve(__dirname,'..');
const elements={app:{innerHTML:''},'docs-table':{innerHTML:''}};
const context=vm.createContext({
 console,Intl,Date,FormData,fetch:()=>Promise.reject(new Error('No server in this test')),
 document:{querySelector:()=>({content:'test-token'}),getElementById:k=>elements[k]},
 window:{},setTimeout,clearTimeout,
});
for (const name of ['core','views','forms','viewer','export']) vm.runInContext(fs.readFileSync(path.join(root,'public/js/'+name+'.js'),'utf8'),context);
vm.runInContext(`db={
 docs:[{id:'doc01',title:'Example resolution',ref:'EX-001',category:'Resolutions',status:'Submitted',date:'2026-12-27',uploader:'SK Chairperson',activity:'',location:'',name:'',ext:'pdf',notes:'',archived:false}],
 activities:[{id:'act01',title:'Sample activity',date:'2027-01-01',venue:'Hall',officer:'SK Chairperson',status:'Planned',target:10,budget:100,requirements:[{text:'Proposal',done:false}]}],
 compliance:[{id:'req01',title:'Sample requirement',due:'2027-01-01',agency:'DILG',officer:'SK Chairperson',status:'Incomplete',items:[{text:'Report',done:false}],activity:'act01',submission:'',proof:''}],
 attendance:[{id:'ses01',title:'Sample session',activity:'act01',date:'2026-12-27',records:[{id:'r1',name:'Sample participant',type:'Participant',status:'Present',time:'08:00'}]}],
 expenses:[{id:'e1',title:'Materials',activity:'act01',amount:50,date:'2026-12-27',category:'Supplies',receipt:''}],
 users:[{id:'1',name:'SK Chairperson',email:'chair@example.test',role:'Chairperson',status:'Active'}],
 read:[],profile:{id:'1',name:'SK Chairperson',role:'Chairperson',email:'chair@example.test',org:'SK Barangay Ong Yiu'}
}`,context);
for (const page of ['dashboard','documents','activities','compliance','attendance','budget','reports','notifications','users','audit','settings']) {
 vm.runInContext(`page='${page}';render()`,context);
 assert.ok(elements.app.innerHTML.includes('SK Nexus'),page+' did not render');
 assert.ok(elements.app.innerHTML.includes('<h1>'),page+' lacks a heading');
 console.log('PASS '+page);
}
assert.ok(elements['docs-table'].innerHTML.includes('Example resolution'));
assert.ok(/<button[^>]*class="file-title"[^>]*data-action="viewDoc"/.test(elements['docs-table'].innerHTML),'document name does not open the viewer');
vm.runInContext("db.profile.role='Kagawad';page='dashboard';render()",context);
assert.ok(!elements.app.innerHTML.includes('data-nav="users"'));
assert.ok(!vm.runInContext("permitted('newExpense')",context));
assert.ok(vm.runInContext("permitted('newActivity')",context));
console.log('PASS client-side role visibility; backend enforcement is tested separately.');
