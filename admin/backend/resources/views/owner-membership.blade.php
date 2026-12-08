<x-admin.owner-layout :title="__('admin.memberships')" :description="__('admin.memberships_description')">
    <section class="owner-panel">
        <h2>{{ __('admin.complimentary') }}</h2>
        <p class="owner-note">{{ __('admin.free_note') }}</p>
        <form class="owner-form owner-inline-form" method="post" action="{{ url('/owner/memberships/grant') }}" autocomplete="off">
            @csrf
            <label>{{ __('admin.member_id') }} <input name="user_id" type="number" min="1" required></label>
            <label>{{ __('admin.confirm_member_id') }} <input name="confirm_id" type="number" min="1" required></label>
            <label>{{ __('admin.packages') }}
                <select name="package_id" required>
                    <option value="">{{ __('admin.select_package') }}</option>
                    @foreach ($packages as $package)
                        <option value="{{ $package->id }}">{{ app()->isLocale('en') ? $package->title_en : $package->title_bn }} · {{ __('admin.duration_days', ['days' => $package->duration_days]) }}</option>
                    @endforeach
                </select>
            </label>
            <x-admin.confirmation-fields />
            <div class="owner-form-actions"><button>{{ __('admin.grant_membership') }}</button></div>
        </form>
    </section>
    @foreach (['membership' => $memberships, 'booking' => $bookings] as $kind => $items)
        <section class="owner-panel">
            <h2>{{ $kind === 'membership' ? __('admin.membership_list') : __('admin.booking_list') }}</h2>
            <div class="owner-records">
                @forelse ($items as $item)
                    <article class="owner-record">
                        <div class="owner-record-heading">
                            <h3>#{{ $item->id }} · {{ __('admin.member') }} #{{ $item->user_id }}</h3>
                            <span class="owner-badge">{{ $kind === 'membership' ? ($item->cancelled ? __('admin.cancelled') : __('admin.package_number', ['id' => $item->package_version])) : \App\Admin\InterfaceLabels::state($item->state) }}</span>
                        </div>
                        @if ($kind === 'membership' ? ! $item->cancelled : $item->state === 'confirmed')
                            <details class="owner-details">
                                <summary>{{ __('admin.cancel') }}</summary>
                                <p class="owner-note">{{ __('admin.no_auto_refund') }}</p>
                                <form class="owner-form owner-inline-form" method="post" action="{{ url('/owner/memberships/'.$kind.'/'.$item->id.'/cancel') }}" autocomplete="off">
                                    @csrf
                                    <label>{{ __('admin.confirm_record_id', ['id' => $item->id]) }} <input type="number" name="confirm_id" required></label>
                                    <x-admin.confirmation-fields />
                                    <div class="owner-form-actions"><button class="owner-danger">{{ __('admin.cancel') }}</button></div>
                                </form>
                            </details>
                        @endif
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_records') }}</p>
                @endforelse
            </div>
            {{ $items->appends(request()->query())->links('components.admin.pagination') }}
        </section>
    @endforeach
    <section class="owner-panel">
        <h2>{{ app()->isLocale('bn') ? 'টিকিট চেক-ইন' : 'Ticket check-in' }}</h2>
        <form method="POST" action="{{ route('owner.booking.check-in') }}" class="owner-form">
            @csrf
            <label>{{ app()->isLocale('bn') ? 'অনুষ্ঠান আইডি' : 'Event ID' }}
                <input name="event_id" type="number" min="1" required>
            </label>
            <label>{{ app()->isLocale('bn') ? 'স্ক্যান করা QR কোড' : 'Scanned QR token' }}
                <input name="ticket_token" required minlength="64" maxlength="64" autocomplete="off">
            </label>
            <x-admin.confirmation-fields />
            <button>{{ app()->isLocale('bn') ? 'চেক-ইন করুন' : 'Check in' }}</button>
        </form>
    </section>
</x-admin.owner-layout>
