// Shared icons, formatting, server requests, state and permission helpers.

const icons={layers:'<path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/>',dashboard:'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',folder:'<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10H3z"/>',calendar:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h2M14 14h2M8 18h2"/>',clipboard:'<rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/>',users:'<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v3M16 5a3 3 0 0 1 0 6M21 21v-3a5 5 0 0 0-4-5"/>',wallet:'<rect x="3" y="5" width="18" height="15" rx="2"/><path d="M21 10h-6a3 3 0 0 0 0 6h6M16 13h.01"/>',chart:'<path d="M3 3v18h18M8 17v-5M13 17V7M18 17v-9"/>',bell:'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',settings:'<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/><circle cx="12" cy="12" r="8"/>',history:'<path d="M3 11a9 9 0 1 1 2 6M3 4v7h7M12 7v5l3 2"/>',search:'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',chevron:'<path d="m9 18 6-6-6-6"/>',down:'<path d="m6 9 6 6 6-6"/>',plus:'<path d="M12 5v14M5 12h14"/>',upload:'<path d="M12 15V3m-5 5 5-5 5 5M4 16v4h16v-4"/>',download:'<path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>',file:'<path d="M6 3h8l5 5v13H6zM14 3v6h5M9 13h7M9 17h7"/>',clock:'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',alert:'<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/>',check:'<path d="m5 12 4 4L19 6"/>',eye:'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',edit:'<path d="m13 6 5 5M4 20l5-1L21 7l-5-5L4 14z"/>',archive:'<rect x="3" y="3" width="18" height="5" rx="1"/><path d="M5 8v13h14V8M10 12h4"/>',restore:'<path d="M4 5v6h6M4 11a8 8 0 1 1 2 8"/>',x:'<path d="m6 6 12 12M18 6 6 18"/>',menu:'<path d="M4 6h16M4 12h16M4 18h16"/>',pin:'<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',filter:'<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',user:'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',shield:'<path d="M12 3 3 7v5c0 5 9 9 9 9s9-4 9-9V7l-9-4Z"/><path d="m8 12 3 3 5-5"/>',external:'<path d="M13 4h7v7M20 4l-9 9M19 14v6H4V5h6"/>',logout:'<path d="M10 4H4v16h6M10 12h11m-4-4 4 4-4 4"/>',trash:'<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6"/>',qr:'<rect x="3" y="3" width="6" height="6"/><rect x="15" y="3" width="6" height="6"/><rect x="3" y="15" width="6" height="6"/><path d="M15 15h3v3h3v3h-6zM12 12v3M21 12h-3"/>',help:'<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 4 3c-1 .5-1 1-1 2M12 17h.01"/>',chevronleft:'<path d="m15 18-6-6 6-6"/>'};
const I=n=>'<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+(icons[n]||icons.file)+'</svg>';
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function avatar(user){
 if(user.picture_url)return '<img class="avatar" src="'+esc(user.picture_url)+'" alt="">';
 const parts=user.name.trim().split(/\s+/);
 const initials=parts.filter((_,i)=>i===0||i===parts.length-1).map(word=>Array.from(word)[0]).join('');
 return '<span class="avatar" aria-hidden="true">'+esc(initials.toUpperCase())+'</span>';
}
const id=()=>Date.now().toString(36)+Math.random().toString(36).slice(2,7);
const TODAY=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Manila',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const dateFmt=d=>d?new Date(d+'T12:00:00').toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'}):'—';
const money=v=>Number(v||0).toLocaleString('en-PH',{style:'currency',currency:'PHP',maximumFractionDigits:2});
const categories=['Resolutions','Financial documents','Budget documents','Activity documents','Attendance records','Compliance documents','Submitted documents','Media documentation','Templates','Other'];
const categoryName=d=>d.category==='Other'&&d.category_other?'Other: '+d.category_other:d.category;
// Data is loaded from Laravel; no records are stored in browser localStorage.
let db;
const csrf=document.querySelector('meta[name="csrf-token"]').content;
async function api(path,data,method=data===undefined?'GET':'POST'){
 const headers={'Accept':'application/json','X-CSRF-TOKEN':csrf};
 let body;
 if(data instanceof FormData){body=data;}
 else if(data!==undefined){headers['Content-Type']='application/json';body=JSON.stringify(data);}
 const response=await fetch('/workspace'+path,{method,headers,body,credentials:'same-origin',cache:'no-store'});
 if(response.status===401||response.status===419){window.location='/login';throw Error('Your session expired. Sign in again.');}
 let result;try{result=await response.json();}catch{result={};}
 if(!response.ok){const errors=result.errors?Object.values(result.errors).flat().join(' '):'';throw Error(errors||result.message||'Request failed. Please try again.');}
 return result;
}
async function refresh(){db=await api('/state');}
async function mutate(path,data,method='POST'){const result=await api(path,data,method);await refresh();toast(result.message||'Changes saved.');return result;}
const can=(group)=>({
 documents:['Chairperson','Secretary','Treasurer','Kagawad','Budget Monitoring Officer'],
 archive:['Chairperson','Secretary'],
 activities:['Chairperson','Secretary','Kagawad'],
 compliance:['Chairperson','Secretary','Treasurer','Kagawad'],
 submit:['Chairperson','Secretary','Treasurer'],
 attendance:['Chairperson','Secretary','Kagawad'],
 budget:['Chairperson','Treasurer','Budget Monitoring Officer'],
 admin:['Chairperson'],
}[group]||[]).includes(db.profile.role);
const permittedActions={
 newDoc:'documents',editDoc:'documents',archiveDoc:'archive',restoreDoc:'archive',
 newActivity:'activities',editActivity:'activities',
 newComp:'compliance',editComp:'compliance',submitComp:'submit',
 newSession:'attendance',newRecord:'attendance',editRecord:'attendance',removeRecord:'attendance',
 newExpense:'budget',editExpense:'budget',newUser:'admin',editUser:'admin',
};
const permitted=(action)=>!permittedActions[action]||can(permittedActions[action]);
let page='dashboard',docTab='All documents',docQ='',docCat='',docStatus='',activityTab='All activities',compTab='All',attSelected='',budgetActivity='',modalOpen=false,calendarOffset=0,calendarSelected='';
function toast(message){let t=document.getElementById('toast');t.textContent=message;t.classList.add('show');clearTimeout(window.toastTimer);window.toastTimer=setTimeout(()=>t.classList.remove('show'),3600)}
function badge(s){let cls=['Submitted','Completed','Active','Present','Ready for submission'].includes(s)?'green':['Pending','Incomplete','Pending documentation','Late','For revision'].includes(s)?'amber':['Overdue','Absent','Inactive'].includes(s)?'red':['Under review','Planned','Ongoing'].includes(s)?'blue':'';
return '<span class="badge '+cls+'">'+esc(s)+'</span>'}
const compStatus=c=>c.status==='Submitted'?'Submitted':c.due<TODAY()?'Overdue':c.items.every(i=>i.done)?'Ready for submission':c.status==='Draft'?'Draft':'Incomplete';
const pct=(a,b)=>b?Math.min(100,Math.max(0,Math.round(a/b*100))):0;
const progress=(done,total)=>'<div class="progress"><span style="width:'+pct(done,total)+'%"></span></div>';
const activeDocs=()=>db.docs.filter(d=>!d.archived);
const overdue=()=>db.compliance.filter(c=>compStatus(c)==='Overdue');
const notifications=()=>db.compliance.filter(c=>c.status!=='Submitted').sort((a,b)=>a.due.localeCompare(b.due));
const navs=[['dashboard','dashboard','Dashboard'],['documents','folder','Documents'],['activities','calendar','Activities'],['compliance','clipboard','Compliance'],['attendance','users','Attendance'],['budget','wallet','Budget monitoring'],['reports','chart','Reports'],['notifications','bell','Notifications'],['users','user','User management'],['audit','history','Audit logs'],['settings','settings','Settings']];
const pageName=()=>navs.find(n=>n[0]===page)?.[2]||'Dashboard';
const navBtn=n=>'<button class="nav '+(n[0]===page?'active':'')+'" data-nav="'+n[0]+'">'+I(n[1])+esc(n[2])+(n[0]==='compliance'&&overdue().length?'<span class="count">'+overdue().length+'</span>':'')+'</button>';
function go(p){if(['users','audit'].includes(p)&&!can('admin'))return;page=p;auditPage=1;closeModal();render();window.scrollTo({top:0,behavior:'instant'})}
function btn(label,icon,action,cls=''){let m=action.match(/data-action="([^"]+)"/);if(m&&!permitted(m[1]))return '';return '<button class="btn '+cls+'" '+action+'>'+ (icon?I(icon):'')+esc(label)+'</button>'}
const act=(name,key='')=>'data-action="'+name+'"'+(key?' data-id="'+esc(key)+'"':'');
const nav=p=>'data-nav="'+p+'"';
const actionBtn=(name,key,icon,label)=>permitted(name)?'<button class="action" '+act(name,key)+' title="'+esc(label)+'" aria-label="'+esc(label)+'">'+I(icon)+'</button>':'';
const options=(items,selected='')=>items.map(it=>{let a=Array.isArray(it)?it:[it,it];return '<option value="'+esc(a[0])+'" '+(String(selected)===String(a[0])?'selected':'')+'>'+esc(a[1])+'</option>'}).join('');
const field=(label,name,val='',type='text',extra='',full=false)=>'<label class="field '+(full?'full':'')+'">'+esc(label)+'<input name="'+esc(name)+'" type="'+type+'" value="'+esc(val)+'" '+extra+'></label>';
const selectField=(label,name,items,val='',full=false)=>'<label class="field '+(full?'full':'')+'">'+esc(label)+'<select name="'+esc(name)+'">'+options(items,val)+'</select></label>';
const textField=(label,name,val='')=>'<label class="field full">'+esc(label)+'<textarea name="'+name+'">'+esc(val)+'</textarea></label>';
const activityOptions=()=>[['','No linked activity'],...db.activities.map(a=>[a.id,a.title])];
const officerOptions=()=>db.users.filter(u=>u.status==='Active').map(u=>u.name);
const actName=x=>db.activities.find(a=>a.id===x)?.title||'General administration';
const head=(title,sub,actions='')=>'<div class="page-head"><div><h1>'+esc(title)+'</h1><p class="subtitle">'+esc(sub)+'</p></div><div class="button-row">'+actions+'</div></div>';
const cardHead=(title,sub,actions='')=>'<div class="card-head"><div><h2>'+esc(title)+'</h2>'+(sub?'<p class="subtitle">'+esc(sub)+'</p>':'')+'</div>'+actions+'</div>';
const empty=msg=>'<div class="empty">'+I('folder')+esc(msg)+'</div>';
const stat=(label,value,icon,style,note,link)=>'<button class="stat" '+nav(link)+'><div class="stat-top"><span class="stat-icon '+style+'">'+I(icon)+'</span>'+'</div><div class="stat-label">'+esc(label)+'</div><div class="stat-value">'+esc(value)+'</div><div class="stat-note">'+esc(note)+'</div></button>';
const tabs=(list,active,kind)=>'<div class="tabs">'+list.map(x=>'<button class="tab '+(x===active?'active':'')+'" data-tab="'+kind+'" data-value="'+esc(x)+'">'+esc(x)+'</button>').join('')+'</div>';
