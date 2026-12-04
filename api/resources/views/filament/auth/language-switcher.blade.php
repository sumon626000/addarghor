<div class="mt-4 flex items-center justify-center gap-3 text-sm">
    <span>{{ __('admin.choose_language') }}:</span>
    <a class="font-medium text-primary-600 hover:underline" href="{{ route('admin.locale', ['locale' => 'bn']) }}">{{ __('admin.bangla') }}</a>
    <a class="font-medium text-primary-600 hover:underline" href="{{ route('admin.locale', ['locale' => 'en']) }}">{{ __('admin.english') }}</a>
</div>
