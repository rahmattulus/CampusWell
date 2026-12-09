<x-layouts.staff>
    <x-slot:title>Jadwal &amp; Status - Dokter CampusWell</x-slot:title>
    <x-slot:headerTitle>Pengaturan Jadwal &amp; Status Dokter</x-slot:headerTitle>

    <div class="max-w-xl space-y-4">
        @if(session('success'))
            <div class="rounded-control bg-status-normal-bg px-4 py-2.5 text-xs font-semibold text-status-normal-fg">
                {{ session('success') }}
            </div>
        @endif

        <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-4">
            <div>
                <h3 class="text-sm font-semibold text-ink">Status Online / Offline</h3>
                <p class="text-xs text-ink-mute mt-0.5">Saat Online, mahasiswa dapat memulai chat langsung dengan batas tunggu 30 menit.</p>
            </div>

            <div class="p-4 rounded-control bg-surface-soft border border-line flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-3.5 h-3.5 rounded-full {{ $doctorProfile?->is_online ? 'bg-status-normal-fg animate-pulse' : 'bg-ink-mute' }}"></span>
                    <div>
                        <span class="text-sm font-semibold text-ink block">{{ $doctorProfile?->is_online ? 'Sedang Online' : 'Sedang Offline' }}</span>
                        <span class="text-xs text-ink-mute">{{ $doctorProfile?->practice_schedule ?? 'Jadwal praktik standar' }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('doctor.status.toggle') }}">
                    @csrf
                    <x-button type="submit" variant="primary" class="h-9 px-4 text-xs">
                        {{ $doctorProfile?->is_online ? 'Set Offline' : 'Set Online' }}
                    </x-button>
                </form>
            </div>
        </x-card>

        <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-4">
            <h3 class="text-sm font-semibold text-ink">Editor Jadwal Praktik Mingguan</h3>
            <form method="POST" action="{{ route('doctor.schedule.update') }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div class="space-y-1">
                    <label for="practice_schedule" class="text-xs font-semibold text-ink block">Jadwal Praktik</label>
                    <input
                        id="practice_schedule"
                        name="practice_schedule"
                        type="text"
                        required
                        value="{{ old('practice_schedule', $doctorProfile?->practice_schedule) }}"
                        class="w-full h-11 rounded-control border border-line px-3 text-xs text-ink"
                    >
                </div>

                <label class="flex items-center gap-2 text-xs text-ink-soft cursor-pointer">
                    <input type="checkbox" name="auto_offline" value="1" {{ ($doctorProfile?->auto_offline ?? false) ? 'checked' : '' }} class="rounded border-line">
                    <span>Otomatis Offline di luar jam jadwal praktik</span>
                </label>

                <div class="flex justify-end">
                    <x-button type="submit" variant="primary" class="h-9 px-5 text-xs">Simpan Jadwal</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.staff>
