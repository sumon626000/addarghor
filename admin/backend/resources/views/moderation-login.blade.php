<x-admin.owner-layout :title="__('moderation.sign_in')" :restricted="true">
    <section class="owner-panel">
        <form class="owner-form" method="post" action="{{ route('moderation.login') }}">
            @csrf
            <label>{{ app()->isLocale('bn') ? 'ইমেইল' : 'Email' }}
                <input name="email" type="email" required autocomplete="username" value="{{ old('email') }}">
            </label>
            <label>{{ app()->isLocale('bn') ? 'পাসওয়ার্ড' : 'Password' }}
                <input name="password" type="password" required autocomplete="current-password">
            </label>
            <div class="owner-form-actions"><button>{{ __('moderation.sign_in') }}</button></div>
        </form>
    </section>
</x-admin.owner-layout>
