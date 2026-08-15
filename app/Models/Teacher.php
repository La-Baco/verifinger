<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'nip',
        'name',
        'gender',
        'phone',
        'address',
        'status',
    ];

    /**
     * Get all of the teacher's fingerprints (polymorphic).
     */
    public function fingerprints(): MorphMany
    {
        return $this->morphMany(Fingerprint::class, 'fingerable', 'person_type', 'person_id');
    }

    /**
     * Get all of the teacher's attendances (polymorphic).
     */
    public function attendances(): MorphMany
    {
        return $this->morphMany(Attendance::class, 'attendable');
    }

    /**
     * Get all schedules (Teaching and Duty tasks) for this teacher.
     */
    public function teacherSchedules(): HasMany
    {
        return $this->hasMany(TeacherSchedule::class);
    }

    /**
     * Alias for teacherSchedules.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(TeacherSchedule::class);
    }

    /**
     * Determine if teacher has an active teaching or duty obligation on a given day.
     */
    public function hasTeacherDutyToday(?int $dayOfWeek = null): bool
    {
        $day = $dayOfWeek ?? Carbon::now()->dayOfWeekIso;

        return $this->teacherSchedules()
            ->where('day_of_week', $day)
            ->where('status', 'active')
            ->exists();
    }

    /**
     * Helper for attendance duty check.
     */
    public function hasAttendanceDutyOn(int $dayOfWeek): bool
    {
        return $this->hasTeacherDutyToday($dayOfWeek);
    }
}
