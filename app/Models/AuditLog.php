<?php
namespace App\Models;
class AuditLog extends PortalRecord {
 protected $fillable=['action','user_id','user_name'];
}
