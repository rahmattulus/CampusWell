<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Show the 2-step registration form (M-02).
     */
    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    /**
     * Handle a registration request for students.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // Langkah 1: Akun Mahasiswa
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30', 'unique:users,nim'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],

            // Langkah 2: Profil Faktor Risiko Wajib
            'p1_gastric_history' => ['required', 'in:Ya,Tidak,Tidak tahu'],
            'p2_smoking' => ['required', 'in:Tidak,Kadang,Rutin'],
            'p3_nsaid_usage' => ['required', 'in:Tidak,Kadang,Rutin'],
            'p5_ulcer_history' => ['required', 'in:Ya,Tidak,Tidak tahu'],
            'p6_corticosteroid_usage' => ['required', 'in:Tidak,Kadang,Rutin'],
            'p7_alcohol_usage' => ['required', 'in:Tidak,Kadang,Rutin'],
            'consent' => ['required', 'accepted'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM ini sudah terdaftar.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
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

        $user = DB::transaction(function () use ($validated) {
            // 1. Create student user with pending status
            $newUser = User::create([
                'name' => $validated['name'],
                'nim' => $validated['nim'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'student',
                'verification_status' => 'pending',
            ]);

            // 2. Create user profile with consent
            UserProfile::create([
                'user_id' => $newUser->id,
                'p1_gastric_history' => $validated['p1_gastric_history'],
                'p2_smoking' => $validated['p2_smoking'],
                'p3_nsaid_usage' => $validated['p3_nsaid_usage'],
                'p5_ulcer_history' => $validated['p5_ulcer_history'],
                'p6_corticosteroid_usage' => $validated['p6_corticosteroid_usage'],
                'p7_alcohol_usage' => $validated['p7_alcohol_usage'],
                'consent_at' => now(),
            ]);

            return $newUser;
        });

        // Log the newly registered user in
        Auth::login($user);

        return redirect()->route('verification.notice')
            ->with('success', 'Registrasi berhasil! Akunmu sedang menunggu verifikasi oleh Admin.');
    }
}
