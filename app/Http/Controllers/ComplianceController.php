<?php
namespace App\Http\Controllers;
use App\Models\{Activity,ComplianceRequirement};
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class ComplianceController {
 public function store(Request $r){return $this->persist($r,new ComplianceRequirement);}
 public function update(Request $r,ComplianceRequirement $requirement){return $this->persist($r,$requirement);}
 private function persist(Request $r,ComplianceRequirement $c){
  abort_if($c->exists && $c->status==='Submitted',422,'Submitted requirements cannot be edited.');
  $v=$r->validate(['title'=>'required|string|max:255','agency'=>['required',Rule::in(['COA','DILG','City office','Other'])],'due'=>'required|date_format:Y-m-d','officer'=>'required|string|max:255','activity'=>'nullable|exists:activities,id','items'=>'required|string|max:8000']);
  $items=Portal::checklist($v['items'],$c->items??[]);
  if(!$items)throw ValidationException::withMessages(['items'=>'Add at least one checklist item.']);
  $isNew=!$c->exists;$before=$isNew?[]:$this->snapshot($c);
  $data=collect($v)->except(['activity','items'])->all()+['activity_id'=>$v['activity']??null,'items'=>$items];
  $c->fill($data)->save();
  $changes=$isNew?[]:Portal::diff($before,$this->snapshot($c));
  if($isNew || $changes)Portal::audit($isNew?'Created':'Edited','Compliance',$c->title,$c->id,$changes);
  return response()->json(['message'=>'Requirement saved.']);
 }
 private function snapshot(ComplianceRequirement $c): array {
  return ['Title'=>$c->title,'Agency'=>$c->agency,'Due date'=>$c->due,'Responsible officer'=>$c->officer,'Status'=>$c->status,
   'Activity'=>Activity::find($c->activity_id)?->title,'Checklist'=>Portal::checklistText($c->items),
   'Submission date'=>$c->submission,'Proof file'=>$c->proof];
 }
 public function checklist(Request $r,ComplianceRequirement $requirement){
  abort_if($requirement->status==='Submitted',422,'Submitted requirements are locked.');
  $v=$r->validate(['index'=>'required|integer|min:0','done'=>'required|boolean']);$items=$requirement->items;
  abort_unless(isset($items[$v['index']]),404);$was=(bool)$items[$v['index']]['done'];$items[$v['index']]['done']=(bool)$v['done'];$requirement->update(['items'=>$items]);
  $item=$items[$v['index']];
  if($was!==$item['done'])Portal::audit('Edited','Compliance',$requirement->title,$requirement->id,[['field'=>'Checklist: '.$item['text'],'old'=>$was?'Done':'Not done','new'=>$item['done']?'Done':'Not done']]);
 return response()->json(['message'=>'Checklist updated.']);
 }
 public function submit(Request $r,ComplianceRequirement $requirement){
  abort_if($requirement->status==='Submitted',422,'Already submitted.');
  abort_unless(count($requirement->items)>0 && collect($requirement->items)->every(fn($i)=>$i['done']),422,'Complete all checklist items first.');
  $v=$r->validate(['submission'=>'required|date_format:Y-m-d|before_or_equal:today','proof'=>'required|file|mimes:pdf,png,jpg,jpeg|max:15360']);
  $before=$this->snapshot($requirement);
  $file=$r->file('proof');$path=$file->store('submission-proofs','local');
  try{$requirement->update(['submission'=>$v['submission'],'proof'=>mb_substr(basename($file->getClientOriginalName()),0,255),'proof_path'=>$path,'status'=>'Submitted']);}
  catch(\Throwable $e){Storage::disk('local')->delete($path);throw $e;}
  Portal::audit('Submitted','Compliance',$requirement->title,$requirement->id,Portal::diff($before,$this->snapshot($requirement)));
  return response()->json(['message'=>'Submission recorded.']);
 }
 public function proof(ComplianceRequirement $requirement){
  abort_unless($requirement->proof_path && Storage::disk('local')->exists($requirement->proof_path),404);
  Portal::audit('Downloaded','Compliance',$requirement->title,$requirement->id,[['field'=>'File','old'=>null,'new'=>$requirement->proof]]);
  return Storage::disk('local')->download($requirement->proof_path,$requirement->proof,['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
