<?php
namespace App\Services;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
class Portal {
 public const ROLES=['Chairperson','Secretary','Treasurer','Kagawad','Budget Monitoring Officer'];
 public const CATEGORIES=['Resolutions','Financial documents','Budget documents','Activity documents','Attendance records','Compliance documents','Submitted documents','Media documentation','Templates','Other'];
 public const DOC_STATUSES=['Draft','Pending','Under review','Submitted'];
 public const ACT_STATUSES=['Planned','Ongoing','Pending documentation','Completed'];
 public static function audit(string $action,string $section,?string $name=null,?string $recordId=null,array $changes=[],?User $actor=null): void {
  $user=$actor ?? Auth::user();
  AuditLog::create([
   'action'=>$action,'section'=>$section,'record_id'=>$recordId,'record_name'=>$name===null?null:mb_substr($name,0,500),
   'details'=>$changes?:null,'user_id'=>$user?->id,'user_name'=>$user?->name ?? 'System','role'=>$user?->role,
  ]);
 }
 /** Compares two ["Label" => value] snapshots. Never put a password or a storage path in a snapshot. */
 public static function diff(array $before,array $after): array {
  $changes=[];
  foreach($after as $field=>$new){
   $old=self::display($before[$field] ?? null);$new=self::display($new);
   if($old!==$new)$changes[]=['field'=>$field,'old'=>$old,'new'=>$new];
  }
  return $changes;
 }
 private static function display(mixed $value): ?string {
  return $value===null || $value===''?null:mb_strimwidth((string)$value,0,1000,'…');
 }
 public static function checklistText(?array $items): string {
  return implode('; ',array_map(fn($i)=>$i['text'].($i['done']?' (done)':''),$items ?? []));
 }
 public static function checklist(?string $text,array $old=[]): array {
  $lines=array_unique(array_filter(array_map('trim',preg_split('/\R/',$text ?? '') ?: []),fn($s)=>$s!==''));
  $existing=collect($old)->keyBy('text');
  return array_values(array_map(fn($line)=>['text'=>mb_substr($line,0,200),'done'=>(bool)($existing->get($line)['done'] ?? false)],array_slice($lines,0,50)));
 }
}
