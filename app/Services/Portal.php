<?php
namespace App\Services;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
class Portal {
 public const ROLES=['Chairperson','Secretary','Treasurer','Kagawad','Budget Monitoring Officer'];
 public const CATEGORIES=['Resolutions','Financial documents','Budget documents','Activity documents','Attendance records','Compliance documents','Submitted documents','Media documentation','Templates'];
 public const DOC_STATUSES=['Draft','Pending','Under review','Submitted'];
 public const ACT_STATUSES=['Planned','Ongoing','Pending documentation','Completed'];
 public static function audit(string $action): void {
  $user=Auth::user();
  AuditLog::create(['action'=>mb_substr($action,0,500),'user_id'=>$user?->id,'user_name'=>$user?->name ?? 'System']);
 }
 public static function checklist(?string $text,array $old=[]): array {
  $lines=array_unique(array_filter(array_map('trim',preg_split('/\R/',$text ?? '') ?: []),fn($s)=>$s!==''));
  $existing=collect($old)->keyBy('text');
  return array_values(array_map(fn($line)=>['text'=>mb_substr($line,0,200),'done'=>(bool)($existing->get($line)['done'] ?? false)],array_slice($lines,0,50)));
 }
}
