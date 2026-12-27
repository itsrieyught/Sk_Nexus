<?php
namespace App\Models;
class Activity extends PortalRecord {
 protected $fillable=['title','date','venue','officer','status','target','budget','requirements'];
 protected function casts(): array {return ['requirements'=>'array','target'=>'integer','budget'=>'decimal:2'];}
}
