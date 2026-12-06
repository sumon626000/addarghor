<x-filament-panels::page>
    <section class="adda-dashboard-hero" aria-label="{{ __('admin.today_overview') }}">
        <div>
            <p class="adda-dashboard-date">{{ $date }}</p>
            <h2>{{ __('admin.overview') }}</h2>
        </div>
        <a class="adda-hero-action" href="{{ url('/owner/operations') }}">
            {{ __('admin.manage_events') }}
            <x-filament::icon icon="heroicon-o-arrow-up-right" />
        </a>
    </section>

    <section class="adda-dashboard-metrics" aria-label="{{ __('admin.key_metrics') }}">
        @foreach ($metrics as $metric)
            <a class="adda-metric" href="{{ $metric['url'] }}">
                <span class="adda-metric-icon"><x-filament::icon :icon="$metric['icon']" /></span>
                <span class="adda-metric-number">{{ number_format($metric['value']) }}</span>
                <span class="adda-metric-label">{{ $metric['label'] }}</span>
                <x-filament::icon class="adda-metric-link" icon="heroicon-o-arrow-up-right" />
            </a>
        @endforeach
    </section>

    <div class="adda-dashboard-bottom">
        <section class="adda-dashboard-section" aria-labelledby="adda-upcoming">
            <header class="adda-section-heading">
                <h2 id="adda-upcoming">{{ __('admin.upcoming_gatherings') }}</h2>
                <a href="{{ url('/owner/operations') }}">{{ __('admin.all_events') }}</a>
            </header>
            @forelse ($upcoming as $event)
                @php
                    $starts = \Carbon\CarbonImmutable::createFromTimestamp((int) $event->starts_at, 'Asia/Dhaka')->locale(app()->getLocale());
                    $occupied = (int) $event->occupied;
                @endphp
                <article class="adda-event">
                    <div class="adda-event-date"><strong>{{ $starts->day }}</strong><span>{{ $starts->translatedFormat('M') }}</span></div>
                    <div class="adda-event-name">
                        <h3>{{ app()->isLocale('en') ? ($event->title_en ?: $event->title_bn) : $event->title_bn }}</h3>
                        <time datetime="{{ $starts->toAtomString() }}">{{ $starts->translatedFormat('l, H:i') }}</time>
                    </div>
                    <span class="adda-event-capacity">{{ __('admin.booked_capacity', ['occupied' => $occupied, 'capacity' => $event->capacity]) }}</span>
                </article>
            @empty
                <p class="adda-dashboard-empty">{{ __('admin.no_upcoming') }}</p>
            @endforelse
        </section>

        <nav class="adda-dashboard-section" aria-labelledby="adda-shortcuts">
            <header class="adda-section-heading"><h2 id="adda-shortcuts">{{ __('admin.quick_actions') }}</h2></header>
            <a class="adda-shortcut" href="{{ url('/owner/packages') }}"><x-filament::icon icon="heroicon-o-rectangle-stack" /> {{ __('admin.manage_packages') }}</a>
            <a class="adda-shortcut" href="{{ url('/owner/cms') }}"><x-filament::icon icon="heroicon-o-document-text" /> {{ __('admin.edit_website') }}</a>
            <a class="adda-shortcut" href="{{ url('/owner/website-inbox') }}"><x-filament::icon icon="heroicon-o-inbox" /> {{ __('admin.inbox') }}</a>
            <a class="adda-shortcut" href="{{ url('/owner/health') }}"><x-filament::icon icon="heroicon-o-heart" /> {{ __('admin.system_health') }}</a>
        </nav>
    </div>
</x-filament-panels::page>
