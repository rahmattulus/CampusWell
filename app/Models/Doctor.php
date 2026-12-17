<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'specialization',
        'sip_number',
        'practice_schedule',
        'weekly_schedule',
        'is_online',
        'auto_offline',
        'phone',
        'bio',
        'photo_path',
        'notification_preferences',
    ];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'auto_offline' => 'boolean',
            'weekly_schedule' => 'array',
            'notification_preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/'.ltrim($this->photo_path, '/'));
    }

    /**
     * @return array<string, string>
     */
    public function practiceScheduleMap(): array
    {
        $decoded = json_decode((string) $this->practice_schedule, true);

        if (is_array($decoded)) {
            return array_filter(
                $decoded,
                static fn (mixed $value, mixed $day): bool => is_string($day)
                    && is_string($value)
                    && in_array($day, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], true),
                ARRAY_FILTER_USE_BOTH
            );
        }

        if (! preg_match(
            '/^(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu)\s+-\s+(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu),\s*(\d{2}:\d{2})\s+-\s*(\d{2}:\d{2})(?:\s+WIB)?$/',
            (string) $this->practice_schedule,
            $matches
        )) {
            return [];
        }

        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $start = array_search($matches[1], $days, true);
        $end = array_search($matches[2], $days, true);

        if ($start === false || $end === false || $start > $end) {
            return [];
        }

        $schedule = [];
        foreach ($days as $index => $day) {
            $schedule[$day] = $index >= $start && $index <= $end
                ? "{$matches[3]} - {$matches[4]}"
                : 'Libur';
        }

        return $schedule;
    }

    public function practiceScheduleSummary(): string
    {
        $schedule = array_filter(
            $this->practiceScheduleMap(),
            static fn (string $hours): bool => $hours !== 'Libur'
        );

        if ($schedule === []) {
            return $this->practice_schedule
                ? (string) $this->practice_schedule
                : 'Jadwal belum tersedia';
        }

        return collect($schedule)
            ->map(fn (string $hours, string $day): string => "{$day}: {$hours}")
            ->implode(', ');
    }
}
