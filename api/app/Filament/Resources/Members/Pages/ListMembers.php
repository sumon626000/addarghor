<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Models\User;
use App\Services\MemberAdministration;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListMembers extends ListRecords
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addMember')->label(__('members.add'))
                ->visible(fn (): bool => Gate::allows('create', User::class))
                ->schema([
                    TextInput::make('name')->label(__('members.name'))->required()->maxLength(80),
                    TextInput::make('phone')->label(__('members.phone'))->tel()->required()
                        ->regex('/\A(?:\+88)?01[3-9][0-9]{8}\z/'),
                    Select::make('locale')->label(__('members.language'))->required()->default('bn')
                        ->options(['bn' => 'বাংলা', 'en' => 'English']),
                ])
                ->action(function (Action $action, array $data): void {
                    try {
                        app(MemberAdministration::class)->add(auth()->user(), $data);
                    } catch (UniqueConstraintViolationException) {
                        Notification::make()->danger()->title(__('members.duplicate'))->send();
                        $action->halt();
                    }

                    Notification::make()->success()->title(__('members.added'))->send();
                }),
            Action::make('exportMembers')->label(__('members.export'))->requiresConfirmation()
                ->visible(fn (): bool => Gate::allows('exportMembers', User::class))
                ->action(fn (): StreamedResponse => app(MemberAdministration::class)->export(auth()->user())),
        ];
    }
}
