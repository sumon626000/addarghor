<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
class AdminAccount extends Authenticatable implements FilamentUser {
 protected $fillable=['name','email','password','role','enabled'];
 protected $hidden=['password','remember_token'];
 protected $casts=['enabled'=>'boolean','password'=>'hashed'];
 public function canAccessPanel(Panel $panel): bool {return config('adda.admin_enabled',false) && $panel->getId()==='admin' && $this->enabled && $this->role==='owner';}
}
