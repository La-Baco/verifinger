<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Models\WorkingDay;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase19DailyAttendanceStatusTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected AttendanceService $service;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        WorkingDay::seedDefaults();
        AttendanceSetting::getSettings();
        $this->service = app(AttendanceService::class);

        $this->operator = User::factory()->create([
            'role' => User::ROLE_OPERATOR,
        ]);

        $this->class = SchoolClass::create([
            'name' => 'RPL 1',
            'grade' => 'X',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
    }

    /**
     * TEST 1: Siswa belum fingerprint pada hari kerja -> Status "Belum Hadir".
     */
    public function test_1_student_without_fingerprint_is_not_checked_in(): void
    {
        $student = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $mondayMorning = Carbon::parse('2026-08-17 06:45:00'); // Senin pagi
        $statusInfo = $this->service->getDailyStatus($student, $mondayMorning);

        $this->assertEquals('not_checked_in', $statusInfo['status']);
        $this->assertEquals('Belum Hadir', $statusInfo['label']);
        $this->assertTrue($statusInfo['is_mandatory']);
        $this->assertNull($statusInfo['attendance']);
    }

    /**
     * TEST 2: Siswa fingerprint tepat waktu & terlambat -> Status "Hadir" atau "Terlambat".
     */
    public function test_2_student_fingerprint_records_present_or_late(): void
    {
        $student1 = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $student2 = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1002',
            'name' => 'Budi Pratama',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Ahmad scan tepat waktu (06:45)
        $onTime = Carbon::parse('2026-08-17 06:45:00');
        $res1 = $this->service->processFingerprintAttendance(Student::class, $student1->id, customTime: $onTime);
        $this->assertTrue($res1->success);
        $this->assertEquals('present', $res1->status);

        $statusInfo1 = $this->service->getDailyStatus($student1, $onTime);
        $this->assertEquals('present', $statusInfo1['status']);
        $this->assertEquals('Hadir', $statusInfo1['label']);

        // Budi scan terlambat (07:30 - melewati batas toleransi 07:15)
        $lateTime = Carbon::parse('2026-08-17 07:30:00');
        $res2 = $this->service->processFingerprintAttendance(Student::class, $student2->id, customTime: $lateTime);
        $this->assertTrue($res2->success);
        $this->assertEquals('late', $res2->status);

        $statusInfo2 = $this->service->getDailyStatus($student2, $lateTime);
        $this->assertEquals('late', $statusInfo2['status']);
        $this->assertEquals('Terlambat', $statusInfo2['label']);
    }

    /**
     * TEST 3: Siswa diberi Sakit -> Status "Sakit" & Fingerprint ditolak (tidak menimpa status Sakit).
     */
    public function test_3_student_marked_sick_cannot_be_overwritten_by_fingerprint(): void
    {
        $student = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1003',
            'name' => 'Citra Lestari',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $monday = Carbon::parse('2026-08-17 06:30:00');

        // Operator memberi status Sakit
        $manualRes = $this->service->recordManualAttendance(
            personType: Student::class,
            personId: $student->id,
            status: 'sick',
            notes: 'Demam tinggi',
            userId: $this->operator->id,
            customDate: $monday
        );
        $this->assertTrue($manualRes->success);
        $this->assertEquals('sick', $manualRes->status);

        // Cek status via service
        $statusInfo = $this->service->getDailyStatus($student, $monday);
        $this->assertEquals('sick', $statusInfo['status']);
        $this->assertEquals('Sakit', $statusInfo['label']);

        // Siswa mencoba fingerprint -> Ditolak (tidak membuat/mengubah attendance)
        $fpRes = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: Carbon::parse('2026-08-17 06:45:00')
        );

        $this->assertFalse($fpRes->success);
        $this->assertEquals('already_excused', $fpRes->action);

        // Status di database tetap "sick" dan check_in tetap null
        $attendance = Attendance::where('attendable_id', $student->id)->whereDate('attendance_date', '2026-08-17')->first();
        $this->assertEquals('sick', $attendance->status);
        $this->assertNull($attendance->check_in);
    }

    /**
     * TEST 4: Siswa diberi Izin -> Status "Izin" & Fingerprint ditolak.
     */
    public function test_4_student_marked_permission_cannot_be_overwritten_by_fingerprint(): void
    {
        $student = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1004',
            'name' => 'Deni Permana',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $monday = Carbon::parse('2026-08-17 06:30:00');

        // Operator memberi status Izin
        $manualRes = $this->service->recordManualAttendance(
            personType: Student::class,
            personId: $student->id,
            status: 'permission',
            notes: 'Acara keluarga di luar kota',
            userId: $this->operator->id,
            customDate: $monday
        );
        $this->assertTrue($manualRes->success);
        $this->assertEquals('permission', $manualRes->status);

        $statusInfo = $this->service->getDailyStatus($student, $monday);
        $this->assertEquals('permission', $statusInfo['status']);
        $this->assertEquals('Izin', $statusInfo['label']);

        // Siswa mencoba fingerprint -> Ditolak
        $fpRes = $this->service->processFingerprintAttendance(
            Student::class,
            $student->id,
            customTime: Carbon::parse('2026-08-17 06:50:00')
        );

        $this->assertFalse($fpRes->success);
        $this->assertEquals('already_excused', $fpRes->action);

        $attendance = Attendance::where('attendable_id', $student->id)->whereDate('attendance_date', '2026-08-17')->first();
        $this->assertEquals('permission', $attendance->status);
        $this->assertNull($attendance->check_in);
    }

    /**
     * TEST 5: Siswa tidak hadir setelah waktu absensi selesai -> Dianggap "Alfa".
     */
    public function test_5_unrecorded_student_after_attendance_window_is_alfa(): void
    {
        $student = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1005',
            'name' => 'Eko Prasetyo',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Pagi hari (06:45) -> Belum Hadir
        $morning = Carbon::parse('2026-08-17 06:45:00');
        $statusMorning = $this->service->getDailyStatus($student, $morning);
        $this->assertEquals('not_checked_in', $statusMorning['status']);
        $this->assertEquals('Belum Hadir', $statusMorning['label']);

        // Setelah waktu absensi masuk selesai (09:00 - check_in_end = 08:00) -> Status otomatis terdeteksi "Alfa"
        $afternoon = Carbon::parse('2026-08-17 09:00:00');
        $statusAfter = $this->service->getDailyStatus($student, $afternoon);
        $this->assertEquals('absent', $statusAfter['status']);
        $this->assertEquals('Alfa', $statusAfter['label']);

        // Finalisasi akhir hari -> Record attendance dibuat dengan status 'absent'
        $alfaCount = $this->service->finalizeDailyAbsentees($afternoon);
        $this->assertEquals(1, $alfaCount);

        $this->assertDatabaseHas('attendances', [
            'attendable_id' => $student->id,
            'attendable_type' => Student::class,
            'status' => 'absent',
            'source' => 'system',
        ]);
    }

    /**
     * TEST 6: Guru punya jadwal hari ini tetapi belum absen -> "Belum Hadir".
     */
    public function test_6_scheduled_teacher_without_attendance_is_not_checked_in(): void
    {
        $teacher = Teacher::create([
            'nip' => '2001',
            'name' => 'Siti Aminah, S.Pd.',
            'gender' => 'P',
            'status' => 'active',
        ]);

        // Siti memiliki jadwal Mengajar pada hari Senin (1)
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        $mondayMorning = Carbon::parse('2026-08-17 06:45:00');
        $statusInfo = $this->service->getDailyStatus($teacher, $mondayMorning);

        $this->assertEquals('not_checked_in', $statusInfo['status']);
        $this->assertEquals('Belum Hadir', $statusInfo['label']);
        $this->assertTrue($statusInfo['is_mandatory']);
    }

    /**
     * TEST 7: Guru punya jadwal dan fingerprint -> Hadir / Terlambat.
     */
    public function test_7_scheduled_teacher_fingerprint_records_present(): void
    {
        $teacher = Teacher::create([
            'nip' => '2002',
            'name' => 'Budi Waluyo, M.Kom.',
            'gender' => 'L',
            'status' => 'active',
        ]);

        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'type' => 'duty',
            'status' => 'active',
        ]);

        $mondayMorning = Carbon::parse('2026-08-17 06:45:00');
        $res = $this->service->processFingerprintAttendance(Teacher::class, $teacher->id, customTime: $mondayMorning);

        $this->assertTrue($res->success);
        $this->assertEquals('present', $res->status);

        $statusInfo = $this->service->getDailyStatus($teacher, $mondayMorning);
        $this->assertEquals('present', $statusInfo['status']);
        $this->assertEquals('Hadir', $statusInfo['label']);
    }

    /**
     * TEST 8: Guru tidak punya jadwal hari ini -> tidak wajib hadir dan tidak dianggap Alfa.
     */
    public function test_8_unscheduled_teacher_is_not_considered_alfa(): void
    {
        $teacher = Teacher::create([
            'nip' => '2003',
            'name' => 'Ahmad Dahlan, M.Pd.',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Ahmad memiliki jadwal di hari Selasa (2), BUKAN Senin (1)
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 2,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        $mondayMorning = Carbon::parse('2026-08-17 06:45:00');
        $statusMonday = $this->service->getDailyStatus($teacher, $mondayMorning);

        $this->assertEquals('no_duty', $statusMonday['status']);
        $this->assertEquals('Tanpa Tugas', $statusMonday['label']);
        $this->assertFalse($statusMonday['is_mandatory']);

        // Saat finalisasi Alfa pada hari Senin: Guru tanpa jadwal TIDAK dijadikan Alfa
        $mondayEnd = Carbon::parse('2026-08-17 15:00:00');
        $this->service->finalizeDailyAbsentees($mondayEnd);

        $this->assertDatabaseMissing('attendances', [
            'attendable_id' => $teacher->id,
            'attendable_type' => Teacher::class,
            'attendance_date' => '2026-08-17',
        ]);
    }

    /**
     * TEST 9: Hari libur -> tidak ada status wajib hadir.
     */
    public function test_9_holiday_has_no_mandatory_attendance(): void
    {
        $student = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $teacher = Teacher::create([
            'nip' => '2001',
            'name' => 'Siti Aminah, S.Pd.',
            'gender' => 'P',
            'status' => 'active',
        ]);
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        Holiday::create([
            'name' => 'Hari Kemerdekaan RI',
            'date' => '2026-08-17',
            'is_active' => true,
        ]);

        $mondayHoliday = Carbon::parse('2026-08-17 08:00:00');

        $studentStatus = $this->service->getDailyStatus($student, $mondayHoliday);
        $this->assertEquals('holiday', $studentStatus['status']);
        $this->assertFalse($studentStatus['is_mandatory']);

        $teacherStatus = $this->service->getDailyStatus($teacher, $mondayHoliday);
        $this->assertEquals('holiday', $teacherStatus['status']);
        $this->assertFalse($teacherStatus['is_mandatory']);

        // Finalisasi libur tidak mencatat alfa
        $count = $this->service->finalizeDailyAbsentees($mondayHoliday);
        $this->assertEquals(0, $count);
    }

    /**
     * TEST 10: Sabtu tetap mengikuti Working Days yang sudah dikonfigurasi.
     */
    public function test_10_saturday_follows_working_days_configuration(): void
    {
        $student = Student::create([
            'class_id' => $this->class->id,
            'nis' => '1001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $saturdayMorning = Carbon::parse('2026-08-22 06:45:00'); // Sabtu (6)
        $this->assertEquals(6, $saturdayMorning->dayOfWeekIso);

        // 1. Secara default Sabtu adalah active working day
        $statusActive = $this->service->getDailyStatus($student, $saturdayMorning);
        $this->assertEquals('not_checked_in', $statusActive['status']);
        $this->assertTrue($statusActive['is_mandatory']);

        // 2. Jika Sabtu dinonaktifkan di WorkingDay
        WorkingDay::where('day_of_week', 6)->update(['is_active' => false]);

        $statusInactive = $this->service->getDailyStatus($student, $saturdayMorning);
        $this->assertEquals('non_working_day', $statusInactive['status']);
        $this->assertEquals('Bukan Hari Sekolah', $statusInactive['label']);
        $this->assertFalse($statusInactive['is_mandatory']);
    }
}
