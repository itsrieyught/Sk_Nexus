// Read-only document viewer. Files come from the authorized preview endpoint and are displayed
// in the browser; nothing is sent to an outside service.

const SHEET_ROWS=500,SHEET_COLUMNS=50;
let viewerDoc='',viewerCleanup=[];
const previewUrl=key=>'/workspace/documents/'+encodeURIComponent(key)+'/preview';
const libraries={};
function loadLibrary(name){
 return libraries[name]??=new Promise((resolve,reject)=>{
  const script=document.createElement('script');script.src='/js/lib/'+name;script.onload=resolve;
  script.onerror=()=>{delete libraries[name];script.remove();reject(Error('The viewer could not be loaded.'))};
  document.head.append(script);
 });
}
function closeViewer(){viewerCleanup.forEach(done=>done());viewerCleanup=[];viewerDoc=''}
// Closes any dialog, then returns keyboard focus to the document that was being viewed.
function dismissModal(){const key=viewerDoc;closeModal();render();if(key)document.querySelector('.file-title[data-id="'+CSS.escape(key)+'"]')?.focus()}

async function fetchPreview(key,method='GET'){
 const response=await fetch(previewUrl(key),{method,headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store'});
 if(response.status===401||response.status===419){window.location='/login';throw Error('Your session expired. Sign in again.')}
 if(response.status===403)throw Error('You do not have access to this document.');
 if(response.status===404)throw Error('The attached file could not be found on the server.');
 if(!response.ok)throw Error('The document could not be loaded. Please try again.');
 return response;
}

function viewDoc(key){
 const d=db.docs.find(x=>x.id===key);if(!d)return;
 closeViewer();
 const details=[['Reference number',d.ref],['Category',categoryName(d)],['Date added',dateFmt(d.date)],['Status',d.status],['Uploaded by',d.uploader],['Activity',actName(d.activity)],['Physical location',d.location||'Not specified'],['Attachment',d.name||'No file attached']];
 openModal(d.title,
  '<div class="viewer-stage" id="viewer-stage" tabindex="0" role="region" aria-label="Document contents"></div>'+
  '<aside class="viewer-info"><div class="detail-list">'+details.map(v=>'<div><small>'+v[0]+'</small><b>'+esc(v[1])+'</b></div>').join('')+'</div>'+
  '<div class="section-title">Notes</div><p class="muted">'+esc(d.notes||'No notes.')+'</p>'+
  '<div class="section-title">History</div><div id="doc-history" data-doc="'+esc(key)+'"><p class="muted">Loading history...</p></div></aside>',
  btn('Close',null,act('close'))+btn('Edit document details','edit',act('editDoc',key))+(d.name?btn('Download','download',act('downloadDoc',key),'primary'):''));
 document.querySelector('.modal').classList.add('viewer');
 viewerDoc=key;
 loadHistory(key);
 return showDocument(d,document.getElementById('viewer-stage'));
}

function viewerMessage(stage,title,text='',busy=false){
 stage.innerHTML='<div class="viewer-message" role="status">'+(busy?'':I('file'))+'<b>'+esc(title)+'</b>'+(text?'<p>'+esc(text)+'</p>':'')+'</div>';
}
const viewers={pdf:showPdf,jpg:showImage,jpeg:showImage,png:showImage,txt:showText,docx:showWord,xlsx:showSheet,xls:showSheet};
async function showDocument(d,stage){
 if(!d.name)return viewerMessage(stage,'No file attached','Edit this record to attach a file.');
 const show=viewers[d.ext];
 if(!show)return viewerMessage(stage,'This file type cannot be shown here','Download the '+d.ext.toUpperCase()+' file to open it on your device.');
 viewerMessage(stage,'Opening document...','',true);
 try{await show(d,stage)}
 catch(error){
  console.error(error);
  // Library errors are technical, so only messages written for users are shown as they are.
  if(stage.isConnected)viewerMessage(stage,'This document could not be displayed',error.constructor===Error&&/^(The |You |Your )/.test(error.message)?error.message:'The file may be damaged or password-protected. Try downloading it.');
 }
}

async function showImage(d,stage){
 const url=URL.createObjectURL(await (await fetchPreview(d.id)).blob());
 if(!stage.isConnected)return URL.revokeObjectURL(url);
 viewerCleanup.push(()=>URL.revokeObjectURL(url));
 const image=new Image();image.className='viewer-image';image.alt=d.title;image.src=url;
 await image.decode();
 stage.replaceChildren(image);
}

async function showText(d,stage){
 const bytes=new Uint8Array(await (await fetchPreview(d.id)).arrayBuffer());
 let text;
 if(bytes[0]===0xFF&&bytes[1]===0xFE)text=new TextDecoder('utf-16le').decode(bytes);
 else if(bytes[0]===0xFE&&bytes[1]===0xFF)text=new TextDecoder('utf-16be').decode(bytes);
 else try{text=new TextDecoder('utf-8',{fatal:true}).decode(bytes)}catch{text=new TextDecoder('windows-1252').decode(bytes)}
 const pre=document.createElement('pre');pre.className='viewer-text';pre.textContent=text||'This file is empty.';
 stage.replaceChildren(pre);
}

// Computers use the browser's own PDF reader, which has zoom, search and print.
// Phone browsers often cannot show a PDF inside a page, so PDF.js draws the pages there.
async function showPdf(d,stage){
 if(navigator.pdfViewerEnabled&&!matchMedia('(pointer: coarse)').matches){
  await fetchPreview(d.id,'HEAD');
  const frame=document.createElement('iframe');frame.className='viewer-frame';frame.title=d.title;frame.src=previewUrl(d.id);
  stage.replaceChildren(frame);return;
 }
 const [pdfjs,response]=await Promise.all([import('/js/lib/pdf.min.js'),fetchPreview(d.id)]);
 pdfjs.GlobalWorkerOptions.workerSrc='/js/lib/pdf.worker.min.js';
 const task=pdfjs.getDocument({data:await response.arrayBuffer(),isEvalSupported:false});
 const pdf=await task.promise;
 if(!stage.isConnected)return task.destroy();
 const first=(await pdf.getPage(1)).getViewport({scale:1});
 // Pages are drawn as they scroll into view, so long scans do not use up a phone's memory.
 const observer=new IntersectionObserver(entries=>entries.forEach(entry=>entry.isIntersecting?drawPdfPage(pdf,entry.target):entry.target.replaceChildren()),{root:stage,rootMargin:'400px'});
 viewerCleanup.push(()=>{observer.disconnect();task.destroy()});
 stage.replaceChildren(...Array.from({length:pdf.numPages},(_,i)=>{
  const page=document.createElement('div');page.className='viewer-page';page.dataset.page=i+1;page.style.aspectRatio=first.width+' / '+first.height;
  page.setAttribute('role','img');page.setAttribute('aria-label','Page '+(i+1)+' of '+pdf.numPages);observer.observe(page);return page;
 }));
}
async function drawPdfPage(pdf,holder){
 try{
  const page=await pdf.getPage(Number(holder.dataset.page)),size=page.getViewport({scale:1});
  if(!holder.isConnected)return;
  holder.style.aspectRatio=size.width+' / '+size.height;
  const viewport=page.getViewport({scale:holder.clientWidth/size.width*Math.min(window.devicePixelRatio||1,2)});
  const canvas=document.createElement('canvas');canvas.width=viewport.width;canvas.height=viewport.height;
  await page.render({canvasContext:canvas.getContext('2d'),viewport}).promise;
  if(holder.isConnected)holder.replaceChildren(canvas);
 }catch(error){if(holder.isConnected)console.error(error)}
}

// Converted Word content is cleaned, then isolated in a frame that cannot run scripts or load anything from the internet.
async function showWord(d,stage){
 await loadLibrary('jszip.min.js');
 const [response]=await Promise.all([fetchPreview(d.id),loadLibrary('docx-preview.min.js'),loadLibrary('purify.min.js')]);
 const converted=document.createElement('div'),styles=document.createElement('div');
 await docx.renderAsync(await response.arrayBuffer(),converted,styles,{useBase64URL:true,renderAltChunks:false,ignoreLastRenderedPageBreak:false});
 const clean=DOMPurify.sanitize(styles.innerHTML+converted.innerHTML,{RETURN_DOM:true,FORCE_BODY:true,ADD_TAGS:['style'],FORBID_TAGS:['form','input','button','iframe']});
 clean.querySelectorAll('a').forEach(link=>link.removeAttribute('href'));
 if(!stage.isConnected)return;
 const frame=document.createElement('iframe');frame.className='viewer-frame';frame.title=d.title;
 frame.setAttribute('sandbox','allow-same-origin');
 frame.srcdoc='<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data:; font-src data:; style-src \'unsafe-inline\'"></head><body>'+clean.innerHTML+'<style>body{margin:0;background:#e9eef7}.docx-wrapper{background:none!important;padding:16px!important}.docx-wrapper>section.docx{box-shadow:0 1px 4px #12213f33!important;margin-bottom:16px!important}</style></body></html>';
 const fit=()=>{
  const wrapper=frame.contentDocument?.querySelector('.docx-wrapper');if(!wrapper)return;
  wrapper.style.zoom=1;
  const widest=Math.max(0,...[...wrapper.children].map(page=>page.offsetWidth))+32;
  wrapper.style.zoom=Math.min(1,frame.clientWidth/widest);
 };
 frame.onload=()=>{fit();frame.contentDocument.addEventListener('keydown',e=>{if(e.key==='Escape')dismissModal()})};
 window.addEventListener('resize',fit);viewerCleanup.push(()=>window.removeEventListener('resize',fit));
 stage.replaceChildren(frame);
}

async function showSheet(d,stage){
 const [response]=await Promise.all([fetchPreview(d.id),loadLibrary('xlsx.full.min.js')]);
 const book=XLSX.read(await response.arrayBuffer(),{sheetRows:SHEET_ROWS,cellHTML:false,cellFormula:false});
 const names=book.SheetNames.filter((name,i)=>!book.Workbook?.Sheets?.[i]?.Hidden);
 if(!stage.isConnected)return;
 stage.innerHTML='<div class="sheet-view"><div class="sheet-table" id="sheet-table"></div>'+(names.length>1?'<div class="sheet-tabs" role="group" aria-label="Sheets">'+names.map((name,i)=>'<button type="button" class="tab" data-sheet="'+i+'">'+esc(name)+'</button>').join('')+'</div>':'')+'</div>';
 const buttons=[...stage.querySelectorAll('[data-sheet]')],table=stage.querySelector('#sheet-table');
 const open=index=>{
  table.innerHTML=sheetTable(book.Sheets[names[index]]);table.scrollTo(0,0);
  buttons.forEach((button,i)=>{button.classList.toggle('active',i===index);button.setAttribute('aria-pressed',i===index)});
 };
 buttons.forEach((button,i)=>button.onclick=()=>open(i));
 open(0);
}
// Every cell value is escaped, so nothing typed in a spreadsheet can run as HTML.
function sheetTable(sheet){
 if(!sheet?.['!ref'])return '<div class="viewer-message"><b>This sheet is empty</b></div>';
 const full=XLSX.utils.decode_range(sheet['!fullref']||sheet['!ref']);
 const lastRow=Math.min(full.e.r,SHEET_ROWS-1),lastColumn=Math.min(full.e.c,SHEET_COLUMNS-1);
 const spans={},covered=new Set();
 for(const m of sheet['!merges']||[]){
  const rows=Math.min(m.e.r,lastRow)-m.s.r+1,columns=Math.min(m.e.c,lastColumn)-m.s.c+1;
  if(rows<1||columns<1)continue;
  spans[m.s.r+','+m.s.c]=' rowspan="'+rows+'" colspan="'+columns+'"';
  for(let r=m.s.r;r<m.s.r+rows;r++)for(let c=m.s.c;c<m.s.c+columns;c++)if(r!==m.s.r||c!==m.s.c)covered.add(r+','+c);
 }
 let html='<table><thead><tr><th></th>';
 for(let c=0;c<=lastColumn;c++)html+='<th scope="col">'+XLSX.utils.encode_col(c)+'</th>';
 html+='</tr></thead><tbody>';
 for(let r=0;r<=lastRow;r++){
  html+='<tr><th scope="row">'+(r+1)+'</th>';
  for(let c=0;c<=lastColumn;c++){
   if(covered.has(r+','+c))continue;
   const cell=sheet[XLSX.utils.encode_cell({r,c})];
   html+='<td'+(spans[r+','+c]||'')+(cell?.t==='n'||cell?.t==='d'?' class="number"':'')+'>'+esc(cell?(cell.w??cell.v):'')+'</td>';
  }
  html+='</tr>';
 }
 const cut=full.e.r>lastRow||full.e.c>lastColumn;
 return (cut?'<p class="sheet-note">Showing the first '+SHEET_ROWS+' rows and '+SHEET_COLUMNS+' columns. Download the file to see everything.</p>':'')+html+'</tbody></table>';
}
