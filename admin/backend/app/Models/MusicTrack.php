<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MusicTrack extends Model {
 protected $fillable=['title','artist','object_key','license_reference','license_until','published'];
 protected $casts=['published'=>'boolean','license_until'=>'integer'];
}
