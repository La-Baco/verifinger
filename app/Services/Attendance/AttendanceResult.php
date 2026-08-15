<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Student;
use App\Models\Teacher;

class AttendanceResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $action,
        public readonly string $message,
        public readonly ?Attendance $attendance = null,
        public readonly Student|Teacher|null $person = null,
        public readonly ?string $role = null,
        public readonly ?string $status = null,
        public readonly ?string $checkInStatus = null,
        public readonly ?string $time = null,
        public readonly ?int $score = null,
        public readonly ?string $fingerName = null,
        public readonly ?Holiday $holiday = null
    ) {}

    public static function checkedIn(
        Student|Teacher $person,
        Attendance $attendance,
        string $message,
        ?int $score = null,
        ?string $fingerName = null
    ): self {
        $role = ($person instanceof Student) ? 'Siswa' : 'Guru';

        return new self(
            success: true,
            action: 'checked_in',
            message: $message,
            attendance: $attendance,
            person: $person,
            role: $role,
            status: $attendance->status,
            checkInStatus: $attendance->check_in_status,
            time: $attendance->check_in,
            score: $score,
            fingerName: $fingerName
        );
    }

    public static function checkedOut(
        Student|Teacher $person,
        Attendance $attendance,
        string $message,
        ?int $score = null,
        ?string $fingerName = null
    ): self {
        $role = ($person instanceof Student) ? 'Siswa' : 'Guru';

        return new self(
            success: true,
            action: 'checked_out',
            message: $message,
            attendance: $attendance,
            person: $person,
            role: $role,
            status: $attendance->status,
            checkInStatus: $attendance->check_in_status,
            time: $attendance->check_out,
            score: $score,
            fingerName: $fingerName
        );
    }

    public static function alreadyCheckedIn(
        Student|Teacher $person,
        Attendance $attendance,
        string $message
    ): self {
        $role = ($person instanceof Student) ? 'Siswa' : 'Guru';

        return new self(
            success: false,
            action: 'already_checked_in',
            message: $message,
            attendance: $attendance,
            person: $person,
            role: $role,
            status: $attendance->status,
            time: $attendance->check_in
        );
    }

    public static function alreadyExcused(
        Student|Teacher $person,
        Attendance $attendance,
        string $message
    ): self {
        $role = ($person instanceof Student) ? 'Siswa' : 'Guru';

        return new self(
            success: false,
            action: 'already_excused',
            message: $message,
            attendance: $attendance,
            person: $person,
            role: $role,
            status: $attendance->status,
            time: $attendance->check_in
        );
    }

    public static function alreadyCompleted(
        Student|Teacher $person,
        Attendance $attendance,
        string $message
    ): self {
        $role = ($person instanceof Student) ? 'Siswa' : 'Guru';

        return new self(
            success: false,
            action: 'already_completed',
            message: $message,
            attendance: $attendance,
            person: $person,
            role: $role,
            status: $attendance->status,
            time: $attendance->check_out
        );
    }

    public static function outsideWindow(
        Student|Teacher|null $person = null,
        ?Attendance $attendance = null,
        string $message = 'Tidak ada periode absensi aktif saat ini.'
    ): self {
        $role = $person ? (($person instanceof Student) ? 'Siswa' : 'Guru') : null;

        return new self(
            success: false,
            action: 'outside_attendance_window',
            message: $message,
            attendance: $attendance,
            person: $person,
            role: $role
        );
    }

    public static function nonWorkingDay(
        Student|Teacher|null $person = null,
        string $message = 'Hari ini bukan hari sekolah. Absensi tidak tersedia.'
    ): self {
        $role = $person ? (($person instanceof Student) ? 'Siswa' : 'Guru') : null;

        return new self(
            success: false,
            action: 'non_working_day',
            message: $message,
            person: $person,
            role: $role
        );
    }

    public static function holiday(
        Student|Teacher|null $person = null,
        ?Holiday $holiday = null,
        string $message = 'Hari ini adalah hari libur. Absensi tidak tersedia.'
    ): self {
        $role = $person ? (($person instanceof Student) ? 'Siswa' : 'Guru') : null;

        return new self(
            success: false,
            action: 'holiday',
            message: $message,
            person: $person,
            role: $role,
            holiday: $holiday
        );
    }

    public static function noSchedule(
        Teacher $teacher,
        string $message = 'Anda tidak memiliki jadwal mengajar atau jadwal piket hari ini.'
    ): self {
        return new self(
            success: false,
            action: 'no_schedule',
            message: $message,
            person: $teacher,
            role: 'Guru'
        );
    }

    public static function inactive(
        Student|Teacher $person,
        string $message
    ): self {
        $role = ($person instanceof Student) ? 'Siswa' : 'Guru';

        return new self(
            success: false,
            action: 'not_active',
            message: $message,
            person: $person,
            role: $role
        );
    }

    public static function notFound(string $message = 'Sidik jari tidak terdaftar.'): self
    {
        return new self(
            success: false,
            action: 'fingerprint_not_found',
            message: $message
        );
    }

    public static function cooldown(
        Student|Teacher $person,
        string $message
    ): self {
        $role = ($person instanceof Student) ? 'Siswa' : 'Guru';

        return new self(
            success: false,
            action: 'cooldown_ignored',
            message: $message,
            person: $person,
            role: $role
        );
    }

    public static function failure(string $message, string $action = 'error'): self
    {
        return new self(
            success: false,
            action: $action,
            message: $message
        );
    }
}
