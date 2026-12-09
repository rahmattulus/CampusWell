<x-layouts.student>
    <x-slot:title>Profil Saya - CampusWell</x-slot:title>

    <div class="mb-2">
        <h1 class="text-2xl font-bold text-ink">Profil & Pengaturan</h1>
        <p class="text-xs text-ink-mute mt-0.5">Informasi akun dan profil faktor risiko kesehatan.</p>
    </div>

    <x-card tone="surface" :bordered="true" class="space-y-3">
        <div class="flex items-center gap-3 pb-3 border-b border-line">
            <div class="w-12 h-12 rounded-full bg-sage flex items-center justify-center font-bold text-base text-ink shadow-card">
                {{ strtoupper(substr(auth()->user()->name ?? 'M', 0, 2)) }}
            </div>
            <div>
                <h3 class="text-base font-semibold text-ink">{{ auth()->user()->name }}</h3>
                <p class="text-xs font-mono text-ink-mute">NIM: {{ auth()->user()->nim }}</p>
                <span class="inline-block px-2 py-0.5 mt-1 text-[10px] font-semibold rounded-full bg-status-normal-bg text-status-normal-fg">
                    Terverifikasi
                </span>
            </div>
        </div>

        <div class="text-xs space-y-2">
            <div class="flex justify-between py-1 border-b border-line/60">
                <span class="text-ink-mute">Email Kampus</span>
                <span class="font-medium text-ink">{{ auth()->user()->email }}</span>
            </div>
        </div>
    </x-card>

    @if(session('success'))
        <p role="status" class="rounded-control bg-status-normal-bg px-4 py-3 text-xs font-medium text-status-normal-fg">
            {{ session('success') }}
        </p>
    @endif

    <x-card tone="surface" :bordered="true" class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-ink">Profil Faktor Risiko</h2>
            <p class="mt-1 text-xs leading-relaxed text-ink-mute">
                Perubahan profil digunakan pada evaluasi berikutnya. Profil klinis lengkap C1–C9 memiliki persetujuan terpisah.
            </p>
        </div>

        @php
            $riskFactors = [
                'p1_gastric_history' => [
                    'label' => 'P1. Riwayat maag/GERD yang didiagnosis dokter',
                    'options' => ['Ya', 'Tidak', 'Tidak tahu'],
                ],
                'p2_smoking' => [
                    'label' => 'P2. Kebiasaan merokok',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
                'p3_nsaid_usage' => [
                    'label' => 'P3. Pemakaian obat pereda nyeri (NSAID)',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
                'p5_ulcer_history' => [
                    'label' => 'P5. Riwayat tukak/perdarahan lambung atau endoskopi',
                    'options' => ['Ya', 'Tidak', 'Tidak tahu'],
                ],
                'p6_corticosteroid_usage' => [
                    'label' => 'P6. Pemakaian kortikosteroid',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
                'p7_alcohol_usage' => [
                    'label' => 'P7. Konsumsi alkohol',
                    'options' => ['Tidak', 'Kadang', 'Rutin'],
                ],
            ];
        @endphp

        <form method="POST" action="{{ route('student.profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            @foreach($riskFactors as $name => $factor)
                @php
                    $selectedOption = old($name, $profile->{$name});
                @endphp
                <div class="space-y-1.5">
                    <label for="{{ $name }}" class="block text-xs font-semibold text-ink">
                        {{ $factor['label'] }} <span class="text-status-risk-fg">*</span>
                    </label>
                    <select
                        id="{{ $name }}"
                        name="{{ $name }}"
                        required
                        class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-transparent focus:outline-none focus:ring-2 focus:ring-ink"
                    >
                        <option value="" disabled {{ in_array($selectedOption, $factor['options'], true) ? '' : 'selected' }}>
                            Pilih jawaban
                        </option>
                        @foreach($factor['options'] as $option)
                            <option value="{{ $option }}" {{ $selectedOption === $option ? 'selected' : '' }}>
                                {{ $option }}
                            </option>
                        @endforeach
                    </select>
                    @error($name)
                        <p class="text-xs text-status-risk-fg">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <div class="rounded-control border border-line bg-surface-soft p-3.5">
                <label for="consent" class="flex cursor-pointer items-start gap-2.5">
                    <input
                        type="checkbox"
                        name="consent"
                        id="consent"
                        value="1"
                        {{ old('consent') ? 'checked' : '' }}
                        required
                        class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer accent-ink"
                    >
                    <span class="text-xs leading-relaxed text-ink">
                        Saya menyetujui penyimpanan dan pemrosesan data profil faktor risiko ini untuk evaluasi skrining awal di Klinik Kampus.
                    </span>
                </label>
                @error('consent')
                    <p class="mt-2 text-xs text-status-risk-fg">{{ $message }}</p>
                @enderror
            </div>

            <x-button type="submit" variant="primary" class="w-full">
                <span>Simpan Profil</span>
                <i data-lucide="check" class="h-4 w-4"></i>
            </x-button>
        </form>

        <a href="{{ route('student.help') }}" class="inline-flex min-h-11 items-center gap-2 text-xs font-semibold text-ink underline underline-offset-2">
            <i data-lucide="shield-alert" class="h-4 w-4"></i>
            Panduan tanda bahaya dan keselamatan
        </a>
    </x-card>

    @php
        $clinicalChoices = [
            'c4_comorbidities' => [
                'asma' => 'Asma',
                'diabetes' => 'Diabetes',
                'anemia' => 'Anemia',
                'penyakit_hati' => 'Penyakit hati',
                'penyakit_ginjal' => 'Penyakit ginjal',
                'tiroid' => 'Gangguan tiroid',
                'kecemasan' => 'Kecemasan',
                'depresi' => 'Depresi',
            ],
            'c7_other_medications' => [
                'doksisiklin' => 'Doksisiklin',
                'ssri' => 'SSRI',
                'metformin' => 'Metformin',
                'zat_besi' => 'Suplemen zat besi',
                'jamu' => 'Jamu/herbal',
                'lainnya' => 'Obat atau suplemen lainnya',
            ],
            'c8_pain_medications' => [
                'ibuprofen' => 'Ibuprofen',
                'asam_mefenamat' => 'Asam mefenamat',
                'diklofenak' => 'Diklofenak',
                'aspirin' => 'Aspirin',
            ],
            'c9_otc_acid_suppressants' => [
                'antasida' => 'Antasida',
                'ppi' => 'PPI',
                'h2_blocker' => 'H2 blocker',
            ],
        ];
        $selectedComorbidities = old('c4_comorbidities', $profile->c4_comorbidities ?? []);
        $selectedOtherMedications = old('c7_other_medications', $profile->c7_other_medications['medications'] ?? []);
        $selectedPainMedications = old('c8_pain_medications', $profile->c8_pain_medications ?? []);
        $selectedOtcSuppressants = old('c9_otc_acid_suppressants', $profile->c9_otc_acid_suppressants ?? []);
        $c2Value = old('c2_h_pylori_history', $profile->c2_h_pylori_history['history'] ?? '');
        $c3Value = old('c3_family_cancer_history', $profile->c3_family_cancer_history['history'] ?? '');
        $c5Value = old('c5_pregnancy_possibility', $profile->c5_pregnancy_possibility['possibility'] ?? '');
        $c6Value = old('c6_allergy_status', $profile->c6_medication_allergies['status'] ?? '');
    @endphp

    <x-card tone="surface" :bordered="true" class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-ink">Profil Klinis Opsional</h2>
            <p class="mt-1 text-xs leading-relaxed text-ink-mute">
                Data C1–C9 opsional, dienkripsi, dan tidak mengubah skor skrining. Persetujuan penyimpanan di bawah ini terpisah dari persetujuan profil faktor risiko.
            </p>
        </div>

        @if($errors->any())
            @php
                $clinicalErrors = collect($errors->getMessages())
                    ->filter(fn ($messages, $field) => str_starts_with($field, 'c')
                        || in_array($field, ['height_cm', 'weight_kg', 'clinical_consent'], true))
                    ->flatten();
            @endphp
            @if($clinicalErrors->isNotEmpty())
                <div role="alert" class="rounded-control bg-status-risk-bg px-4 py-3 text-xs text-status-risk-fg">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach($clinicalErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif

        <form method="POST" action="{{ route('student.profile.clinical.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <fieldset class="space-y-3">
                <legend class="text-xs font-semibold text-ink">C1. Tinggi dan berat badan (IMT)</legend>
                <p class="text-xs text-ink-mute">Isi keduanya atau biarkan kosong. CampusWell tidak menampilkan kategori IMT.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label for="height_cm" class="block text-xs text-ink-mute">Tinggi (cm)</label>
                        <input id="height_cm" name="height_cm" type="number" min="50" max="250" step="0.1"
                            value="{{ old('height_cm', $profile->c1_height_weight['height_cm'] ?? '') }}"
                            class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    </div>
                    <div class="space-y-1.5">
                        <label for="weight_kg" class="block text-xs text-ink-mute">Berat (kg)</label>
                        <input id="weight_kg" name="weight_kg" type="number" min="1" max="400" step="0.1"
                            value="{{ old('weight_kg', $profile->c1_height_weight['weight_kg'] ?? '') }}"
                            class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    </div>
                </div>
            </fieldset>

            <div class="space-y-1.5">
                <label for="c2_h_pylori_history" class="block text-xs font-semibold text-ink">C2. Riwayat tes atau pengobatan H. pylori</label>
                <select id="c2_h_pylori_history" name="c2_h_pylori_history" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="positif" @selected($c2Value === 'positif')>Pernah dites positif</option>
                    <option value="negatif" @selected($c2Value === 'negatif')>Pernah dites negatif</option>
                    <option value="pernah_diobati" @selected($c2Value === 'pernah_diobati')>Pernah menjalani pengobatan</option>
                    <option value="tidak_tahu" @selected($c2Value === 'tidak_tahu')>Tidak tahu</option>
                    <option value="tidak_pernah" @selected($c2Value === 'tidak_pernah')>Tidak pernah</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="c3_family_cancer_history" class="block text-xs font-semibold text-ink">C3. Riwayat kanker lambung atau esofagus dalam keluarga</label>
                <select id="c3_family_cancer_history" name="c3_family_cancer_history" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="Ya" @selected($c3Value === 'Ya')>Ya</option>
                    <option value="Tidak" @selected($c3Value === 'Tidak')>Tidak</option>
                    <option value="Tidak tahu" @selected($c3Value === 'Tidak tahu')>Tidak tahu</option>
                </select>
            </div>

            @foreach(['c4_comorbidities' => 'C4. Kondisi kesehatan lain'] as $name => $label)
                <fieldset class="space-y-2">
                    <legend class="text-xs font-semibold text-ink">{{ $label }} (opsional)</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($clinicalChoices[$name] as $value => $choiceLabel)
                            <label class="flex items-start gap-2 text-xs text-ink">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}"
                                    @checked(is_array($selectedComorbidities) && in_array($value, $selectedComorbidities, true))
                                    class="mt-0.5 h-4 w-4 shrink-0 accent-ink">
                                <span>{{ $choiceLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="space-y-1.5">
                <label for="c5_pregnancy_possibility" class="block text-xs font-semibold text-ink">C5. Kemungkinan hamil (opsional)</label>
                <p class="text-xs text-ink-mute">Jawaban ini bersifat privat dan tidak ditampilkan dalam konteks dokter.</p>
                <select id="c5_pregnancy_possibility" name="c5_pregnancy_possibility" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="Ya" @selected($c5Value === 'Ya')>Ya</option>
                    <option value="Tidak" @selected($c5Value === 'Tidak')>Tidak</option>
                    <option value="Tidak tahu" @selected($c5Value === 'Tidak tahu')>Tidak tahu</option>
                    <option value="Tidak berlaku" @selected($c5Value === 'Tidak berlaku')>Tidak berlaku</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="c6_allergy_status" class="block text-xs font-semibold text-ink">C6. Alergi obat</label>
                <select id="c6_allergy_status" name="c6_allergy_status" class="h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink">
                    <option value="">Belum diisi</option>
                    <option value="Ya" @selected($c6Value === 'Ya')>Ada alergi obat</option>
                    <option value="Tidak" @selected($c6Value === 'Tidak')>Tidak ada alergi obat yang diketahui</option>
                    <option value="Tidak tahu" @selected($c6Value === 'Tidak tahu')>Tidak tahu</option>
                </select>
                <label for="c6_allergy_details" class="block pt-1 text-xs text-ink-mute">Jika ada, sebutkan obat dan reaksinya</label>
                <textarea id="c6_allergy_details" name="c6_allergy_details" rows="2" maxlength="1000"
                    class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-ink">{{ old('c6_allergy_details', $profile->c6_medication_allergies['details'] ?? '') }}</textarea>
            </div>

            @foreach(['c7_other_medications' => 'C7. Obat atau suplemen lain yang digunakan'] as $name => $label)
                <fieldset class="space-y-2">
                    <legend class="text-xs font-semibold text-ink">{{ $label }} (opsional)</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($clinicalChoices[$name] as $value => $choiceLabel)
                            <label class="flex items-start gap-2 text-xs text-ink">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}"
                                    @checked(is_array($selectedOtherMedications) && in_array($value, $selectedOtherMedications, true))
                                    class="mt-0.5 h-4 w-4 shrink-0 accent-ink">
                                <span>{{ $choiceLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    <label for="c7_medication_details" class="block pt-1 text-xs text-ink-mute">Rincian untuk pilihan lainnya</label>
                    <textarea id="c7_medication_details" name="c7_medication_details" rows="2" maxlength="1000"
                        class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-ink">{{ old('c7_medication_details', $profile->c7_other_medications['details'] ?? '') }}</textarea>
                </fieldset>
            @endforeach

            @foreach([
                'c8_pain_medications' => 'C8. Obat pereda nyeri yang digunakan',
                'c9_otc_acid_suppressants' => 'C9. Obat penekan asam lambung tanpa resep yang digunakan rutin',
            ] as $name => $label)
                @php
                    $selectedChoices = match ($name) {
                        'c8_pain_medications' => $selectedPainMedications,
                        default => $selectedOtcSuppressants,
                    };
                @endphp
                <fieldset class="space-y-2">
                    <legend class="text-xs font-semibold text-ink">{{ $label }} (opsional)</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($clinicalChoices[$name] as $value => $choiceLabel)
                            <label class="flex items-start gap-2 text-xs text-ink">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}"
                                    @checked(is_array($selectedChoices) && in_array($value, $selectedChoices, true))
                                    class="mt-0.5 h-4 w-4 shrink-0 accent-ink">
                                <span>{{ $choiceLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="rounded-control border border-line bg-surface-soft p-3.5">
                <label for="clinical_consent" class="flex cursor-pointer items-start gap-2.5">
                    <input type="checkbox" name="clinical_consent" id="clinical_consent" value="1"
                        {{ old('clinical_consent') ? 'checked' : '' }} required
                        class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer accent-ink">
                    <span class="text-xs leading-relaxed text-ink">
                        Saya menyetujui penyimpanan dan pemrosesan profil klinis opsional ini. Persetujuan ini tidak berarti saya menyetujui pembagian profil kepada dokter.
                    </span>
                </label>
            </div>

            <x-button type="submit" variant="primary" class="w-full">
                <span>Simpan Profil Klinis</span>
                <i data-lucide="lock-keyhole" class="h-4 w-4"></i>
            </x-button>
        </form>
    </x-card>

    <!-- Ganti Password (TEL-08) -->
    <x-card tone="surface" :bordered="true" class="space-y-4">
        <div>
            <h2 class="text-base font-bold text-ink">Keamanan Akun (Ganti Password)</h2>
            <p class="mt-1 text-xs text-ink-mute">Gunakan minimal 8 karakter untuk menjaga keamanan akun mahasiswa Anda.</p>
        </div>

        <form method="POST" action="{{ route('student.profile.password.update') }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-xs font-semibold text-ink mb-1">Password Saat Ini</label>
                <input id="current_password" type="password" name="current_password" required
                    class="w-full h-10 rounded-control border border-line bg-surface-soft px-3 text-sm text-ink">
                @error('current_password')
                    <p class="text-[11px] text-status-risk-fg mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label for="new_password" class="block text-xs font-semibold text-ink mb-1">Password Baru</label>
                    <input id="new_password" type="password" name="password" required minlength="8"
                        class="w-full h-10 rounded-control border border-line bg-surface-soft px-3 text-sm text-ink">
                </div>
                <div>
                    <label for="new_password_confirmation" class="block text-xs font-semibold text-ink mb-1">Konfirmasi Password Baru</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" required minlength="8"
                        class="w-full h-10 rounded-control border border-line bg-surface-soft px-3 text-sm text-ink">
                </div>
            </div>
            @error('password')
                <p class="text-[11px] text-status-risk-fg">{{ $message }}</p>
            @enderror

            <x-button type="submit" variant="secondary" class="w-full">Perbarui Password</x-button>
        </form>
    </x-card>

    <!-- Logout Button -->
    <div class="pt-4">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button type="submit" variant="danger" class="w-full">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Keluar dari Akun</span>
            </x-button>
        </form>
    </div>
</x-layouts.student>
