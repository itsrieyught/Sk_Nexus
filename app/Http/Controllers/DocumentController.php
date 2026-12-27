<?php
namespace App\Http\Controllers;
use App\Models\Document;
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class DocumentController {
 public function store(Request $r){return $this->persist($r,new Document);}
 public function update(Request $r,Document $document){return $this->persist($r,$document);}
 private function persist(Request $r,Document $d){
  $v=$r->validate([
   'title'=>'required|string|max:255','ref'=>['required','string','max:100',Rule::unique('documents','ref')->ignore($d->id)],
   'category'=>['required',Rule::in(Portal::CATEGORIES)],'status'=>['required',Rule::in(Portal::DOC_STATUSES)],
   'date'=>'required|date_format:Y-m-d','activity'=>'nullable|exists:activities,id','location'=>'nullable|string|max:255','notes'=>'nullable|string|max:5000',
   'file'=>[$d->exists?'nullable':'required','file','mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt','extensions:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt','max:15360']
  ]);
  $data=collect($v)->except(['activity','file'])->all();$data['activity_id']=$v['activity']??null;
  if(!$d->exists) $data['uploader_id']=$r->user()->id;
  $old=$d->file_path; $new=null;
  if($r->hasFile('file')){
   $file=$r->file('file'); $new=$file->store('documents','local');
   $data+=['file_path'=>$new,'name'=>mb_substr(basename($file->getClientOriginalName()),0,255),'ext'=>strtolower($file->getClientOriginalExtension())];
  }
  try{$d->fill($data)->save();}catch(\Throwable $e){if($new)Storage::disk('local')->delete($new);throw $e;}
  if($new && $old)Storage::disk('local')->delete($old);
  Portal::audit('Saved document: '.$d->title);
  return response()->json(['message'=>'Document saved.']);
 }
 public function archive(Request $r,Document $document){
  $v=$r->validate(['archived'=>'required|boolean']);$document->update($v);
  Portal::audit(($document->archived?'Archived ':'Restored ').$document->title);
  return response()->json(['message'=>$document->archived?'Document archived.':'Document restored.']);
 }
 public function preview(Document $document){
  $mime=['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'][$document->ext]??null;
  abort_unless($mime && $document->file_path && Storage::disk('local')->exists($document->file_path),404,'Preview unavailable.');
  return Storage::disk('local')->response($document->file_path,$document->name,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store'],'inline');
 }
 public function download(Document $document){
  abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path),404,'Attachment unavailable.');
  return Storage::disk('local')->download($document->file_path,$document->name,['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
