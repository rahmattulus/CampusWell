<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting !== null ? $setting->value : $default;
    }

    public static function setValue(string $key, mixed $value, ?int $updatedBy = null): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => is_null($value) ? null : (string) $value,
                'updated_by' => $updatedBy,
            ]
        );
    }
}
