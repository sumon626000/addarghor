<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Pages\ListAddaRecords;
use App\Models\Adda;
use App\Services\AuditLogger;
use App\Services\MemberNotices;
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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AddaResource extends Resource
{
    protected static ?string $model = Adda::class;

    public static function getNavigationLabel(): string
    {
        return __('community.addas');
    }

    public static function getPluralModelLabel(): string
    {
        return __('community.addas');
    }

    public static function fields(): array
    {
        return [
            TextInput::make('title.bn')->label(__('community.title').' · বাংলা')->required()->maxLength(160),
            TextInput::make('title.en')->label(__('community.title').' · English')->required()->maxLength(160),
            Textarea::make('body.bn')->label(__('community.body').' · বাংলা')->required()->maxLength(8000),
            Textarea::make('body.en')->label(__('community.body').' · English')->required()->maxLength(8000),
            TextInput::make('venue.bn')->label(__('community.venue').' · বাংলা')->required()->maxLength(240),
            TextInput::make('venue.en')->label(__('community.venue').' · English')->required()->maxLength(240),
            DateTimePicker::make('starts_at')->label(__('community.starts_at'))->timezone('Asia/Dhaka')->required(),
            DateTimePicker::make('booking_closes_at')->label(__('community.booking_closes_at'))->timezone('Asia/Dhaka')->required()->beforeOrEqual('starts_at'),
            DateTimePicker::make('ends_at')->label(__('ops.ends_at'))->timezone('Asia/Dhaka')->after('starts_at'),
            TextInput::make('organizer_phone')->label(__('ops.organizer'))->tel()->regex('/\A\+?[0-9 ()-]{5,24}\z/'),
            DateTimePicker::make('cancellation_closes_at')->label(__('community.cancellation_closes_at'))->timezone('Asia/Dhaka')->required()->beforeOrEqual('starts_at'),
            TextInput::make('seats')->label(__('community.seats'))->required()->integer()->minValue(1)->maxValue(100000),
            Toggle::make('night_meal')->label(__('community.night_meal')),
            Select::make('status')->label(__('community.status'))->required()->options(
                collect(['draft', 'open', 'running', 'finished', 'cancelled'])->mapWithKeys(fn (string $value) => [$value => __('community.'.$value)])->all()
            ),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title.'.app()->getLocale())->label(__('community.title'))->limit(60),
            TextColumn::make('starts_at')->label(__('community.starts_at'))->dateTime(timezone: 'Asia/Dhaka')->sortable(),
            TextColumn::make('seats')->label(__('community.seats')),
            TextColumn::make('bookings_count')->label(__('community.reserved'))
                ->counts(['bookings' => fn ($query) => $query->whereNull('cancelled_at')]),
            TextColumn::make('status')->label(__('community.status'))->badge()->formatStateUsing(fn (string $state) => __('community.'.$state)),
        ])->defaultSort('id', 'desc')->recordActions([
            EditAction::make()->schema(static::fields())->using(fn (Adda $record, array $data) => static::saveRecord($data, $record)),
        ]);
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(static::fields())->using(fn (array $data) => static::saveRecord($data));
    }

    private static function saveRecord(array $data, ?Adda $record = null): Adda
    {
        if ($record === null) {
            Gate::authorize('create', Adda::class);
        } else {
            Gate::authorize('update', $record);
        }

        return DB::transaction(function () use ($data, $record): Adda {
            $entry = $record === null ? new Adda : Adda::query()->lockForUpdate()->findOrFail($record->id);
            $before = $entry->getAttributes();
            $entry->fill($data);
            $active = $entry->exists ? $entry->bookings()->whereNull('cancelled_at')->count() : 0;
            $oldStart = $entry->exists ? Carbon::parse($before['starts_at']) : null;
            if ($active > 0 && ($entry->seats < $active ||
                ($entry->isDirty('starts_at') && $oldStart?->copy()->timezone('Asia/Dhaka')->format('Y-m') !== $entry->starts_at->copy()->timezone('Asia/Dhaka')->format('Y-m')))) {
                throw ValidationException::withMessages(['data.seats' => __('community.event_change_invalid')]);
            }
            $entry->save();
            $cancelled = $entry->wasChanged('status') && $entry->status === 'cancelled';
            if ($active > 0 && ($cancelled || $entry->wasChanged(['starts_at', 'venue']))) {
                $key = 'adda-update:'.Str::uuid();
                foreach ($entry->bookings()->whereNull('cancelled_at')->whereNotNull('user_id')->lazyById() as $booking) {
                    app(MemberNotices::class)->record($booking->user_id, $cancelled ? 'adda_cancelled' : 'adda_changed', $key, $entry->id);
                }
            }
            if ($cancelled) {
                $entry->bookings()->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
            }
            app(AuditLogger::class)->record('community.addas_saved', $entry, $before, $entry->getAttributes());

            return $entry;
        });
    }

    public static function getPages(): array
    {
        return ['index' => ListAddaRecords::route('/')];
    }
}
