<x-admin.owner-layout :title="__('admin.system_health')" :description="__('admin.health_description')">
    <section class="owner-panel">
        <div class="owner-panel-heading">
            <h2>{{ __('admin.server_connections') }}</h2>
            <a class="owner-secondary" href="{{ url('/owner/health') }}">{{ __('admin.check_again') }}</a>
        </div>
        <div class="scroll"><table>
            <thead><tr><th scope="col">{{ __('admin.metric') }}</th><th scope="col">{{ __('admin.result') }}</th></tr></thead>
            <tbody>@foreach ($metrics as $key => $value)
                <tr><td>{{ \Illuminate\Support\Facades\Lang::has('admin.health_'.$key) ? __('admin.health_'.$key) : __('ops.'.$key) }}</td><td>{{ \App\Admin\InterfaceLabels::state($value ?? 'unknown') }}</td></tr>
            @endforeach</tbody>
        </table></div>
        <p class="owner-note">{{ __('admin.reachable_note') }}</p>
    </section>
    <section class="owner-panel">
        <h2>{{ __('ops.maintenance') }}</h2>
        <form class="owner-form" method="post" action="{{ route('owner.health.maintenance') }}">
            @csrf
            <label>{{ __('ops.maintenance') }}
                <select name="maintenance">
                    <option value="0" @selected($metrics['maintenance'] === 'disabled')>{{ __('ops.disable') }}</option>
                    <option value="1" @selected($metrics['maintenance'] === 'enabled')>{{ __('ops.enable') }}</option>
                </select>
            </label>
            <x-admin.confirmation-fields />
            <div class="owner-form-actions"><button>{{ __('ops.save') }}</button></div>
        </form>
    </section>
</x-admin.owner-layout>
