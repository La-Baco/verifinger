<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Fingerprint;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WorkingDay;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase17ManualAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Phase 17',
            'email' => 'admin17@test.com',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password'),
        ]);

        $this->operator = User::create([
            'name' => 'Operator Phase 17',
            'email' => 'operator17@test.com',
            'role' => User::ROLE_OPERATOR,
            'password' => bcrypt('password'),
        ]);

        AttendanceSetting::getSettings();
        WorkingDay::seedDefaults();

        $this->class = SchoolClass::create([
            'name' => 'RPL 1',
            'grade' => 'X',
            'status' => 'active',
        ]);
    }

    public function test_1_operator_can_view_manual_students_page(): void
    {
        Student::create([
            'nis' => '20260001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
            'class_id' => $this->class->id,
        ]);

        $response = $this->actingAs($this->operator)->get(route('operator.attendance.students'));

        $response->assertStatus(200);
        $response->assertSee('Ahmad Santoso');
        $response->assertSee('X RPL 1');
        $response->assertSee('Belum Hadir');
        $response->assertSee('Atur Status');
    }

    public function test_2_operator_can_set_student_present_manually(): void
    {
        Carbon::setTestNow('2026-08-14 07:10:00'); // Friday (working day)

        $student = Student::create([
            'nis' => '20260001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
            'class_id' => $this->class->id,
        ]);

        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'present',
            'check_in' => '07:10',
            'notes' => 'Fingerprint sensor error',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'check_in' => '07:10',
            'status' => 'present',
            'source' => 'manual',
            'notes' => 'Fingerprint sensor error',
            'updated_by' => $this->operator->id,
        ]);
    }

    public function test_3_student_fingerprint_first_then_view_in_manual_without_duplicate(): void
    {
        Carbon::setTestNow('2026-08-14 07:05:00');

        $student = Student::create([
            'nis' => '20260002',
            'name' => 'Budi Pratama',
            'gender' => 'L',
            'status' => 'active',
            'class_id' => $this->class->id,
        ]);

        // Student scans via fingerprint
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-14',
            'check_in' => '07:05:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);

        $response = $this->actingAs($this->operator)->get(route('operator.attendance.students'));
        $response->assertStatus(200);
        $response->assertSee('Budi Pratama');
        $response->assertSee('07:05:00 WIB');
        $response->assertSee('Hadir');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_4_update_student_status_from_present_to_sick_updates_existing_record(): void
    {
        Carbon::setTestNow('2026-08-14 08:00:00');

        $student = Student::create([
            'nis' => '20260003',
            'name' => 'Candra Wijaya',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Old attendance
        $att = Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-14',
            'check_in' => '07:15:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);

        // Operator updates to sick
        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'sick',
            'notes' => 'Demam tinggi pulang lebih awal',
        ]);

        $response->assertSessionHas('success');

        // Check exactly 1 record exists in DB
        $this->assertDatabaseCount('attendances', 1);

        $att->refresh();
        $this->assertEquals('sick', $att->status);
        $this->assertNull($att->check_in);
        $this->assertNull($att->check_out);
        $this->assertEquals('manual', $att->source);
        $this->assertEquals('Demam tinggi pulang lebih awal', $att->notes);
        $this->assertEquals($this->operator->id, $att->updated_by);
    }

    public function test_5_set_student_permission_with_notes(): void
    {
        Carbon::setTestNow('2026-08-14 07:30:00');

        $student = Student::create([
            'nis' => '20260004',
            'name' => 'Deni Gunawan',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'permission',
            'notes' => 'Keperluan keluarga di luar kota',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'permission',
            'check_in' => null,
            'notes' => 'Keperluan keluarga di luar kota',
            'source' => 'manual',
        ]);
    }

    public function test_6_set_student_absent_alfa(): void
    {
        Carbon::setTestNow('2026-08-14 09:00:00');

        $student = Student::create([
            'nis' => '20260005',
            'name' => 'Eka Saputra',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'absent',
            'notes' => 'Tanpa keterangan',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'absent',
            'notes' => 'Tanpa keterangan',
        ]);
    }

    public function test_7_set_student_late_manually(): void
    {
        Carbon::setTestNow('2026-08-14 07:45:00');

        $student = Student::create([
            'nis' => '20260006',
            'name' => 'Farhan Maulana',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'late',
            'check_in' => '07:45',
            'notes' => 'Ban bocor di jalan',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'late',
            'check_in' => '07:45',
            'check_in_status' => 'late',
        ]);
    }

    public function test_8_no_duplicate_attendance_per_person_per_day(): void
    {
        Carbon::setTestNow('2026-08-14 07:10:00');

        $student = Student::create([
            'nis' => '20260007',
            'name' => 'Gilang Ramadhan',
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Submit 1
        $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'present',
            'check_in' => '07:10',
        ]);

        // Submit 2 (same day)
        $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'late',
            'check_in' => '07:35',
        ]);

        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'late',
            'check_in' => '07:35',
        ]);
    }

    public function test_9_to_12_operator_can_manage_teacher_attendance_manually(): void
    {
        Carbon::setTestNow('2026-08-14 07:00:00');

        $teacher = Teacher::create([
            'nip' => '198501012010011001',
            'name' => 'Drs. Hendra Wijaya',
            'gender' => 'L',
            'status' => 'active',
        ]);

        \App\Models\TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => Carbon::today()->dayOfWeekIso,
            'type' => \App\Models\TeacherSchedule::TYPE_DUTY,
            'status' => 'active',
        ]);

        // View teachers page
        $response = $this->actingAs($this->operator)->get(route('operator.attendance.teachers'));
        $response->assertStatus(200);
        $response->assertSee('Drs. Hendra Wijaya');

        // Test 9: Present
        $this->actingAs($this->operator)->post(route('operator.attendance.teachers.update', $teacher), [
            'status' => 'present',
            'check_in' => '07:00',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'status' => 'present',
        ]);

        // Test 10: Sick
        $this->actingAs($this->operator)->post(route('operator.attendance.teachers.update', $teacher), [
            'status' => 'sick',
            'notes' => 'Sakit flu',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'status' => 'sick',
            'notes' => 'Sakit flu',
        ]);

        // Test 11: Permission
        $this->actingAs($this->operator)->post(route('operator.attendance.teachers.update', $teacher), [
            'status' => 'permission',
            'notes' => 'Tugas Dinas Luar',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'status' => 'permission',
            'notes' => 'Tugas Dinas Luar',
        ]);

        // Test 12: Absent
        $this->actingAs($this->operator)->post(route('operator.attendance.teachers.update', $teacher), [
            'status' => 'absent',
            'notes' => 'Alfa',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'status' => 'absent',
        ]);

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_13_14_holiday_rejects_manual_attendance(): void
    {
        Carbon::setTestNow('2026-08-17 08:00:00'); // Monday (Hari Kemerdekaan)

        Holiday::create([
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'is_active' => true,
        ]);

        $student = Student::create([
            'nis' => '20260008',
            'name' => 'Hendra Setiawan',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $responseView = $this->actingAs($this->operator)->get(route('operator.attendance.students'));
        $responseView->assertSee('Hari Libur Sekolah: Hari Kemerdekaan RI');

        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'present',
            'check_in' => '07:15',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_15_sunday_rejects_manual_attendance(): void
    {
        Carbon::setTestNow('2026-08-16 08:00:00'); // Sunday (non-working day)

        $student = Student::create([
            'nis' => '20260009',
            'name' => 'Indra Bekti',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'present',
            'check_in' => '07:15',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_16_saturday_allows_manual_attendance(): void
    {
        Carbon::setTestNow('2026-08-15 07:15:00'); // Saturday (working day)

        $student = Student::create([
            'nis' => '20260010',
            'name' => 'Joko Widodo',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->operator)->post(route('operator.attendance.students.update', $student), [
            'status' => 'present',
            'check_in' => '07:15',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_riwayat_presensi_displays_manual_source_and_notes(): void
    {
        Carbon::setTestNow('2026-08-14 08:00:00');

        $student = Student::create([
            'nis' => '20260011',
            'name' => 'Kiki Fatmala',
            'gender' => 'P',
            'status' => 'active',
            'class_id' => $this->class->id,
        ]);

        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-14',
            'status' => 'sick',
            'source' => 'manual',
            'notes' => 'Sakit typus',
            'updated_by' => $this->operator->id,
        ]);

        $response = $this->actingAs($this->operator)->get(route('attendance.index', ['date' => '2026-08-14']));
        $response->assertStatus(200);
        $response->assertSee('Kiki Fatmala');
        $response->assertSee('Sakit');
        $response->assertSee('Manual');
        $response->assertSee('Sakit typus');
        $response->assertSee('Oleh: Operator Phase 17');
    }
}
