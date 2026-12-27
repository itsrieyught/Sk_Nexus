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
  $v['requirements']=Portal::checklist($v['requirements']??'', $a->requirements??[]);$a->fill($v)->save();
  Portal::audit('Saved activity: '.$a->title);return response()->json(['message'=>'Activity saved.']);
 }
 public function checklist(Request $r,Activity $activity){
  $v=$r->validate(['index'=>'required|integer|min:0','done'=>'required|boolean']);$items=$activity->requirements;
  abort_unless(isset($items[$v['index']]),404);$items[$v['index']]['done']=(bool)$v['done'];$activity->update(['requirements'=>$items]);
  Portal::audit('Updated activity checklist: '.$activity->title);return response()->json(['message'=>'Checklist updated.']);
 }
}
