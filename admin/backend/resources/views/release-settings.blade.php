<x-admin.owner-layout :title="__('admin.app_updates')" :description="__('admin.releases_description')">
    <section class="owner-panel">
        <h2>{{ __('admin.release_settings') }}</h2>
        <p class="owner-note">{{ __('admin.play_store_note') }}</p>
        <form class="owner-form" method="post" action="{{ url('/owner/releases') }}" autocomplete="off">
            @csrf
            <div class="owner-form-grid">
                <label>{{ __('admin.latest_build') }} <input type="number" name="latest_build" required value="{{ old('latest_build', $release?->latest_build) }}"></label>
                <label>{{ __('admin.minimum_build') }} <input type="number" name="minimum_build" required value="{{ old('minimum_build', $release?->minimum_build) }}"></label>
            </div>
            <label>{{ __('admin.version') }} <input name="version" required value="{{ old('version', $release?->version) }}"></label>
            <div class="owner-form-grid">
                <label>{{ __('admin.release_note_bn') }} <textarea name="notes_bn" required>{{ old('notes_bn', $release?->notes_bn) }}</textarea></label>
                <label>{{ __('admin.release_note_en') }} <textarea name="notes_en" required>{{ old('notes_en', $release?->notes_en) }}</textarea></label>
            </div>
            <div class="owner-form-grid">
                @foreach (['distribution_confirmed' => __('admin.distribution_confirmed'), 'enabled' => __('admin.message_enabled')] as $field => $label)
                    <label>{{ $label }}
                        <select name="{{ $field }}">
                            <option value="0" @selected(!(bool) old($field, $release?->$field))>{{ __('admin.no') }}</option>
                            <option value="1" @selected((bool) old($field, $release?->$field))>{{ __('admin.yes') }}</option>
                        </select>
                    </label>
                @endforeach
            </div>
            <label>{{ __('admin.admin_password') }} <input type="password" name="password" required autocomplete="current-password"></label>
            <div class="owner-form-actions"><button>{{ __('admin.save_settings') }}</button></div>
        </form>
    </section>
</x-admin.owner-layout>
