<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Services\Portal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class AuditLogController {
 private const PER_PAGE=25;
 // Older entries have no section; this value selects them.
 private const EARLIER='Earlier entries';
 public function index(Request $r){
  $page=$this->filtered($r)->paginate(self::PER_PAGE);
  return response()->json([
   'entries'=>collect($page->items())->map->toEntry(),'page'=>$page->currentPage(),'pages'=>$page->lastPage(),'total'=>$page->total(),
   'users'=>AuditLog::query()->whereNotNull('user_id')->selectRaw('user_id, max(user_name) as user_name')->groupBy('user_id')->orderBy('user_name')->get()
    ->map(fn($l)=>['id'=>(string)$l->user_id,'name'=>$l->user_name]),
   'sections'=>[...AuditLog::SECTIONS,self::EARLIER],'actions'=>AuditLog::ACTIONS,
  ])->header('Cache-Control','no-store');
 }
 /** CSV of every entry matching the filters, not just the page on screen. */
 public function export(Request $r){
  $query=$this->filtered($r);
  // Fetch before recording this download, so the file does not list itself.
  $logs=$query->get();
  Portal::audit('Downloaded','Reports','Audit log (CSV)');
  return response()->streamDownload(function()use($logs){
   $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
   $row=fn(array $cells)=>fputcsv($out,array_map(fn($c)=>preg_match('/^[=+\-@\t\r]/',(string)$c)?"'".$c:(string)$c,$cells),',','"','');
   $row(['User','Role','Section','Record','Action','Changes','Date','Time']);
   foreach($logs as $l)$row([$l->user_name,$l->role,$l->section,$l->record_name,$l->action,
    collect($l->details)->map(fn($c)=>$c['field'].': '.($c['old']??'—').' → '.($c['new']??'—'))->implode('; '),
    $l->created_at->format('Y-m-d'),$l->created_at->format('H:i:s')]);
   fclose($out);
  },'sk-nexus-audit-log.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
 }
 /** Other reports are built in the browser, which reports each download here first. */
 public function recordExport(Request $r){
  $names=['docs'=>'Document inventory','compliance'=>'Compliance report','activities'=>'Activity report','attendance'=>'Session attendance','allAttendance'=>'Attendance summary','expenses'=>'Budget report'];
  $v=$r->validate(['kind'=>['required',Rule::in(array_keys($names))]]);
  Portal::audit('Downloaded','Reports',$names[$v['kind']].' (CSV)');
  return response()->json(['message'=>'Report downloaded.']);
 }
 private function filtered(Request $r){
  $v=$r->validate(['q'=>'nullable|string|max:100','user'=>'nullable|integer','section'=>['nullable',Rule::in([...AuditLog::SECTIONS,self::EARLIER])],
   'action'=>['nullable',Rule::in(AuditLog::ACTIONS)],'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','page'=>'nullable|integer|min:1']);
  $query=AuditLog::query()->latest()->orderByDesc('id');
  if($text=$v['q']??null){
   $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$text).'%';
   $query->where(function($q)use($like){foreach(['record_name','user_name','action'] as $column)$q->orWhereRaw($column." like ? escape '!'",[$like]);});
  }
  if($user=$v['user']??null)$query->where('user_id',$user);
  if($section=$v['section']??null)$section===self::EARLIER?$query->whereNull('section'):$query->where('section',$section);
  // Earlier entries hold the verb at the start of their text, e.g. "Archived <title>".
  if($action=$v['action']??null)$query->where(fn($q)=>$q->where('action',$action)->orWhere(fn($old)=>$old->whereNull('section')->where('action','like',$action.' %')));
  if($from=$v['from']??null)$query->whereDate('created_at','>=',$from);
  if($to=$v['to']??null)$query->whereDate('created_at','<=',$to);
  return $query;
 }
}
