<x-admin.owner-layout :title="__('admin.navigation_settings')">
    @php
        $label = fn ($bn, $en) => app()->isLocale('bn') ? $bn : $en;
        $format = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    @endphp
    <section class="owner-panel">
        <h2>{{ $label('কনফিগারেশন প্রিভিউ', 'Configuration preview') }}</h2>
        <p>{{ $label('প্রকাশিত সংস্করণ', 'Published version') }} #{{ $state->published_id ?? 0 }}</p>
        <p>{{ $label('সক্রিয় ট্যাবের রং', 'Active tab colour') }} <strong style="color: {{ $config['active_color'] }}">{{ $config['active_color'] }}</strong>
            · {{ $label('অন্যান্য ট্যাবের রং', 'Inactive tab colour') }} <strong style="color: {{ $config['inactive_color'] }}">{{ $config['inactive_color'] }}</strong></p>
        <ol>
            @foreach ($config['items'] as $item)
                <li>
                    {{ $item[app()->isLocale('bn') ? 'bn' : 'en'] }}
                    · {{ $item['placement'] }} · {{ $item['access'] }}
                    @unless ($item['visible'] && $item['enabled'])
                        · {{ $label('লুকানো বা নিষ্ক্রিয়', 'Hidden or disabled') }}
                    @endunless
                </li>
            @endforeach
        </ol>
        <form method="POST" class="owner-form">
            @csrf
            <input type="hidden" name="operation" value="draft">
            <label>{{ $label('খসড়া কনফিগারেশন (JSON)', 'Draft configuration (JSON)') }}
                <textarea name="config" rows="18" required>{{ old('config', json_encode($config, $format)) }}</textarea>
            </label>
            <x-admin.confirmation-fields />
            <button type="submit">{{ $label('খসড়া সংরক্ষণ', 'Save draft') }}</button>
        </form>
    </section>
    <section class="owner-panel">
        <h2>{{ $label('প্রকাশ ও পুনরুদ্ধার', 'Publish and restore') }}</h2>
        <form method="POST" class="owner-form">
            @csrf
            <label>{{ $label('কাজ', 'Action') }}
                <select name="operation" required>
                    @if ($state->draft_id)
                        <option value="publish">{{ $label('খসড়া প্রকাশ', 'Publish draft') }} #{{ $state->draft_id }}</option>
                    @endif
                    <option value="restore">{{ $label('ডিফল্ট পুনরুদ্ধার', 'Restore defaults') }}</option>
                </select>
            </label>
            @if ($state->draft_id)
                <input type="hidden" name="version" value="{{ $state->draft_id }}">
            @endif
            <x-admin.confirmation-fields />
            <button type="submit">{{ $label('নিশ্চিত করুন', 'Confirm') }}</button>
        </form>
    </section>
    <section class="owner-panel">
        <h2>{{ $label('সংস্করণ ও অডিট', 'Version history and audit') }}</h2>
        @foreach ($history as $entry)
            <details class="owner-details">
                <summary>#{{ $entry->id }} · {{ $entry->action }} · {{ $entry->created_at }}</summary>
                <p>{{ $label('অ্যাডমিন', 'Admin') }} #{{ $entry->admin_id }} · {{ $entry->reason }}</p>
                @if ($entry->source_id)
                    <p>{{ $label('উৎস সংস্করণ', 'Source version') }} #{{ $entry->source_id }}</p>
                @endif
                @if ($entry->action !== 'draft')
                    <form method="POST" class="owner-form">
                        @csrf
                        <input type="hidden" name="operation" value="rollback">
                        <input type="hidden" name="version" value="{{ $entry->id }}">
                        <x-admin.confirmation-fields />
                        <button type="submit">{{ $label('এই সংস্করণ ফিরিয়ে আনুন', 'Restore this version') }}</button>
                    </form>
                @endif
            </details>
        @endforeach
        <x-admin.pagination :paginator="$history" />
    </section>
</x-admin.owner-layout>
