<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Fingerprint;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSchedule;
use App\Models\User;
use App\Models\WorkingDay;
use App\Services\Attendance\AttendanceService;
use App\Services\Fingerprint\FingerprintClient;
use App\Services\Fingerprint\FingerprintResult;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class Phase22OperatorLiveAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $admin;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create([
            'name' => 'Operator Absensi',
            'email' => 'operator@sekolah.sch.id',
            'role' => User::ROLE_OPERATOR,
            'password' => bcrypt('password'),
        ]);

        $this->admin = User::create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@sekolah.sch.id',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password'),
        ]);

        AttendanceSetting::getSettings()->update([
            'check_in_start' => '05:00',
            'official_check_in_time' => '07:00',
            'check_in_end' => '09:00',
            'check_out_start' => '13:00',
            'check_out_end' => '18:00',
            'late_tolerance' => 15,
            'cooldown_seconds' => 30,
        ]);

        WorkingDay::seedDefaults();

        $this->class = SchoolClass::create([
            'name' => 'RPL 1',
            'grade' => 'X',
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);
    }

    public function test_1_operator_login_redirects_to_live_attendance_terminal(): void
    {
        $response = $this->post('/login', [
            'email' => 'operator@sekolah.sch.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('fingerprint.attendance'));
    }

    public function test_2_live_attendance_page_has_no_scan_buttons(): void
    {
        $response = $this->actingAs($this->operator)->get(route('fingerprint.attendance'));

        $response->assertStatus(200);
        $response->assertSee('SMA ISLAM BAITURRAHMAN');
        $response->assertSee('ABSENSI LIVE OPERATOR');
        $response->assertSee('SILAKAN SCAN SIDIK JARI');
        $response->assertSee('⛶ Full Screen');

        // MUST NOT contain manual scan buttons
        $response->assertDontSee('Pindai Sidik Jari Sekarang');
        $response->assertDontSee('Scan Fingerprint');
        $response->assertDontSee('Mulai Scan');
    }

    public function test_3_live_attendance_renders_recent_activities(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad Fauzi',
            'gender' => 'L',
            'class_id' => $this->class->id,
            'status' => 'active',
        ]);

        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => Carbon::today()->toDateString(),
            'check_in' => '06:55:00',
            'status' => 'present',
            'check_in_status' => 'early',
            'source' => 'fingerprint',
        ]);

        $response = $this->actingAs($this->operator)->get(route('fingerprint.attendance'));

        $response->assertStatus(200);
        $response->assertSee('Aktivitas Terakhir');
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('X RPL 1');
        $response->assertSee('06:55:00');
    }

    public function test_4_student_ontime_scan_returns_checked_in_present_with_class_name(): void
    {
        // Simulate Monday at 06:45 WIB
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:45:00'));

        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad Fauzi',
            'gender' => 'L',
            'class_id' => $this->class->id,
            'status' => 'active',
        ]);

        $student->fingerprints()->create([
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'VALID_SAMPLE_TEMPLATE_AHMAD',
        ]);

        // Mock FingerprintClient to return successful identification
        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::success(
                message: 'Identifikasi sidik jari berhasil!',
                matchedId: $student->id,
                matchedType: Student::class,
                score: 88,
                raw: ['finger_name' => 'Jempol Kanan']
            )
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'checked_in',
            'person_name' => 'Ahmad Fauzi',
            'class_name' => 'X RPL 1',
            'identifier' => 'NIS: 1001',
            'role' => 'Siswa',
            'status' => 'present',
            'status_label' => 'HADIR',
            'check_in_status' => 'early',
            'score' => 88,
        ]);

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'present',
        ]);
    }

    public function test_5_student_late_scan_returns_checked_in_late_status(): void
    {
        // Simulate Monday at 07:45 WIB (past 07:00 + 15 min tolerance)
        Carbon::setTestNow(Carbon::parse('2026-08-17 07:45:00'));

        $student = Student::create([
            'nis' => '1002',
            'name' => 'Budi Santoso',
            'gender' => 'L',
            'class_id' => $this->class->id,
            'status' => 'active',
        ]);

        $student->fingerprints()->create([
            'finger_name' => 'Telunjuk Kanan',
            'finger_index' => 2,
            'template' => 'VALID_SAMPLE_TEMPLATE_BUDI',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::success(
                message: 'Identifikasi sidik jari berhasil!',
                matchedId: $student->id,
                matchedType: Student::class,
                score: 80,
                raw: ['finger_name' => 'Telunjuk Kanan']
            )
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'checked_in',
            'person_name' => 'Budi Santoso',
            'class_name' => 'X RPL 1',
            'status' => 'late',
            'status_label' => 'TERLAMBAT',
            'check_in_status' => 'late',
        ]);

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'late',
        ]);
    }

    public function test_6_duplicate_scan_in_same_session_returns_already_checked_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:50:00'));

        $student = Student::create([
            'nis' => '1003',
            'name' => 'Citra Lestari',
            'gender' => 'P',
            'class_id' => $this->class->id,
            'status' => 'active',
        ]);

        $student->fingerprints()->create([
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'TEMPLATE_CITRA',
        ]);

        // Pre-existing attendance today at 06:40
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-17',
            'check_in' => '06:40:00',
            'status' => 'present',
            'check_in_status' => 'early',
            'source' => 'fingerprint',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::success(
                message: 'Identifikasi sidik jari berhasil!',
                matchedId: $student->id,
                matchedType: Student::class,
                score: 92,
                raw: ['finger_name' => 'Jempol Kanan']
            )
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'action' => 'already_checked_in',
            'person_name' => 'Citra Lestari',
            'status_label' => 'HADIR',
        ]);

        // No new duplicate records created
        $this->assertEquals(1, Attendance::where('attendable_id', $student->id)->count());
    }

    public function test_7_student_checkout_scan_returns_checked_out_pulang(): void
    {
        // Simulate afternoon checkout window at 14:05 WIB
        Carbon::setTestNow(Carbon::parse('2026-08-17 14:05:00'));

        $student = Student::create([
            'nis' => '1004',
            'name' => 'Doni Saputra',
            'gender' => 'L',
            'class_id' => $this->class->id,
            'status' => 'active',
        ]);

        $student->fingerprints()->create([
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'TEMPLATE_DONI',
        ]);

        // Morning check in
        Attendance::create([
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'attendance_date' => '2026-08-17',
            'check_in' => '06:45:00',
            'status' => 'present',
            'source' => 'fingerprint',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::success(
                message: 'Identifikasi sidik jari berhasil!',
                matchedId: $student->id,
                matchedType: Student::class,
                score: 85,
                raw: ['finger_name' => 'Jempol Kanan']
            )
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'checked_out',
            'person_name' => 'Doni Saputra',
            'status_label' => 'PULANG',
        ]);

        $this->assertDatabaseHas('attendances', [
            'attendable_id' => $student->id,
            'check_out' => '14:05:00',
        ]);
    }

    public function test_8_teacher_with_duty_schedule_can_check_in(): void
    {
        // Monday 06:50 WIB
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:50:00'));

        $teacher = Teacher::create([
            'nip' => '198501012010011001',
            'name' => 'Bambang Sudarsono, S.Pd',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $teacher->fingerprints()->create([
            'finger_name' => 'Jempol Kiri',
            'finger_index' => 6,
            'template' => 'TEMPLATE_GURU_BAMBANG',
        ]);

        // Assign duty schedule on Monday (day 1)
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 1,
            'type' => TeacherSchedule::TYPE_DUTY,
            'status' => 'active',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::success(
                message: 'Identifikasi sidik jari berhasil!',
                matchedId: $teacher->id,
                matchedType: Teacher::class,
                score: 90,
                raw: ['finger_name' => 'Jempol Kiri']
            )
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'checked_in',
            'person_name' => 'Bambang Sudarsono, S.Pd',
            'role' => 'Guru',
            'status' => 'present',
            'status_label' => 'HADIR',
        ]);

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Teacher::class,
            'attendable_id' => $teacher->id,
            'status' => 'present',
        ]);
    }

    public function test_9_teacher_without_duty_schedule_is_rejected(): void
    {
        // Monday 06:50 WIB
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:50:00'));

        $teacher = Teacher::create([
            'nip' => '198702022012012002',
            'name' => 'Siti Aminah, M.Pd',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $teacher->fingerprints()->create([
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'TEMPLATE_GURU_SITI',
        ]);

        // Schedule only on Tuesday (day 2), NOT Monday (day 1)
        TeacherSchedule::create([
            'teacher_id' => $teacher->id,
            'day_of_week' => 2,
            'type' => TeacherSchedule::TYPE_TEACHING,
            'status' => 'active',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::success(
                message: 'Identifikasi sidik jari berhasil!',
                matchedId: $teacher->id,
                matchedType: Teacher::class,
                score: 89,
                raw: ['finger_name' => 'Jempol Kanan']
            )
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'action' => 'no_schedule',
            'person_name' => 'Siti Aminah, M.Pd',
        ]);

        $this->assertDatabaseMissing('attendances', [
            'attendable_id' => $teacher->id,
        ]);
    }

    public function test_10_unrecognized_fingerprint_returns_not_found(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:50:00'));

        // Seed a dummy fingerprint in database so template query is non-empty
        $student = Student::create(['nis' => '1999', 'name' => 'Dummy', 'gender' => 'L', 'status' => 'active']);
        $student->fingerprints()->create(['finger_name' => 'Jempol', 'finger_index' => 1, 'template' => 'DUMMY']);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::failure('Sidik jari tidak cocok dengan data terdaftar.')
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'action' => 'fingerprint_not_found',
        ]);
    }

    public function test_11_holiday_rejects_fingerprint_attendance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:50:00'));

        Holiday::create([
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI Ke-81',
            'is_active' => true,
        ]);

        $student = Student::create(['nis' => '1005', 'name' => 'Eko Prasetyo', 'gender' => 'L', 'status' => 'active']);
        $student->fingerprints()->create(['finger_name' => 'Jempol', 'finger_index' => 1, 'template' => 'EKO']);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->andReturn(
            FingerprintResult::success(
                message: 'Match',
                matchedId: $student->id,
                matchedType: Student::class,
                score: 85,
                raw: ['finger_name' => 'Jempol']
            )
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'action' => 'holiday',
        ]);

        $this->assertDatabaseMissing('attendances', [
            'attendable_id' => $student->id,
        ]);
    }

    public function test_12_operator_cannot_access_unauthorized_settings(): void
    {
        // Cannot update settings
        $response1 = $this->actingAs($this->operator)->put(route('settings.attendance.update'), [
            'check_in_start' => '06:00',
        ]);
        $response1->assertForbidden();

        // Cannot update working days
        $response2 = $this->actingAs($this->operator)->get(route('settings.working-days.edit'));
        $response2->assertForbidden();

        // Cannot create holiday
        $response3 = $this->actingAs($this->operator)->post(route('settings.holidays.store'), [
            'date' => '2026-12-25',
            'name' => 'Hari Natal',
        ]);
        $response3->assertForbidden();
    }
}
