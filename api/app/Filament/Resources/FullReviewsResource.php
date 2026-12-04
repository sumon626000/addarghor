<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListFullReviews;
use App\Models\FullReview;
use App\Services\AuditLogger;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class FullReviewsResource extends Resource
{
    protected static ?string $model = FullReview::class;

    public static function getNavigationLabel(): string
    {
        return __('full.review');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(StaffPermission::ModerateMessages->value);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('product_id'), TextColumn::make('rating'), TextColumn::make('body')->limit(140),
            TextColumn::make('approved_at')->dateTime(),
        ])->recordActions([
            Action::make('publish')->label(__('groups.approved'))->requiresConfirmation()->action(fn (FullReview $record) => self::moderate($record, true)),
            Action::make('hide')->label(__('groups.removed'))->requiresConfirmation()->action(fn (FullReview $record) => self::moderate($record, false)),
        ]);
    }

    private static function moderate(FullReview $record, bool $approve): void
    {
        Gate::authorize(StaffPermission::ModerateMessages->value);
        DB::transaction(function () use ($record, $approve): void {
            $record->forceFill(['approved_at' => $approve ? now() : null])->save();
            app(AuditLogger::class)->record('full.review_moderated', $record, after: ['approved' => $approve]);
        });
    }

    public static function getPages(): array
    {
        return ['index' => ListFullReviews::route('/')];
    }
}
