<?php
namespace App\Models;
class AuditLog extends PortalRecord {
 public const ACTIONS=['Uploaded','Created','Edited','Archived','Restored','Removed','Submitted','Downloaded','Signed in','Signed out'];
 public const SECTIONS=['Documents','Activities','Compliance','Attendance','Budget','Reports','User management','Profile','Authentication'];
 // "changes" is reserved by Eloquent, so old/new values live in "details".
 protected $fillable=['action','section','record_id','record_name','details','role','user_id','user_name'];
 protected function casts(): array {return ['details'=>'array'];}
 public function newEloquentBuilder($query){return new AuditLogBuilder($query);}
 public function toEntry(): array {
  return ['id'=>$this->id,'action'=>$this->action,'section'=>$this->section,'record'=>$this->record_name,
   'changes'=>$this->details ?? [],'user'=>$this->user_name,'role'=>$this->role,'time'=>$this->created_at->toIso8601String()];
 }
}
