<?php
namespace App\Http\Controllers;
use App\Models\Activity;
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ActivityController {
 public function store(Request $r){return $this->persist($r,new Activity);}
 public function update(Request $r,Activity $activity){return $this->persist($r,$activity);}
 private function persist(Request $r,Activity $a){
  $v=$r->validate(['title'=>'required|string|max:255','date'=>'required|date_format:Y-m-d','venue'=>'required|string|max:255','officer'=>'required|string|max:255','status'=>['required',Rule::in(Portal::ACT_STATUSES)],'target'=>'required|integer|min:0|max:100000','budget'=>'required|numeric|min:0|max:9999999999','requirements'=>'nullable|string|max:8000']);
  $isNew=!$a->exists;$before=$isNew?[]:$this->snapshot($a);
  $v['requirements']=Portal::checklist($v['requirements']??'', $a->requirements??[]);$a->fill($v)->save();

  $changes=$isNew?[]:Portal::diff($before,$this->snapshot($a));
  if($isNew || $changes)Portal::audit($isNew?'Created':'Edited','Activities',$a->title,$a->id,$changes);
  return response()->json(['message'=>'Activity saved.']);
 }
 private function snapshot(Activity $a): array {
  return ['Title'=>$a->title,'Date'=>$a->date,'Venue'=>$a->venue,'Responsible officer'=>$a->officer,'Status'=>$a->status,
   'Target participants'=>$a->target,'Budget'=>$a->budget,'Checklist'=>Portal::checklistText($a->requirements)];
 }
 public function checklist(Request $r,Activity $activity){
  $v=$r->validate(['index'=>'required|integer|min:0','done'=>'required|boolean']);$items=$activity->requirements;
  abort_unless(isset($items[$v['index']]),404);$was=(bool)$items[$v['index']]['done'];$items[$v['index']]['done']=(bool)$v['done'];$activity->update(['requirements'=>$items]);
  $item=$items[$v['index']];
  if($was!==$item['done'])Portal::audit('Edited','Activities',$activity->title,$activity->id,[['field'=>'Checklist: '.$item['text'],'old'=>$was?'Done':'Not done','new'=>$item['done']?'Done':'Not done']]);
 return response()->json(['message'=>'Checklist updated.']);
 }
}
