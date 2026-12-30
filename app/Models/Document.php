<?php
namespace App\Models;
class Document extends PortalRecord {
    protected $fillable=['title','ref','category','category_other','status','date','uploader_id','activity_id','location','name','ext','file_path','notes','archived'];
    protected $hidden=['file_path'];
    protected function casts(): array { return ['archived'=>'boolean']; }
    public function uploader(){return $this->belongsTo(User::class,'uploader_id');}
    public function activity(){return $this->belongsTo(Activity::class);}
}
