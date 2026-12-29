<?php
namespace App\Http\Controllers;
use App\Models\{AttendanceRecord,AttendanceSession};
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class AttendanceController {
 public function storeSession(Request $r){
  $v=$r->validate(['title'=>'required|string|max:255','activity'=>'nullable|exists:activities,id','date'=>'required|date_format:Y-m-d']);
  $s=AttendanceSession::create(['title'=>$v['title'],'activity_id'=>$v['activity']??null,'date'=>$v['date']]);
  Portal::audit('Created','Attendance',$s->title,$s->id);
  return response()->json(['message'=>'Session created.','id'=>$s->id]);
 }
 public function storeRecord(Request $r,AttendanceSession $session){return $this->persist($r,$session,new AttendanceRecord);}
 public function updateRecord(Request $r,AttendanceSession $session,AttendanceRecord $record){
  abort_unless($record->session_id===$session->id,404);return $this->persist($r,$session,$record);
 }
 private function persist(Request $r,AttendanceSession $s,AttendanceRecord $rec){
  $r->merge(['name'=>trim((string)$r->input('name'))]);
  $v=$r->validate(['name'=>['required','string','max:150',Rule::unique('attendance_records','name')->where('session_id',$s->id)->ignore($rec->id)],'type'=>['required',Rule::in(['Participant','Officer'])],'status'=>['required',Rule::in(['Present','Late','Absent'])],'time'=>'nullable|date_format:H:i']);
  if($v['status']==='Absent')$v['time']=null;
  elseif(empty($v['time']))throw ValidationException::withMessages(['time'=>'Enter a time in for present or late attendees.']);
  $isNew=!$rec->exists;$before=$isNew?[]:$this->snapshot($rec);
  $rec->fill($v+['session_id'=>$s->id])->save();
  $changes=Portal::diff($before,$this->snapshot($rec));
  if($changes)Portal::audit($isNew?'Created':'Edited','Attendance',$rec->name.' ('.$s->title.')',$rec->id,$changes);
 return response()->json(['message'=>'Attendance saved.']);
 }
 private function snapshot(AttendanceRecord $a): array {
  return ['Name'=>$a->name,'Attendee type'=>$a->type,'Status'=>$a->status,'Time in'=>$a->time?substr($a->time,0,5):null];
 }
 public function removeRecord(AttendanceSession $session,AttendanceRecord $record){
  abort_unless($record->session_id===$session->id,404);$changes=Portal::diff($this->snapshot($record),array_fill_keys(array_keys($this->snapshot($record)),null));
  $record->delete();Portal::audit('Removed','Attendance',$record->name.' ('.$session->title.')',$record->id,$changes);
  return response()->json(['message'=>'Attendee removed.']);
 }
}
