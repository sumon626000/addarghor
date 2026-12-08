<x-admin.owner-layout :title="__('admin.inbox')" :description="__('admin.inbox_description')">
    <div class="owner-work-grid">
        <section class="owner-panel">
            <h2>{{ __('admin.contact_messages') }}</h2>
            <div class="owner-records">
                @forelse ($contacts as $contact)
                    <article class="owner-record">
                        <div class="owner-record-heading"><h3>{{ $contact->email }}</h3><span class="owner-badge">{{ \App\Admin\InterfaceLabels::state($contact->state) }}</span></div>
                        <p>{{ $contact->message }}</p>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_messages') }}</p>
                @endforelse
            </div>
            {{ $contacts->links('components.admin.pagination') }}
        </section>
        <section class="owner-panel">
            <h2>{{ __('admin.deletion_requests') }}</h2>
            <div class="owner-records">
                @forelse ($deletions as $deletion)
                    <article class="owner-record">
                        <div class="owner-record-heading"><h3>{{ __('admin.account_number', ['id' => $deletion->user_id]) }}</h3><span class="owner-badge">{{ \App\Admin\InterfaceLabels::state($deletion->state) }}</span></div>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_requests') }}</p>
                @endforelse
            </div>
        </section>
    </div>
    <section class="owner-panel">
        <h2>{{ app()->isLocale('bn') ? 'পরিচয় পরিবর্তনের আবেদন' : 'Identity change requests' }}</h2>
        @forelse ($identityChanges as $entry)
            <article class="owner-record">
                <h3>{{ __('admin.account_number', ['id' => $entry->user_id]) }} · {{ $entry->kind === 'google' ? 'Google' : (app()->isLocale('bn') ? 'ফোন' : 'Phone') }}</h3>
                <p class="owner-note">{{ \App\Admin\InterfaceLabels::state($entry->state) }}</p>
                @if ($entry->target)<p>{{ $entry->target }}</p>@endif
                @include('components.admin.security-review', ['entry' => $entry, 'kind' => 'identity'])
            </article>
        @empty
            <p class="owner-empty">{{ __('admin.no_requests') }}</p>
        @endforelse
    </section>
</x-admin.owner-layout>
