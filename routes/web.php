<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecapController;
use App\Http\Controllers\AttendanceSettingController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FingerprintController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\ManualAttendanceController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SchoolSettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeacherScheduleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkingDayController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Siswa (Admin CRUD, Operator View Only)
    Route::middleware('can:student.create')->group(function () {
        Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('students', [StudentController::class, 'store'])->name('students.store');
    });
    Route::middleware('can:student.update')->group(function () {
        Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
    });
    Route::middleware('can:student.delete')->group(function () {
        Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
    });
    Route::middleware('can:student.view')->group(function () {
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
    });

    // Guru (Admin CRUD, Operator View Only)
    Route::middleware('can:teacher.create')->group(function () {
        Route::get('teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
        Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
    });
    Route::middleware('can:teacher.update')->group(function () {
        Route::get('teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
        Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
    });
    Route::middleware('can:teacher.delete')->group(function () {
        Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
    });
    Route::middleware('can:teacher.view')->group(function () {
        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show');
    });

    // Master Kelas (Admin CRUD, Operator View Only)
    Route::middleware('can:class.create')->group(function () {
        Route::get('classes/create', [SchoolClassController::class, 'create'])->name('classes.create');
        Route::post('classes', [SchoolClassController::class, 'store'])->name('classes.store');
    });
    Route::middleware('can:class.update')->group(function () {
        Route::get('classes/{class}/edit', [SchoolClassController::class, 'edit'])->name('classes.edit');
        Route::put('classes/{class}', [SchoolClassController::class, 'update'])->name('classes.update');
    });
    Route::middleware('can:class.delete')->group(function () {
        Route::delete('classes/{class}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');
    });
    Route::middleware('can:class.view')->group(function () {
        Route::get('classes', [SchoolClassController::class, 'index'])->name('classes.index');
        Route::get('classes/{class}', [SchoolClassController::class, 'show'])->name('classes.show');
    });

    // Jadwal Tugas Guru (Admin CRUD, Operator View Only)
    Route::middleware('can:teacher-schedule.create')->group(function () {
        Route::get('teacher-schedules/create', [TeacherScheduleController::class, 'create'])->name('teacher-schedules.create');
        Route::post('teacher-schedules', [TeacherScheduleController::class, 'store'])->name('teacher-schedules.store');
    });
    Route::middleware('can:teacher-schedule.update')->group(function () {
        Route::get('teacher-schedules/{teacher_schedule}/edit', [TeacherScheduleController::class, 'edit'])->name('teacher-schedules.edit');
        Route::put('teacher-schedules/{teacher_schedule}', [TeacherScheduleController::class, 'update'])->name('teacher-schedules.update');
    });
    Route::middleware('can:teacher-schedule.delete')->group(function () {
        Route::delete('teacher-schedules/{teacher_schedule}', [TeacherScheduleController::class, 'destroy'])->name('teacher-schedules.destroy');
    });
    Route::middleware('can:teacher-schedule.view')->group(function () {
        Route::get('teacher-schedules', [TeacherScheduleController::class, 'index'])->name('teacher-schedules.index');
        Route::get('teacher-schedules/{teacher_schedule}', [TeacherScheduleController::class, 'show'])->name('teacher-schedules.show');
    });

    // Manual Attendance (Admin & Operator)
    Route::prefix('operator/attendance')->name('operator.attendance.')->group(function () {
        Route::get('/students', [ManualAttendanceController::class, 'students'])
            ->middleware('can:attendance.students.manual')
            ->name('students');
        Route::post('/students/{student}', [ManualAttendanceController::class, 'updateStudent'])
            ->middleware('can:attendance.today.update')
            ->name('students.update');

        Route::get('/teachers', [ManualAttendanceController::class, 'teachers'])
            ->middleware('can:attendance.teachers.manual')
            ->name('teachers');
        Route::post('/teachers/{teacher}', [ManualAttendanceController::class, 'updateTeacher'])
            ->middleware('can:attendance.today.update')
            ->name('teachers.update');
    });

    // Settings (Waktu Absensi, Hari Kerja, Hari Libur, Sekolah, Pengguna)
    Route::prefix('settings')->name('settings.')->group(function () {
        // Waktu Absensi (View: Admin + Operator, Update: Admin Only)
        Route::get('/attendance', [AttendanceSettingController::class, 'edit'])
            ->middleware('can:attendance-settings.view')
            ->name('attendance.edit');
        Route::put('/attendance', [AttendanceSettingController::class, 'update'])
            ->middleware('can:attendance-settings.update')
            ->name('attendance.update');

        // Hari Kerja (Admin Only)
        Route::get('/working-days', [WorkingDayController::class, 'edit'])
            ->middleware('can:working-days.update')
            ->name('working-days.edit');
        Route::put('/working-days', [WorkingDayController::class, 'update'])
            ->middleware('can:working-days.update')
            ->name('working-days.update');

        // Hari Libur (View: Admin + Operator, Create/Update/Delete: Admin Only)
        Route::get('/holidays', [HolidayController::class, 'index'])
            ->middleware('can:holiday.view')
            ->name('holidays.index');
        Route::get('/holidays/create', [HolidayController::class, 'create'])
            ->middleware('can:holiday.create')
            ->name('holidays.create');
        Route::post('/holidays', [HolidayController::class, 'store'])
            ->middleware('can:holiday.create')
            ->name('holidays.store');
        Route::get('/holidays/{holiday}/edit', [HolidayController::class, 'edit'])
            ->middleware('can:holiday.update')
            ->name('holidays.edit');
        Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])
            ->middleware('can:holiday.update')
            ->name('holidays.update');
        Route::patch('/holidays/{holiday}/toggle', [HolidayController::class, 'toggle'])
            ->middleware('can:holiday.update')
            ->name('holidays.toggle');
        Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])
            ->middleware('can:holiday.delete')
            ->name('holidays.destroy');

        // Profil Sekolah (Admin Only)
        Route::get('/school', [SchoolSettingController::class, 'edit'])
            ->middleware('can:school.view')
            ->name('school.edit');
        Route::put('/school', [SchoolSettingController::class, 'update'])
            ->middleware('can:school.update')
            ->name('school.update');

        // Backup & Restore Database (Admin Only - Phase 25)
        Route::prefix('backup')->name('backup.')->middleware('can:backup.manage')->group(function () {
            Route::get('/', [BackupController::class, 'index'])->name('index');
            Route::post('/', [BackupController::class, 'store'])->name('store');
            Route::get('/download/{filename}', [BackupController::class, 'download'])->name('download');
            Route::delete('/{filename}', [BackupController::class, 'destroy'])->name('destroy');
            Route::post('/restore', [BackupController::class, 'restore'])->name('restore');
        });

        // Audit Log Sistem (Admin Only - Phase 26)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('can:audit-log.view')
            ->name('audit-logs.index');
    });

    // Manajemen Pengguna (Admin Only)
    Route::middleware('can:user.view')->group(function () {
        Route::resource('users', UserController::class);
    });

    // Attendance Logs & History (Admin + Operator)
    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->middleware('can:attendance.history')
        ->name('attendance.index');

    // Attendance Recaps (Admin + Operator)
    Route::prefix('recap')->name('recap.')->middleware('can:attendance.recap')->group(function () {
        Route::get('/students', [AttendanceRecapController::class, 'students'])->name('students');
        Route::get('/students/pdf', [AttendanceRecapController::class, 'exportStudentsPdf'])->name('students.pdf');
        Route::get('/teachers', [AttendanceRecapController::class, 'teachers'])->name('teachers');
        Route::get('/teachers/pdf', [AttendanceRecapController::class, 'exportTeachersPdf'])->name('teachers.pdf');
        Route::get('/teachers/{teacher}/detail', [AttendanceRecapController::class, 'teacherDetail'])->name('teachers.detail');
        Route::post('/update-status', [AttendanceRecapController::class, 'updateStatus'])
            ->middleware('can:attendance.recap.update')
            ->name('update-status');
    });

    // Fingerprint Management & Machine
    Route::prefix('fingerprint')->name('fingerprint.')->group(function () {
        // Attendance Machine Kiosk (Admin + Operator)
        Route::get('/attendance', [AttendanceController::class, 'machine'])
            ->middleware('can:attendance.live')
            ->name('attendance');
        Route::post('/attendance/scan', [AttendanceController::class, 'processScan'])
            ->middleware('can:attendance.live')
            ->name('attendance.scan');
        Route::get('/attendance/current-period', [AttendanceController::class, 'currentPeriod'])
            ->middleware('can:attendance.live')
            ->name('attendance.current-period');
        Route::get('/attendance/reader-status', [AttendanceController::class, 'readerStatus'])
            ->middleware('can:attendance.live')
            ->name('attendance.reader-status');
        Route::post('/attendance/session/start', [AttendanceController::class, 'startSession'])
            ->middleware('can:attendance.live')
            ->name('attendance.session.start');
        Route::get('/attendance/session/poll', [AttendanceController::class, 'pollSession'])
            ->middleware('can:attendance.live')
            ->name('attendance.session.poll');
        Route::post('/attendance/session/stop', [AttendanceController::class, 'stopSession'])
            ->middleware('can:attendance.live')
            ->name('attendance.session.stop');

        // Fingerprint Registration Hub (Admin Only)
        Route::get('/registration', [FingerprintController::class, 'registrationHub'])
            ->middleware('can:fingerprint.enroll')
            ->name('registration');

        // Device Diagnostic & Test Reader (Admin + Operator)
        Route::get('/test', [FingerprintController::class, 'test'])
            ->middleware('can:fingerprint.test-reader')
            ->name('test');
        Route::get('/status', [FingerprintController::class, 'status'])
            ->middleware('can:fingerprint.test-reader')
            ->name('status');
        Route::get('/diagnostic', [FingerprintController::class, 'diagnostic'])
            ->middleware('can:fingerprint.test-reader')
            ->name('diagnostic');
        Route::post('/capture', [FingerprintController::class, 'capture'])
            ->middleware('can:fingerprint.test-reader')
            ->name('capture');
        Route::post('/reconnect', [FingerprintController::class, 'reconnect'])
            ->middleware('can:fingerprint.test-reader')
            ->name('reconnect');

        // Biometric 1:N Identification Diagnostic (Admin + Operator)
        Route::get('/identify', [FingerprintController::class, 'showIdentify'])
            ->middleware('can:fingerprint.identify')
            ->name('identify');
        Route::post('/identify', [FingerprintController::class, 'identify'])
            ->middleware('can:fingerprint.identify')
            ->name('identify.process');

        // Enrollment (Admin Only)
        Route::get('/enroll/{type}/{id}', [FingerprintController::class, 'showEnroll'])
            ->middleware('can:fingerprint.enroll')
            ->name('enroll');
        Route::post('/enroll/{type}/{id}', [FingerprintController::class, 'enroll'])
            ->middleware('can:fingerprint.enroll')
            ->name('enroll.store');
        Route::delete('/{fingerprint}', [FingerprintController::class, 'destroy'])
            ->middleware('can:fingerprint.delete')
            ->name('destroy');
    });
});
