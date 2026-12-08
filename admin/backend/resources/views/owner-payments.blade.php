<x-admin.owner-layout :title="__('admin.payment_review')" :description="__('admin.payment_description')">
    <section class="owner-panel">
        <h2>{{ __('admin.invoice_verification') }}</h2>
        <p class="owner-note">{{ __('admin.invoice_hint') }}</p>
        <form class="owner-form owner-inline-form" method="post" action="{{ url('/owner/payments/requeue') }}" autocomplete="off">
            @csrf
            <label>{{ __('admin.invoice_id') }} <input name="invoice" required maxlength="128" pattern="[A-Za-z0-9_\-]+"></label>
            <x-admin.confirmation-fields />
            <div class="owner-form-actions"><button>{{ __('admin.send_verification') }}</button></div>
        </form>
    </section>
    <div class="owner-work-grid owner-panel-stack">
        <section class="owner-panel">
            <h2>{{ __('admin.membership_orders') }}</h2>
            <form class="owner-form owner-inline-form" method="get">
                <label>{{ app()->isLocale('bn') ? 'অর্ডার বা ইনভয়েস আইডি' : 'Order or invoice ID' }}
                    <input name="reference" maxlength="128" value="{{ $filters['reference'] ?? '' }}">
                </label>
                <label>{{ app()->isLocale('bn') ? 'অবস্থা' : 'Status' }}
                    <select name="state">
                        <option value="">{{ app()->isLocale('bn') ? 'সব' : 'All' }}</option>
                        @foreach (['awaiting_checkout','pending','unknown','manual_review','paid','failed','cancelled'] as $state)
                            <option value="{{ $state }}" @selected(($filters['state'] ?? null) === $state)>{{ \App\Admin\InterfaceLabels::state($state) }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="owner-form-actions"><button>{{ __('support.filter') }}</button></div>
            </form>
            <div class="owner-records">
                @forelse ($orders as $order)
                    <article class="owner-record">
                        <div class="owner-record-heading">
                            <h3>৳{{ number_format($order->amount_minor / 100, 2) }}</h3>
                            <span class="owner-badge">{{ \App\Admin\InterfaceLabels::state($order->state) }}</span>
                        </div>
                        <p>{{ __('admin.order_member', ['order' => $order->id, 'member' => $order->user_id]) }}</p>
                        <p class="owner-note">{{ __('admin.invoice') }} {{ $order->provider_invoice ?? __('admin.invoice_missing') }} · {{ $order->created_at }}</p>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_orders') }}</p>
                @endforelse
            </div>
            {{ $orders->links('components.admin.pagination') }}
        </section>
        <section class="owner-panel">
            <h2>{{ __('admin.verification_queue') }}</h2>
            <div class="owner-records">
                @forelse ($recovery as $record)
                    <article class="owner-record">
                        <div class="owner-record-heading"><h3>{{ $record->invoice }}</h3><span class="owner-badge">{{ \App\Admin\InterfaceLabels::state($record->state) }}</span></div>
                        <p class="owner-note">{{ __('admin.attempts', ['count' => $record->attempts]) }} · {{ $record->updated_at }}</p>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_invoices') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</x-admin.owner-layout>
