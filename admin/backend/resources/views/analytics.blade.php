<x-admin.owner-layout :title="__('admin.reports')" :description="__('admin.reports_description')">
    @php
        $labels = [
            'recent_authenticated_users_approx' => __('admin.recent_active'),
            'entitlement_starts_in_window' => __('admin.entitlement_starts'),
            'registered_accounts_total' => __('admin.total_registered'),
            'active_entitlement_users_now' => __('admin.active_users_now'),
            'expired_account_state_now' => __('admin.expired_users'),
            'bookings_created_in_window' => __('admin.bookings_in_period'),
            'checked_in_among_window_bookings' => __('admin.bookings_checked_in'),
            'paid_book_orders_all_time' => __('admin.paid_book_orders'),
            'paid_book_order_amount_minor_all_time' => __('admin.paid_book_amount'),
            'unique_paid_book_buyers_all_time' => __('admin.unique_book_buyers'),
        ];
    @endphp
    <section class="owner-panel">
        <div class="owner-panel-heading">
            <div><h2>{{ __('admin.date_range') }}</h2><p>{{ __('admin.locale_ui_note') }}</p></div>
            <a class="owner-secondary" href="{{ url('/owner/analytics.csv').'?'.http_build_query(['from' => $from, 'to' => $to]) }}">{{ __('admin.download_csv') }}</a>
        </div>
        <form class="owner-form owner-inline-form" method="get">
            <label>{{ __('admin.from') }} <input type="date" name="from" value="{{ $from }}"></label>
            <label>{{ __('admin.to') }} <input type="date" name="to" value="{{ $to }}"></label>
            <button>{{ __('admin.filter') }}</button>
        </form>
    </section>
    <section class="owner-panel">
        <h2>{{ __('admin.statistics') }}</h2>
        <div class="scroll"><table>
            <thead><tr><th scope="col">{{ __('admin.metric') }}</th><th scope="col">{{ __('admin.count') }}</th></tr></thead>
            <tbody>@foreach ($metrics as $key => $value)
                <tr><td>{{ $labels[$key] ?? $key }}</td><td>{{ number_format($value) }}</td></tr>
            @endforeach</tbody>
        </table></div>
        <p class="owner-note">{{ __('admin.book_amount_note') }}</p>
    </section>
</x-admin.owner-layout>
