<?php

namespace Database\Seeders;

use App\Models\AttendanceSetting;
use App\Models\User;
use App\Models\WorkingDay;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Admin User
        User::updateOrCreate(
            ['email' => 'admin@sekolah.id'],
            [
                'name' => 'Administrator Sekolah',
                'role' => User::ROLE_ADMIN,
                'password' => 'password',
            ]
        );

        // 2. Operator User
        User::updateOrCreate(
            ['email' => 'operator@sekolah.id'],
            [
                'name' => 'Petugas Operator Presensi',
                'role' => User::ROLE_OPERATOR,
                'password' => 'password',
            ]
        );

        AttendanceSetting::getSettings();
        WorkingDay::seedDefaults();
    }
}
