<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
     * Get the active attendance setting or create default.
     */
    public static function getSettings(): self
    {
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
    }
}
