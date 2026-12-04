<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListHelpArticles;
use App\Models\HelpArticle;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class HelpArticlesResource extends Resource
{
    protected static ?string $model = HelpArticle::class;

    public static function canViewAny(): bool
    {
        return Gate::allows(StaffPermission::ManageSettings->value);
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny() && $record->published_at === null;
    }

    public static function getNavigationLabel(): string
    {
        return __('part14.HelpArticles');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    private static function fields(): array
    {
        return [
            TextInput::make('title.bn')->label(__('part14.title').' · বাংলা')->required()->maxLength(160),
            TextInput::make('title.en')->label(__('part14.title').' · English')->required()->maxLength(160),
            Select::make('kind')->label(__('part14.kind'))->required()->options(['policy' => __('part14.policy'), 'faq' => __('part14.faq')]),
            TextInput::make('code')->label(__('part14.code'))->required()->regex('/\A[a-z][a-z0-9_]{1,58}\z/')->maxLength(60)
                ->helperText(implode(', ', HelpArticle::POLICIES)),
            TextInput::make('version')->label(__('part14.version'))->required()->integer()->minValue(1),
            TextInput::make('category')->label(__('part14.category'))->maxLength(60),
            Textarea::make('body.bn')->label(__('part14.body').' · বাংলা')->required()->maxLength(40000),
            Textarea::make('body.en')->label(__('part14.body').' · English')->required()->maxLength(40000),
            Toggle::make('requires_consent')->label(__('part14.consent')),
            DateTimePicker::make('published_at')->label(__('part14.published_at'))->timezone('Asia/Dhaka'),
        ];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::saveRecord($data));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('kind')->label(__('part14.kind')),
            TextColumn::make('code')->label(__('part14.code')),
            TextColumn::make('version')->label(__('part14.version')),
            TextColumn::make('published_at')->label(__('part14.published_at')),
        ])->defaultSort('id', 'desc')->recordActions([
            EditAction::make()->schema(self::fields())->using(fn (HelpArticle $record, array $data) => self::saveRecord($data, $record)),

        ]);
    }

    private static function saveRecord(array $data, ?HelpArticle $record = null): HelpArticle
    {
        abort_unless($record === null ? self::canCreate() : self::canEdit($record), 403);

        return DB::transaction(function () use ($data, $record): HelpArticle {
            $current = $record === null ? new HelpArticle : HelpArticle::query()->lockForUpdate()->findOrFail($record->id);
            abort_if($record !== null && ! self::canEdit($current), 403);
            $before = $current->getAttributes();
            if ($data['kind'] === 'policy') {
                abort_unless(in_array($data['code'], HelpArticle::POLICIES, true), 422);
            } else {
                $data['requires_consent'] = false;
            }

            $current->fill($data)->save();

            app(AuditLogger::class)->record('HelpArticles.saved', $current, $before, $current->getAttributes());

            return $current;
        });
    }

    public static function getPages(): array
    {
        return ['index' => ListHelpArticles::route('/')];
    }
}
