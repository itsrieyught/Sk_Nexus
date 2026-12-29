// Navigation, events and application startup.

const actions={
 menu:()=>{document.getElementById('sidebar').classList.toggle('open');document.getElementById('mobileBackdrop').classList.toggle('open')},
 close:dismissModal,logout:()=>document.getElementById('logout-form').submit(),
 search:searchModal,profile:profileForm,newDoc:()=>docForm(),editDoc:docForm,viewDoc,
 archiveDoc:key=>{let d=db.docs.find(x=>x.id===key);confirmModal('Archive document','Move "'+d.title+'" to the archive? You can restore it later.',()=>mutate('/documents/'+key+'/archive',{archived:true}),'Archive')},
 restoreDoc:async key=>{await mutate('/documents/'+key+'/archive',{archived:false});render()},
 downloadDoc:key=>{window.location='/workspace/documents/'+encodeURIComponent(key)+'/download'},
 newActivity:()=>activityForm(),editActivity:activityForm,viewActivity,
 newComp:()=>complianceForm(),editComp:complianceForm,viewComp,submitComp,
 newSession:sessionForm,selectSession:key=>{attSelected=key;render()},newRecord:key=>recordForm(key),editRecord:key=>recordForm(key,true),
 removeRecord:key=>confirmModal('Remove attendee','Remove this attendee from the session?',()=>mutate('/attendance/'+attSelected+'/records/'+key,{},'DELETE'),'Remove'),
 newExpense:()=>expenseForm(),editExpense:expenseForm,newUser:()=>userForm(),editUser:userForm,
 export:exportData,auditOlder:()=>{auditPage++;loadAudit()},auditNewer:()=>{auditPage--;loadAudit()},auditClear:()=>{auditFilters=noAuditFilters();auditPage=1;render()},
 historyMore:key=>{const button=document.querySelector('[data-action="historyMore"]');button.disabled=true;return loadHistory(key,Number(button.dataset.page))},readAll:async()=>{await mutate('/notifications/read-all',{});render()},
 calendar:()=>{calendarOffset=0;calendarSelected='';calendarModal()},calendarPrev:()=>{calendarOffset--;calendarSelected='';calendarModal()},calendarNext:()=>{calendarOffset++;calendarSelected='';calendarModal()},calendarDate:key=>{calendarSelected=key;calendarModal()}
};
document.addEventListener('click',e=>{let n=e.target.closest('[data-nav]');if(n){go(n.dataset.nav);return}let t=e.target.closest('[data-tab]');if(t){if(t.dataset.tab==='docs')docTab=t.dataset.value;if(t.dataset.tab==='activities')activityTab=t.dataset.value;if(t.dataset.tab==='compliance')compTab=t.dataset.value;render();return}let a=e.target.closest('[data-action]');if(a&&!a.disabled){if(permitted(a.dataset.action))Promise.resolve(actions[a.dataset.action]?.(a.dataset.id)).catch(err=>toast(err.message));return}if(e.target.id==='overlay'&&e.detail<2)dismissModal()});
// Double-clicking anywhere on a document's row opens it, except on the row's own buttons.
document.addEventListener('dblclick',e=>{const row=e.target.closest('[data-doc-row]');if(!row||e.target.closest('button'))return;getSelection().removeAllRanges();viewDoc(row.dataset.docRow)});
let auditTimer;
function filterAudit(input,delay=0){auditFilters[input.dataset.audit]=input.value;auditPage=1;clearTimeout(auditTimer);auditTimer=setTimeout(loadAudit,delay)}
document.addEventListener('input',e=>{if(e.target.dataset.audit==='q')filterAudit(e.target,300);if(e.target.id==='doc-q'){docQ=e.target.value;renderDocsTable()}});
document.addEventListener('change',async e=>{const t=e.target;if(t.dataset.audit&&t.dataset.audit!=='q')filterAudit(t);if(t.id==='doc-cat'){docCat=t.value;renderDocsTable()}if(t.id==='doc-status'){docStatus=t.value;renderDocsTable()}if(t.id==='budget-filter'){budgetActivity=t.value;render()}if(t.dataset.check){try{t.disabled=true;const type=t.dataset.check,key=t.dataset.key;await mutate((type==='activity'?'/activities/':'/requirements/')+key+'/checklist',{index:Number(t.dataset.index),done:t.checked});render();type==='activity'?viewActivity(key):viewComp(key)}catch(error){t.checked=!t.checked;t.disabled=false;toast(error.message)}}});
document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();searchModal()}if(e.key==='Escape'&&modalOpen)dismissModal();if(e.key==='Enter'&&document.activeElement?.getAttribute('role')==='button'){document.activeElement.click()}});
refresh().then(render).catch(err=>{document.getElementById('app').innerHTML='<div class="loading-panel"><strong>Unable to load SK Nexus</strong><p>'+esc(err.message)+'</p><button class="btn primary" onclick="location.reload()">Try again</button></div>'});
