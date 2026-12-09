<x-layouts.staff>
    <x-slot:title>Konfigurasi Aturan CDS - Admin CampusWell</x-slot:title>
    <x-slot:headerTitle>Konfigurasi Aturan CDS & CBR (Versi {{ $config['rules_version'] ?? '2.2.0' }})</x-slot:headerTitle>

    @if(session('success'))
        <div class="rounded-control bg-status-normal-bg px-4 py-3 text-xs font-semibold text-status-normal-fg">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-control bg-status-risk-bg px-4 py-3 text-xs font-semibold text-status-risk-fg">
            {{ $errors->first() }}
        </div>
    @endif

    @php
        $sleepPts = collect($config['fatigue']['sleep_points'] ?? []);
        $sleepSevere = $sleepPts->firstWhere('pts', 3)['lt'] ?? 4.5;
        $sleepMod = $sleepPts->firstWhere('pts', 2)['lt'] ?? 6.0;
    @endphp

    <div
        x-data="{
            sleepSevere: {{ (float) old('sleep_severe_hours', $sleepSevere) }},
            sleepMod: {{ (float) old('sleep_lt_hours', $sleepMod) }},
            fatigueStress: {{ (int) old('fatigue_stress_min', $config['fatigue']['stress']['min'] ?? 4) }},
            freshMax: {{ (int) old('fresh_max', $config['fatigue']['subjective']['fresh_max'] ?? 2) }},
            lateHours: {{ (float) old('late_eating_lt_hours', $config['gastric']['late_eating']['lt_hours'] ?? 2) }},
            gastricStress: {{ (int) old('gastric_stress_min', $config['gastric']['stress']['min'] ?? 3) }},
            fatMandiri: {{ (int) old('fatigue_mandiri_min', $config['levels']['fatigue']['mandiri_min'] ?? 2) }},
            fatPerlu: {{ (int) old('fatigue_perlu_min', $config['levels']['fatigue']['perlu_min'] ?? 4) }},
            gasMandiri: {{ (int) old('gastric_mandiri_min', $config['levels']['gastric']['mandiri_min'] ?? 3) }},
            gasPerlu: {{ (int) old('gastric_perlu_min', $config['levels']['gastric']['perlu_min'] ?? 5) }},
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-5"
    >
        <!-- Form Konfigurasi Terstruktur (AD-03) -->
        <section class="lg:col-span-7">
            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <div>
                        <h3 class="text-base font-bold text-ink">Editor Ambang Aturan CDS</h3>
                        <p class="text-xs text-ink-mute">Perubahan dicatat sebagai versi baru beserta jejak audit.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-lavender text-ink text-xs font-mono font-semibold">
                        v{{ $config['rules_version'] ?? '2.2.0' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.cds-rules.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block font-semibold text-ink mb-1">Tidur Sangat Kurang (&lt; jam, +3 poin)</label>
                            <input type="number" step="0.5" name="sleep_severe_hours" x-model="sleepSevere" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Tidur Kurang (&lt; jam, +2 poin)</label>
                            <input type="number" step="0.5" name="sleep_lt_hours" x-model="sleepMod" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Ambang Stres Kelelahan (&ge; 1-5)</label>
                            <input type="number" name="fatigue_stress_min" x-model="fatigueStress" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Kesegaran Bangun Rendah (&le; 1-5)</label>
                            <input type="number" name="fresh_max" x-model="freshMax" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Makan Sebelum Tidur (&lt; jam)</label>
                            <input type="number" step="0.5" name="late_eating_lt_hours" x-model="lateHours" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Ambang Stres Lambung (&ge; 1-5)</label>
                            <input type="number" name="gastric_stress_min" x-model="gastricStress" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs pt-2 border-t border-line">
                        <div>
                            <label class="block font-semibold text-ink mb-1">Kelelahan Mandiri</label>
                            <input type="number" name="fatigue_mandiri_min" x-model="fatMandiri" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Kelelahan Risiko</label>
                            <input type="number" name="fatigue_perlu_min" x-model="fatPerlu" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Lambung Mandiri</label>
                            <input type="number" name="gastric_mandiri_min" x-model="gasMandiri" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Lambung Risiko</label>
                            <input type="number" name="gastric_perlu_min" x-model="gasPerlu" class="w-full h-9 rounded-control border border-line bg-surface-soft px-3">
                        </div>
                    </div>

                    <!-- CBR Settings -->
                    <div class="rounded-control bg-lavender/40 border border-line p-3 space-y-3 text-xs">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-ink">Modul Case-Based Reasoning (CBR Pendukung)</p>
                                <p class="text-[11px] text-ink-soft">Saat ini ada {{ $approvedCasesCount }} kasus disetujui dan {{ $pendingCasesCount }} menunggu tinjauan dokter.</p>
                            </div>
                            <label class="inline-flex items-center gap-2 font-semibold text-ink">
                                <input type="checkbox" name="cbr_enabled" value="1" @checked(old('cbr_enabled', $config['cbr']['enabled'] ?? true)) class="rounded border-line">
                                Aktifkan CBR
                            </label>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-ink mb-1">Minimal Kasus Disetujui</label>
                                <input type="number" name="cbr_min_approved_cases" value="{{ old('cbr_min_approved_cases', $config['cbr']['min_approved_cases'] ?? 30) }}" class="w-full h-9 rounded-control border border-line bg-surface px-3">
                            </div>
                            <div>
                                <label class="block font-semibold text-ink mb-1">Similarity Minimum (0.5–0.99)</label>
                                <input type="number" step="0.01" name="cbr_similarity_min" value="{{ old('cbr_similarity_min', $config['cbr']['similarity_min'] ?? 0.80) }}" class="w-full h-9 rounded-control border border-line bg-surface px-3">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Catatan Perubahan Versi (Wajib)</label>
                        <input
                            type="text"
                            name="notes"
                            required
                            value="{{ old('notes') }}"
                            placeholder="Contoh: Penyesuaian ambang tidur berdasarkan evaluasi mingguan klinik"
                            class="w-full h-10 rounded-control border border-line bg-surface-soft px-3 text-xs"
                        >
                    </div>

                    <x-button type="submit" variant="primary" class="h-10 px-5 text-xs">
                        Simpan Sebagai Versi Baru
                    </x-button>
                </form>
            </x-card>
        </section>

        <!-- Preview IF-THEN & Riwayat Versi + Rollback -->
        <aside class="lg:col-span-5 space-y-5">
            <x-card tone="sky" :bordered="true" rounded="card-sm" class="space-y-2.5 text-xs">
                <h3 class="text-sm font-bold text-ink">Pratinjau Aturan IF-THEN Aktif</h3>
                <ul class="space-y-1.5 text-ink-soft leading-relaxed">
                    <li><strong>IF</strong> durasi tidur &lt; <span class="font-bold text-ink" x-text="sleepSevere"></span> jam <strong>THEN</strong> +3 skor kelelahan.</li>
                    <li><strong>IF</strong> durasi tidur &lt; <span class="font-bold text-ink" x-text="sleepMod"></span> jam <strong>THEN</strong> +2 skor kelelahan.</li>
                    <li><strong>IF</strong> stres &ge; <span class="font-bold text-ink" x-text="fatigueStress"></span> atau kesegaran &le; <span class="font-bold text-ink" x-text="freshMax"></span> <strong>THEN</strong> faktor risiko kelelahan bertambah.</li>
                    <li><strong>IF</strong> jarak makan-tidur &lt; <span class="font-bold text-ink" x-text="lateHours"></span> jam atau stres &ge; <span class="font-bold text-ink" x-text="gastricStress"></span> <strong>THEN</strong> skor gangguan lambung naik.</li>
                    <li><strong>Level Kelelahan:</strong> Mandiri &ge; <span x-text="fatMandiri"></span>, Risiko &ge; <span x-text="fatPerlu"></span>.</li>
                    <li><strong>Level Lambung:</strong> Mandiri &ge; <span x-text="gasMandiri"></span>, Risiko &ge; <span x-text="gasPerlu"></span>.</li>
                </ul>
            </x-card>

            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3">
                <h3 class="text-sm font-bold text-ink">Riwayat Versi & Rollback</h3>
                <div class="space-y-2 max-h-96 overflow-y-auto pr-1 text-xs">
                    @forelse($versions as $ver)
                        <div class="rounded-control bg-surface-soft border border-line p-3 flex items-start justify-between gap-2">
                            <div>
                                <p class="font-bold text-ink">v{{ $ver->version }}</p>
                                <p class="text-[11px] text-ink-soft mt-0.5">{{ $ver->notes ?? '-' }}</p>
                                <p class="text-[11px] text-ink-mute mt-1">{{ $ver->changer?->name ?? 'Sistem' }} · {{ $ver->created_at?->format('d M Y H:i') }}</p>
                            </div>
                            @if(($config['rules_version'] ?? '') !== $ver->version)
                                <form method="POST" action="{{ route('admin.cds-rules.rollback', $ver) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" class="h-8 px-3 text-[11px]">Rollback</x-button>
                                </form>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-sage text-ink text-[10px] font-semibold">Aktif</span>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-ink-mute">Belum ada histori versi tersimpan di database.</p>
                    @endforelse
                </div>
            </x-card>
        </aside>
    </div>
</x-layouts.staff>
