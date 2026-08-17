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
use App\Services\Fingerprint\FingerprintClient;
use App\Services\Fingerprint\FingerprintResult;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveAttendanceZK4500LifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Utama',
            'role' => 'admin',
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Operator Sekolah',
            'role' => 'operator',
        ]);

        $this->class = SchoolClass::create([
            'name' => 'RPL 1',
            'grade' => 'X',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);

        AttendanceSetting::getSettings();
        \App\Models\WorkingDay::seedDefaults();
    }

    /**
     * TEST 1: ZK4500 is offline. Kiosk page and reader status endpoint return offline state.
     */
    public function test_01_offline_reader_status_and_kiosk_page(): void
    {
        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('getDeviceStatus')->andReturn([
            'connected' => false,
            'status' => 'offline',
            'message' => 'Perangkat ZK4500 tidak terdeteksi pada port USB.',
        ]);

        // Kiosk HTML Page
        $resPage = $this->actingAs($this->operator)->get(route('fingerprint.attendance'));
        $resPage->assertStatus(200);
        $resPage->assertSee('ZK4500 OFFLINE');
        $resPage->assertSee('Scanner ZK4500 Belum Terdeteksi');

        // Reader Status JSON Endpoint
        $resStatus = $this->actingAs($this->operator)->getJson(route('fingerprint.attendance.reader-status'));
        $resStatus->assertStatus(200);
        $resStatus->assertJson([
            'connected' => false,
            'status' => 'offline',
        ]);
    }

    /**
     * TEST 2: ZK4500 offline returns device_disconnected and NOT fingerprint_not_found.
     */
    public function test_02_offline_scan_call_returns_device_disconnected_not_unrecognized(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad Fauzi',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'VALID_SAMPLE_TEMPLATE_AHMAD',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->with(\Mockery::type('array'), 5)->andReturn(
            FingerprintResult::failure('Perangkat fingerprint ZK4500 tidak terhubung atau gagal dibuka.')
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'status' => 'offline',
            'action' => 'device_disconnected',
        ]);

        // MUST NOT be fingerprint_not_found!
        $this->assertNotEquals('fingerprint_not_found', $response->json('action'));
        $this->assertNotEquals('fingerprint_not_found', $response->json('status'));
    }

    /**
     * TEST 3: ZK4500 Online, but standby timeout (no finger placed).
     * Returns no_fingerprint / timeout, and NOT fingerprint_not_found.
     */
    public function test_03_online_reader_standby_timeout_returns_no_fingerprint(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad Fauzi',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'VALID_SAMPLE_TEMPLATE_AHMAD',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->with(\Mockery::type('array'), 5)->andReturn(
            FingerprintResult::failure('Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan.')
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'status' => 'no_fingerprint',
            'action' => 'timeout',
        ]);

        // MUST NOT be fingerprint_not_found!
        $this->assertNotEquals('fingerprint_not_found', $response->json('action'));
    }

    /**
     * TEST 4: ZK4500 Online, finger scanned but not registered in database.
     * Returns fingerprint_not_found.
     */
    public function test_04_online_reader_unrecognized_finger_returns_fingerprint_not_found(): void
    {
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad Fauzi',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'VALID_SAMPLE_TEMPLATE_AHMAD',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->with(\Mockery::type('array'), 5)->andReturn(
            FingerprintResult::failure('Sidik jari tidak cocok dengan data terdaftar.')
        );

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.scan'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
            'status' => 'fingerprint_not_found',
            'action' => 'fingerprint_not_found',
        ]);
    }

    /**
     * TEST 5: ZK4500 Online, valid registered finger scanned.
     * Processes attendance and returns recognized with student details.
     */
    public function test_05_online_reader_recognized_finger_processes_attendance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:45:00')); // Monday morning check-in

        $student = Student::create([
            'nis' => '1001',
            'name' => 'Ahmad Fauzi',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Jempol Kanan',
            'finger_index' => 1,
            'template' => 'VALID_SAMPLE_TEMPLATE_AHMAD',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('identify')->once()->with(\Mockery::type('array'), 5)->andReturn(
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
            'success' => true,
            'status' => 'present',
            'action' => 'checked_in',
            'person_name' => 'Ahmad Fauzi',
            'class_name' => 'X RPL 1',
            'identifier' => 'NIS: 1001',
            'role' => 'Siswa',
            'status_label' => 'HADIR',
            'score' => 92,
        ]);

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'present',
        ]);
    }

    /**
     * TEST 6: Current period endpoint is purely time/schedule-based and decoupled from reader hardware.
     */
    public function test_06_current_period_is_lightweight_and_independent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:45:00'));

        $response = $this->actingAs($this->operator)->getJson(route('fingerprint.attendance.current-period'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'period',
            'label',
            'current_time',
            'current_date',
        ]);
        $response->assertJson([
            'period' => 'check_in',
        ]);
    }

    /**
     * TEST 7: Persistent session start and poll when waiting for finger (no event).
     */
    public function test_07_persistent_session_start_and_waiting_for_finger(): void
    {
        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('startAttendanceSession')->once()->andReturn([
            'success' => true,
            'status' => 'listening',
            'template_count' => 0,
            'message' => 'Sesi listening fingerprint absensi aktif.',
        ]);
        $mockClient->shouldReceive('pollAttendanceSession')->once()->andReturn([
            'success' => true,
            'active' => true,
            'has_event' => false,
            'status' => 'waiting_for_finger',
            'message' => 'Menunggu sentuhan sidik jari...',
        ]);

        // Start session
        $resStart = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.session.start'));
        $resStart->assertStatus(200);
        $resStart->assertJson([
            'success' => true,
            'status' => 'listening',
        ]);

        // Poll when no finger touched
        $resPoll = $this->actingAs($this->operator)->getJson(route('fingerprint.attendance.session.poll'));
        $resPoll->assertStatus(200);
        $resPoll->assertJson([
            'success' => true,
            'has_event' => false,
            'status' => 'waiting_for_finger',
        ]);
    }

    /**
     * TEST 8: Persistent session poll processes attendance when finger event detected.
     */
    public function test_08_persistent_session_poll_processes_recognized_finger(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-17 06:45:00'));

        $student = Student::create([
            'nis' => '2001',
            'name' => 'Budi Santoso',
            'class_id' => $this->class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        Fingerprint::create([
            'person_type' => Student::class,
            'person_id' => $student->id,
            'finger_name' => 'Telunjuk Kanan',
            'finger_index' => 2,
            'template' => 'VALID_SAMPLE_TEMPLATE_BUDI',
        ]);

        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('pollAttendanceSession')->once()->andReturn([
            'success' => true,
            'active' => true,
            'has_event' => true,
            'status' => 'event_ready',
            'event' => [
                'status' => 'recognized',
                'matched_id' => $student->id,
                'matched_type' => Student::class,
                'finger_name' => 'Telunjuk Kanan',
                'score' => 95,
            ]
        ]);

        $response = $this->actingAs($this->operator)->getJson(route('fingerprint.attendance.session.poll'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'has_event' => true,
            'status' => 'recognized',
            'attendance_status' => 'present',
            'action' => 'checked_in',
            'person_name' => 'Budi Santoso',
            'class_name' => 'X RPL 1',
            'identifier' => 'NIS: 2001',
        ]);

        $this->assertDatabaseHas('attendances', [
            'attendable_type' => Student::class,
            'attendable_id' => $student->id,
            'status' => 'present',
        ]);
    }

    /**
     * TEST 9: Persistent session stop terminates cleanly.
     */
    public function test_09_persistent_session_stop_terminates_cleanly(): void
    {
        $mockClient = $this->mock(FingerprintClient::class);
        $mockClient->shouldReceive('stopAttendanceSession')->once()->andReturn([
            'success' => true,
            'message' => 'Sesi listening fingerprint absensi dihentikan.',
        ]);

        $response = $this->actingAs($this->operator)->postJson(route('fingerprint.attendance.session.stop'));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }
}
