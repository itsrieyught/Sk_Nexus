<?php
namespace App\Models;
class AttendanceSession extends PortalRecord {
 protected $fillable=['title','activity_id','date'];
 public function records(){return $this->hasMany(AttendanceRecord::class,'session_id');}
}
