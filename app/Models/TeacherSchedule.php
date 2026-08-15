<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSchedule extends Model
{
    use HasFactory;

    public const TYPE_TEACHING = 'teaching';
    public const TYPE_DUTY = 'duty';

    protected $fillable = [
        'teacher_id',
        'day_of_week',
        'type',
        'status',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
    ];

    /**
     * Map day of week number (1..7) to Indonesian day name.
     */
    public function getDayNameAttribute(): string
    {
        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        return $days[$this->day_of_week] ?? 'Tidak Diketahui';
    }

    /**
     * Get human-readable label for task type.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_TEACHING => 'Mengajar',
            self::TYPE_DUTY => 'Piket',
            default => ucfirst($this->type),
        };
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
