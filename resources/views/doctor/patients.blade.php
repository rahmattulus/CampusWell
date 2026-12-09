<x-layouts.staff>
    <x-slot:title>Pasien &amp; Rekam Medis - Dokter CampusWell</x-slot:title>
    <x-slot:headerTitle>Pasien &amp; Rekam Medis</x-slot:headerTitle>

    <div class="space-y-5">
        <form method="GET" action="{{ route('doctor.patients') }}" class="flex items-center gap-2 max-w-md">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama atau NIM pasien..."
                class="flex-1 h-10 rounded-control border border-line bg-surface px-3 text-xs text-ink"
            >
            <x-button type="submit" variant="primary" class="h-10 px-4 text-xs">Cari</x-button>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Daftar Pasien Dokter Ini -->
            <div class="lg:col-span-5">
                @if($patients->isEmpty())
                    <x-empty-state icon="users" title="Belum Ada Pasien" description="Hanya mahasiswa yang pernah berkonsultasi denganmu yang muncul di sini." />
                @else
                    <x-data-table :headers="['Pasien', 'NIM', 'Sesi', ['label' => 'Aksi', 'align' => 'right']]">
                        @foreach($patients as $patient)
                            <tr class="hover:bg-surface-soft transition-colors {{ $selectedPatient?->id === $patient->id ? 'bg-sage/40' : '' }}">
                                <td class="px-4 py-3 text-xs font-semibold text-ink">{{ $patient->name }}</td>
                                <td class="px-4 py-3 text-xs font-mono text-ink-mute">{{ $patient->nim }}</td>
                                <td class="px-4 py-3 text-xs text-ink-soft">{{ $patient->sessions_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('doctor.patients', ['student_id' => $patient->id, 'q' => $search]) }}" class="text-xs font-semibold text-ink underline underline-offset-2">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </x-data-table>
                @endif
            </div>

            <!-- Detail Rekam Medis Pasien (D-06: 4 Tab) -->
            <div class="lg:col-span-7" x-data="{ tab: 'records' }">
                @if($selectedPatient)
                    <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-4">
                        <div class="border-b border-line pb-3">
                            <h3 class="text-base font-bold text-ink">{{ $selectedPatient->name }}</h3>
                            <p class="text-xs text-ink-mute">NIM: {{ $selectedPatient->nim }} · {{ $selectedPatient->email }}</p>
                        </div>

                        <div class="flex flex-wrap gap-2 border-b border-line pb-2">
                            <button type="button" @click="tab = 'records'" :class="tab === 'records' ? 'bg-ink text-white' : 'bg-surface-soft text-ink-soft'" class="px-3 py-1.5 rounded-full text-xs font-semibold cursor-pointer">Catatan Medis</button>
                            <button type="button" @click="tab = 'habits'" :class="tab === 'habits' ? 'bg-ink text-white' : 'bg-surface-soft text-ink-soft'" class="px-3 py-1.5 rounded-full text-xs font-semibold cursor-pointer">Riwayat Habit</button>
                            <button type="button" @click="tab = 'tickets'" :class="tab === 'tickets' ? 'bg-ink text-white' : 'bg-surface-soft text-ink-soft'" class="px-3 py-1.5 rounded-full text-xs font-semibold cursor-pointer">Konsultasi</button>
                            <button type="button" @click="tab = 'profile'" :class="tab === 'profile' ? 'bg-ink text-white' : 'bg-surface-soft text-ink-soft'" class="px-3 py-1.5 rounded-full text-xs font-semibold cursor-pointer">Profil Risiko</button>
                        </div>

                        <div x-show="tab === 'records'" class="space-y-2.5 text-xs">
                            @forelse($patientRecords as $rec)
                                <div class="rounded-control bg-surface-soft border border-line p-3 space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-ink">{{ $rec->final_diagnosis ?: 'Catatan Konsultasi' }}</span>
                                        <span class="text-ink-mute">{{ $rec->created_at?->translatedFormat('d M Y') }}</span>
                                    </div>
                                    <p class="text-ink-soft">{{ $rec->clinical_notes }}</p>
                                    <p class="text-ink-mute">Rekomendasi ({{ $rec->referral_action }}): {{ $rec->recommendations }}</p>
                                </div>
                            @empty
                                <p class="text-ink-mute">Belum ada catatan medis tersimpan.</p>
                            @endforelse
                        </div>

                        <div x-show="tab === 'habits'" x-cloak class="space-y-1.5 text-xs max-h-72 overflow-y-auto">
                            @forelse($patientHabits as $hlog)
                                <div class="flex items-center justify-between border-b border-line/50 py-1.5">
                                    <span class="font-medium text-ink">{{ $hlog->date->translatedFormat('d M Y') }}</span>
                                    <span class="text-ink-soft">Tidur {{ $hlog->sleep_hours }}j · Makan {{ $hlog->meal_freq }}x · Stres {{ $hlog->stress_level }}/5 · CDS {{ $hlog->evaluation?->final_level ?? '-' }}</span>
                                </div>
                            @empty
                                <p class="text-ink-mute">Riwayat habit hanya tampil bila mahasiswa menyetujui berbagi data.</p>
                            @endforelse
                        </div>

                        <div x-show="tab === 'tickets'" x-cloak class="space-y-2 text-xs">
                            @foreach($patientTickets as $pt)
                                <div class="flex items-center justify-between rounded-control bg-surface-soft p-2.5 border border-line">
                                    <span>{{ $pt->ticket_number }} ({{ $pt->requested_at?->format('d M Y') }})</span>
                                    <span class="font-semibold">{{ strtoupper($pt->status) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div x-show="tab === 'profile'" x-cloak class="text-xs space-y-1">
                            @if($patientProfile)
                                <p>P1 Maag/GERD: <strong>{{ $patientProfile->p1_gastric_history }}</strong></p>
                                <p>P2 Merokok: <strong>{{ $patientProfile->p2_smoking }}</strong> · P3 NSAID: <strong>{{ $patientProfile->p3_nsaid_usage }}</strong></p>
                                <p>P5 Tukak: <strong>{{ $patientProfile->p5_ulcer_history ?? '-' }}</strong> · P6 Kortikosteroid: <strong>{{ $patientProfile->p6_corticosteroid_usage ?? '-' }}</strong></p>
                            @else
                                <p class="text-ink-mute">Mahasiswa belum menyetujui berbagi profil kesehatan.</p>
                            @endif
                        </div>
                    </x-card>
                @else
                    <x-card tone="surface" :bordered="true" rounded="card-sm" class="text-center py-10 text-xs text-ink-mute">
                        Pilih salah satu pasien di sebelah kiri untuk membuka ringkasan medis dan riwayatnya.
                    </x-card>
                @endif
            </div>
        </div>
    </div>
</x-layouts.staff>
