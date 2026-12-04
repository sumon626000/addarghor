<?php

namespace App\Filament\Pages;

use App\Enums\StaffPermission;
use App\Services\DemoMembers;
use App\Services\MemberNotices;
use App\Services\PublicConfiguration;
use Filament\Actions\Action;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class AppSettings extends Page
{
    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.pages.app-settings';

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows(StaffPermission::ManageSettings->value);
    }

    public static function getNavigationLabel(): string|Htmlable
    {
        return __('settings.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('settings.title');
    }

    public function mount(PublicConfiguration $configuration): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $configuration->formData();

        foreach ($data['flag_overrides'] ?? [] as $key => $value) {
            if (is_bool($value)) {
                $data['flag_overrides'][$key] = $value ? 'on' : 'off';
            }
        }

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('settings.company'))->columns(2)->schema([
                TextInput::make('company.name')->label(__('settings.name'))->maxLength(120),
                TextInput::make('company.address')->label(__('settings.address'))->maxLength(300),
                TextInput::make('company.email')->label(__('settings.email'))->email()->maxLength(254),
                TextInput::make('company.phone')->label(__('settings.phone'))->tel()->maxLength(30),
            ]),
            Section::make(__('settings.launch'))->columns(2)->schema([
                Select::make('launch_profile')->label(__('settings.profile'))
                    ->options(['CLIENT' => 'CLIENT', 'FULL' => 'FULL'])->required(),
                Toggle::make('demo_badge')->label(__('settings.demo_badge')),
            ]),
            Section::make(__('settings.flags'))->description(__('settings.inherit_hint'))
                ->columns(3)->schema($this->flagFields()),
            Section::make(__('settings.maintenance'))->columns(2)->schema([
                Toggle::make('maintenance.enabled')->label(__('settings.enabled')),
                TextInput::make('maintenance.message_bn')->label(__('settings.message_bn'))->maxLength(300),
                TextInput::make('maintenance.message_en')->label(__('settings.message_en'))->maxLength(300),
            ]),
            Section::make(__('settings.texts'))->columns(2)->schema([
                KeyValue::make('texts.bn')->label(__('settings.message_bn'))->rules(['array', 'max:50']),
                KeyValue::make('texts.en')->label(__('settings.message_en'))->rules(['array', 'max:50']),
            ]),
            Section::make(__('community.content'))->schema([
                Select::make('home_sections')->label(__('community.home_sections'))->multiple()->reorderable()
                    ->options(collect(PublicConfiguration::HOME_SECTIONS)->mapWithKeys(
                        fn (string $section) => [$section => __('community.'.$section)]
                    )->all()),
            ]),
            Section::make(__('community.notice_templates'))->collapsed()->columns(2)
                ->schema(collect(MemberNotices::KINDS)->flatMap(fn (string $kind) => [
                    TextInput::make('notice_templates.'.$kind.'.bn')->label(__('notices.'.$kind).' · বাংলা')->maxLength(120),
                    TextInput::make('notice_templates.'.$kind.'.en')->label(__('notices.'.$kind).' · English')->maxLength(120),
                ])->all()),
            Section::make(__('ops.automation'))->collapsed()->columns(2)->schema([
                Toggle::make('automation.cleanup')->label(__('ops.cleanup'))->default(true),
                Toggle::make('automation.payment_recheck')->label(__('payments.verify'))->default(true),
                Toggle::make('automation.membership_reminders')->label(__('notices.membership_expiry'))->default(true),
                Toggle::make('automation.community_notices')->label(__('community.announcement'))->default(true),
                Toggle::make('automation.chat_retention')->label(__('groups.retention'))->default(true),
                Toggle::make('automation.backup')->label(__('ops.backup')),
                Toggle::make('automation.reports')->label(__('ops.reports')),
                Toggle::make('automation.updates')->label(__('ops.releases')),
            ]),
            Section::make(__('groups.chat_rules'))->collapsed()->columns(2)->schema([
                Toggle::make('chat_rules.links')->label(__('groups.filter_links')),
                Toggle::make('chat_rules.phones')->label(__('groups.filter_phone')),
                Toggle::make('chat_rules.words')->label(__('groups.filter_words')),
                Textarea::make('chat_rules.banned_words')->label(__('groups.banned_words'))->maxLength(6000),
                TextInput::make('chat_rules.request_limit')->label(__('groups.request_limit'))->integer()->minValue(1)->maxValue(40)->default(10),
                TextInput::make('chat_rules.retention_months')->label(__('groups.retention'))->integer()->minValue(1)->maxValue(36)->default(12),
            ]),
        ]);
    }

    public function save(PublicConfiguration $configuration): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        Validator::make(['data' => $data], [
            'data.texts.*.*' => ['nullable', 'string', 'max:300'],
            'data.home_sections' => ['array', 'max:7'],
            'data.home_sections.*' => ['distinct', 'in:'.implode(',', PublicConfiguration::HOME_SECTIONS)],
            'data.notice_templates.*.*' => ['nullable', 'string', 'max:120'],
        ])->validate();

        foreach (PublicConfiguration::CLIENT_FLAGS as $key => $default) {
            $value = $data['flag_overrides'][$key] ?? null;
            if ($value === null || $value === '') {
                unset($data['flag_overrides'][$key]);

                continue;
            }
            if (is_bool($default)) {
                $data['flag_overrides'][$key] = $value === 'on';
            } elseif (is_int($default)) {
                $data['flag_overrides'][$key] = (int) $value;
            }
        }

        $configuration->save(auth()->user(), $data);
        Notification::make()->success()->title(__('settings.saved'))->send();
    }

    protected function getHeaderActions(): array
    {
        if (! app(DemoMembers::class)->available()) {
            return [];
        }

        return [
            Action::make('seedDemo')->label(__('settings.seed'))->requiresConfirmation()
                ->action(fn () => $this->changeDemoData(remove: false)),
            Action::make('removeDemo')->label(__('settings.remove'))->color('danger')->requiresConfirmation()
                ->action(fn () => $this->changeDemoData(remove: true)),
        ];
    }

    private function changeDemoData(bool $remove): void
    {
        abort_unless(static::canAccess(), 403);
        $demo = app(DemoMembers::class);
        $count = $remove ? $demo->remove() : $demo->seed();
        Notification::make()->success()->title(__($remove ? 'settings.removed' : 'settings.seeded', [
            'count' => $count,
        ]))->send();
    }

    private function flagFields(): array
    {
        $fields = [];
        foreach (array_keys(PublicConfiguration::CLIENT_FLAGS) as $key) {
            $path = 'flag_overrides.'.$key;
            $label = __('settings.flag_labels.'.$key);
            $fields[] = match ($key) {
                'min_age' => TextInput::make($path)->label($label)->integer()->minValue(13)->maxValue(99),
                'auth_method' => Select::make($path)->label($label)->options([
                    'mobile_otp' => __('settings.mobile_otp'), 'email_otp' => __('settings.email_otp'),
                ])->placeholder(__('settings.inherit')),
                'nav_style' => Select::make($path)->label($label)->options([
                    'six_tabs' => __('settings.six_tabs'), 'five_tabs_profile_top' => __('settings.five_tabs'),
                ])->placeholder(__('settings.inherit')),
                default => Select::make($path)->label($label)->options([
                    'on' => __('settings.enabled'), 'off' => __('settings.disabled'),
                ])->placeholder(__('settings.inherit')),
            };
        }

        return $fields;
    }
}
