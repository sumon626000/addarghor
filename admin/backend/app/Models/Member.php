<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Member extends Model {protected $table='adda_users';public $timestamps=false;protected $guarded=['id','firebase_uid','phone','verified','account_state'];}
