<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AttendanceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'check_in_start',
        'official_check_in_time',
        'check_in_end',
        'check_out_start',
        'check_out_end',
        'late_tolerance',
        'cooldown_seconds',
    ];

    protected $casts = [
        'late_tolerance' => 'integer',
        'cooldown_seconds' => 'integer',
    ];

    /**
     * Clear cached settings on save/delete.
     */
    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('attendance_settings_singleton');
        });

        static::deleted(function () {
            Cache::forget('attendance_settings_singleton');
        });
    }

    /**
     * Get the active attendance setting with automatic caching (Phase 27).
     */
    public static function getSettings(): self
    {
        return Cache::remember('attendance_settings_singleton', 3600, function () {
            return self::firstOrCreate(
                ['id' => 1],
                [
                    'check_in_start' => '05:00',
                    'official_check_in_time' => '07:00',
                    'check_in_end' => '09:00',
                    'check_out_start' => '13:00',
                    'check_out_end' => '18:00',
                    'late_tolerance' => 15,
                    'cooldown_seconds' => 30,
                ]
            );
        });
    }
}
