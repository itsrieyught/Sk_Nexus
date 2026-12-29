// Modal dialogs and forms. All saved changes go to Laravel endpoints.

function openModal(title,body,foot='',form=false){modalOpen=true;document.getElementById('modal-root').innerHTML='<div class="overlay" id="overlay"><div class="modal" role="dialog" aria-modal="true" aria-label="'+esc(title)+'"><div class="modal-head"><h2>'+esc(title)+'</h2><button class="icon-button" '+act('close')+' aria-label="Close dialog">'+I('x')+'</button></div>'+(form?'<form id="modal-form">':'')+'<div class="modal-body">'+body+'</div>'+(foot?'<div class="modal-foot">'+foot+'</div>':'')+(form?'</form>':'')+'</div></div>';document.body.style.overflow='hidden';document.querySelector('.modal input:not([type=file]),.modal button')?.focus()}
function closeModal(){modalOpen=false;document.getElementById('modal-root').innerHTML='';document.body.style.overflow=''}
function formModal(title,body,callback,label='Save changes'){openModal(title,body,btn('Cancel',null,act('close'))+'<button type="submit" class="btn primary">'+I('check')+esc(label)+'</button>',true);document.getElementById('modal-form').addEventListener('submit',async e=>{e.preventDefault();let submit=e.target.querySelector('[type=submit]');submit.disabled=true;try{await callback(new FormData(e.target));closeModal();render()}catch(err){toast(err.message||'Unable to save.');submit.disabled=false}})}
function confirmModal(title,description,callback,label='Confirm'){openModal(title,'<p>'+esc(description)+'</p>',btn('Cancel',null,act('close'))+'<button id="confirm-btn" class="btn primary">'+esc(label)+'</button>');document.getElementById('confirm-btn').onclick=async e=>{e.target.disabled=true;try{await callback();closeModal();render()}catch(err){toast(err.message);e.target.disabled=false}}}
function docForm(key){let d=db.docs.find(x=>x.id===key)||{id:id(),title:'',ref:'',category:'Resolutions',date:TODAY(),status:'Draft',uploader:db.profile.name,activity:'',location:'',name:'',ext:'pdf',notes:'',archived:false};let isNew=!key;formModal(isNew?'Upload document':'Edit document','<div class="modal-note">Attachments are stored privately on the server and are accessible to authorized council users.</div><div class="form-grid">'+field('Document title','title',d.title,'text','required',true)+field('Reference number','ref',d.ref,'text','required')+selectField('Category','category',categories,d.category)+field('Date added','date',d.date,'date','required')+selectField('Status','status',['Draft','Pending','Under review','Submitted'],d.status)+selectField('Related activity','activity',activityOptions(),d.activity,true)+field('Physical storage location','location',d.location,'text','placeholder="e.g. Cabinet A, Folder 3"',true)+textField('Notes','notes',d.notes)+'<label class="field full">Attachment '+(d.name?'(current: '+esc(d.name)+')':'')+'<div class="upload-area"><input type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.txt"><span class="hint">PDF, Word, Excel, text or image · up to 15 MB</span></div></label></div>',async f=>{await mutate('/documents'+(key?'/'+key:''),f)},isNew?'Upload document':'Save changes')}
async function viewDoc(key){let d=db.docs.find(x=>x.id===key);if(!d)return;openModal(d.title,'<div class="detail-list">'+[['Reference number',d.ref],['Category',d.category],['Date added',dateFmt(d.date)],['Status',d.status],['Uploaded by',d.uploader],['Activity',actName(d.activity)],['Physical location',d.location||'Not specified'],['Attachment',d.name||'No actual file attached']].map(v=>'<div><small>'+v[0]+'</small><b>'+esc(v[1])+'</b></div>').join('')+'</div><div class="section-title">Notes</div><p class="muted">'+esc(d.notes||'No notes.')+'</p><div class="section-title">History</div><div id="doc-history" data-doc="'+esc(key)+'"><p class="muted">Loading history...</p></div>'+(d.name&&['jpg','jpeg','png'].includes(d.ext)?'<img class="preview-image" alt="Document preview" src="/workspace/documents/'+esc(key)+'/preview">':d.name&&d.ext==='pdf'?'<iframe class="preview-frame" title="PDF document preview" src="/workspace/documents/'+esc(key)+'/preview"></iframe>':''),btn('Close',null,act('close'))+btn('Edit','edit',act('editDoc',key))+(d.name?btn('Download','download',act('downloadDoc',key),'primary'):''));loadHistory(key);}
function activityForm(key){let a=db.activities.find(x=>x.id===key)||{id:id(),title:'',date:TODAY(),venue:'',officer:db.profile.name,status:'Planned',target:0,budget:0,requirements:[]};formModal(key?'Edit activity':'Create activity','<div class="form-grid">'+field('Activity title','title',a.title,'text','required',true)+field('Date','date',a.date,'date','required')+field('Venue','venue',a.venue,'text','required')+selectField('Responsible officer','officer',officerOptions(),a.officer)+selectField('Status','status',['Planned','Ongoing','Pending documentation','Completed'],a.status)+field('Target participants','target',a.target,'number','min="0" required')+field('Allocated budget (PHP)','budget',a.budget,'number','min="0" step="0.01" required')+textField('Document checklist (one requirement per line)','requirements',a.requirements.map(x=>x.text).join('\n'))+'</div>',async f=>{await mutate('/activities'+(key?'/'+key:''),f)},key?'Save changes':'Create activity')}
function checkHTML(items,key,type){return '<div class="checklist">'+(items.length?items.map((r,i)=>'<label><input type="checkbox" data-check="'+type+'" data-key="'+key+'" data-index="'+i+'" '+(r.done?'checked':'')+(!can(type==='activity'?'activities':'compliance')||(type==='compliance'&&db.compliance.find(c=>c.id===key)?.status==='Submitted')?' disabled':'')+'>'+esc(r.text)+'</label>').join(''):'<p class="muted">No requirements added.</p>')+'</div>'}
function viewActivity(key){let a=db.activities.find(x=>x.id===key);if(!a)return;openModal(a.title,'<div class="detail-list">'+[['Date',dateFmt(a.date)],['Venue',a.venue],['Responsible officer',a.officer],['Status',a.status],['Target participants',a.target],['Budget',money(a.budget)]].map(x=>'<div><small>'+x[0]+'</small><b>'+esc(x[1])+'</b></div>').join('')+'</div><div class="section-title">Document checklist</div>'+checkHTML(a.requirements,key,'activity')+'<div class="section-title">Linked documents</div>'+activeDocs().filter(d=>d.activity===key).map(d=>'<div class="schedule-item"><span class="file-icon '+d.ext+'">'+I('file')+'</span><div class="details"><b>'+esc(d.title)+'</b><small>'+esc(d.status)+'</small></div>'+actionBtn('viewDoc',d.id,'eye','View document')+'</div>').join(''),btn('Close',null,act('close'))+btn('Edit activity','edit',act('editActivity',key),'primary'))}
function complianceForm(key){let c=db.compliance.find(x=>x.id===key)||{id:id(),title:'',agency:'COA',due:TODAY(),officer:db.profile.name,status:'Incomplete',activity:'',items:[],submission:'',proof:''};formModal(key?'Edit requirement':'Add requirement','<div class="form-grid">'+field('Requirement title','title',c.title,'text','required',true)+selectField('Receiving agency','agency',['COA','DILG','City office','Other'],c.agency)+field('Submission deadline','due',c.due,'date','required')+selectField('Responsible officer','officer',officerOptions(),c.officer)+selectField('Linked activity','activity',activityOptions(),c.activity)+textField('Checklist (one item per line)','items',c.items.map(x=>x.text).join('\n'))+'</div>',async f=>{await mutate('/requirements'+(key?'/'+key:''),f)})}
function viewComp(key){let c=db.compliance.find(x=>x.id===key);if(!c)return;if(!db.read.includes(c.id)){api('/notifications/'+key+'/read',{}).then(()=>db.read.push(c.id)).catch(()=>{})}openModal(c.title,'<div class="detail-list">'+[['Agency',c.agency],['Due date',dateFmt(c.due)],['Responsible officer',c.officer],['Status',compStatus(c)],['Activity',actName(c.activity)],['Submission date',dateFmt(c.submission)]].map(x=>'<div><small>'+x[0]+'</small><b>'+esc(x[1])+'</b></div>').join('')+'</div><div class="section-title">Required documents</div>'+checkHTML(c.items,key,'compliance')+(c.proof?'<p class="section-title">Proof of submission: '+esc(c.proof)+'</p><a class="server-link" href="/workspace/requirements/'+esc(key)+'/proof">'+I('download')+' Download proof</a>':''),btn('Close',null,act('close'))+(c.status!=='Submitted'?btn('Edit','edit',act('editComp',key)):'')+(c.status!=='Submitted'?btn('Record submission','check',act('submitComp',key),'primary'):''))}
function submitComp(key){let c=db.compliance.find(x=>x.id===key);if(!c.items.every(x=>x.done)){toast('Complete all checklist items before recording submission.');return}formModal('Record submission','<div class="modal-note">Record the actual receiving date and attach the receiving copy.</div><div class="form-grid">'+field('Date submitted','submission',TODAY(),'date','required',true)+'<label class="field full">Proof of receipt<input name="proof" type="file" accept=".pdf,.png,.jpg,.jpeg" required></label></div>',async f=>{await mutate('/requirements/'+key+'/submit',f)},'Record submission')}
function sessionForm(){formModal('Create attendance session','<div class="form-grid">'+field('Session title','title','','text','required',true)+selectField('Activity','activity',activityOptions(),'')+field('Date','date',TODAY(),'date','required')+'</div>',async f=>{let result=await mutate('/attendance',f);attSelected=result.id},'Create session')}
function recordForm(key,edit=false){let s=db.attendance.find(x=>x.id===attSelected);if(!s)return;let r=edit?s.records.find(x=>x.id===key):{id:id(),name:'',type:'Participant',status:'Present',time:new Date().toTimeString().slice(0,5)};formModal(edit?'Edit attendee':'Add attendee','<div class="form-grid">'+field('Full name','name',r.name,'text','required',true)+selectField('Attendee type','type',['Participant','Officer'],r.type)+selectField('Status','status',['Present','Late','Absent'],r.status)+field('Time in','time',r.time,'time','',true)+'</div>',async f=>{await mutate('/attendance/'+s.id+'/records'+(edit?'/'+key:''),f)})}
function expenseForm(key){let e=db.expenses.find(x=>x.id===key)||{id:id(),title:'',activity:budgetActivity||db.activities[0]?.id,category:'Supplies',amount:0,date:TODAY(),receipt:''};formModal(key?'Edit expense':'Add expense','<div class="form-grid">'+field('Expense description','title',e.title,'text','required',true)+selectField('Activity','activity',db.activities.map(a=>[a.id,a.title]),e.activity,true)+selectField('Category','category',['Supplies','Event expenses','Transportation','Food and refreshments','Other'],e.category)+field('Amount (PHP)','amount',e.amount,'number','required min="0.01" step="0.01"')+field('Date','date',e.date,'date','required')+'<label class="field full">Receipt '+(e.receipt?'('+esc(e.receipt)+')':'')+'<input name="receipt" type="file" accept=".pdf,.jpg,.png,.jpeg"></label></div>',async f=>{await mutate('/expenses'+(key?'/'+key:''),f)})}
function userForm(key){let u=db.users.find(x=>x.id===key)||{name:'',email:'',role:'Kagawad',status:'Active'};formModal(key?'Edit account':'Add account','<div class="form-grid">'+field('Name','name',u.name,'text','required',true)+field('Email address','email',u.email,'email','required',true)+selectField('Role','role',['Chairperson','Secretary','Treasurer','Kagawad','Budget Monitoring Officer'],u.role)+selectField('Status','status',['Active','Inactive'],u.status)+field(key?'New password (optional)':'Temporary password','password','','password',(key?'':'required ')+'minlength="12" autocomplete="new-password"',true)+'</div>',async f=>{await mutate('/users'+(key?'/'+key:''),f)})}
function profileForm(){
 const picture=`<div class="profile-picture">
  <div id="picture-preview"></div>
  <div class="field">
   <label for="picture">Profile picture</label>
   <input type="file" id="picture" name="picture" accept=".jpg,.jpeg,.png,image/jpeg,image/png" hidden>
   <input type="hidden" name="remove_picture" value="0">
   <div class="button-row">
    <button type="button" class="btn sm" id="choose-picture" aria-describedby="picture-hint">${I('upload')}<span></span></button>
    <button type="button" class="btn sm danger" id="remove-picture" aria-label="Remove picture">Remove</button>
   </div>
   <span class="hint" id="picture-hint">JPG or PNG, up to 2 MB.</span>
   <span role="alert"></span>
  </div>
 </div>`;
 formModal('Edit profile',picture+'<div class="form-grid">'+
  field('Display name','name',db.profile.name,'text','required',true)+
  field('Current password (for password change)','current_password','','password','autocomplete="current-password"',true)+
  field('New password (optional)','password','','password','minlength="12" autocomplete="new-password"',true)+
  field('Confirm new password','password_confirmation','','password','autocomplete="new-password"',true)+
  '</div>',f=>mutate('/profile',f));

 const form=document.getElementById('modal-form');
 const input=form.elements.picture, removed=form.elements.remove_picture;
 const preview=form.querySelector('#picture-preview'), error=form.querySelector('[role="alert"]');
 const choose=form.querySelector('#choose-picture'), remove=form.querySelector('#remove-picture');
 function showPicture(url){
  preview.innerHTML=avatar({name:form.elements.name.value,picture_url:url});
  choose.querySelector('span').textContent=url?'Replace picture':'Upload picture';
  remove.hidden=!url;
  error.textContent='';
 }
 function rejectFile(message){
  input.value='';
  showPicture(db.profile.picture_url);
  error.textContent=message;
 }
 showPicture(db.profile.picture_url);
 choose.onclick=()=>input.click();
 remove.onclick=()=>{
  input.value='';
  removed.value=db.profile.picture_url?'1':'0';
  showPicture(null);
  choose.focus();
 };
 form.elements.name.oninput=()=>{
  if(remove.hidden)showPicture(null);
 };
 input.onchange=()=>{
  const file=input.files[0];
  removed.value='0';
  if(!file)return showPicture(db.profile.picture_url);
  if(file.size>2*1024*1024)return rejectFile('Choose a picture that is 2 MB or smaller.');
  if(!/\.(jpe?g|png)$/i.test(file.name) || (file.type && !['image/jpeg','image/png'].includes(file.type))){
   return rejectFile('Choose a JPG or PNG picture.');
  }
  const url=URL.createObjectURL(file);
  showPicture(url);
  const image=preview.querySelector('img');
  image.onload=()=>URL.revokeObjectURL(url);
  image.onerror=()=>{
   URL.revokeObjectURL(url);
   if(input.files[0]===file)rejectFile('Unable to preview this file. Choose a valid JPG or PNG picture.');
  };
 };
}
function searchModal(){openModal('Search documents','<label class="search-field" style="max-width:none">'+I('search')+'<input id="global-q" placeholder="Search document title, reference or category" aria-label="Search all documents"></label><div id="search-results"></div>');let q=document.getElementById('global-q');function update(){let str=q.value.toLowerCase(), docs=activeDocs().filter(d=>[d.title,d.ref,d.category].some(v=>v.toLowerCase().includes(str))).slice(0,8);document.getElementById('search-results').innerHTML=docs.length?docs.map(d=>'<div class="schedule-item"><span class="file-icon '+d.ext+'">'+I('file')+'</span><div class="details"><b>'+esc(d.title)+'</b><small>'+esc(d.ref)+' · '+esc(d.category)+'</small></div>'+actionBtn('viewDoc',d.id,'eye','View document')+'</div>').join(''):empty('No documents match your search.')}q.oninput=update;update();q.focus()}
function calendarModal(){let now=new Date(),d=new Date(now.getFullYear(),now.getMonth()+calendarOffset,1),year=d.getFullYear(),mon=d.getMonth(),days=new Date(year,mon+1,0).getDate(),first=d.getDay();let cells=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(x=>'<span>'+x+'</span>').join('');for(let i=0;i<first;i++)cells+='<button disabled></button>';for(let x=1;x<=days;x++){let dt=year+'-'+String(mon+1).padStart(2,'0')+'-'+String(x).padStart(2,'0'),has=db.activities.some(a=>a.date===dt);cells+='<button class="'+(has?'has-event ':'')+(calendarSelected===dt?'selected':'')+'" '+act('calendarDate',dt)+'>'+x+(has?'<span class="mark"></span>':'')+'</button>'}let list=db.activities.filter(a=>calendarSelected?a.date===calendarSelected:a.date.startsWith(year+'-'+String(mon+1).padStart(2,'0')));openModal('Activity calendar','<div class="flex-between"><button class="icon-button" '+act('calendarPrev')+' aria-label="Previous month">'+I('chevronleft')+'</button><strong>'+d.toLocaleDateString('en',{month:'long',year:'numeric'})+'</strong><button class="icon-button" '+act('calendarNext')+' aria-label="Next month">'+I('chevron')+'</button></div><div class="calendar-grid">'+cells+'</div><div class="section-title">'+(calendarSelected?dateFmt(calendarSelected):'Activities this month')+'</div>'+(list.length?list.map(a=>'<div class="schedule-item"><div class="details"><b>'+esc(a.title)+'</b><small>'+dateFmt(a.date)+'</small></div>'+btn('View',null,act('viewActivity',a.id),'sm')+'</div>').join(''):empty('No activities scheduled.')),btn('Close',null,act('close')))}
