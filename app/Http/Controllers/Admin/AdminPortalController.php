<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlertState;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\CdsCase;
use App\Models\CdsConfigVersion;
use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPortalController extends Controller
{
    public function dashboard(): View
    {
        $since = now()->subDays(6)->toDateString();

        $totalStudents = User::where('role', 'student')->count();
        $pendingStudents = User::where('role', 'student')->where('verification_status', 'pending')->count();
        $activeDoctors = User::where('role', 'doctor')->where('is_active', true)->count();
        $onlineDoctors = Doctor::where('is_online', true)->count();
        $pendingCases = CdsCase::where('status', 'pending_review')->count();
        $approvedCases = CdsCase::where('status', 'approved')->count();
        $openTickets = ConsultTicket::whereIn('status', ['requested', 'accepted', 'active'])->count();

        $evals7d = CdsEvaluation::whereDate('date', '>=', $since)->get();
        $totalEvals7d = $evals7d->count();

        $levelCounts = [
            'NORMAL' => $evals7d->where('final_level', 'NORMAL')->count(),
            'PERHATIAN_MANDIRI' => $evals7d->where('final_level', 'PERHATIAN_MANDIRI')->count(),
            'PERLU_PERHATIAN' => $evals7d->where('final_level', 'PERLU_PERHATIAN')->count(),
        ];

        $levelPct = [];
        foreach ($levelCounts as $level => $count) {
            $levelPct[$level] = $totalEvals7d > 0 ? round(($count / $totalEvals7d) * 100, 1) : 0.0;
        }

        // Anti alert-fatigue metrics (Spesifikasi CDS v2.2 bagian 13)
        $activeEvaluatedUsers = max(1, $evals7d->pluck('user_id')->unique()->count());
        $modalPerUserWeek = $totalEvals7d > 0
            ? round($levelCounts['PERLU_PERHATIAN'] / $activeEvaluatedUsers, 2)
            : 0.0;
        $bannerActivePct = $levelPct['PERHATIAN_MANDIRI'];

        $alertStates7d = AlertState::whereDate('date', '>=', $since)->get();
        $dismissedTotal = $alertStates7d->where('dismiss_count', '>', 0)->count();
        $dismissedNoAction = $alertStates7d->where('dismiss_count', '>', 0)->where('action_taken', 'none')->count();
        $dismissalRatioPct = $dismissedTotal > 0 ? round(($dismissedNoAction / $dismissedTotal) * 100, 1) : 0.0;

        $riskUserIds = $evals7d->where('final_level', 'PERLU_PERHATIAN')->pluck('user_id')->unique();
        $consultConvertedUsers = $riskUserIds->isEmpty()
            ? 0
            : ConsultTicket::whereIn('student_id', $riskUserIds)
                ->where('requested_at', '>=', now()->subDays(7))
                ->distinct('student_id')
                ->count('student_id');
        $consultConversionPct = $riskUserIds->isNotEmpty()
            ? round(($consultConvertedUsers / $riskUserIds->count()) * 100, 1)
            : 0.0;

        $fatigueAlerts = [];
        if ($dismissalRatioPct > 70.0) {
            $fatigueAlerts[] = "Rasio pengabaian alert ({$dismissalRatioPct}%) melewati ambang 70%. Pertimbangkan evaluasi ulang sensitivitas aturan.";
        }
        if ($levelPct['PERLU_PERHATIAN'] > 10.0) {
            $fatigueAlerts[] = "Proporsi level PERLU_PERHATIAN ({$levelPct['PERLU_PERHATIAN']}%) di atas target 10%. Cek ambang skor.";
        }

        $recentAudits = AuditLog::with('actor:id,name,role')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'stats' => [
                'total_students' => $totalStudents,
                'pending_students' => $pendingStudents,
                'active_doctors' => $activeDoctors,
                'online_doctors' => $onlineDoctors,
                'open_tickets' => $openTickets,
                'pending_cases' => $pendingCases,
                'approved_cases' => $approvedCases,
                'total_evals_7d' => $totalEvals7d,
            ],
            'levelCounts' => $levelCounts,
            'levelPct' => $levelPct,
            'fatigueMetrics' => [
                'modal_per_user_week' => $modalPerUserWeek,
                'banner_active_pct' => $bannerActivePct,
                'dismissal_ratio_pct' => $dismissalRatioPct,
                'consult_conversion_pct' => $consultConversionPct,
            ],
            'fatigueAlerts' => $fatigueAlerts,
            'recentAudits' => $recentAudits,
        ]);
    }

    public function users(Request $request): View
    {
        $tab = $request->query('tab', 'student');
        if (! in_array($tab, ['student', 'doctor', 'admin'], true)) {
            $tab = 'student';
        }

        $statusFilter = $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $users = User::with('doctorProfile')
            ->where('role', $tab)
            ->when(
                $tab === 'student' && in_array($statusFilter, ['pending', 'verified', 'rejected'], true),
                fn ($q) => $q->where('verification_status', $statusFilter)
            )
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN verification_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'student' => User::where('role', 'student')->count(),
            'student_pending' => User::where('role', 'student')->where('verification_status', 'pending')->count(),
            'doctor' => User::where('role', 'doctor')->count(),
            'admin' => User::where('role', 'admin')->count(),
        ];

        return view('admin.users', [
            'users' => $users,
            'tab' => $tab,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'counts' => $counts,
        ]);
    }

    public function verifyUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:verified,rejected'],
            'rejected_reason' => ['nullable', 'required_if:decision,rejected', 'string', 'max:500'],
        ], [
            'rejected_reason.required_if' => 'Alasan penolakan NIM wajib diisi.',
        ]);

        $user->update([
            'verification_status' => $validated['decision'],
            'rejected_reason' => $validated['decision'] === 'rejected' ? $validated['rejected_reason'] : null,
        ]);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => $validated['decision'] === 'verified' ? 'USER_NIM_VERIFIED' : 'USER_NIM_REJECTED',
            'object_type' => 'users',
            'object_id' => $user->id,
            'details' => [
                'nim' => $user->nim,
                'reason' => $validated['rejected_reason'] ?? null,
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        AppNotification::create([
            'user_id' => $user->id,
            'title' => $validated['decision'] === 'verified' ? 'Akun NIM Terverifikasi' : 'Verifikasi NIM Ditolak',
            'body' => $validated['decision'] === 'verified'
                ? 'Akun mahasiswa Anda telah diverifikasi oleh Admin dan siap digunakan.'
                : 'Pengajuan NIM ditolak: '.$validated['rejected_reason'],
            'type' => 'verification',
            'action_url' => route('login'),
        ]);

        $label = $validated['decision'] === 'verified' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Verifikasi akun {$user->name} berhasil {$label}.");
    }

    public function bulkVerify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'user_ids.required' => 'Pilih minimal satu mahasiswa pending.',
        ]);

        $targets = User::where('role', 'student')
            ->whereIn('id', $validated['user_ids'])
            ->get();

        foreach ($targets as $student) {
            $student->update([
                'verification_status' => 'verified',
                'rejected_reason' => null,
            ]);

            AppNotification::create([
                'user_id' => $student->id,
                'title' => 'Akun NIM Terverifikasi',
                'body' => 'Akun mahasiswa Anda telah diverifikasi melalui persetujuan massal Admin.',
                'type' => 'verification',
                'action_url' => route('student.home'),
            ]);
        }

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'USER_BULK_VERIFIED',
            'object_type' => 'users',
            'object_id' => null,
            'details' => ['user_ids' => $targets->pluck('id')->all()],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', $targets->count().' akun mahasiswa berhasil diverifikasi.');
    }

    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active && $user->doctorProfile) {
            $user->doctorProfile->update(['is_online' => false]);
        }

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => $user->is_active ? 'USER_ACTIVATED' : 'USER_DEACTIVATED',
            'object_type' => 'users',
            'object_id' => $user->id,
            'details' => ['role' => $user->role],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Status aktif {$user->name} diperbarui.");
    }

    public function storeDoctor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:32', Rule::unique('users', 'nim')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'specialization' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $doctorUser = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'nim' => $validated['nim'] ?? null,
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'doctor',
                'verification_status' => 'verified',
                'is_active' => true,
            ]);

            Doctor::create([
                'user_id' => $user->id,
                'specialization' => $validated['specialization'],
                'is_online' => false,
                'auto_offline' => true,
            ]);

            return $user;
        });

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'DOCTOR_ACCOUNT_CREATED',
            'object_type' => 'users',
            'object_id' => $doctorUser->id,
            'details' => ['specialization' => $validated['specialization']],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.users', ['tab' => 'doctor'])
            ->with('success', "Akun {$doctorUser->name} berhasil dibuat.");
    }

    public function cdsRules(): View
    {
        $config = $this->loadCurrentConfig();
        $versions = CdsConfigVersion::with('changer:id,name')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('admin.cds-rules', [
            'config' => $config,
            'versions' => $versions,
            'approvedCasesCount' => CdsCase::where('status', 'approved')->count(),
            'pendingCasesCount' => CdsCase::where('status', 'pending_review')->count(),
        ]);
    }

    public function updateCdsRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sleep_lt_hours' => ['required', 'numeric', 'min:4', 'max:9'],
            'sleep_severe_hours' => ['required', 'numeric', 'min:2', 'max:7'],
            'fatigue_stress_min' => ['required', 'integer', 'min:2', 'max:5'],
            'fresh_max' => ['required', 'integer', 'min:1', 'max:4'],
            'late_eating_lt_hours' => ['required', 'numeric', 'min:0.5', 'max:5'],
            'gastric_stress_min' => ['required', 'integer', 'min:2', 'max:5'],
            'fatigue_mandiri_min' => ['required', 'integer', 'min:1', 'max:8'],
            'fatigue_perlu_min' => ['required', 'integer', 'min:2', 'max:12'],
            'gastric_mandiri_min' => ['required', 'integer', 'min:1', 'max:8'],
            'gastric_perlu_min' => ['required', 'integer', 'min:2', 'max:12'],
            'cbr_enabled' => ['nullable', 'boolean'],
            'cbr_min_approved_cases' => ['required', 'integer', 'min:10', 'max:200'],
            'cbr_similarity_min' => ['required', 'numeric', 'min:0.5', 'max:0.99'],
            'notes' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'notes.required' => 'Catatan perubahan versi aturan wajib diisi untuk audit.',
        ]);

        if ((int) $validated['fatigue_perlu_min'] <= (int) $validated['fatigue_mandiri_min']) {
            return back()->withInput()->withErrors([
                'fatigue_perlu_min' => 'Ambang PERLU_PERHATIAN kelelahan harus lebih besar dari PERHATIAN_MANDIRI.',
            ]);
        }
        if ((int) $validated['gastric_perlu_min'] <= (int) $validated['gastric_mandiri_min']) {
            return back()->withInput()->withErrors([
                'gastric_perlu_min' => 'Ambang PERLU_PERHATIAN lambung harus lebih besar dari PERHATIAN_MANDIRI.',
            ]);
        }

        $config = $this->loadCurrentConfig();
        $nextVersion = $this->bumpVersion($config['rules_version'] ?? '2.2.0');

        $config['rules_version'] = $nextVersion;
        $config['fatigue']['sleep_points'] = [
            ['lt' => (float) $validated['sleep_severe_hours'], 'pts' => 3],
            ['lt' => (float) $validated['sleep_lt_hours'], 'pts' => 2],
            ['lt' => 7.0, 'pts' => 1],
        ];
        $config['fatigue']['stress']['min'] = (int) $validated['fatigue_stress_min'];
        $config['fatigue']['subjective']['fresh_max'] = (int) $validated['fresh_max'];
        $config['fatigue']['evidence']['extreme_sleep_lt'] = (float) $validated['sleep_severe_hours'];
        $config['gastric']['late_eating']['lt_hours'] = (float) $validated['late_eating_lt_hours'];
        $config['gastric']['stress']['min'] = (int) $validated['gastric_stress_min'];
        $config['levels']['fatigue']['mandiri_min'] = (int) $validated['fatigue_mandiri_min'];
        $config['levels']['fatigue']['perlu_min'] = (int) $validated['fatigue_perlu_min'];
        $config['levels']['gastric']['mandiri_min'] = (int) $validated['gastric_mandiri_min'];
        $config['levels']['gastric']['perlu_min'] = (int) $validated['gastric_perlu_min'];
        $config['cbr']['enabled'] = $request->boolean('cbr_enabled');
        $config['cbr']['min_approved_cases'] = (int) $validated['cbr_min_approved_cases'];
        $config['cbr']['similarity_min'] = round((float) $validated['cbr_similarity_min'], 2);

        $this->persistConfigVersion($config, $request->user()->id, $validated['notes'], 'CDS_RULES_UPDATED', $request->ip());

        return redirect()->route('admin.cds-rules')
            ->with('success', "Konfigurasi aturan CDS versi {$nextVersion} berhasil disimpan.");
    }

    public function rollbackCdsRules(Request $request, CdsConfigVersion $configVersion): RedirectResponse
    {
        $config = $configVersion->config_json;
        $currentVersion = $this->loadCurrentConfig()['rules_version'] ?? '2.2.0';
        $nextVersion = $this->bumpVersion($currentVersion);
        $config['rules_version'] = $nextVersion;

        $this->persistConfigVersion(
            $config,
            $request->user()->id,
            "Rollback ke konfigurasi versi {$configVersion->version} (ID #{$configVersion->id})",
            'CDS_RULES_ROLLED_BACK',
            $request->ip()
        );

        return redirect()->route('admin.cds-rules')
            ->with('success', "Konfigurasi dikembalikan ke versi {$configVersion->version} sebagai rilis {$nextVersion}.");
    }

    public function auditLog(Request $request): View
    {
        $logs = $this->filteredAuditQuery($request)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-log', [
            'logs' => $logs,
            'actions' => $actions,
            'filters' => [
                'action' => (string) $request->query('action', ''),
                'date_from' => (string) $request->query('date_from', ''),
                'date_to' => (string) $request->query('date_to', ''),
                'q' => (string) $request->query('q', ''),
            ],
        ]);
    }

    public function exportAuditLog(Request $request): StreamedResponse
    {
        $rows = $this->filteredAuditQuery($request)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $filename = 'campuswell-audit-log-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Waktu', 'Aktor', 'Role', 'Aksi', 'Objek', 'ID Objek', 'Metadata']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->created_at?->toIso8601String() ?? '',
                    $row->actor?->name ?? 'Sistem',
                    $row->actor?->role ?? '-',
                    $row->action,
                    $row->object_type,
                    $row->object_id ?? '',
                    json_encode($row->details ?? [], JSON_UNESCAPED_UNICODE),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function system(): View
    {
        return view('admin.system', [
            'onlineExpiryMinutes' => (int) SystemSetting::getValue('ticket_online_expiry_minutes', 30),
            'offlineExpiryMinutes' => (int) SystemSetting::getValue('ticket_offline_expiry_minutes', 120),
            'maintenanceNotice' => (string) (SystemSetting::getValue('maintenance_notice', '') ?? ''),
            'lastBackupAt' => SystemSetting::getValue('last_backup_at'),
            'cdsVersion' => $this->loadCurrentConfig()['rules_version'] ?? '2.2.0',
            'approvedCasesCount' => CdsCase::where('status', 'approved')->count(),
            'pendingCasesCount' => CdsCase::where('status', 'pending_review')->count(),
            'environment' => [
                'app_env' => config('app.env'),
                'php_version' => PHP_VERSION,
                'db_driver' => config('database.default'),
                'session_lifetime' => config('session.lifetime'),
            ],
        ]);
    }

    public function updateSystem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ticket_online_expiry_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'ticket_offline_expiry_minutes' => ['required', 'integer', 'min:30', 'max:720'],
            'maintenance_notice' => ['nullable', 'string', 'max:300'],
        ]);

        SystemSetting::setValue('ticket_online_expiry_minutes', (int) $validated['ticket_online_expiry_minutes'], $request->user()->id);
        SystemSetting::setValue('ticket_offline_expiry_minutes', (int) $validated['ticket_offline_expiry_minutes'], $request->user()->id);
        SystemSetting::setValue('maintenance_notice', trim((string) ($validated['maintenance_notice'] ?? '')), $request->user()->id);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'SYSTEM_SETTINGS_UPDATED',
            'object_type' => 'system_settings',
            'object_id' => null,
            'details' => $validated,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    public function triggerBackup(Request $request): RedirectResponse
    {
        $timestamp = now()->toIso8601String();
        SystemSetting::setValue('last_backup_at', $timestamp, $request->user()->id);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'SYSTEM_BACKUP_RECORDED',
            'object_type' => 'system_settings',
            'object_id' => null,
            'details' => ['recorded_at' => $timestamp],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Snapshot metadata backup berhasil dicatat.');
    }

    /**
     * @return Builder<AuditLog>
     */
    private function filteredAuditQuery(Request $request)
    {
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $search = trim((string) $request->query('q', ''));

        return AuditLog::with('actor:id,name,nim,role')
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('action', 'like', "%{$search}%")
                        ->orWhere('object_type', 'like', "%{$search}%")
                        ->orWhereHas('actor', fn ($actorQ) => $actorQ->where('name', 'like', "%{$search}%")->orWhere('nim', 'like', "%{$search}%"));
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function loadCurrentConfig(): array
    {
        $latest = CdsConfigVersion::orderByDesc('id')->first();
        if ($latest && is_array($latest->config_json)) {
            return $latest->config_json;
        }

        $raw = file_get_contents(config_path('cds_config.json'));

        return is_string($raw) ? (json_decode($raw, true) ?? []) : [];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function persistConfigVersion(
        array $config,
        int $actorId,
        string $notes,
        string $auditAction,
        ?string $ipAddress = null
    ): void {
        $versionRecord = CdsConfigVersion::create([
            'version' => $config['rules_version'],
            'config_json' => $config,
            'changed_by' => $actorId,
            'approved_by_expert' => true,
            'notes' => $notes,
        ]);

        file_put_contents(
            config_path('cds_config.json'),
            json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL
        );

        AuditLog::create([
            'actor_id' => $actorId,
            'action' => $auditAction,
            'object_type' => 'cds_config_versions',
            'object_id' => $versionRecord->id,
            'details' => [
                'version' => $config['rules_version'],
                'notes' => $notes,
            ],
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }

    private function bumpVersion(string $version): string
    {
        $parts = explode('.', $version);
        if (count($parts) === 3 && is_numeric($parts[2])) {
            $parts[2] = (string) ((int) $parts[2] + 1);

            return implode('.', $parts);
        }

        return $version.'.1';
    }
}
