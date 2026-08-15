<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkingDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'day_of_week',
        'day_name',
        'is_active',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Default Indonesian Working Days (Monday-Saturday active, Sunday inactive).
     */
    public static function seedDefaults(): void
    {
        $defaults = [
            1 => ['day_name' => 'Senin', 'is_active' => true],
            2 => ['day_name' => 'Selasa', 'is_active' => true],
            3 => ['day_name' => 'Rabu', 'is_active' => true],
            4 => ['day_name' => 'Kamis', 'is_active' => true],
            5 => ['day_name' => 'Jumat', 'is_active' => true],
            6 => ['day_name' => 'Sabtu', 'is_active' => true],
            7 => ['day_name' => 'Minggu', 'is_active' => false],
        ];

        foreach ($defaults as $dow => $data) {
            self::updateOrCreate(
                ['day_of_week' => $dow],
                $data
            );
        }
    }
}
