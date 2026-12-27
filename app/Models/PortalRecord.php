<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
abstract class PortalRecord extends Model {
    use HasUlids;
    public $incrementing=false;
    protected $keyType='string';
}
