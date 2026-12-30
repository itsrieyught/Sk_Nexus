<?php
namespace App\Http\Controllers;
use App\Models\{Activity,AuditLog,Document};
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class DocumentController {
 // File types the built-in viewer can display. Others, such as DOC, must be downloaded.
 private const PREVIEW_TYPES=['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','txt'=>'text/plain',
  'docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  'xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','xls'=>'application/vnd.ms-excel'];
 public function store(Request $r){return $this->persist($r,new Document);}
 public function update(Request $r,Document $document){return $this->persist($r,$document);}
 private function persist(Request $r,Document $d){
  $v=$r->validate([
   'title'=>'required|string|max:255','ref'=>['required','string','max:100',Rule::unique('documents','ref')->ignore($d->id)],
   'category'=>['required',Rule::in(Portal::CATEGORIES)],'status'=>['required',Rule::in(Portal::DOC_STATUSES)],
   'category_other'=>['exclude_unless:category,Other','required','string','max:50'],
   'date'=>'required|date_format:Y-m-d','activity'=>'nullable|exists:activities,id','location'=>'nullable|string|max:255','notes'=>'nullable|string|max:5000',
   'file'=>[$d->exists?'nullable':'required','file','mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt','extensions:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt','max:15360']
  ]);
  $isNew=!$d->exists;$before=$isNew?[]:$this->snapshot($d);
  $data=collect($v)->except(['activity','file'])->all();$data['activity_id']=$v['activity']??null;
  $data['category_other']=$v['category_other']??null;
  if(!$d->exists) $data['uploader_id']=$r->user()->id;
  $old=$d->file_path; $new=null;
  if($r->hasFile('file')){
   $file=$r->file('file'); $new=$file->store('documents','local');
   $data+=['file_path'=>$new,'name'=>mb_substr(basename($file->getClientOriginalName()),0,255),'ext'=>strtolower($file->getClientOriginalExtension())];
  }
  try{$d->fill($data)->save();}catch(\Throwable $e){if($new)Storage::disk('local')->delete($new);throw $e;}
  if($new && $old)Storage::disk('local')->delete($old);
  $changes=$isNew?[]:Portal::diff($before,$this->snapshot($d));
  // A replaced attachment is always recorded, even when the new file has the same name.
  if(!$isNew && $new && !collect($changes)->contains('field','Attachment'))$changes[]=['field'=>'Attachment','old'=>$before['Attachment'],'new'=>$d->name];
  if($isNew)Portal::audit('Uploaded','Documents',$d->title,$d->id,[['field'=>'Attachment','old'=>null,'new'=>$d->name]]);
  elseif($changes)Portal::audit('Edited','Documents',$d->title,$d->id,$changes);
  return response()->json(['message'=>'Document saved.']);
 }
 public function archive(Request $r,Document $document){
  $v=$r->validate(['archived'=>'required|boolean']);$document->update($v);
  if($document->wasChanged('archived'))Portal::audit($document->archived?'Archived':'Restored','Documents',$document->title,$document->id);
  return response()->json(['message'=>$document->archived?'Document archived.':'Document restored.']);
 }
 public function history(Document $document){
  $page=AuditLog::where('section','Documents')->where('record_id',$document->id)->latest()->orderByDesc('id')->paginate(10);
  return response()->json(['entries'=>collect($page->items())->map->toEntry(),'page'=>$page->currentPage(),'pages'=>$page->lastPage(),'total'=>$page->total()])->header('Cache-Control','no-store');
 }
 private function snapshot(Document $d): array {
  return ['Title'=>$d->title,'Reference number'=>$d->ref,'Category'=>$d->category==='Other'&&$d->category_other?'Other: '.$d->category_other:$d->category,'Status'=>$d->status,'Date'=>$d->date,
   'Activity'=>Activity::find($d->activity_id)?->title,'Physical location'=>$d->location,'Notes'=>$d->notes,'Attachment'=>$d->name];
 }
 public function preview(Document $document){
  $mime=self::PREVIEW_TYPES[$document->ext]??null;
  abort_unless($mime && $document->file_path && Storage::disk('local')->exists($document->file_path),404,'Preview unavailable.');
  return Storage::disk('local')->response($document->file_path,$document->name,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store'],'inline');
 }
 public function download(Document $document){
  abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path),404,'Attachment unavailable.');
  Portal::audit('Downloaded','Documents',$document->title,$document->id,[['field'=>'File','old'=>null,'new'=>$document->name]]);
  return Storage::disk('local')->download($document->file_path,$document->name,['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
