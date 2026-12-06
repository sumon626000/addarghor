<form method="post" action="{{ route('admin.locale') }}" class="adda-language adda-language-{{ $placement ?? 'owner' }}" aria-label="{{ __('admin.interface_language') }}">
    @csrf
    <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
    @foreach (['bn' => 'বাংলা', 'en' => 'English'] as $locale => $label)
        <button type="submit" name="locale" value="{{ $locale }}" lang="{{ $locale }}" aria-pressed="{{ app()->isLocale($locale) ? 'true' : 'false' }}">{{ $label }}</button>
    @endforeach
</form>
