<?php
namespace App\Models;
class ComplianceRequirement extends PortalRecord {
 protected $fillable=['title','agency','due','officer','status','activity_id','items','submission','proof','proof_path'];
 protected $hidden=['proof_path'];
 protected function casts(): array {return ['items'=>'array'];}
}
