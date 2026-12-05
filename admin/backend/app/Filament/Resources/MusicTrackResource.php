<?php
namespace App\Filament\Resources;
use App\Models\MusicTrack;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
class MusicTrackResource extends Resource {
 protected static ?string $model=MusicTrack::class;
 public static function canAccess(): bool {return auth()->user()?->canAccessPanel(filament()->getCurrentPanel())===true;}
 public static function table(Table $table): Table {return $table->columns([TextColumn::make('title')->searchable(),TextColumn::make('artist'),TextColumn::make('published'),TextColumn::make('license_until')])->headerActions([Action::make('register')->schema([TextInput::make('title')->required()->maxLength(255),TextInput::make('artist')->required()->maxLength(255),TextInput::make('object_key')->required()->maxLength(255),TextInput::make('license_reference')->required()->maxLength(255),TextInput::make('license_until')->integer()->required(),TextInput::make('password')->password()->required()])->action(function(array $data){abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify(auth()->user(),$data['password']??null);abort_unless((int)$data['license_until']>time()&&Storage::disk('music_private')->exists($data['object_key']),422);unset($data['password']);MusicTrack::create($data+['published'=>false]);})])->recordActions([Action::make('publication')->schema([Toggle::make('published'),TextInput::make('password')->password()->required()])->fillForm(fn(MusicTrack $record)=>['published'=>$record->published])->action(function(MusicTrack $record,array $data){abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify(auth()->user(),$data['password']??null);if($data['published'])abort_unless($record->license_until>time()&&Storage::disk('music_private')->exists($record->object_key),422);$record->update(['published'=>$data['published']]);})]);}
 public static function getPages(): array {return ['index'=>Pages\ListMusicTracks::route('/')];}
}
