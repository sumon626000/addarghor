<x-admin.owner-layout :title="__('admin.operations')" :description="__('admin.operations_description')">
    <div class="owner-work-grid">
        <section class="owner-panel">
            <h2>{{ __('admin.event_list') }}</h2>
            <div class="owner-records">
                @forelse ($events as $event)
                    <article class="owner-record">
                        <div class="owner-record-heading">
                            <div><h3>{{ app()->isLocale('en') ? $event->title_en : $event->title_bn }}</h3><p>{{ __('admin.seats', ['count' => $event->capacity]) }} · #{{ $event->id }}</p></div>
                            <span @class(['owner-badge', 'owner-badge-active' => $event->state === 'published'])>{{ $event->state === 'published' ? __('admin.published') : \App\Admin\InterfaceLabels::state($event->state) }}</span>
                        </div>
                        @if ($event->state === 'draft')
                            <details class="owner-details">
                                <summary>{{ __('admin.publish') }}</summary>
                                <form class="owner-form" method="post" action="{{ url('/owner/operations/events/'.$event->id.'/publish') }}" autocomplete="off">
                                    @csrf
                                    <x-admin.confirmation-fields />
                                    <div class="owner-form-actions"><button>{{ __('admin.publish_event') }}</button></div>
                                </form>
                            </details>
                        @endif
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_events') }}</p>
                @endforelse
            </div>
            {{ $events->appends(request()->query())->links('components.admin.pagination') }}
        </section>
        <section class="owner-panel">
            <h2>{{ __('admin.new_event') }}</h2>
            <form class="owner-form" method="post" action="{{ url('/owner/operations/events') }}" autocomplete="off">
                @csrf
                <label>{{ __('admin.title_bn') }} <input name="title_bn" required maxlength="255"></label>
                <label>{{ __('admin.title_en') }} <input name="title_en" required maxlength="255"></label>
                <label>{{ __('admin.starts_at') }} <input name="starts_at" type="number" required></label>
                <label>{{ __('admin.capacity') }} <input name="capacity" type="number" min="1" max="5000" required></label>
                <x-admin.confirmation-fields />
                <div class="owner-form-actions"><button>{{ __('admin.create_draft') }}</button></div>
            </form>
        </section>
    </div>

    <div class="owner-work-grid owner-panel-stack">
        <section class="owner-panel">
            <h2>{{ __('admin.faq') }}</h2>
            <div class="owner-records">
                @forelse ($faq as $question)
                    <article class="owner-record">
                        <div class="owner-record-heading">
                            <h3>{{ app()->isLocale('en') ? $question->question_en : $question->question_bn }}</h3>
                            <span @class(['owner-badge', 'owner-badge-active' => $question->published])>{{ $question->published ? __('admin.published') : __('admin.draft') }}</span>
                        </div>
                        <details class="owner-details">
                            <summary>{{ $question->published ? __('admin.unpublish') : __('admin.publish') }}</summary>
                            <form class="owner-form" method="post" action="{{ url('/owner/operations/faq/'.$question->id.'/publication') }}" autocomplete="off">
                                @csrf
                                <input type="hidden" name="published" value="{{ $question->published ? 0 : 1 }}">
                                <x-admin.confirmation-fields />
                                <div class="owner-form-actions"><button @class(['owner-danger' => $question->published])>{{ $question->published ? __('admin.unpublish') : __('admin.publish') }}</button></div>
                            </form>
                        </details>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('admin.no_questions') }}</p>
                @endforelse
            </div>
            {{ $faq->appends(request()->query())->links('components.admin.pagination') }}
        </section>
        <section class="owner-panel">
            <h2>{{ __('admin.new_question') }}</h2>
            <form class="owner-form" method="post" action="{{ url('/owner/operations/faq') }}" autocomplete="off">
                @csrf
                <label>{{ __('admin.question_bn') }} <input name="question_bn" required maxlength="255"></label>
                <label>{{ __('admin.question_en') }} <input name="question_en" required maxlength="255"></label>
                <label>{{ __('admin.answer_bn') }} <textarea name="answer_bn" required maxlength="10000"></textarea></label>
                <label>{{ __('admin.answer_en') }} <textarea name="answer_en" required maxlength="10000"></textarea></label>
                <x-admin.confirmation-fields />
                <div class="owner-form-actions"><button>{{ __('admin.create_faq_draft') }}</button></div>
            </form>
        </section>
    </div>

    <div class="owner-work-grid owner-panel-stack">
        <section class="owner-panel">
            <h2>{{ __('admin.recent_memberships') }}</h2>
            <div class="scroll"><table>
                <thead><tr><th scope="col">{{ __('admin.id') }}</th><th scope="col">{{ __('admin.member') }}</th><th scope="col">{{ __('admin.packages') }}</th><th scope="col">{{ __('admin.end_date') }}</th><th scope="col">{{ __('admin.cancelled') }}</th></tr></thead>
                <tbody>@foreach ($memberships as $membership)
                    <tr><td>{{ $membership->id }}</td><td>{{ $membership->user_id }}</td><td>{{ $membership->package_version }}</td><td>{{ \Carbon\CarbonImmutable::createFromTimestamp($membership->ends_at, 'Asia/Dhaka')->format('d/m/Y') }}</td><td>{{ $membership->cancelled ? __('admin.yes') : __('admin.no') }}</td></tr>
                @endforeach</tbody>
            </table></div>
            {{ $memberships->appends(request()->query())->links('components.admin.pagination') }}
        </section>
        <section class="owner-panel">
            <h2>{{ __('admin.recent_bookings') }}</h2>
            <div class="scroll"><table>
                <thead><tr><th scope="col">{{ __('admin.id') }}</th><th scope="col">{{ __('admin.member') }}</th><th scope="col">{{ __('admin.event') }}</th><th scope="col">{{ __('admin.status') }}</th></tr></thead>
                <tbody>@foreach ($bookings as $booking)
                    <tr><td>{{ $booking->id }}</td><td>{{ $booking->user_id }}</td><td>{{ $booking->event_id }}</td><td>{{ \App\Admin\InterfaceLabels::state($booking->state) }}</td></tr>
                @endforeach</tbody>
            </table></div>
            {{ $bookings->appends(request()->query())->links('components.admin.pagination') }}
        </section>
    </div>
</x-admin.owner-layout>
