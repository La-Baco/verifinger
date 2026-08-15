<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Fingerprint extends Model
{
    use HasFactory;

    protected $fillable = [
        'person_type',
        'person_id',
        'finger_name',
        'finger_index',
        'template',
    ];

    /**
     * Hidden fields to prevent leaking biometric template to client/JSON by default.
     */
    protected $hidden = [
        'template',
    ];

    /**
     * Get the owning fingerable model (Student or Teacher).
     */
    public function fingerable(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'person_type', 'person_id');
    }
}
