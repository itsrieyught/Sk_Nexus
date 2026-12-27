<?php
namespace App\Models;
class AttendanceRecord extends PortalRecord {
 protected $fillable=['session_id','name','type','status','time'];
}
