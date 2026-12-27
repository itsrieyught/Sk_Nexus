<?php
namespace App\Http\Controllers;
use App\Models\{User,Document,Activity,ComplianceRequirement,AttendanceSession,Expense,AuditLog,NotificationRead};
use Illuminate\Http\Request;
class WorkspaceController {
 public function page(){return view('workspace');}
 public function state(Request $r){
  $u=$r->user(); $chair=$u->role==='Chairperson';
  return response()->json([
   'profile'=>['name'=>$u->name,'role'=>$u->role,'org'=>'SK Barangay Ong Yiu','email'=>$u->email,'id'=>(string)$u->id],
   'docs'=>Document::with('uploader:id,name')->latest('date')->get()->map(fn($d)=>[
    'id'=>$d->id,'title'=>$d->title,'ref'=>$d->ref,'category'=>$d->category,'status'=>$d->status,'date'=>$d->date,
    'uploader'=>$d->uploader->name,'activity'=>$d->activity_id ?? '', 'location'=>$d->location ?? '', 'name'=>$d->name ?? '',
    'ext'=>$d->ext,'notes'=>$d->notes ?? '', 'archived'=>$d->archived
   ]),
   'activities'=>Activity::latest('date')->get(),
   'compliance'=>ComplianceRequirement::orderBy('due')->get()->map(fn($c)=>[
    'id'=>$c->id,'title'=>$c->title,'agency'=>$c->agency,'due'=>$c->due,'officer'=>$c->officer,'status'=>$c->status,
    'activity'=>$c->activity_id ?? '', 'items'=>$c->items,'submission'=>$c->submission ?? '', 'proof'=>$c->proof ?? ''
   ]),
   'attendance'=>AttendanceSession::with('records')->latest('date')->get()->map(fn($s)=>[
    'id'=>$s->id,'title'=>$s->title,'activity'=>$s->activity_id ?? '', 'date'=>$s->date,
    'records'=>$s->records->map(fn($a)=>['id'=>$a->id,'name'=>$a->name,'type'=>$a->type,'status'=>$a->status,'time'=>$a->time?substr($a->time,0,5):''])
   ]),
   'expenses'=>Expense::latest('date')->get()->map(fn($e)=>[
    'id'=>$e->id,'title'=>$e->title,'activity'=>$e->activity_id,'category'=>$e->category,'amount'=>$e->amount,'date'=>$e->date,'receipt'=>$e->receipt ?? ''
   ]),
   // Only the chairperson receives administrative account details and the audit log.
   'users'=>User::orderBy('name')->get()->map(fn($x)=>array_merge(['id'=>(string)$x->id,'name'=>$x->name,'role'=>$x->role,'status'=>$x->active?'Active':'Inactive'],$chair?['email'=>$x->email]:[])),
   'logs'=>$chair?AuditLog::latest()->limit(500)->get()->map(fn($l)=>['id'=>$l->id,'action'=>$l->action,'user'=>$l->user_name,'time'=>$l->created_at->toIso8601String()]):[],
   'read'=>NotificationRead::where('user_id',$u->id)->pluck('requirement_id'),
  ])->header('Cache-Control','no-store');
 }
}
