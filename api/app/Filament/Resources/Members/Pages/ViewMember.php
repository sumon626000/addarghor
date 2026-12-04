<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Services\MemberAdministration;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewMember extends ViewRecord
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('revealPhone')->label(__('members.reveal_phone'))
                ->visible(fn (): bool => $this->getRecord()->phone !== null && Gate::allows('viewFullPhone', $this->getRecord()))
                ->action(function (): void {
                    $phone = app(MemberAdministration::class)->revealPhone(auth()->user(), $this->getRecord());
                    Notification::make()->title(__('members.phone'))->body($phone)->persistent()->send();
                }),
            Action::make('changeStatus')->label(__('members.change_status'))->requiresConfirmation()
                ->visible(fn (): bool => Gate::allows('update', $this->getRecord()))
                ->schema([
                    Select::make('status')->label(__('members.status'))->required()->options([
                        'active' => __('members.status_active'),
                        'suspended' => __('members.status_suspended'),
                        'banned' => __('members.status_banned'),
                    ]),
                    $this->reasonField(),
                ])->action(function (array $data): void {
                    app(MemberAdministration::class)->changeStatus(auth()->user(), $this->getRecord(), $data['status'], $data['reason']);
                    $this->saved();
                }),
            Action::make('adjustAccess')->label(__('members.adjust_access'))->requiresConfirmation()
                ->visible(fn (): bool => Gate::allows('update', $this->getRecord()))
                ->schema([
                    Select::make('direction')->label(__('members.direction'))->required()->options([
                        'extend' => __('members.extend'),
                        'shorten' => __('members.shorten'),
                    ])->disableOptionWhen(fn (string $value): bool => $value === 'shorten' && ! $this->getRecord()->member_access_until?->isFuture()),
                    TextInput::make('days')->label(__('members.days'))->integer()->minValue(1)->maxValue(365)->required(),
                    $this->reasonField(),
                ])->action(function (array $data): void {
                    app(MemberAdministration::class)->adjustAccess(auth()->user(), $this->getRecord(), (int) $data['days'], $data['direction'], $data['reason']);
                    $this->saved();
                }),
            Action::make('forceLogout')->label(__('members.force_logout'))->color('danger')->requiresConfirmation()
                ->visible(fn (): bool => Gate::allows('update', $this->getRecord()))
                ->schema([$this->reasonField()])
                ->action(function (array $data): void {
                    app(MemberAdministration::class)->forceLogout(auth()->user(), $this->getRecord(), $data['reason']);
                    $this->saved();
                }),
        ];
    }

    private function reasonField(): Textarea
    {
        return Textarea::make('reason')->label(__('members.reason'))->required()->maxLength(300);
    }

    private function saved(): void
    {
        $this->getRecord()->refresh();
        Notification::make()->success()->title(__('members.saved'))->send();
    }
}
