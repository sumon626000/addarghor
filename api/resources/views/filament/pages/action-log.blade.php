<x-filament-panels::page>
    @php($records = $this->getRecords())

    @if ($errors->any())
        <p role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
            {{ __('admin.invalid_filter') }}
        </p>
    @endif

    <form method="GET" action="{{ url('/admin/action-log') }}" class="grid gap-4 rounded-xl border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5 dark:border-gray-700 dark:bg-gray-900">
        <label class="text-sm">
            <span class="mb-1 block">{{ __('admin.staff') }}</span>
            <select name="staff" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                <option value="">{{ __('admin.all_staff') }}</option>
                @foreach ($this->getStaff() as $staff)
                    <option value="{{ $staff->id }}" @selected((string) request('staff') === (string) $staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            <span class="mb-1 block">{{ __('admin.action') }}</span>
            <select name="action" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                <option value="">{{ __('admin.all_actions') }}</option>
                @foreach ($this->getAvailableActions() as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $this->getActionLabel($action) }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            <span class="mb-1 block">{{ __('admin.from_date') }}</span>
            <input type="date" name="from" value="{{ request('from') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
        </label>
        <label class="text-sm">
            <span class="mb-1 block">{{ __('admin.to_date') }}</span>
            <input type="date" name="to" value="{{ request('to') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
        </label>
        <div class="flex items-end gap-3">
            <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 font-medium text-white">{{ __('admin.filter') }}</button>
            <a href="{{ url('/admin/action-log') }}" class="text-sm font-medium text-primary-700 hover:underline">{{ __('admin.clear') }}</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
        <table class="w-full divide-y divide-gray-200 text-start dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3 text-sm font-medium">{{ __('admin.created_at') }}</th>
                    <th class="px-4 py-3 text-sm font-medium">{{ __('admin.staff') }}</th>
                    <th class="px-4 py-3 text-sm font-medium">{{ __('admin.action') }}</th>
                    <th class="px-4 py-3 text-sm font-medium">{{ __('admin.target') }}</th>
                    <th class="px-4 py-3 text-sm font-medium">{{ __('admin.ip_address') }}</th>
                    <th class="px-4 py-3 text-sm font-medium">{{ __('admin.details') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($records as $record)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-sm">{{ $record->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 text-sm">{{ $this->getActorLabel($record) }}</td>
                        <td class="px-4 py-3 text-sm">{{ $this->getActionLabel($record->action) }}</td>
                        <td class="px-4 py-3 text-sm">
                            {{ $record->target_type ? class_basename($record->target_type) : '—' }}
                            {{ $record->target_id }}
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $record->ip_address ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if ($record->before_state || $record->after_state)
                                <details>
                                    <summary class="cursor-pointer">{{ __('admin.details') }}</summary>
                                    <pre class="mt-2 whitespace-pre-wrap text-xs">{{ json_encode([__('admin.before') => $record->before_state, __('admin.after') => $record->after_state], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">{{ __('admin.no_actions') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $records->links() }}</div>
</x-filament-panels::page>
