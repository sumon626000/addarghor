<x-filament-panels::page>
    <x-filament::section>
        <label for="event">{{ __('ops.event') }}</label>
        <select id="event" wire:model.live="event" class="block w-full rounded-lg border border-gray-300 p-2">
            <option value="">{{ __('ops.select_event') }}</option>
            @foreach ($events as $item)
                <option value="{{ $item->id }}">{{ $item->title[app()->getLocale()] }} · {{ $item->starts_at->timezone('Asia/Dhaka')->format('Y-m-d H:i') }}</option>
            @endforeach
        </select>
    </x-filament::section>
    @can('adda.manage')
        <x-filament::section>
            <form wire:submit="submit" class="space-y-4">
                <label class="block">{{ __('ops.qr') }}
                    <input type="text" wire:model="qr" maxlength="1024" autocomplete="off" class="block w-full rounded-lg border p-2">
                </label>
                <div x-data="{
                    stream: null, scanning: false, failed: false,
                    async start() {
                        if (this.scanning) return;
                        this.failed = false;
                        const detector = window.BarcodeDetector;
                        if (!detector || !navigator.mediaDevices) { this.failed = true; return; }
                        try {
                            const reader = new detector({formats: ['qr_code']});
                            this.stream = await navigator.mediaDevices.getUserMedia({video: {facingMode: {ideal: 'environment'}}, audio: false});
                            if (!this.$refs.camera.isConnected) { this.stop(); return; }
                            this.$refs.camera.srcObject = this.stream;
                            this.scanning = true;
                            await this.$refs.camera.play();
                            while (this.scanning && this.$refs.camera.isConnected) {
                                const codes = await reader.detect(this.$refs.camera);
                                if (codes.length && codes[0].rawValue.length <= 1024) {
                                    await this.$wire.set('qr', codes[0].rawValue);
                                    break;
                                }
                                await new Promise((resolve) => window.setTimeout(resolve, 180));
                            }
                            this.stop();
                        } catch (_) { this.failed = true; this.stop(); }
                    },
                    stop() { this.scanning = false; this.stream?.getTracks().forEach((track) => track.stop()); this.stream = null; },
                    destroy() { this.stop(); }
                }">
                    <button type="button" x-on:click="start()" x-show="!scanning" class="rounded border px-3 py-2">{{ __('ops.camera') }}</button>
                    <button type="button" x-on:click="stop()" x-show="scanning" class="rounded border px-3 py-2">{{ __('ops.stop') }}</button>
                    <video x-ref="camera" x-show="scanning" muted playsinline class="max-h-72"></video>
                    <p x-show="failed">{{ __('ops.camera_fallback') }}</p>
                </div>
                <label class="block">{{ __('ops.manual') }}
                    <input type="text" wire:model="nickname" maxlength="20" autocomplete="off" class="block w-full rounded-lg border p-2">
                </label>
                @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
                <x-filament::button type="submit">{{ __('ops.checkin') }}</x-filament::button>
            </form>
        </x-filament::section>
    @endcan
    @if ($event)
        <x-filament::section>
            <div class="flex flex-wrap gap-2">
                <x-filament::button wire:click="setMode('start')">{{ __('ops.start') }}</x-filament::button>
                <x-filament::button wire:click="setMode('stop')">{{ __('ops.stop') }}</x-filament::button>
                <x-filament::button wire:click="setMode('schedule')">{{ __('ops.schedule') }}</x-filament::button>
                @can('adda.manage')
                    @can('data.export')
                        <x-filament::button wire:click="export">{{ __('ops.export') }}</x-filament::button>
                    @endcan
                @endcan
            </div>
            @if ($message) <p class="mt-4" role="status">{{ $message }} {{ $memberName }}</p> @endif
            @if ($rows->isNotEmpty())
                <table class="mt-4 w-full"><thead><tr><th>{{ __('ops.manual') }}</th><th>{{ __('ops.checkin') }}</th></tr></thead>
                    <tbody>@foreach ($rows as $row)<tr><td>{{ $row->nickname }}</td><td>{{ $row->checked_at }}</td></tr>@endforeach</tbody>
                </table>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
