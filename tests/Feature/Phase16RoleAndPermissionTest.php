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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase16RoleAndPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password'),
        ]);

        $this->operator = User::create([
            'name' => 'Operator Test',
            'email' => 'operator@test.com',
            'role' => User::ROLE_OPERATOR,
            'password' => bcrypt('password'),
        ]);

        AttendanceSetting::getSettings();
        WorkingDay::seedDefaults();
    }

    public function test_1_admin_login_redirects_to_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
    }

    public function test_2_operator_login_redirects_to_absensi_live(): void
    {
        $response = $this->post('/login', [
            'email' => 'operator@test.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('fingerprint.attendance'));
    }

    public function test_3_operator_can_access_absensi_live(): void
    {
        $response = $this->actingAs($this->operator)->get(route('fingerprint.attendance'));
        $response->assertStatus(200);
        $response->assertSee('Mesin Presensi Sidik Jari');
    }

    public function test_4_operator_can_access_riwayat_presensi(): void
    {
        $response = $this->actingAs($this->operator)->get(route('attendance.index'));
        $response->assertStatus(200);
        $response->assertSee('Riwayat Presensi Harian');
    }

    public function test_5_operator_can_view_jam_absensi_read_only(): void
    {
        $response = $this->actingAs($this->operator)->get(route('settings.attendance.edit'));
        $response->assertStatus(200);
        $response->assertSee('Pengaturan Waktu Absensi');
        $response->assertDontSee('Simpan Pengaturan');
    }

    public function test_6_operator_can_view_hari_libur_read_only(): void
    {
        Holiday::create([
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->operator)->get(route('settings.holidays.index'));
        $response->assertStatus(200);
        $response->assertSee('Hari Kemerdekaan RI');
        $response->assertDontSee('Tambah Hari Libur');
    }

    public function test_7_operator_can_access_test_reader(): void
    {
        $response = $this->actingAs($this->operator)->get(route('fingerprint.test'));
        $response->assertStatus(200);
        $response->assertSee('Pengujian Perangkat ZK4500');
    }

    public function test_8_test_reader_status_endpoint_works(): void
    {
        $response = $this->actingAs($this->operator)->get(route('fingerprint.status'));
        $response->assertStatus(200);
        $response->assertJsonStructure(['connected']);
    }

    public function test_9_operator_can_access_identifikasi_and_it_does_not_create_attendance(): void
    {
        $student = Student::create([
            'nis' => '20260001',
            'name' => 'Ahmad Santoso',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->operator)->get(route('fingerprint.identify'));
        $response->assertStatus(200);
        $response->assertSee('Identifikasi Sidik Jari Biometrik');

        // Verify no attendance is created
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_10_identifikasi_when_empty_returns_clean_json(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.identify.process'));
        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'message' => 'Belum ada sidik jari yang terdaftar di database.',
        ]);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_11_operator_cannot_access_fingerprint_enrollment(): void
    {
        $student = Student::create([
            'nis' => '20260002',
            'name' => 'Budi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->operator)->get(route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id]));
        $response->assertStatus(403);
    }

    public function test_12_operator_cannot_update_attendance_settings(): void
    {
        $response = $this->actingAs($this->operator)->put(route('settings.attendance.update'), [
            'check_in_start' => '06:00',
            'official_check_in_time' => '07:30',
            'check_in_end' => '09:00',
            'check_out_start' => '14:00',
            'check_out_end' => '17:00',
            'late_tolerance' => 10,
            'cooldown_seconds' => 30,
        ]);

        $response->assertStatus(403);
    }

    public function test_13_operator_cannot_create_holiday(): void
    {
        $response = $this->actingAs($this->operator)->post(route('settings.holidays.store'), [
            'date' => '2026-12-25',
            'name' => 'Hari Natal',
            'is_active' => true,
        ]);

        $response->assertStatus(403);
    }

    public function test_14_operator_cannot_delete_holiday(): void
    {
        $holiday = Holiday::create([
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->operator)->delete(route('settings.holidays.destroy', $holiday));
        $response->assertStatus(403);
    }

    public function test_15_operator_can_view_students_but_cannot_create(): void
    {
        $this->actingAs($this->operator)->get(route('students.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('students.create'))->assertStatus(403);
    }

    public function test_16_operator_can_view_teachers_but_cannot_create(): void
    {
        $this->actingAs($this->operator)->get(route('teachers.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('teachers.create'))->assertStatus(403);
    }

    public function test_17_operator_can_view_classes_but_cannot_access_working_days(): void
    {
        $this->actingAs($this->operator)->get(route('classes.index'))->assertStatus(200);
        $this->actingAs($this->operator)->get(route('classes.create'))->assertStatus(403);

        $responseWorkingDays = $this->actingAs($this->operator)->get(route('settings.working-days.edit'));
        $responseWorkingDays->assertStatus(403);
    }

    public function test_admin_has_full_access_to_all_features(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('students.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('teachers.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('classes.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.attendance.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.working-days.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.holidays.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('fingerprint.attendance'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('attendance.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('fingerprint.test'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('fingerprint.identify'))->assertStatus(200);
    }
}
