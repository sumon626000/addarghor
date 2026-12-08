@props(['title', 'description' => null, 'restricted' => false])

@php
    $sections = [
        __('admin.management') => [
            [__('admin.dashboard'), '/admin', 'heroicon-o-home'],
            [__('admin.operations'), '/owner/operations', 'heroicon-o-calendar-days'],
            [__('admin.packages'), '/owner/packages', 'heroicon-o-rectangle-stack'],
            [__('admin.memberships'), '/owner/memberships', 'heroicon-o-ticket'],
            [__('admin.payment_review'), '/owner/payments', 'heroicon-o-banknotes'],
        ],
        __('admin.website_system') => [
            [__('admin.website_content'), '/owner/cms', 'heroicon-o-document-text'],
            [__('admin.inbox'), '/owner/website-inbox', 'heroicon-o-inbox'],
            [__('support.title'), '/owner/support', 'heroicon-o-chat-bubble-left-right'],
            [__('library.title'), '/owner/library', 'heroicon-o-book-open'],
            [__('board.title'), '/owner/community', 'heroicon-o-megaphone'],
            [__('moderation.title'), '/moderation', 'heroicon-o-shield-check'],
            [__('admin.reports'), '/owner/analytics', 'heroicon-o-chart-bar'],
            [__('admin.app_updates'), '/owner/releases', 'heroicon-o-arrow-path'],
            [__('admin.navigation_settings'), '/owner/navigation', 'heroicon-o-bars-3'],
            ...(config('adda.group_chat_enabled') ? [[__('admin.group_chat'), '/owner/groups', 'heroicon-o-user-group']] : []),
            [__('admin.system_health'), '/owner/health', 'heroicon-o-heart'],
        ],
    ];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" class="adda-owner">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} · {{ __('admin.brand') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap">
    <link rel="icon" type="image/png" href="{{ asset('adda-admin-logo.png') }}">
    @include('filament.styles')
    <link rel="stylesheet" href="{{ asset('css/adda-owner.css') }}?v=2{{ '' }}">
</head>
<body>
    <a class="owner-skip" href="#owner-content">{{ __('admin.skip') }}</a>
    <header class="owner-topbar">
        <a class="owner-brand-link" href="{{ $restricted ? route('moderation.index') : url('/admin') }}">@include('filament.brand')</a>
        @include('filament.language')
    </header>
    <div class="owner-shell{{ $restricted ? ' owner-shell-restricted' : '' }}">
        @unless ($restricted)
        <nav class="owner-sidebar" aria-label="{{ __('admin.navigation') }}">
            @foreach ($sections as $label => $items)
                <div class="owner-nav-group">
                    <p>{{ $label }}</p>
                    @foreach ($items as [$name, $path, $icon])
                        <a href="{{ url($path) }}" @if(request()->is(ltrim($path, '/'))) aria-current="page" @endif>
                            <x-filament::icon :icon="$icon" />
                            {{ $name }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        @endunless
        <main id="owner-content" class="owner-main" tabindex="-1">
            <header class="owner-heading">
                <h1>{{ $title }}</h1>
                @if ($description)<p>{{ $description }}</p>@endif
            </header>
            @if (session('status'))
                <p class="owner-notice" role="status">{{ __(session('status')) }}</p>
            @endif
            @if ($errors->any())
                <ul class="owner-notice owner-notice-error" role="alert">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            {{ $slot }}
        </main>
    </div>
</body>
</html>
