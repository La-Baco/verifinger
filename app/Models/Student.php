<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_id',
        'nis',
        'name',
        'gender',
        'phone',
        'address',
        'status',
    ];

    /**
     * Get the class of the student.
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * Get all of the student's fingerprints (polymorphic).
     */
    public function fingerprints(): MorphMany
    {
        return $this->morphMany(Fingerprint::class, 'fingerable', 'person_type', 'person_id');
    }

    /**
     * Get all of the student's attendances (polymorphic).
     */
    public function attendances(): MorphMany
    {
        return $this->morphMany(Attendance::class, 'attendable');
    }
}
