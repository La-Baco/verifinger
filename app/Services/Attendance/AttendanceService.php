<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceAuditLog;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\WorkingDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class AttendanceService
{
    /**
     * Get current active attendance period information.
     */
    public function getCurrentPeriod(?Carbon $now = null): array
    {
        $setting = AttendanceSetting::getSettings();
        $now = $now ?? Carbon::now();
        $today = $now->format('Y-m-d');
        $nowTime = $now->format('H:i');
        $dayOfWeek = $now->dayOfWeekIso; // 1=Mon .. 7=Sun (ISO-8601)

        // 1. Cek Hari Kerja
        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        if ($workingDay && !$workingDay->is_active) {
            return [
                'period' => 'non_working_day',
                'label' => 'HARI BUKAN SEKOLAH',
                'sublabel' => "Hari {$workingDay->day_name} bukan hari kerja sekolah. Absensi tidak tersedia.",
                'current_time' => $now->format('H:i:s'),
                'current_date' => $now->translatedFormat('l, d F Y'),
                'setting' => $setting,
            ];
        }

        // 2. Cek Hari Libur Khusus
        $holiday = Holiday::forDate($today);
        if ($holiday) {
            return [
                'period' => 'holiday',
                'label' => 'HARI LIBUR',
                'sublabel' => "Hari ini libur: {$holiday->name}. Absensi tidak tersedia.",
                'holiday_name' => $holiday->name,
                'current_time' => $now->format('H:i:s'),
                'current_date' => $now->translatedFormat('l, d F Y'),
                'setting' => $setting,
            ];
        }

        // 3. Cek Jendela Waktu
        $isCheckIn = ($nowTime >= $setting->check_in_start && $nowTime <= $setting->check_in_end);
        $isCheckOut = ($nowTime >= $setting->check_out_start && $nowTime <= $setting->check_out_end);

        if ($isCheckIn) {
            $period = 'check_in';
            $label = 'Absensi Masuk';
            $sublabel = 'Silakan letakkan jari pada sensor.';
        } elseif ($isCheckOut) {
            $period = 'check_out';
            $label = 'Absensi Pulang';
            $sublabel = 'Silakan letakkan jari pada sensor.';
        } else {
            $period = 'none';
            $label = 'Diluar Periode Absensi';
            $sublabel = "Jadwal Masuk: {$setting->check_in_start}-{$setting->check_in_end}, Pulang: {$setting->check_out_start}-{$setting->check_out_end}";
        }

        return [
            'period' => $period,
            'label' => $label,
            'sublabel' => $sublabel,
            'current_time' => $now->format('H:i:s'),
            'current_date' => $now->translatedFormat('l, d F Y'),
            'setting' => $setting,
        ];
    }

    /**
     * Process biometric identification into an attendance record.
     */
    public function processFingerprintAttendance(
        string $personType,
        int $personId,
        ?int $score = null,
        ?string $fingerName = null,
        string $device = 'ZK4500 USB',
        ?Carbon $customTime = null
    ): AttendanceResult {
        // 1. Resolve Person
        $person = $this->resolvePerson($personType, $personId);
        if (!$person) {
            return AttendanceResult::notFound('Data siswa atau guru tidak ditemukan di sistem.');
        }

        $canonicalPersonType = $person::class;

        // 2. Check Active Status
        if ($person->status !== 'active') {
            return AttendanceResult::inactive($person, "Akun {$person->name} berstatus nonaktif.");
        }

        // 3. Load Settings & Current Time
        $setting = AttendanceSetting::getSettings();
        $now = $customTime ?? Carbon::now();
        $today = $now->format('Y-m-d');
        $currentTimeStr = $now->format('H:i:s');
        $nowTime = $now->format('H:i');
        $dayOfWeek = $now->dayOfWeekIso;

        // 4. Cek Hari Kerja Sekolah (Working Days)
        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        if ($workingDay && !$workingDay->is_active) {
            return AttendanceResult::nonWorkingDay(
                $person,
                "Hari ini ({$workingDay->day_name}) bukan hari sekolah. Absensi tidak tersedia."
            );
        }

        // 5. Cek Hari Libur Khusus / Nasional (Holidays)
        $holiday = Holiday::forDate($today);
        if ($holiday) {
            return AttendanceResult::holiday(
                $person,
                $holiday,
                "Hari ini adalah hari libur ({$holiday->name}). Absensi tidak tersedia."
            );
        }

        // 6. Cek Kewajiban Hadir Guru (Jadwal Tugas Guru: Mengajar / Piket)
        if ($person instanceof Teacher) {
            if (!$person->hasTeacherDutyToday($dayOfWeek)) {
                return AttendanceResult::noSchedule(
                    $person,
                    'Anda tidak memiliki jadwal tugas hari ini.'
                );
            }
        }

        // 7. Anti-Duplicate Cooldown Protection
        $cooldownKey = "attendance_cooldown_{$canonicalPersonType}_{$person->id}";
        if (Cache::has($cooldownKey)) {
            return AttendanceResult::cooldown($person, 'Pindai berulang diabaikan. Harap beri jeda beberapa detik.');
        }

        // 8. Query Today's Existing Attendance Record
        $attendance = Attendance::where('attendable_type', $canonicalPersonType)
            ->where('attendable_id', $person->id)
            ->whereDate('attendance_date', $today)
            ->first();

        // 8b. Excused Absence Protection (Phase 19 Requirement 3: Sakit & Izin cannot be overwritten by fingerprint)
        if ($attendance && in_array($attendance->status, ['sick', 'permission'])) {
            $statusLabel = ($attendance->status === 'sick') ? 'Sakit' : 'Izin';
            return AttendanceResult::alreadyExcused(
                $person,
                $attendance,
                "{$person->name} sudah tercatat berstatus {$statusLabel} hari ini."
            );
        }

        // 9. Check Time Windows
        $isCheckInWindow = ($nowTime >= $setting->check_in_start && $nowTime <= $setting->check_in_end);
        $isCheckOutWindow = ($nowTime >= $setting->check_out_start && $nowTime <= $setting->check_out_end);

        // A. Jendela Absensi Masuk (Check-In)
        if ($isCheckInWindow) {
            if (!$attendance) {
                // Determine Late Status based on Official School Start Time + Tolerance
                $officialTime = Carbon::createFromFormat('H:i', $setting->official_check_in_time);
                $lateThreshold = $officialTime->copy()->addMinutes($setting->late_tolerance);
                $currentH_i = Carbon::createFromFormat('H:i', $nowTime);

                if ($currentH_i->gt($lateThreshold)) {
                    $status = 'late';
                    $checkInStatus = 'late';
                    $msg = "Absensi masuk berhasil dicatat (Status: Terlambat - {$currentTimeStr}).";
                } else {
                    $status = 'present';
                    $checkInStatus = $currentH_i->lt($officialTime) ? 'early' : 'on_time';
                    $msg = "Absensi masuk berhasil dicatat (Status: Hadir Tepat Waktu - {$currentTimeStr}).";
                }

                $attendance = Attendance::create([
                    'attendable_type' => $canonicalPersonType,
                    'attendable_id' => $person->id,
                    'attendance_date' => $today,
                    'check_in' => $currentTimeStr,
                    'status' => $status,
                    'check_in_status' => $checkInStatus,
                    'device' => $device,
                    'source' => 'fingerprint',
                ]);

                // Set Cooldown
                Cache::put($cooldownKey, true, $setting->cooldown_seconds);

                return AttendanceResult::checkedIn($person, $attendance, $msg, $score, $fingerName);
            }

            // If existing attendance was marked absent (e.g. system auto-close/alfa), and person scans:
            // update with check-in
            if ($attendance->status === 'absent') {
                $officialTime = Carbon::createFromFormat('H:i', $setting->official_check_in_time);
                $lateThreshold = $officialTime->copy()->addMinutes($setting->late_tolerance);
                $currentH_i = Carbon::createFromFormat('H:i', $nowTime);

                if ($currentH_i->gt($lateThreshold)) {
                    $status = 'late';
                    $checkInStatus = 'late';
                    $msg = "Absensi masuk berhasil dicatat (Status: Terlambat - {$currentTimeStr}).";
                } else {
                    $status = 'present';
                    $checkInStatus = $currentH_i->lt($officialTime) ? 'early' : 'on_time';
                    $msg = "Absensi masuk berhasil dicatat (Status: Hadir Tepat Waktu - {$currentTimeStr}).";
                }

                $attendance->update([
                    'check_in' => $currentTimeStr,
                    'status' => $status,
                    'check_in_status' => $checkInStatus,
                    'source' => 'fingerprint',
                    'device' => $device,
                ]);

                Cache::put($cooldownKey, true, $setting->cooldown_seconds);

                return AttendanceResult::checkedIn($person, $attendance, $msg, $score, $fingerName);
            }

            // Already checked in today
            return AttendanceResult::alreadyCheckedIn(
                $person,
                $attendance,
                "Anda sudah melakukan absensi masuk hari ini pada pukul {$attendance->check_in}."
            );
        }

        // B. Jendela Absensi Pulang (Check-Out)
        if ($isCheckOutWindow) {
            if ($attendance) {
                if ($attendance->check_out !== null) {
                    return AttendanceResult::alreadyCompleted(
                        $person,
                        $attendance,
                        "Absensi hari ini sudah lengkap (Masuk: {$attendance->check_in}, Pulang: {$attendance->check_out})."
                    );
                }

                // Record Check-Out
                $updateData = ['check_out' => $currentTimeStr];
                if ($attendance->status === 'absent') {
                    $updateData['status'] = 'present';
                }
                $attendance->update($updateData);

                // Set Cooldown
                Cache::put($cooldownKey, true, $setting->cooldown_seconds);

                return AttendanceResult::checkedOut(
                    $person,
                    $attendance,
                    "Absensi pulang berhasil dicatat pada pukul {$currentTimeStr}.",
                    $score,
                    $fingerName
                );
            }

            // Missed Check-In but scanning at Check-Out time
            $attendance = Attendance::create([
                'attendable_type' => $canonicalPersonType,
                'attendable_id' => $person->id,
                'attendance_date' => $today,
                'check_in' => null,
                'check_out' => $currentTimeStr,
                'status' => 'present',
                'device' => $device,
                'source' => 'fingerprint',
            ]);

            Cache::put($cooldownKey, true, $setting->cooldown_seconds);

            return AttendanceResult::checkedOut(
                $person,
                $attendance,
                "Absensi pulang berhasil dicatat (Tanpa absensi masuk - {$currentTimeStr}).",
                $score,
                $fingerName
            );
        }

        // C. Diluar Jendela Waktu
        if ($attendance && $attendance->check_in !== null && $attendance->check_out !== null) {
            return AttendanceResult::alreadyCompleted(
                $person,
                $attendance,
                "Absensi hari ini sudah lengkap."
            );
        }

        if ($attendance && $attendance->check_in !== null && $nowTime < $setting->check_out_start) {
            return AttendanceResult::outsideWindow(
                $person,
                $attendance,
                "Anda sudah melakukan absensi masuk. Waktu absensi pulang dimulai pukul {$setting->check_out_start}."
            );
        }

        return AttendanceResult::outsideWindow(
            $person,
            null,
            "Tidak ada periode absensi aktif saat ini (Jadwal Masuk: {$setting->check_in_start}-{$setting->check_in_end}, Pulang: {$setting->check_out_start}-{$setting->check_out_end})."
        );
    }

    /**
     * Record or update manual attendance for TODAY.
     */
    public function recordManualAttendance(
        string $personType,
        int $personId,
        string $status, // present, late, sick, permission, absent
        ?string $checkIn = null,
        ?string $checkOut = null,
        ?string $notes = null,
        ?int $userId = null,
        \Carbon\Carbon|string|null $customDate = null
    ): AttendanceResult {
        // 1. Resolve Person
        $person = $this->resolvePerson($personType, $personId);
        if (!$person) {
            return AttendanceResult::notFound('Data siswa atau guru tidak ditemukan.');
        }

        $canonicalPersonType = $person::class;

        // 2. Check Active Status
        if ($person->status !== 'active') {
            return AttendanceResult::inactive($person, "Akun {$person->name} berstatus nonaktif.");
        }

        // 3. Resolve Date & Day
        $now = $customDate instanceof Carbon ? $customDate : ($customDate ? Carbon::parse($customDate) : Carbon::now());
        $today = $now->format('Y-m-d');
        $dayOfWeek = $now->dayOfWeekIso;

        // 4. Validate Working Day
        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        if ($workingDay && !$workingDay->is_active) {
            return AttendanceResult::nonWorkingDay(
                $person,
                "Hari ini ({$workingDay->day_name}) bukan hari sekolah. Absensi manual tidak tersedia."
            );
        }

        // 5. Validate Holiday
        $holiday = Holiday::forDate($today);
        if ($holiday) {
            return AttendanceResult::holiday(
                $person,
                $holiday,
                "Hari ini adalah hari libur ({$holiday->name}). Absensi manual tidak tersedia."
            );
        }

        // 6. Validate Teacher Schedule Requirement (Teaching or Duty Schedule)
        if ($person instanceof Teacher) {
            if (!$person->hasTeacherDutyToday($dayOfWeek)) {
                return AttendanceResult::noSchedule(
                    $person,
                    "Guru {$person->name} tidak memiliki jadwal tugas hari ini."
                );
            }
        }

        // 7. Format and validate time according to status
        $setting = AttendanceSetting::getSettings();
        $checkInStatus = null;

        if (in_array($status, ['sick', 'permission', 'absent'])) {
            $checkIn = null;
            $checkOut = null;
            $checkInStatus = null;
        } elseif (in_array($status, ['present', 'late'])) {
            if ($checkIn) {
                // Ensure format H:i or H:i:s
                $checkInObj = Carbon::createFromFormat(strlen($checkIn) === 5 ? 'H:i' : 'H:i:s', $checkIn);
                $officialTime = Carbon::createFromFormat('H:i', $setting->official_check_in_time);
                $lateThreshold = $officialTime->copy()->addMinutes($setting->late_tolerance);

                if ($status === 'late' || $checkInObj->gt($lateThreshold)) {
                    $status = 'late';
                    $checkInStatus = 'late';
                } else {
                    $status = 'present';
                    $checkInStatus = $checkInObj->lt($officialTime) ? 'early' : 'on_time';
                }
            }

            if ($checkIn && $checkOut) {
                $checkInObj = Carbon::createFromFormat(strlen($checkIn) === 5 ? 'H:i' : 'H:i:s', $checkIn);
                $checkOutObj = Carbon::createFromFormat(strlen($checkOut) === 5 ? 'H:i' : 'H:i:s', $checkOut);

                if ($checkOutObj->lt($checkInObj)) {
                    return AttendanceResult::failure('Waktu pulang tidak boleh lebih awal dari waktu masuk.');
                }
            }
        } else {
            return AttendanceResult::failure('Status kehadiran tidak valid.');
        }

        // 8. Update or Create Attendance Record (Safe with whereDate to avoid duplicate error in SQLite)
        $attendance = Attendance::where('attendable_type', $canonicalPersonType)
            ->where('attendable_id', $person->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($attendance) {
            $attendance->update([
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'status' => $status,
                'check_in_status' => $checkInStatus,
                'device' => 'Manual Input',
                'source' => 'manual',
                'notes' => $notes,
                'updated_by' => $userId,
            ]);
        } else {
            $attendance = Attendance::create([
                'attendable_type' => $canonicalPersonType,
                'attendable_id' => $person->id,
                'attendance_date' => $today,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'status' => $status,
                'check_in_status' => $checkInStatus,
                'device' => 'Manual Input',
                'source' => 'manual',
                'notes' => $notes,
                'updated_by' => $userId,
            ]);
        }

        $statusLabels = [
            'present' => 'Hadir',
            'late' => 'Terlambat',
            'sick' => 'Sakit',
            'permission' => 'Izin',
            'absent' => 'Alfa',
        ];
        $label = $statusLabels[$status] ?? $status;

        \App\Models\AuditLog::record(
            action: 'Presensi Manual',
            description: "Pencatatan presensi manual {$person->name} (Status: {$label}" . ($checkIn ? ", Masuk: {$checkIn}" : '') . ($checkOut ? ", Pulang: {$checkOut}" : '') . ").",
            targetType: 'Attendance',
            targetId: $attendance->id,
            user: $userId ? \App\Models\User::find($userId) : null
        );

        return new AttendanceResult(
            success: true,
            action: 'manual_updated',
            message: "Status kehadiran {$person->name} berhasil diperbarui menjadi {$label}.",
            attendance: $attendance,
            person: $person,
            role: ($person instanceof Student) ? 'Siswa' : 'Guru',
            status: $status,
            checkInStatus: $checkInStatus,
            time: $checkIn ?? $now->format('H:i:s')
        );
    }

    /**
     * Resolve and return daily attendance status and metadata for a Student or Teacher (Phase 19).
     */
    public function getDailyStatus(Student|Teacher $person, ?Carbon $customTime = null): array
    {
        $now = $customTime ?? Carbon::now();
        $today = $now->format('Y-m-d');
        $currentTime = $now->format('H:i');
        $dayOfWeek = $now->dayOfWeekIso;

        // 1. Cek Hari Kerja
        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        if ($workingDay && !$workingDay->is_active) {
            return [
                'status' => 'non_working_day',
                'label' => 'Bukan Hari Sekolah',
                'is_mandatory' => false,
                'attendance' => null,
            ];
        }

        // 2. Cek Hari Libur
        $holiday = Holiday::forDate($today);
        if ($holiday) {
            return [
                'status' => 'holiday',
                'label' => "Hari Libur ({$holiday->name})",
                'is_mandatory' => false,
                'attendance' => null,
            ];
        }

        // 3. Cek Tugas Guru jika Teacher
        if ($person instanceof Teacher) {
            if (!$person->hasTeacherDutyToday($dayOfWeek)) {
                return [
                    'status' => 'no_duty',
                    'label' => 'Tanpa Tugas',
                    'is_mandatory' => false,
                    'attendance' => null,
                ];
            }
        }

        // 4. Cek Record Attendance di Database
        $canonicalPersonType = $person::class;
        $attendance = Attendance::where('attendable_type', $canonicalPersonType)
            ->where('attendable_id', $person->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($attendance) {
            $statusLabels = [
                'present' => 'Hadir',
                'late' => 'Terlambat',
                'sick' => 'Sakit',
                'permission' => 'Izin',
                'absent' => 'Alfa',
            ];

            return [
                'status' => $attendance->status,
                'label' => $statusLabels[$attendance->status] ?? ucfirst($attendance->status),
                'is_mandatory' => true,
                'attendance' => $attendance,
            ];
        }

        // 5. Belum Ada Absensi: Evaluasi Waktu Absensi vs Akhir Hari Sekolah
        $setting = AttendanceSetting::getSettings();
        $isPastDate = ($customTime === null) ? false : ($now->isStartOfDay() && $now->lt(Carbon::today()));
        $isAfterAttendanceWindow = ($currentTime >= $setting->check_in_end);

        if ($isPastDate || $isAfterAttendanceWindow) {
            return [
                'status' => 'absent',
                'label' => 'Alfa',
                'is_mandatory' => true,
                'attendance' => null,
            ];
        }

        return [
            'status' => 'not_checked_in',
            'label' => 'Belum Hadir',
            'is_mandatory' => true,
            'attendance' => null,
        ];
    }

    /**
     * Finalize and record absent (Alfa) attendance records for all unrecorded mandatory attendees on a given date (Phase 19).
     */
    public function finalizeDailyAbsentees(?Carbon $customTime = null, ?int $userId = null): int
    {
        $now = $customTime ?? Carbon::now();
        $today = $now->format('Y-m-d');
        $dayOfWeek = $now->dayOfWeekIso;

        // 1. Cek Hari Kerja
        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        if ($workingDay && !$workingDay->is_active) {
            return 0;
        }

        // 2. Cek Hari Libur
        $holiday = Holiday::forDate($today);
        if ($holiday) {
            return 0;
        }

        $count = 0;

        // 3. Finalize Siswa Aktif yang Belum Memiliki Presensi
        $studentsWithoutAttendance = Student::where('status', 'active')
            ->whereDoesntHave('attendances', function ($q) use ($today) {
                $q->whereDate('attendance_date', $today);
            })
            ->get();

        foreach ($studentsWithoutAttendance as $student) {
            Attendance::create([
                'attendable_type' => Student::class,
                'attendable_id' => $student->id,
                'attendance_date' => $today,
                'check_in' => null,
                'check_out' => null,
                'status' => 'absent',
                'check_in_status' => null,
                'device' => 'System Auto-Close',
                'source' => 'system',
                'notes' => 'Tidak hadir tanpa keterangan (Alfa)',
                'updated_by' => $userId,
            ]);
            $count++;
        }

        // 4. Finalize Guru Aktif yang Memiliki Jadwal Tugas Hari Ini dan Belum Memiliki Presensi
        $scheduledTeachersWithoutAttendance = Teacher::where('status', 'active')
            ->whereHas('teacherSchedules', function ($q) use ($dayOfWeek) {
                $q->where('day_of_week', $dayOfWeek)->where('status', 'active');
            })
            ->whereDoesntHave('attendances', function ($q) use ($today) {
                $q->whereDate('attendance_date', $today);
            })
            ->get();

        foreach ($scheduledTeachersWithoutAttendance as $teacher) {
            Attendance::create([
                'attendable_type' => Teacher::class,
                'attendable_id' => $teacher->id,
                'attendance_date' => $today,
                'check_in' => null,
                'check_out' => null,
                'status' => 'absent',
                'check_in_status' => null,
                'device' => 'System Auto-Close',
                'source' => 'system',
                'notes' => 'Tidak hadir tanpa keterangan (Alfa)',
                'updated_by' => $userId,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Resolve Student or Teacher model instance.
     */
    protected function resolvePerson(string $personType, int $personId): Student|Teacher|null
    {
        if ($personType === Student::class || str_ends_with(strtolower($personType), 'student')) {
            return Student::find($personId);
        } elseif ($personType === Teacher::class || str_ends_with(strtolower($personType), 'teacher')) {
            return Teacher::find($personId);
        }

        return null;
    }

    /**
     * Generate metadata for each day in the given month/year (Phase 20).
     */
    public function getDaysInMonthInfo(int $month, int $year): array
    {
        $firstDate = Carbon::createFromDate($year, $month, 1);
        $totalDays = $firstDate->daysInMonth;
        $now = Carbon::now();
        $setting = AttendanceSetting::getSettings();
        $currentTimeStr = $now->format('H:i');

        // Pre-load all active holidays overlapping this month (supports date ranges)
        $holidays = Holiday::forMonthAndYear($month, $year)->get();

        // Pre-load all working days (1..7) with caching (Phase 27)
        $workingDays = WorkingDay::getAllCached();

        $daysInfo = [];
        $dayNamesShort = [
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
            7 => 'Min',
        ];

        for ($day = 1; $day <= $totalDays; $day++) {
            $date = Carbon::createFromDate($year, $month, $day);
            $dateStr = $date->format('Y-m-d');
            $dayOfWeek = $date->dayOfWeekIso;

            $wd = $workingDays->get($dayOfWeek);
            $isWorkingDay = $wd ? (bool) $wd->is_active : true;

            $holiday = $holidays->first(function ($h) use ($dateStr) {
                $startStr = $h->date->format('Y-m-d');
                $endStr = $h->end_date ? $h->end_date->format('Y-m-d') : $startStr;
                return $dateStr >= $startStr && $dateStr <= $endStr;
            });
            $isHoliday = ($holiday !== null);
            $holidayName = $holiday?->name;

            $isOffDay = (!$isWorkingDay || $isHoliday);

            $isPast = $date->copy()->startOfDay()->lt($now->copy()->startOfDay());
            $isToday = $date->isToday();
            $isFuture = $date->copy()->startOfDay()->gt($now->copy()->startOfDay());

            // For today: is attendance window finished?
            $isTodayEnded = $isToday && ($currentTimeStr >= $setting->check_in_end);

            $offReason = '';
            if ($isHoliday) {
                $offReason = "Libur: {$holidayName}";
            } elseif (!$isWorkingDay) {
                $offReason = "Bukan Hari Sekolah ({$wd?->day_name})";
            }

            $daysInfo[$day] = [
                'day' => $day,
                'date' => $dateStr,
                'day_of_week' => $dayOfWeek,
                'day_name_short' => $dayNamesShort[$dayOfWeek] ?? '',
                'day_name' => $wd?->day_name ?? '',
                'is_working_day' => $isWorkingDay,
                'is_holiday' => $isHoliday,
                'holiday_name' => $holidayName,
                'is_off_day' => $isOffDay,
                'off_reason' => $offReason,
                'is_past' => $isPast,
                'is_today' => $isToday,
                'is_future' => $isFuture,
                'is_today_ended' => $isTodayEnded,
            ];
        }

        return $daysInfo;
    }

    /**
     * Get Student monthly attendance matrix by class (Phase 20).
     */
    public function getStudentMonthlyRecap(int $month, int $year, ?int $classId = null, ?int $perPage = 3): array
    {
        $daysInfo = $this->getDaysInMonthInfo($month, $year);
        $totalDays = count($daysInfo);

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthName = $monthNames[$month] ?? '';

        // Query active classes (paginated with 3 per page when classId is not specified, or all when perPage is null/0)
        $classesQuery = SchoolClass::where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name');

        if ($classId) {
            $classesQuery->where('id', $classId);
            $classes = $perPage ? $classesQuery->paginate(1)->withQueryString() : $classesQuery->get();
        } elseif ($perPage === null || $perPage <= 0) {
            $classes = $classesQuery->get();
        } else {
            $classes = $classesQuery->paginate($perPage)->withQueryString();
        }

        $allClassIds = $classes->pluck('id')->toArray();

        // Load all active students for these classes
        $students = Student::whereIn('class_id', $allClassIds)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $studentIds = $students->pluck('id')->toArray();

        // Load all attendance records for these students in this month
        $attendances = Attendance::where('attendable_type', Student::class)
            ->whereIn('attendable_id', $studentIds)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->groupBy('attendable_id');

        $classMatrices = [];

        foreach ($classes as $class) {
            $classStudents = $students->where('class_id', $class->id);
            $studentRows = [];

            foreach ($classStudents as $student) {
                $studentAtts = ($attendances->get($student->id) ?? collect())
                    ->keyBy(fn ($a) => Carbon::parse($a->attendance_date)->format('Y-m-d'));

                $daysMatrix = [];
                $totalH = 0;
                $totalT = 0;
                $totalS = 0;
                $totalI = 0;
                $totalA = 0;

                for ($d = 1; $d <= $totalDays; $d++) {
                    $dayMeta = $daysInfo[$d];
                    $dateStr = $dayMeta['date'];

                    if ($dayMeta['is_off_day']) {
                        $daysMatrix[$d] = [
                            'code' => '-',
                            'status' => 'off_day',
                            'label' => $dayMeta['off_reason'],
                            'badge_class' => 'bg-slate-800/60 text-slate-500 border border-slate-800',
                            'tooltip' => $dayMeta['off_reason'],
                        ];
                    } else {
                        $att = $studentAtts->get($dateStr);

                        if ($att) {
                            switch ($att->status) {
                                case 'present':
                                    $code = 'H';
                                    $label = 'Hadir' . ($att->check_in ? " ({$att->check_in})" : '');
                                    $badge = 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
                                    $totalH++;
                                    break;
                                case 'late':
                                    $code = 'T';
                                    $label = 'Terlambat' . ($att->check_in ? " ({$att->check_in})" : '');
                                    $badge = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
                                    $totalT++;
                                    break;
                                case 'sick':
                                    $code = 'S';
                                    $label = 'Sakit' . ($att->notes ? " - {$att->notes}" : '');
                                    $badge = 'bg-purple-500/20 text-purple-300 border border-purple-500/30';
                                    $totalS++;
                                    break;
                                case 'permission':
                                    $code = 'I';
                                    $label = 'Izin' . ($att->notes ? " - {$att->notes}" : '');
                                    $badge = 'bg-sky-500/20 text-sky-300 border border-sky-500/30';
                                    $totalI++;
                                    break;
                                case 'absent':
                                default:
                                    $code = 'A';
                                    $label = 'Alfa (Tanpa Keterangan)';
                                    $badge = 'bg-rose-500/20 text-rose-300 border border-rose-500/30';
                                    $totalA++;
                                    break;
                            }

                            $daysMatrix[$d] = [
                                'code' => $code,
                                'status' => $att->status,
                                'label' => $label,
                                'badge_class' => $badge,
                                'tooltip' => $label,
                            ];
                        } else {
                            // Unrecorded on working day
                            if ($dayMeta['is_past'] || $dayMeta['is_today_ended']) {
                                $daysMatrix[$d] = [
                                    'code' => 'A',
                                    'status' => 'absent',
                                    'label' => 'Alfa (Tidak Hadir)',
                                    'badge_class' => 'bg-rose-500/20 text-rose-300 border border-rose-500/30',
                                    'tooltip' => 'Alfa (Tidak Hadir)',
                                ];
                                $totalA++;
                            } elseif ($dayMeta['is_today']) {
                                $daysMatrix[$d] = [
                                    'code' => '?',
                                    'status' => 'not_checked_in',
                                    'label' => 'Belum Hadir Hari Ini',
                                    'badge_class' => 'bg-slate-800 text-slate-400 border border-slate-700',
                                    'tooltip' => 'Belum Hadir Hari Ini',
                                ];
                            } else {
                                $daysMatrix[$d] = [
                                    'code' => '-',
                                    'status' => 'future',
                                    'label' => 'Belum Berjalan',
                                    'badge_class' => 'bg-slate-900/40 text-slate-600 border border-slate-800/40',
                                    'tooltip' => 'Belum Berjalan',
                                ];
                            }
                        }
                    }
                }

                $studentRows[] = [
                    'student' => $student,
                    'days' => $daysMatrix,
                    'total_h' => $totalH,
                    'total_t' => $totalT,
                    'total_s' => $totalS,
                    'total_i' => $totalI,
                    'total_a' => $totalA,
                ];
            }

            $classMatrices[$class->id] = [
                'class' => $class,
                'student_rows' => $studentRows,
                'total_students' => count($studentRows),
            ];
        }

        return [
            'month' => $month,
            'year' => $year,
            'month_name' => $monthName,
            'total_days' => $totalDays,
            'days_info' => $daysInfo,
            'classes' => $classes,
            'class_matrices' => $classMatrices,
        ];
    }

    /**
     * Get Teacher monthly attendance recap based on individual teaching/duty schedules (Phase 20).
     */
    public function getTeacherMonthlyRecap(int $month, int $year, ?int $teacherId = null): array
    {
        $daysInfo = $this->getDaysInMonthInfo($month, $year);
        $totalDays = count($daysInfo);

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthName = $monthNames[$month] ?? '';

        $query = Teacher::where('status', 'active')->with(['teacherSchedules' => function ($q) {
            $q->where('status', 'active');
        }]);

        if ($teacherId) {
            $query->where('id', $teacherId);
        }

        $teachers = $query->orderBy('name')->get();
        $teacherIds = $teachers->pluck('id')->toArray();

        // Load attendances in this month
        $attendances = Attendance::where('attendable_type', Teacher::class)
            ->whereIn('attendable_id', $teacherIds)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->groupBy('attendable_id');

        $teacherRows = [];

        foreach ($teachers as $teacher) {
            $teacherAtts = ($attendances->get($teacher->id) ?? collect())
                ->keyBy(fn ($a) => Carbon::parse($a->attendance_date)->format('Y-m-d'));

            $scheduledDaysOfWeek = $teacher->teacherSchedules->pluck('day_of_week')->toArray();

            $totalDutyDays = 0;
            $totalH = 0;
            $totalT = 0;
            $totalS = 0;
            $totalI = 0;
            $totalA = 0;

            for ($d = 1; $d <= $totalDays; $d++) {
                $dayMeta = $daysInfo[$d];
                $dateStr = $dayMeta['date'];
                $hasSchedule = in_array($dayMeta['day_of_week'], $scheduledDaysOfWeek, true);

                // Guru hanya wajib hadir jika memiliki jadwal, hari kerja aktif, dan bukan hari libur
                if ($hasSchedule && !$dayMeta['is_off_day']) {
                    $totalDutyDays++;
                    $att = $teacherAtts->get($dateStr);

                    if ($att) {
                        switch ($att->status) {
                            case 'present':
                                $totalH++;
                                break;
                            case 'late':
                                $totalT++;
                                break;
                            case 'sick':
                                $totalS++;
                                break;
                            case 'permission':
                                $totalI++;
                                break;
                            case 'absent':
                            default:
                                $totalA++;
                                break;
                        }
                    } else {
                        if ($dayMeta['is_past'] || $dayMeta['is_today_ended']) {
                            $totalA++;
                        }
                    }
                }
            }

            $teacherRows[] = [
                'teacher' => $teacher,
                'total_duty_days' => $totalDutyDays,
                'total_h' => $totalH,
                'total_t' => $totalT,
                'total_s' => $totalS,
                'total_i' => $totalI,
                'total_a' => $totalA,
            ];
        }

        return [
            'month' => $month,
            'year' => $year,
            'month_name' => $monthName,
            'total_days' => $totalDays,
            'days_info' => $daysInfo,
            'teacher_rows' => $teacherRows,
        ];
    }

    /**
     * Get day-by-day duty log detail for a specific Teacher in a month (Phase 20).
     */
    public function getTeacherMonthlyDetail(Teacher $teacher, int $month, int $year): array
    {
        $daysInfo = $this->getDaysInMonthInfo($month, $year);
        $totalDays = count($daysInfo);

        $teacher->load(['teacherSchedules' => function ($q) {
            $q->where('status', 'active');
        }]);

        $schedulesByDay = $teacher->teacherSchedules->keyBy('day_of_week');

        $attendances = Attendance::where('attendable_type', Teacher::class)
            ->where('attendable_id', $teacher->id)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->keyBy(fn ($a) => Carbon::parse($a->attendance_date)->format('Y-m-d'));

        $logs = [];

        for ($d = 1; $d <= $totalDays; $d++) {
            $dayMeta = $daysInfo[$d];
            $dateStr = $dayMeta['date'];
            $schedule = $schedulesByDay->get($dayMeta['day_of_week']);
            $hasSchedule = ($schedule !== null);

            $att = $attendances->get($dateStr);

            // Skip days if teacher has no duty AND no attendance recorded AND it's off-day
            if (!$hasSchedule && !$att) {
                continue;
            }

            $status = 'no_duty';
            $statusLabel = 'Tanpa Tugas';
            $badge = 'bg-slate-800 text-slate-500 border border-slate-700';

            if ($dayMeta['is_off_day']) {
                $status = 'off_day';
                $statusLabel = $dayMeta['off_reason'];
                $badge = 'bg-slate-800/80 text-slate-400 border border-slate-700';
            } elseif ($hasSchedule) {
                if ($att) {
                    $status = $att->status;
                    switch ($att->status) {
                        case 'present':
                            $statusLabel = 'Hadir';
                            $badge = 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
                            break;
                        case 'late':
                            $statusLabel = 'Terlambat';
                            $badge = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
                            break;
                        case 'sick':
                            $statusLabel = 'Sakit';
                            $badge = 'bg-purple-500/20 text-purple-300 border border-purple-500/30';
                            break;
                        case 'permission':
                            $statusLabel = 'Izin';
                            $badge = 'bg-sky-500/20 text-sky-300 border border-sky-500/30';
                            break;
                        case 'absent':
                        default:
                            $statusLabel = 'Alfa';
                            $badge = 'bg-rose-500/20 text-rose-300 border border-rose-500/30';
                            break;
                    }
                } else {
                    if ($dayMeta['is_past'] || $dayMeta['is_today_ended']) {
                        $status = 'absent';
                        $statusLabel = 'Alfa';
                        $badge = 'bg-rose-500/20 text-rose-300 border border-rose-500/30';
                    } elseif ($dayMeta['is_today']) {
                        $status = 'not_checked_in';
                        $statusLabel = 'Belum Hadir';
                        $badge = 'bg-slate-800 text-slate-300 border border-slate-700';
                    } else {
                        $status = 'future';
                        $statusLabel = 'Mendatang';
                        $badge = 'bg-slate-900/40 text-slate-500 border border-slate-800';
                    }
                }
            }

            $logs[] = [
                'day' => $d,
                'date' => $dateStr,
                'day_name' => $dayMeta['day_name'],
                'duty_type' => $schedule?->type_label ?? 'Non-Jadwal',
                'status' => $status,
                'status_label' => $statusLabel,
                'badge_class' => $badge,
                'check_in' => $att?->check_in ? substr($att->check_in, 0, 5) . ' WIB' : '—',
                'check_out' => $att?->check_out ? substr($att->check_out, 0, 5) . ' WIB' : '—',
                'source' => $att?->source ? ucfirst($att->source) : '—',
                'notes' => $att?->notes ?? '—',
            ];
        }

        return [
            'teacher' => $teacher,
            'month' => $month,
            'year' => $year,
            'logs' => $logs,
        ];
    }

    /**
     * Update/correct attendance status from Recap with audit logging and recalculation (Phase 20).
     */
    public function updateAttendanceStatus(
        string $personType,
        int $personId,
        string $dateStr,
        string $newStatus,
        ?string $notes,
        int $userId
    ): array {
        $allowedStatuses = ['present', 'late', 'sick', 'permission', 'absent'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            throw new InvalidArgumentException("Status tidak valid: {$newStatus}");
        }

        $person = $this->resolvePerson($personType, $personId);
        if (!$person) {
            throw new InvalidArgumentException("Data person tidak ditemukan.");
        }

        $date = Carbon::parse($dateStr);
        $month = (int) $date->month;
        $year = (int) $date->year;
        $dayOfWeek = $date->dayOfWeekIso;

        // Check holiday & working day
        $workingDay = WorkingDay::where('day_of_week', $dayOfWeek)->first();
        $isWorkingDay = $workingDay ? (bool) $workingDay->is_active : true;

        $holiday = Holiday::forDate($dateStr);
        $isHoliday = ($holiday !== null);

        // Validation Rule 9: Hari libur atau hari non-working tidak bisa dijadikan Alfa
        if (($isHoliday || !$isWorkingDay) && $newStatus === 'absent') {
            throw new InvalidArgumentException("Tidak dapat mengubah hari libur atau bukan hari sekolah menjadi status Alfa.");
        }

        // Validation Rule 11: Guru tanpa jadwal pada tanggal tersebut tidak bisa dijadikan Alfa
        if ($person instanceof Teacher) {
            $hasDutyToday = $person->hasTeacherDutyToday($dayOfWeek);
            if (!$hasDutyToday && $newStatus === 'absent') {
                throw new InvalidArgumentException("Guru tidak memiliki jadwal tugas pada hari ini, tidak dapat diubah menjadi Alfa.");
            }
        }

        // Find or instantiate Attendance record
        $attendance = Attendance::where('attendable_type', get_class($person))
            ->where('attendable_id', $person->id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        $oldStatus = $attendance?->status;

        if ($attendance) {
            // Update existing record: PRESERVE fingerprint time, device, and original source
            $attendance->status = $newStatus;
            if ($notes !== null) {
                $attendance->notes = $notes;
            }
            $attendance->updated_by = $userId;
            $attendance->save();
        } else {
            // Create new record
            $attendance = Attendance::create([
                'attendable_type' => get_class($person),
                'attendable_id' => $person->id,
                'attendance_date' => $dateStr,
                'check_in' => null,
                'check_out' => null,
                'status' => $newStatus,
                'check_in_status' => null,
                'device' => 'Manual Adjustment',
                'source' => 'manual',
                'notes' => $notes ?? 'Penyesuaian manual melalui rekap',
                'updated_by' => $userId,
            ]);
        }

        // Audit Logging (Rule 8)
        $auditLog = AttendanceAuditLog::create([
            'attendance_id' => $attendance->id,
            'user_id' => $userId,
            'old_status' => $oldStatus ?? 'none',
            'new_status' => $newStatus,
            'notes' => $notes ?? 'Koreksi status via Rekap Presensi',
        ]);

        \App\Models\AuditLog::record(
            action: 'Koreksi Presensi Rekap',
            description: "Mengoreksi status presensi {$person->name} pada {$dateStr}: " . ($oldStatus ?? 'none') . " → {$newStatus} (Catatan: " . ($notes ?? '—') . ").",
            targetType: 'Attendance',
            targetId: $attendance->id,
            user: \App\Models\User::find($userId)
        );

        // Calculate fresh monthly totals for the person
        $totals = $this->calculatePersonMonthlyTotals($person, $month, $year);

        // Format badge and code for the cell
        $statusMeta = $this->formatStatusBadge($newStatus, $attendance);

        return [
            'success' => true,
            'person_id' => $person->id,
            'person_name' => $person->name,
            'date' => $dateStr,
            'day' => (int) $date->day,
            'status' => $newStatus,
            'code' => $statusMeta['code'],
            'label' => $statusMeta['label'],
            'badge_class' => $statusMeta['badge_class'],
            'tooltip' => $statusMeta['tooltip'],
            'totals' => $totals,
            'audit_log_id' => $auditLog->id,
        ];
    }

    /**
     * Calculate monthly totals for a single student or teacher.
     */
    public function calculatePersonMonthlyTotals(Student|Teacher $person, int $month, int $year): array
    {
        $daysInfo = $this->getDaysInMonthInfo($month, $year);
        $totalDays = count($daysInfo);

        $attendances = Attendance::where('attendable_type', get_class($person))
            ->where('attendable_id', $person->id)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->keyBy(fn ($a) => Carbon::parse($a->attendance_date)->format('Y-m-d'));

        $totalH = 0;
        $totalT = 0;
        $totalS = 0;
        $totalI = 0;
        $totalA = 0;

        if ($person instanceof Student) {
            for ($d = 1; $d <= $totalDays; $d++) {
                $dayMeta = $daysInfo[$d];
                $dateStr = $dayMeta['date'];

                if (!$dayMeta['is_off_day']) {
                    $att = $attendances->get($dateStr);
                    if ($att) {
                        switch ($att->status) {
                            case 'present': $totalH++; break;
                            case 'late': $totalT++; break;
                            case 'sick': $totalS++; break;
                            case 'permission': $totalI++; break;
                            case 'absent': default: $totalA++; break;
                        }
                    } else {
                        if ($dayMeta['is_past'] || $dayMeta['is_today_ended']) {
                            $totalA++;
                        }
                    }
                }
            }

            return [
                'h' => $totalH,
                't' => $totalT,
                's' => $totalS,
                'i' => $totalI,
                'a' => $totalA,
            ];
        } else {
            // Teacher
            $person->load(['teacherSchedules' => fn ($q) => $q->where('status', 'active')]);
            $scheduledDaysOfWeek = $person->teacherSchedules->pluck('day_of_week')->toArray();
            $totalDutyDays = 0;

            for ($d = 1; $d <= $totalDays; $d++) {
                $dayMeta = $daysInfo[$d];
                $dateStr = $dayMeta['date'];
                $hasSchedule = in_array($dayMeta['day_of_week'], $scheduledDaysOfWeek, true);

                if ($hasSchedule && !$dayMeta['is_off_day']) {
                    $totalDutyDays++;
                    $att = $attendances->get($dateStr);

                    if ($att) {
                        switch ($att->status) {
                            case 'present': $totalH++; break;
                            case 'late': $totalT++; break;
                            case 'sick': $totalS++; break;
                            case 'permission': $totalI++; break;
                            case 'absent': default: $totalA++; break;
                        }
                    } else {
                        if ($dayMeta['is_past'] || $dayMeta['is_today_ended']) {
                            $totalA++;
                        }
                    }
                }
            }

            return [
                'duty_days' => $totalDutyDays,
                'h' => $totalH,
                't' => $totalT,
                's' => $totalS,
                'i' => $totalI,
                'a' => $totalA,
            ];
        }
    }

    /**
     * Format status badge CSS classes and label.
     */
    protected function formatStatusBadge(string $status, ?Attendance $att = null): array
    {
        switch ($status) {
            case 'present':
                return [
                    'code' => 'H',
                    'label' => 'Hadir' . ($att?->check_in ? " ({$att->check_in})" : ''),
                    'badge_class' => 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30',
                    'tooltip' => 'Hadir' . ($att?->check_in ? " ({$att->check_in})" : ''),
                ];
            case 'late':
                return [
                    'code' => 'T',
                    'label' => 'Terlambat' . ($att?->check_in ? " ({$att->check_in})" : ''),
                    'badge_class' => 'bg-amber-500/20 text-amber-300 border border-amber-500/30',
                    'tooltip' => 'Terlambat' . ($att?->check_in ? " ({$att->check_in})" : ''),
                ];
            case 'sick':
                return [
                    'code' => 'S',
                    'label' => 'Sakit' . ($att?->notes ? " - {$att->notes}" : ''),
                    'badge_class' => 'bg-purple-500/20 text-purple-300 border border-purple-500/30',
                    'tooltip' => 'Sakit' . ($att?->notes ? " - {$att->notes}" : ''),
                ];
            case 'permission':
                return [
                    'code' => 'I',
                    'label' => 'Izin' . ($att?->notes ? " - {$att->notes}" : ''),
                    'badge_class' => 'bg-sky-500/20 text-sky-300 border border-sky-500/30',
                    'tooltip' => 'Izin' . ($att?->notes ? " - {$att->notes}" : ''),
                ];
            case 'absent':
            default:
                return [
                    'code' => 'A',
                    'label' => 'Alfa (Tanpa Keterangan)',
                    'badge_class' => 'bg-rose-500/20 text-rose-300 border border-rose-500/30',
                    'tooltip' => 'Alfa (Tanpa Keterangan)',
                ];
        }
    }
}
