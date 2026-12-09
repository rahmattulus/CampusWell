<?php

namespace App\Services;

use App\Models\HabitLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ComplaintEpisodeService
{
    /**
     * @return array{
     *     episode_id: int|null,
     *     duration_band: string|null,
     *     details_asked_on: string|null,
     *     previous_severity: int|null,
     *     full_details_due: bool,
     *     requires_duration_band: bool,
     *     requires_full_details: bool
     * }
     */
    public function assessment(User $user, Carbon $date, ?HabitLog $todayLog, ?int $severity): array
    {
        $dateString = $date->toDateString();
        $episode = $this->activeEpisodeQuery($user->id, $date)->first();
        $previousLog = HabitLog::query()
            ->where('user_id', $user->id)
            ->whereDate('date', '>=', $date->copy()->subDays(2)->toDateString())
            ->whereDate('date', '<', $dateString)
            ->whereNotNull('severity')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first(['severity']);
        $previousSeverity = $previousLog?->severity === null
            ? null
            : (int) $previousLog->severity;
        $detailsAskedOn = $episode?->details_asked_on === null
            ? null
            : Carbon::parse($episode->details_asked_on)->toDateString();
        $fullDetailsDue = $episode === null
            || $detailsAskedOn === null
            || Carbon::parse($detailsAskedOn)->addDays(7)->lte($date);
        $severityIncreased = $severity !== null
            && $previousSeverity !== null
            && $severity >= $previousSeverity + 2;
        $detailsAskedToday = $todayLog?->severity !== null && $detailsAskedOn === $dateString;

        return [
            'episode_id' => $episode === null ? null : (int) $episode->id,
            'duration_band' => $episode?->duration_band,
            'details_asked_on' => $detailsAskedOn,
            'previous_severity' => $previousSeverity,
            'full_details_due' => $fullDetailsDue,
            'requires_duration_band' => $episode === null || $episode->duration_band === null,
            'requires_full_details' => $fullDetailsDue || $severityIncreased || $detailsAskedToday,
        ];
    }

    /**
     * @return array{complaint_detail: array<string, mixed>, infection_hints: array<int, string>}
     */
    public function latestDetails(User $user, Carbon $date, ?HabitLog $todayLog): array
    {
        $episode = $this->activeEpisodeQuery($user->id, $date)->first(['started_on']);
        $habitLog = $todayLog?->severity !== null
            ? $todayLog
            : ($episode === null ? null : HabitLog::query()
                ->where('user_id', $user->id)
                ->whereDate('date', '>=', Carbon::parse($episode->started_on)->toDateString())
                ->whereDate('date', '<=', $date->toDateString())
                ->whereNotNull('severity')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->first());

        return [
            'complaint_detail' => $habitLog?->complaint_detail ?? [],
            'infection_hints' => $habitLog?->infection_hints ?? [],
        ];
    }

    public function record(
        User $user,
        Carbon $date,
        bool $requiresFullDetails,
        ?string $durationBand
    ): void {
        $episode = $this->activeEpisodeQuery($user->id, $date)
            ->lockForUpdate()
            ->first();
        $dateString = $date->toDateString();

        if ($episode === null) {
            if ($durationBand === null) {
                throw new RuntimeException('A new complaint episode requires a duration band.');
            }

            DB::table('complaint_episodes')->insert([
                'user_id' => $user->id,
                'started_on' => $dateString,
                'ended_on' => $dateString,
                'duration_band' => $durationBand,
                'details_asked_on' => $dateString,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        $updates = [
            'ended_on' => $dateString,
            'updated_at' => now(),
        ];

        if ($requiresFullDetails) {
            if ($durationBand === null) {
                throw new RuntimeException('A full complaint review requires a duration band.');
            }

            $updates['duration_band'] = $durationBand;
            $updates['details_asked_on'] = $dateString;
        }

        DB::table('complaint_episodes')
            ->where('id', $episode->id)
            ->update($updates);
    }

    private function activeEpisodeQuery(int $userId, Carbon $date): Builder
    {
        return DB::table('complaint_episodes')
            ->where('user_id', $userId)
            ->whereDate('started_on', '<=', $date->toDateString())
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('ended_on')
                    ->orWhereDate('ended_on', '>=', $date->copy()->subDays(2)->toDateString());
            })
            ->orderByDesc('started_on')
            ->orderByDesc('id');
    }
}
