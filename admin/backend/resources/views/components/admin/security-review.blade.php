@if (in_array($entry->state, ['pending','reviewing'], true))
    <form class="owner-form" method="post" action="{{ route('owner.security.review', [$kind, $entry->id]) }}">
        @csrf
        <label>{{ app()->isLocale('bn') ? 'অবস্থা' : 'Status' }}
            <select name="state">
                <option value="reviewing">{{ app()->isLocale('bn') ? 'পর্যালোচনায়' : 'In review' }}</option>
                <option value="closed">{{ app()->isLocale('bn') ? 'আবেদন বন্ধ' : 'Close request' }}</option>
                <option value="rejected">{{ app()->isLocale('bn') ? 'প্রত্যাখ্যান' : 'Decline' }}</option>
            </select>
        </label>
        <x-admin.confirmation-fields />
        <div class="owner-form-actions"><button>{{ app()->isLocale('bn') ? 'সংরক্ষণ' : 'Save' }}</button></div>
    </form>
@endif