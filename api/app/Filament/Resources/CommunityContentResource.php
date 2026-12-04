<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Pages\ListCommunityContentRecords;
use App\Models\CommunityContent;
use App\Services\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CommunityContentResource extends Resource
{
    protected static ?string $model = CommunityContent::class;

    public static function getNavigationLabel(): string
    {
        return __('community.content');
    }

    public static function getPluralModelLabel(): string
    {
        return __('community.content');
    }

    public static function fields(): array
    {
        return [
            TextInput::make('title.bn')->label(__('community.title').' · বাংলা')->required()->maxLength(160),
            TextInput::make('title.en')->label(__('community.title').' · English')->required()->maxLength(160),
            Textarea::make('body.bn')->label(__('community.body').' · বাংলা')->required()->maxLength(8000),
            Textarea::make('body.en')->label(__('community.body').' · English')->required()->maxLength(8000),
            Select::make('kind')->label(__('community.kind'))->required()->options(
                collect(['live', 'question', 'good_work', 'announcement', 'quote'])->mapWithKeys(fn (string $value) => [$value => __('community.'.$value)])->all()
            ),
            TextInput::make('url')->label(__('community.url'))->rule('url:https')->maxLength(2048),
            DateTimePicker::make('starts_at')->label(__('community.starts_at'))->timezone('Asia/Dhaka'),
            DateTimePicker::make('publish_at')->label(__('community.publish_at'))->timezone('Asia/Dhaka'),
            DateTimePicker::make('unpublish_at')->label(__('community.unpublish_at'))->timezone('Asia/Dhaka')->after('publish_at'),
            TextInput::make('target_user_id')->label(__('community.target_user_id'))->integer()->exists('users', 'id'),
            Toggle::make('pinned')->label(__('community.pinned')),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title.'.app()->getLocale())->label(__('community.title'))->limit(60),
            TextColumn::make('kind')->label(__('community.kind'))->formatStateUsing(fn (string $state) => __('community.'.$state)),
            TextColumn::make('publish_at')->label(__('community.publish_at'))->dateTime(timezone: 'Asia/Dhaka')->sortable(),
            TextColumn::make('target_user_id')->label(__('community.target_user_id')),
        ])->defaultSort('id', 'desc')->recordActions([
            EditAction::make()->schema(static::fields())->using(fn (CommunityContent $record, array $data) => static::saveRecord($data, $record)),
        ]);
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(static::fields())->using(fn (array $data) => static::saveRecord($data));
    }

    private static function saveRecord(array $data, ?CommunityContent $record = null): CommunityContent
    {
        if ($record === null) {
            Gate::authorize('create', CommunityContent::class);
        } else {
            Gate::authorize('update', $record);
        }

        return DB::transaction(function () use ($data, $record): CommunityContent {
            $entry = $record === null ? new CommunityContent : CommunityContent::query()->lockForUpdate()->findOrFail($record->id);
            $before = $entry->getAttributes();
            $entry->fill($data);

            $entry->save();

            app(AuditLogger::class)->record('community.content_saved', $entry, $before, $entry->getAttributes());

            return $entry;
        });
    }

    public static function getPages(): array
    {
        return ['index' => ListCommunityContentRecords::route('/')];
    }
}
