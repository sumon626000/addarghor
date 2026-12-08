<?php
namespace App\Filament\Resources;
use App\Models\Member;
use App\Admin\InterfaceLabels;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class MemberResource extends Resource {
 protected static ?string $model=Member::class;
 public static function getNavigationLabel(): string {return __('admin.members');}
 public static function getModelLabel(): string {return __('admin.member');}
 public static function getPluralModelLabel(): string {return __('admin.members');}
 public static function getNavigationIcon(): string {return 'heroicon-o-users';}
 public static function getNavigationSort(): ?int {return -1;}
 public static function canAccess(): bool {return auth()->user()?->canAccessPanel(filament()->getCurrentPanel())===true;}
 public static function table(Table $table): Table {return $table->columns([TextColumn::make('id')->label(__('admin.id'))->sortable(),TextColumn::make('nickname')->label(__('admin.nickname'))->searchable(),TextColumn::make('phone')->label(__('admin.phone'))->searchable(),TextColumn::make('account_state')->label(__('admin.account_status'))->badge()->formatStateUsing(InterfaceLabels::state(...)),TextColumn::make('verified')->label(__('admin.verified'))->formatStateUsing(fn ($state) => __($state ? 'admin.yes' : 'admin.no'))])->recordActions([
 Action::make('memberPassword')->label(fn () => app()->getLocale() === 'bn' ? 'লগইন পাসওয়ার্ড সেট' : 'Set login password')
  ->schema([
   TextInput::make('username')->label('Username')->required()->regex('/\A[a-z][a-z0-9_.-]{2,63}\z/'),
   TextInput::make('new_password')->label(fn () => app()->getLocale() === 'bn' ? 'সদস্যের নতুন পাসওয়ার্ড' : 'New member password')->password()->required()->minLength(12)->maxLength(72),
   TextInput::make('reason')->label(__('admin.reason'))->required()->maxLength(500),
   TextInput::make('password')->label(__('admin.admin_password'))->password()->required(),
  ])->requiresConfirmation()->action(function (Member $record, array $data) {
   $admin = auth()->user();
   abort_unless(static::canAccess(), 403);
   \App\Admin\SensitiveAction::verify($admin, $data['password'] ?? null);
   if (strlen($data['new_password']) > 72) {
    throw \Illuminate\Validation\ValidationException::withMessages(['new_password' => 'Use at most 72 bytes.']);
   }
   $hash = \Illuminate\Support\Facades\Hash::make($data['new_password']);
   DB::transaction(function () use ($record, $data, $admin, $hash) {
    $member = Member::query()->lockForUpdate()->findOrFail($record->id);
    abort_unless($member->verified && in_array($member->account_state, ['registered', 'active', 'expired'], true), 403);
    DB::table('adda_member_passwords')->updateOrInsert(['user_id' => $member->id], [
     'username' => $data['username'], 'password_hash' => $hash,
    ]);
    DB::table('adda_sessions')->where('user_id', $member->id)->where('revoked', false)
     ->update(['revoked' => true, 'revoked_at' => time()]);
    DB::table('admin_action_log')->insert([
     'admin_id' => $admin->id, 'member_id' => $member->id, 'action' => 'member_password_set',
     'reason' => $data['reason'], 'before' => '{}', 'after' => '{}', 'created_at' => now(),
    ]);
   }, 3);
  }),
 Action::make('manage')->label(__('admin.account_management'))->schema([TextInput::make('nickname')->label(__('admin.nickname'))->maxLength(80),Select::make('state')->label(__('admin.account_status'))->options(array_combine($states=['registered','active','expired','suspended','banned'],array_map(InterfaceLabels::state(...),$states)))->required(),TextInput::make('reason')->label(__('admin.reason'))->required()->maxLength(500),TextInput::make('password')->label(__('admin.admin_password'))->password()->required()])->fillForm(fn(Member $record)=>['nickname'=>$record->nickname,'state'=>$record->account_state])->requiresConfirmation()->action(function(Member $record,array $data){
  $admin=auth()->user(); abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify($admin,$data['password']??null);
  abort_unless(in_array($data['state'],['registered','active','expired','suspended','banned'],true),422);
  DB::transaction(function()use($record,$data,$admin){$member=Member::query()->lockForUpdate()->findOrFail($record->id);abort_if($member->account_state!==$record->account_state || $member->nickname!==$record->nickname,409);$before=$member->only(['nickname','account_state']);$member->nickname=$data['nickname']??null;$member->account_state=$data['state'];$member->save();if(in_array($data['state'],['suspended','banned'],true))DB::table('adda_sessions')->where('user_id',$member->id)->update(['revoked'=>true]);DB::table('admin_action_log')->insert(['admin_id'=>$admin->id,'member_id'=>$member->id,'action'=>'member_update','reason'=>$data['reason'],'before'=>json_encode($before,JSON_THROW_ON_ERROR),'after'=>json_encode($member->only(['nickname','account_state']),JSON_THROW_ON_ERROR),'created_at'=>now()]);});
 }),Action::make('revoke')->label(__('admin.force_sign_out'))->schema([TextInput::make('reason')->label(__('admin.reason'))->required()->maxLength(500),TextInput::make('password')->label(__('admin.admin_password'))->password()->required()])->requiresConfirmation()->action(function(Member $record,array $data){$admin=auth()->user();abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify($admin,$data['password']??null);DB::transaction(function()use($record,$data,$admin){Member::query()->lockForUpdate()->findOrFail($record->id);$count=DB::table('adda_sessions')->where('user_id',$record->id)->where('revoked',false)->update(['revoked'=>true,'revoked_at'=>time()]);DB::table('admin_action_log')->insert(['admin_id'=>$admin->id,'member_id'=>$record->id,'action'=>'force_logout','reason'=>$data['reason'],'before'=>json_encode(['active_sessions'=>$count]),'after'=>json_encode(['active_sessions'=>0]),'created_at'=>now()]);});})]);}
 public static function getPages(): array {return ['index'=>Pages\ListMembers::route('/')];}
}
