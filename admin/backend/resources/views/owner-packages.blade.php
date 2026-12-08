<x-admin.owner-layout :title="__('admin.membership_packages')" :description="__('admin.packages_description')">
    <div class="owner-work-grid">
        <section class="owner-panel" aria-labelledby="packages-heading">
            <div class="owner-panel-heading">
                <div>
                    <h2 id="packages-heading">{{ __('admin.package_list') }}</h2>
                    <p>{{ __('admin.versions_count', ['count' => $packages->total()]) }}</p>
                </div>
                <a class="owner-secondary owner-mobile-action" href="#new-package">{{ __('admin.new_package') }}</a>
            </div>
            <div class="owner-records">
                @forelse ($packages as $package)
                    <article class="owner-record">
                        <div class="owner-record-heading">
                            <div>
                                <h3>{{ app()->isLocale('en') ? $package->title_en : $package->title_bn }}</h3>
                                <p>#{{ $package->id }}</p>
                            </div>
                            <span @class(['owner-badge', 'owner-badge-active' => $package->published])>
                                {{ $package->published ? __('admin.published') : __('admin.draft') }}
                            </span>
                        </div>
                        <dl class="owner-facts">
                            <div><dt>{{ __('admin.price') }}</dt><dd>৳{{ number_format($package->price_minor / 100, 2) }}</dd></div>
                            <div><dt>{{ __('admin.duration') }}</dt><dd>{{ __('admin.duration_days', ['days' => $package->duration_days]) }}</dd></div>
                            <div><dt>{{ __('admin.total_bookings') }}</dt><dd>{{ $package->total_bookings }}</dd></div>
                            <div><dt>{{ __('admin.monthly_limit') }}</dt><dd>{{ $package->monthly_limit }}</dd></div>
                        </dl>
                        <details class="owner-details">
                            <summary>{{ $package->published ? __('admin.unpublish') : __('admin.publish_package') }}</summary>
                            <form class="owner-form" method="post" action="{{ url('/owner/packages/'.$package->id.'/publication') }}" autocomplete="off">
                                @csrf
                                <input type="hidden" name="published" value="{{ $package->published ? 0 : 1 }}">
                                <label>{{ __('admin.confirm_record_id', ['id' => $package->id]) }} <input type="number" name="confirm_id" required></label>
                                <label>{{ __('admin.short_reason') }} <input name="reason" required maxlength="500" autocomplete="off"></label>
                                <label>{{ __('admin.admin_password') }} <input type="password" name="password" required autocomplete="current-password"></label>
                                <div class="owner-form-actions"><button @class(['owner-danger' => $package->published])>{{ $package->published ? __('admin.unpublish') : __('admin.publish') }}</button></div>
                            </form>
                        </details>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_packages') }}</p>
                @endforelse
            </div>
            {{ $packages->links('components.admin.pagination') }}
        </section>

        <section class="owner-panel" id="new-package" aria-labelledby="new-package-heading">
            <div class="owner-panel-heading">
                <div>
                    <h2 id="new-package-heading">{{ __('admin.new_package') }}</h2>
                    <p>{{ __('admin.paisa_hint') }}</p>
                </div>
            </div>
            <form class="owner-form" method="post" action="{{ url('/owner/packages') }}" autocomplete="off">
                @csrf
                <label>{{ __('admin.name_bn') }} <input name="title_bn" value="{{ old('title_bn') }}" required maxlength="255"></label>
                <label>{{ __('admin.name_en') }} <input name="title_en" value="{{ old('title_en') }}" required maxlength="255"></label>
                <div class="owner-form-grid">
                    <label>{{ __('admin.price_paisa') }} <input name="price_minor" type="number" value="{{ old('price_minor') }}" min="0" max="100000000" required></label>
                    <label>{{ app()->isLocale('bn') ? 'কার্ডের স্টাইল' : 'Card style' }}
                        <select name="card_style">
                            @foreach (\App\Membership\PackageCardStyle::cases() as $style)
                                <option value="{{ $style->value }}" @selected(old('card_style', 'classic') === $style->value)>{{ $style->label(app()->getLocale()) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('admin.days_label') }} <input name="duration_days" type="number" value="{{ old('duration_days') }}" min="1" max="3660" required></label>
                    <label>{{ __('admin.total_bookings') }} <input name="total_bookings" type="number" value="{{ old('total_bookings') }}" min="1" max="1000" required></label>
                    <label>{{ __('admin.monthly_bookings') }} <input name="monthly_limit" type="number" value="{{ old('monthly_limit') }}" min="1" max="1000" required></label>
                </div>
                <label>{{ __('admin.reason') }} <input name="reason" value="{{ old('reason') }}" required maxlength="500" autocomplete="off"></label>
                <label>{{ __('admin.admin_password') }} <input type="password" name="password" required autocomplete="current-password"></label>
                <div class="owner-form-actions"><button>{{ __('admin.create_draft') }}</button></div>
            </form>
            <p class="owner-note">{{ __('admin.package_version_note') }}</p>
        </section>
    </div>
</x-admin.owner-layout>
