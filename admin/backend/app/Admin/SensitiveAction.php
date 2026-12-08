<?php
namespace App\Admin;
use App\Models\AdminAccount;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
final class SensitiveAction {
 public static function verify(mixed $admin,mixed $password): void {
  self::verifyRoles($admin,$password,['owner']);
 }
 public static function verifyModerator(mixed $admin,mixed $password): void {
  self::verifyRoles($admin,$password,['owner','moderator']);
 }
 private static function verifyRoles(mixed $admin,mixed $password,array $roles): void {
  abort_unless(config('adda.admin_enabled',false) && $admin instanceof AdminAccount && $admin->enabled && in_array($admin->role,$roles,true),403);
  $key='adda-admin-reauth:'.$admin->getAuthIdentifier();
  abort_if(RateLimiter::tooManyAttempts($key,5),429);
  RateLimiter::hit($key,300);
  $fresh=AdminAccount::query()->find($admin->getAuthIdentifier());
  abort_unless($fresh && $fresh->enabled && in_array($fresh->role,$roles,true) && is_string($password) && strlen($password)<=1024 && Hash::check($password,$fresh->password),403);
  RateLimiter::clear($key);
 }
}
