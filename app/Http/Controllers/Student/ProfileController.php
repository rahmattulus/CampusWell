<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->profile()->firstOrFail();

        return view('student.profile', compact('profile'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'p1_gastric_history' => ['required', 'in:Ya,Tidak,Tidak tahu'],
            'p2_smoking' => ['required', 'in:Tidak,Kadang,Rutin'],
            'p3_nsaid_usage' => ['required', 'in:Tidak,Kadang,Rutin'],
            'p5_ulcer_history' => ['required', 'in:Ya,Tidak,Tidak tahu'],
            'p6_corticosteroid_usage' => ['required', 'in:Tidak,Kadang,Rutin'],
            'p7_alcohol_usage' => ['required', 'in:Tidak,Kadang,Rutin'],
            'consent' => ['required', 'accepted'],
        ], [
            'p1_gastric_history.required' => 'Pilih riwayat maag/GERD.',
            'p2_smoking.required' => 'Pilih kebiasaan merokok.',
            'p3_nsaid_usage.required' => 'Pilih pemakaian obat pereda nyeri.',
            'p5_ulcer_history.required' => 'Pilih riwayat tukak/perdarahan lambung atau endoskopi.',
            'p6_corticosteroid_usage.required' => 'Pilih pemakaian kortikosteroid.',
            'p7_alcohol_usage.required' => 'Pilih kebiasaan konsumsi alkohol.',
            'p1_gastric_history.in' => 'Pilihan riwayat maag/GERD tidak valid.',
            'p2_smoking.in' => 'Pilihan kebiasaan merokok tidak valid.',
            'p3_nsaid_usage.in' => 'Pilihan pemakaian obat pereda nyeri tidak valid.',
            'p5_ulcer_history.in' => 'Pilihan riwayat tukak/perdarahan lambung atau endoskopi tidak valid.',
            'p6_corticosteroid_usage.in' => 'Pilihan pemakaian kortikosteroid tidak valid.',
            'p7_alcohol_usage.in' => 'Pilihan kebiasaan konsumsi alkohol tidak valid.',
            'consent.required' => 'Persetujuan pemrosesan data kesehatan wajib dicentang.',
            'consent.accepted' => 'Persetujuan pemrosesan data kesehatan wajib dicentang.',
        ]);

        $profile = $request->user()->profile()->firstOrFail();
        $profile->update([
            'p1_gastric_history' => $validated['p1_gastric_history'],
            'p2_smoking' => $validated['p2_smoking'],
            'p3_nsaid_usage' => $validated['p3_nsaid_usage'],
            'p5_ulcer_history' => $validated['p5_ulcer_history'],
            'p6_corticosteroid_usage' => $validated['p6_corticosteroid_usage'],
            'p7_alcohol_usage' => $validated['p7_alcohol_usage'],
            'consent_at' => now(),
        ]);

        return redirect()->route('student.profile')
            ->with('success', 'Profil faktor risiko berhasil diperbarui.');
    }

    public function updateClinical(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:250'],
            'weight_kg' => ['nullable', 'numeric', 'min:1', 'max:400'],
            'c2_h_pylori_history' => ['nullable', 'in:positif,negatif,pernah_diobati,tidak_tahu,tidak_pernah'],
            'c3_family_cancer_history' => ['nullable', 'in:Ya,Tidak,Tidak tahu'],
            'c4_comorbidities' => ['sometimes', 'array'],
            'c4_comorbidities.*' => ['string', 'distinct', 'in:asma,diabetes,anemia,penyakit_hati,penyakit_ginjal,tiroid,kecemasan,depresi'],
            'c5_pregnancy_possibility' => ['nullable', 'in:Ya,Tidak,Tidak tahu,Tidak berlaku'],
            'c6_allergy_status' => ['nullable', 'in:Ya,Tidak,Tidak tahu'],
            'c6_allergy_details' => ['nullable', 'string', 'max:1000'],
            'c7_other_medications' => ['sometimes', 'array'],
            'c7_other_medications.*' => ['string', 'distinct', 'in:doksisiklin,ssri,metformin,zat_besi,jamu,lainnya'],
            'c7_medication_details' => ['nullable', 'string', 'max:1000'],
            'c8_pain_medications' => ['sometimes', 'array'],
            'c8_pain_medications.*' => ['string', 'distinct', 'in:ibuprofen,asam_mefenamat,diklofenak,aspirin'],
            'c9_otc_acid_suppressants' => ['sometimes', 'array'],
            'c9_otc_acid_suppressants.*' => ['string', 'distinct', 'in:antasida,ppi,h2_blocker'],
            'clinical_consent' => ['required', 'accepted'],
        ], [
            'clinical_consent.required' => 'Persetujuan profil klinis wajib dicentang.',
            'clinical_consent.accepted' => 'Persetujuan profil klinis wajib dicentang.',
        ]);

        $validationErrors = [];

        if (isset($validated['height_cm']) !== isset($validated['weight_kg'])) {
            $validationErrors['height_cm'] = 'Isi tinggi dan berat badan bersama-sama, atau kosongkan keduanya.';
        }

        if (
            ($validated['c6_allergy_status'] ?? null) === 'Ya'
            && blank($validated['c6_allergy_details'] ?? null)
        ) {
            $validationErrors['c6_allergy_details'] = 'Jelaskan alergi obat yang diketahui.';
        }

        if (
            in_array('lainnya', $validated['c7_other_medications'] ?? [], true)
            && blank($validated['c7_medication_details'] ?? null)
        ) {
            $validationErrors['c7_medication_details'] = 'Jelaskan obat atau suplemen lainnya.';
        }

        if ($validationErrors !== []) {
            throw ValidationException::withMessages($validationErrors);
        }

        $heightWeight = ($validated['height_cm'] ?? null) === null
            ? null
            : [
                'height_cm' => $validated['height_cm'],
                'weight_kg' => $validated['weight_kg'],
            ];
        $allergies = ($validated['c6_allergy_status'] ?? null) === null
            ? null
            : [
                'status' => $validated['c6_allergy_status'],
                'details' => ($validated['c6_allergy_status'] ?? null) === 'Ya'
                    ? $validated['c6_allergy_details']
                    : null,
            ];
        $otherMedicationChoices = $validated['c7_other_medications'] ?? [];
        $otherMedicationDetails = in_array('lainnya', $otherMedicationChoices, true)
            ? ($validated['c7_medication_details'] ?? null)
            : null;
        $otherMedications = ($validated['c7_other_medications'] ?? []) === []
            && blank($otherMedicationDetails)
            ? null
            : [
                'medications' => $otherMedicationChoices,
                'details' => $otherMedicationDetails,
            ];

        $profile = $request->user()->profile()->firstOrFail();
        $profile->update([
            'c1_height_weight' => $heightWeight,
            'c2_h_pylori_history' => isset($validated['c2_h_pylori_history'])
                ? ['history' => $validated['c2_h_pylori_history']]
                : null,
            'c3_family_cancer_history' => isset($validated['c3_family_cancer_history'])
                ? ['history' => $validated['c3_family_cancer_history']]
                : null,
            'c4_comorbidities' => $validated['c4_comorbidities'] ?? null,
            'c5_pregnancy_possibility' => isset($validated['c5_pregnancy_possibility'])
                ? ['possibility' => $validated['c5_pregnancy_possibility']]
                : null,
            'c6_medication_allergies' => $allergies,
            'c7_other_medications' => $otherMedications,
            'c8_pain_medications' => $validated['c8_pain_medications'] ?? null,
            'c9_otc_acid_suppressants' => $validated['c9_otc_acid_suppressants'] ?? null,
            'consent_clinical_at' => now(),
        ]);

        return redirect()->route('student.profile')
            ->with('success', 'Profil klinis opsional berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak sesuai.',
        ]);

        if (! Hash::check($validated['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $request->user()->update(['password' => $validated['password']]);

        return redirect()->route('student.profile')
            ->with('success', 'Password akun berhasil diperbarui.');
    }
}
