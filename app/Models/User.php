<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
    protected $fillable=['name','email','password','role','active'];
    protected $hidden=['password','remember_token','picture'];
    protected function casts(): array { return ['active'=>'boolean','password'=>'hashed']; }
}
