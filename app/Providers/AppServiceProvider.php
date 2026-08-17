<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Superadmin bypass: Admin has all permissions
        Gate::before(function (User $user, string $ability) {
            if ($user->isAdmin()) {
                return true;
            }
        });

        // Dynamic Gate resolution using User::hasPermission
        $permissions = [
            'attendance.live',
            'attendance.history',
            'attendance.recap',
            'attendance.recap.update',
            'attendance.view',
            'attendance.students.manual',
            'attendance.teachers.manual',
            'attendance.today.update',
            'attendance-settings.view',
            'attendance-settings.update',
            'holiday.view',
            'holiday.create',
            'holiday.update',
            'holiday.delete',
            'working-days.view',
            'working-days.update',
            'student.view',
            'student.create',
            'student.update',
            'student.delete',
            'teacher.view',
            'teacher.create',
            'teacher.update',
            'teacher.delete',
            'class.view',
            'class.create',
            'class.update',
            'class.delete',
            'teacher-schedule.view',
            'teacher-schedule.create',
            'teacher-schedule.update',
            'teacher-schedule.delete',
            'fingerprint.view',
            'fingerprint.enroll',
            'fingerprint.delete',
            'fingerprint.identify',
            'fingerprint.test-reader',
            'user.view',
            'user.create',
            'user.update',
            'user.delete',
            'school.view',
            'school.update',
            'backup.manage',
            'audit-log.view',
        ];

        foreach ($permissions as $permission) {
            Gate::define($permission, function (User $user) use ($permission) {
                return $user->hasPermission($permission);
            });
        }
    }
}
