<?php
namespace App\Models;
class Expense extends PortalRecord {
 protected $fillable=['title','activity_id','category','amount','date','receipt','receipt_path'];
 protected $hidden=['receipt_path'];
 protected function casts(): array {return ['amount'=>'decimal:2'];}
}
