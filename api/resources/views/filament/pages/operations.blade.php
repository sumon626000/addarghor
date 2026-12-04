<x-filament-panels::page>
    <x-filament::section :heading="__('ops.analytics')">
        <label for="days">{{ __('ops.period') }}</label>
        <select id="days" wire:model.live="days" class="rounded border p-2">
            @foreach ([7, 30, 90] as $days)<option value="{{ $days }}">{{ $days }}</option>@endforeach
        </select>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($report['metrics'] as $key => $value)
                <div><dt>{{ __('ops.'.$key) }}</dt><dd>{{ $value ?? __('ops.suppressed') }}</dd></div>
            @endforeach
        </dl>
        <h3 class="mt-5">{{ __('ops.install_versions') }}</h3>
        @forelse ($report['versions'] as $row)
            <p>{{ $row->channel }} · {{ $row->version_code }} · {{ $row->installs }}</p>
        @empty
            <p>{{ __('ops.suppressed') }}</p>
        @endforelse
    </x-filament::section>
    <x-filament::section :heading="__('ops.automation')">
        <div class="flex flex-wrap gap-2">
            <x-filament::button wire:click="requestRun('backup')" wire:loading.attr="disabled">{{ __('ops.backup') }}</x-filament::button>
            <x-filament::button wire:click="requestRun('verify')" wire:loading.attr="disabled">{{ __('ops.verify') }}</x-filament::button>
        </div>
        @if ($requested)<p role="status">{{ __('ops.queued') }}</p>@endif
        <table class="mt-4 w-full">
            <thead><tr><th>{{ __('ops.operation') }}</th><th>{{ __('ops.result') }}</th><th>{{ __('ops.date') }}</th></tr></thead>
            <tbody>
                @foreach ($runs as $run)
                    <tr><td>{{ __('ops.'.$run->kind) }}</td><td>{{ __('ops.'.$run->status) }}</td><td>{{ $run->created_at }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
