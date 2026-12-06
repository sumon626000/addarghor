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
 public static function getNavigationLabel(): string {return __('admin.music');}
 public static function getModelLabel(): string {return __('admin.track');}
 public static function getPluralModelLabel(): string {return __('admin.tracks');}
 public static function getNavigationIcon(): string {return 'heroicon-o-musical-note';}
 protected static ?string $model=MusicTrack::class;
 public static function canAccess(): bool {return auth()->user()?->canAccessPanel(filament()->getCurrentPanel())===true;}
 public static function table(Table $table): Table {return $table->columns([TextColumn::make('title')->label(__('admin.track_title'))->searchable(),TextColumn::make('artist')->label(__('admin.artist')),TextColumn::make('published')->label(__('admin.publishing_status'))->formatStateUsing(fn ($state) => __($state ? 'admin.published' : 'admin.draft')),TextColumn::make('license_until')->label(__('admin.license_until'))])->headerActions([Action::make('register')->label(__('admin.register_track'))->schema([TextInput::make('title')->label(__('admin.track_title'))->required()->maxLength(255),TextInput::make('artist')->label(__('admin.artist'))->required()->maxLength(255),TextInput::make('object_key')->label(__('admin.storage_key'))->required()->maxLength(255),TextInput::make('license_reference')->label(__('admin.license_reference'))->required()->maxLength(255),TextInput::make('license_until')->label(__('admin.license_until'))->integer()->required(),TextInput::make('password')->label(__('admin.admin_password'))->password()->required()])->action(function(array $data){abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify(auth()->user(),$data['password']??null);abort_unless((int)$data['license_until']>time()&&Storage::disk('music_private')->exists($data['object_key']),422);unset($data['password']);MusicTrack::create($data+['published'=>false]);})])->recordActions([Action::make('publication')->label(__('admin.track_publication'))->schema([Toggle::make('published')->label(__('admin.published')),TextInput::make('password')->label(__('admin.admin_password'))->password()->required()])->fillForm(fn(MusicTrack $record)=>['published'=>$record->published])->action(function(MusicTrack $record,array $data){abort_unless(static::canAccess(),403); \App\Admin\SensitiveAction::verify(auth()->user(),$data['password']??null);if($data['published'])abort_unless($record->license_until>time()&&Storage::disk('music_private')->exists($record->object_key),422);$record->update(['published'=>$data['published']]);})]);}
 public static function getPages(): array {return ['index'=>Pages\ListMusicTracks::route('/')];}
}
