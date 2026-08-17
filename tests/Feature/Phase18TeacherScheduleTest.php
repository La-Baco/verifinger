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
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class Phase18TeacherScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected AttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        WorkingDay::seedDefaults();
        AttendanceSetting::getSettings();
        $this->service = app(AttendanceService::class);

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $this->operator = User::factory()->create([
            'role' => User::ROLE_OPERATOR,
        ]);
    }

    /**
     * TEST 1:
     * Senin: Budi (teaching), Siti (teaching), Ahmad (teaching), Deni (duty)
     * Semua 4 guru BOLEH ABSEN.
     */
    public function test_1_four_scheduled_teachers_on_monday_can_all_check_in(): void
    {
        $budi = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        $siti = Teacher::create(['nip' => '102', 'name' => 'Siti', 'gender' => 'P', 'status' => 'active']);
        $ahmad = Teacher::create(['nip' => '103', 'name' => 'Ahmad', 'gender' => 'L', 'status' => 'active']);
        $deni = Teacher::create(['nip' => '104', 'name' => 'Deni', 'gender' => 'L', 'status' => 'active']);

        TeacherSchedule::create(['teacher_id' => $budi->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $siti->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $ahmad->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $deni->id, 'day_of_week' => 1, 'type' => 'duty', 'status' => 'active']);

        $monday = Carbon::parse('2026-08-17 06:45:00'); // Senin

        foreach ([$budi, $siti, $ahmad, $deni] as $teacher) {
            $result = $this->service->processFingerprintAttendance(Teacher::class, $teacher->id, customTime: $monday);
            $this->assertTrue($result->success, "Guru {$teacher->name} gagal absen padahal memiliki jadwal.");
            $this->assertEquals('checked_in', $result->action);
        }

        $this->assertEquals(4, Attendance::whereDate('attendance_date', '2026-08-17')->count());
    }

    /**
     * TEST 2:
     * Senin: Eko tidak memiliki jadwal -> Eko scan -> DITOLAK.
     */
    public function test_2_unscheduled_teacher_is_rejected_with_specific_message(): void
    {
        $eko = Teacher::create(['nip' => '105', 'name' => 'Eko', 'gender' => 'L', 'status' => 'active']);

        $monday = Carbon::parse('2026-08-17 06:45:00');
        $result = $this->service->processFingerprintAttendance(Teacher::class, $eko->id, customTime: $monday);

        $this->assertFalse($result->success);
        $this->assertEquals('no_schedule', $result->action);
        $this->assertEquals('Anda tidak memiliki jadwal tugas hari ini.', $result->message);
        $this->assertEquals(0, Attendance::count());
    }

    /**
     * TEST 3:
     * Budi memiliki tugas Senin.
     * Budi scan pada waktu check-in (06:30) dan check-out (14:00) -> BOLEH sesuai Attendance Settings.
     */
    public function test_3_teacher_scans_at_any_time_during_attendance_settings_windows(): void
    {
        $budi = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $budi->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);

        // Check-in pagi
        $mondayMorning = Carbon::parse('2026-08-17 06:30:00');
        $resIn = $this->service->processFingerprintAttendance(Teacher::class, $budi->id, customTime: $mondayMorning);
        $this->assertTrue($resIn->success);
        $this->assertEquals('checked_in', $resIn->action);

        // Check-out siang
        Cache::flush();
        $mondayAfternoon = Carbon::parse('2026-08-17 14:00:00');
        $resOut = $this->service->processFingerprintAttendance(Teacher::class, $budi->id, customTime: $mondayAfternoon);
        $this->assertTrue($resOut->success);
        $this->assertEquals('checked_out', $resOut->action);

        // Check-in & Check-out berada dalam 1 record
        $this->assertDatabaseHas('attendances', [
            'attendable_id' => $budi->id,
            'check_in' => '06:30:00',
            'check_out' => '14:00:00',
        ]);
        $this->assertEquals(1, Attendance::count());
    }

    /**
     * TEST 4:
     * Guru ke-4 dan seterusnya ditambahkan sebagai teaching pada Senin -> DIIZINKAN (Bisa lebih dari 3 guru).
     */
    public function test_4_more_than_three_teaching_teachers_on_same_day_is_allowed(): void
    {
        $budi = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        $siti = Teacher::create(['nip' => '102', 'name' => 'Siti', 'gender' => 'P', 'status' => 'active']);
        $ahmad = Teacher::create(['nip' => '103', 'name' => 'Ahmad', 'gender' => 'L', 'status' => 'active']);
        $eko = Teacher::create(['nip' => '105', 'name' => 'Eko', 'gender' => 'L', 'status' => 'active']);
        $dewi = Teacher::create(['nip' => '106', 'name' => 'Dewi', 'gender' => 'P', 'status' => 'active']);

        TeacherSchedule::create(['teacher_id' => $budi->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $siti->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $ahmad->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);

        // Admin menambahkan guru ke-4 mengajar pada hari Senin
        $response1 = $this->actingAs($this->admin)->post(route('teacher-schedules.store'), [
            'teacher_id' => $eko->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        $response1->assertRedirect(route('teacher-schedules.index'));
        $response1->assertSessionHas('success');
        $this->assertDatabaseHas('teacher_schedules', [
            'teacher_id' => $eko->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        // Admin menambahkan guru ke-5 mengajar pada hari Senin
        $response2 = $this->actingAs($this->admin)->post(route('teacher-schedules.store'), [
            'teacher_id' => $dewi->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        $response2->assertRedirect(route('teacher-schedules.index'));
        $response2->assertSessionHas('success');
        $this->assertDatabaseHas('teacher_schedules', [
            'teacher_id' => $dewi->id,
            'day_of_week' => 1,
            'type' => 'teaching',
            'status' => 'active',
        ]);

        $this->assertEquals(5, TeacherSchedule::where('day_of_week', 1)->where('type', 'teaching')->count());
    }

    /**
     * TEST 5:
     * Guru sudah teaching Senin lalu dibuat duty Senin -> DITOLAK (Satu Guru Satu Tugas Per Hari).
     */
    public function test_5_duplicate_task_for_same_teacher_on_same_day_is_rejected(): void
    {
        $budi = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $budi->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);

        // Mencoba menambahkan Budi sebagai Piket pada hari Senin
        $response = $this->actingAs($this->admin)->post(route('teacher-schedules.store'), [
            'teacher_id' => $budi->id,
            'day_of_week' => 1,
            'type' => 'duty',
            'status' => 'active',
        ]);

        $response->assertSessionHas('error', 'Guru sudah memiliki tugas pada hari ini.');
        $this->assertEquals(1, TeacherSchedule::where('teacher_id', $budi->id)->count());
    }

    /**
     * TEST 6:
     * Guru duty Senin -> BOLEH ABSEN.
     */
    public function test_6_duty_teacher_can_check_in(): void
    {
        $deni = Teacher::create(['nip' => '104', 'name' => 'Deni', 'gender' => 'L', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $deni->id, 'day_of_week' => 1, 'type' => 'duty', 'status' => 'active']);

        $monday = Carbon::parse('2026-08-17 06:50:00');
        $result = $this->service->processFingerprintAttendance(Teacher::class, $deni->id, customTime: $monday);

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
    }

    /**
     * TEST 7:
     * Guru memiliki tugas Senin tetapi Senin adalah holiday -> DITOLAK.
     */
    public function test_7_holiday_blocks_teacher_attendance(): void
    {
        $budi = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $budi->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);

        Holiday::create([
            'name' => 'Hari Libur Nasional',
            'date' => '2026-08-17',
            'is_active' => true,
        ]);

        $monday = Carbon::parse('2026-08-17 06:45:00');
        $result = $this->service->processFingerprintAttendance(Teacher::class, $budi->id, customTime: $monday);

        $this->assertFalse($result->success);
        $this->assertEquals('holiday', $result->action);
        $this->assertEquals(0, Attendance::count());
    }

    /**
     * TEST 8:
     * Guru memiliki tugas Sabtu -> BOLEH ABSEN karena Sabtu adalah working day.
     */
    public function test_8_teacher_with_saturday_schedule_can_check_in(): void
    {
        $siti = Teacher::create(['nip' => '102', 'name' => 'Siti', 'gender' => 'P', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $siti->id, 'day_of_week' => 6, 'type' => 'teaching', 'status' => 'active']);

        $saturday = Carbon::parse('2026-08-22 06:45:00'); // Sabtu (6)
        $this->assertEquals(6, $saturday->dayOfWeekIso);

        $result = $this->service->processFingerprintAttendance(Teacher::class, $siti->id, customTime: $saturday);

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
    }

    /**
     * TEST 9:
     * Guru tidak memiliki tugas Minggu / Minggu non-working day -> DITOLAK.
     */
    public function test_9_sunday_attendance_is_rejected(): void
    {
        $budi = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);

        $sunday = Carbon::parse('2026-08-23 06:45:00'); // Minggu (7)
        $this->assertEquals(7, $sunday->dayOfWeekIso);

        $result = $this->service->processFingerprintAttendance(Teacher::class, $budi->id, customTime: $sunday);

        $this->assertFalse($result->success);
        $this->assertEquals('non_working_day', $result->action);
    }

    /**
     * TEST 10:
     * Manual Attendance Guru: Guru memiliki jadwal hari ini -> BOLEH; Guru tidak memiliki jadwal -> DITOLAK.
     */
    public function test_10_manual_attendance_respects_teacher_schedules(): void
    {
        $scheduledTeacher = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        $unscheduledTeacher = Teacher::create(['nip' => '105', 'name' => 'Eko', 'gender' => 'L', 'status' => 'active']);

        $monday = Carbon::parse('2026-08-17'); // Monday (Working Day)
        TeacherSchedule::create([
            'teacher_id' => $scheduledTeacher->id,
            'day_of_week' => 1,
            'type' => 'duty',
            'status' => 'active',
        ]);

        // 1. Guru dengan jadwal -> Berhasil diinput manual
        $resScheduled = $this->service->recordManualAttendance(
            personType: Teacher::class,
            personId: $scheduledTeacher->id,
            status: 'present',
            checkIn: '07:00',
            userId: $this->operator->id,
            customDate: $monday->toDateString()
        );
        $this->assertTrue($resScheduled->success);
        $this->assertEquals('manual_updated', $resScheduled->action);

        // 2. Guru tanpa jadwal -> Ditolak
        $resUnscheduled = $this->service->recordManualAttendance(
            personType: Teacher::class,
            personId: $unscheduledTeacher->id,
            status: 'present',
            checkIn: '07:00',
            userId: $this->operator->id,
            customDate: $monday->toDateString()
        );
        $this->assertFalse($resUnscheduled->success);
        $this->assertEquals('no_schedule', $resUnscheduled->action);
    }

    /**
     * TEST 11:
     * Guru check-in, kemudian fingerprint lagi saat jam pulang -> Check-out, tidak membuat record kedua.
     */
    public function test_11_single_daily_attendance_record_for_check_in_and_check_out(): void
    {
        $teacher = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        TeacherSchedule::create(['teacher_id' => $teacher->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);

        $mondayMorning = Carbon::parse('2026-08-17 06:45:00');
        $this->service->processFingerprintAttendance(Teacher::class, $teacher->id, customTime: $mondayMorning);

        Cache::flush();

        $mondayAfternoon = Carbon::parse('2026-08-17 14:30:00');
        $this->service->processFingerprintAttendance(Teacher::class, $teacher->id, customTime: $mondayAfternoon);

        $this->assertEquals(1, Attendance::where('attendable_id', $teacher->id)->count());
        $att = Attendance::where('attendable_id', $teacher->id)->first();
        $this->assertEquals('06:45:00', $att->check_in);
        $this->assertEquals('14:30:00', $att->check_out);
    }

    /**
     * TEST 12:
     * Siswa tidak terpengaruh jadwal tugas guru.
     */
    public function test_12_student_attendance_is_unaffected_by_teacher_schedules(): void
    {
        $class = SchoolClass::create(['name' => 'RPL 1', 'grade' => 'X', 'academic_year' => '2026/2027', 'status' => 'active']);
        $student = Student::create([
            'class_id' => $class->id,
            'nis' => '1001',
            'name' => 'Andi Siswa',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $monday = Carbon::parse('2026-08-17 06:45:00');
        $result = $this->service->processFingerprintAttendance(Student::class, $student->id, customTime: $monday);

        $this->assertTrue($result->success);
        $this->assertEquals('checked_in', $result->action);
    }

    /**
     * TEST 13:
     * Operator memiliki hak akses READ ONLY ke jadwal tugas guru (tidak bisa create/update/delete).
     */
    public function test_13_operator_has_read_only_access_to_teacher_schedules(): void
    {
        $teacher = Teacher::create(['nip' => '101', 'name' => 'Budi', 'gender' => 'L', 'status' => 'active']);
        $schedule = TeacherSchedule::create(['teacher_id' => $teacher->id, 'day_of_week' => 1, 'type' => 'teaching', 'status' => 'active']);

        // Operator can view index
        $this->actingAs($this->operator)
            ->get(route('teacher-schedules.index'))
            ->assertStatus(200);

        // Operator cannot create
        $this->actingAs($this->operator)
            ->post(route('teacher-schedules.store'), [
                'teacher_id' => $teacher->id,
                'day_of_week' => 2,
                'type' => 'teaching',
                'status' => 'active',
            ])
            ->assertStatus(403);

        // Operator cannot update
        $this->actingAs($this->operator)
            ->put(route('teacher-schedules.update', $schedule), [
                'teacher_id' => $teacher->id,
                'day_of_week' => 1,
                'type' => 'duty',
                'status' => 'active',
            ])
            ->assertStatus(403);

        // Operator cannot delete
        $this->actingAs($this->operator)
            ->delete(route('teacher-schedules.destroy', $schedule))
            ->assertStatus(403);
    }
}
