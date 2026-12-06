<x-admin.owner-layout :title="__('admin.system_health')" :description="__('admin.health_description')">
    <section class="owner-panel">
        <div class="owner-panel-heading">
            <h2>{{ __('admin.server_connections') }}</h2>
            <a class="owner-secondary" href="{{ url('/owner/health') }}">{{ __('admin.check_again') }}</a>
        </div>
        <div class="scroll"><table>
            <thead><tr><th scope="col">{{ __('admin.metric') }}</th><th scope="col">{{ __('admin.result') }}</th></tr></thead>
            <tbody>@foreach ($metrics as $key => $value)
                <tr><td>{{ __('admin.health_'.$key) }}</td><td>{{ \App\Admin\InterfaceLabels::state($value ?? 'unknown') }}</td></tr>
            @endforeach</tbody>
        </table></div>
        <p class="owner-note">{{ __('admin.reachable_note') }}</p>
    </section>
</x-admin.owner-layout>
