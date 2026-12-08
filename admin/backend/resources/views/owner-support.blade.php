<x-admin.owner-layout :title="__('support.title')">
    <section class="owner-panel">
        @isset($ticket)
            <a href="{{ route('owner.support.index') }}">{{ __('support.all_tickets') }}</a>
            <h2>#{{ $ticket->id }} · {{ $ticket->subject }}</h2>
            <p>{{ \App\Admin\InterfaceLabels::state($ticket->state) }}</p>
            <div class="owner-records">
                @foreach ($messages as $message)
                    <article class="owner-record">
                        <p class="owner-note">{{ __('support.actor_'.$message->actor) }} · {{ $message->created_at }}</p>
                        <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $message->body }}</p>
                    </article>
                @endforeach
            </div>
            {{ $messages->links('components.admin.pagination') }}
            @if (in_array($ticket->state, ['open', 'reopened'], true))
                <form class="owner-form" method="post" action="{{ route('owner.support.reply', $ticket->id) }}">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">
                    <label>{{ __('support.reply') }} <textarea name="body" maxlength="4000" rows="5" required>{{ old('body') }}</textarea></label>
                    <label><input type="checkbox" name="resolve" value="1" @checked(old('resolve'))> {{ __('support.resolve') }}</label>
                    <label>{{ __('admin.password') }} <input type="password" name="password" required autocomplete="current-password"></label>
                    <div class="owner-form-actions"><button>{{ __('support.send') }}</button></div>
                </form>
            @endif
        @else
            <form method="get" class="owner-form owner-inline-form">
                <label>{{ __('support.filter') }}
                    <select name="state">
                        <option value="">{{ __('support.all_tickets') }}</option>
                        @foreach (['open', 'reopened', 'resolved', 'closed'] as $option)
                            <option value="{{ $option }}" @selected($state === $option)>{{ \App\Admin\InterfaceLabels::state($option) }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="owner-form-actions"><button>{{ __('support.filter') }}</button></div>
            </form>
            <div class="owner-records">
                @forelse ($tickets as $ticket)
                    <article class="owner-record">
                        <h3><a href="{{ route('owner.support.show', $ticket->id) }}">#{{ $ticket->id }} · {{ $ticket->subject }}</a></h3>
                        <p class="owner-note">{{ \App\Admin\InterfaceLabels::state($ticket->state) }} · {{ $ticket->updated_at }}</p>
                    </article>
                @empty
                    <p class="owner-empty">{{ __('support.empty') }}</p>
                @endforelse
            </div>
            {{ $tickets->links('components.admin.pagination') }}
        @endisset
    </section>
</x-admin.owner-layout>
