<?php
namespace App\Filament\Resources;
use App\Models\Member;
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
 public static function canAccess(): bool {return auth()->user()?->canAccessPanel(filament()->getCurrentPanel())===true;}
 public static function table(Table $table): Table {return $table->columns([TextColumn::make('id')->sortable(),TextColumn::make('nickname')->searchable(),TextColumn::make('phone')->searchable(),TextColumn::make('account_state')->badge(),TextColumn::make('verified')])->recordActions([
 Action::make('manage')->label('Account management')->schema([TextInput::make('nickname')->maxLength(80),Select::make('state')->options(['registered'=>'Registered','active'=>'Active','expired'=>'Expired','suspended'=>'Suspended','banned'=>'Banned'])->required(),TextInput::make('reason')->required()->maxLength(500),TextInput::make('password')->password()->required()])->fillForm(fn(Member $record)=>['nickname'=>$record->nickname,'state'=>$record->account_state])->requiresConfirmation()->action(function(Member $record,array $data){
  $admin=auth()->user(); abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify($admin,$data['password']??null);
  abort_unless(in_array($data['state'],['registered','active','expired','suspended','banned'],true),422);
  DB::transaction(function()use($record,$data,$admin){$member=Member::query()->lockForUpdate()->findOrFail($record->id);abort_if($member->account_state!==$record->account_state || $member->nickname!==$record->nickname,409);$before=$member->only(['nickname','account_state']);$member->nickname=$data['nickname']??null;$member->account_state=$data['state'];$member->save();if(in_array($data['state'],['suspended','banned'],true))DB::table('adda_sessions')->where('user_id',$member->id)->update(['revoked'=>true]);DB::table('admin_action_log')->insert(['admin_id'=>$admin->id,'member_id'=>$member->id,'action'=>'member_update','reason'=>$data['reason'],'before'=>json_encode($before,JSON_THROW_ON_ERROR),'after'=>json_encode($member->only(['nickname','account_state']),JSON_THROW_ON_ERROR),'created_at'=>now()]);});
 }),Action::make('revoke')->label('Force logout')->schema([TextInput::make('reason')->required()->maxLength(500),TextInput::make('password')->password()->required()])->requiresConfirmation()->action(function(Member $record,array $data){$admin=auth()->user();abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify($admin,$data['password']??null);DB::transaction(function()use($record,$data,$admin){Member::query()->lockForUpdate()->findOrFail($record->id);$count=DB::table('adda_sessions')->where('user_id',$record->id)->where('revoked',false)->update(['revoked'=>true]);DB::table('admin_action_log')->insert(['admin_id'=>$admin->id,'member_id'=>$record->id,'action'=>'force_logout','reason'=>$data['reason'],'before'=>json_encode(['active_sessions'=>$count]),'after'=>json_encode(['active_sessions'=>0]),'created_at'=>now()]);});})]);}
 public static function getPages(): array {return ['index'=>Pages\ListMembers::route('/')];}
}
