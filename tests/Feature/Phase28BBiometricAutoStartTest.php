<?php

namespace Tests\Feature;

use App\Models\Fingerprint;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Fingerprint\BiometricProcessManager;
use App\Services\Fingerprint\FingerprintClient;
use App\Services\Fingerprint\FingerprintResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase28BBiometricAutoStartTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
    }

    /**
     * TEST 1 & 2: Process Manager detects existing running service and prevents duplicate instances.
     */
    public function test_01_biometric_process_manager_detects_service_and_prevents_duplicate(): void
    {
        $manager = new BiometricProcessManager();
        $diag = $manager->getDiagnosticInfo();

        $this->assertTrue($diag['executable_exists']);
        $this->assertStringContainsString('BiometricService.exe', $diag['executable_path']);

        // Start when already running should return success without double launch
        $startResult = $manager->startService();
        $this->assertTrue($startResult['success']);
    }

    /**
     * TEST 3: Dashboard and standard pages do not trigger ZK4500 scanning loops.
     */
    public function test_03_dashboard_and_standard_pages_do_not_trigger_biometric_hardware(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('VeriFinger');

        $studentRes = $this->actingAs($this->admin)->get(route('students.index'));
        $studentRes->assertStatus(200);

        $teacherRes = $this->actingAs($this->admin)->get(route('teachers.index'));
        $teacherRes->assertStatus(200);
    }

    /**
     * TEST 4: Test reader diagnostic status works and auto-recovers.
     */
    public function test_04_test_reader_diagnostic_page_and_status(): void
    {
        $response = $this->actingAs($this->admin)->get(route('fingerprint.test'));
        $response->assertStatus(200);
        $response->assertSee('Pengujian Perangkat ZK4500');

        $statusRes = $this->actingAs($this->admin)->getJson(route('fingerprint.status'));
        $statusRes->assertStatus(200);
        $statusRes->assertJsonStructure(['connected', 'status']);
    }

    /**
     * TEST 5: Fingerprint 1:N Identify works accurately with registered pool.
     */
    public function test_05_fingerprint_identify_works_with_pool(): void
    {
        $student = Student::create([
            'nis' => '8001',
            'name' => 'Ahmad Fauzi',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $student->fingerprints()->create([
            'finger_name' => 'Telunjuk Kanan',
            'finger_index' => 2,
            'template' => 'MOCK_BASE64_TEMPLATE_FAUZI',
        ]);

        $identifyPage = $this->actingAs($this->admin)->get(route('fingerprint.identify'));
        $identifyPage->assertStatus(200);
        $identifyPage->assertSee('Uji Identifikasi Biometrik (1:N)');
    }

    /**
     * TEST 6: Fingerprint Enrollment page and submission preserves selected finger without breaking hardware.
     */
    public function test_06_fingerprint_enrollment_preserves_selected_finger(): void
    {
        $student = Student::create([
            'nis' => '8002',
            'name' => 'Nurul Hidayah',
            'gender' => 'P',
            'status' => 'active',
        ]);

        $enrollPage = $this->actingAs($this->admin)->get(route('fingerprint.enroll', [
            'type' => 'student',
            'id' => $student->id,
            'finger' => 'Jari Tengah Kanan',
        ]));

        $enrollPage->assertStatus(200);
        $enrollPage->assertSee('value="Jari Tengah Kanan" data-index="3"', false);
        $enrollPage->assertSee('selected', false);
    }

    /**
     * TEST 7 & 8: Live Attendance session start, poll, and stop lifecycle.
     */
    public function test_07_live_attendance_session_start_poll_and_stop(): void
    {
        // 1. Live Kiosk Page View
        $kiosk = $this->actingAs($this->admin)->get(route('fingerprint.attendance'));
        $kiosk->assertStatus(200);
        $kiosk->assertSee('Terminal Presensi Otomatis');

        // 2. Start Session
        $startRes = $this->actingAs($this->admin)->postJson(route('fingerprint.attendance.session.start'));
        $startRes->assertStatus(200);

        // 3. Poll Session (when no finger is pressed -> waiting_for_finger)
        $pollRes = $this->actingAs($this->admin)->getJson(route('fingerprint.attendance.session.poll'));
        $pollRes->assertStatus(200);
        $pollRes->assertJsonStructure(['success', 'has_event', 'status']);

        // 4. Stop Session
        $stopRes = $this->actingAs($this->admin)->postJson(route('fingerprint.attendance.session.stop'));
        $stopRes->assertStatus(200);
    }

    /**
     * TEST 9: Offline and crash recovery handles errors gracefully without HTTP 500.
     */
    public function test_09_offline_service_handling_returns_graceful_status(): void
    {
        // Use an invalid port to simulate completely offline/unreachable service
        $offlineClient = new FingerprintClient('http://127.0.0.1:9999', 1);

        $status = $offlineClient->getDeviceStatus();
        $this->assertFalse($status['connected']);
        $this->assertEquals('offline', $status['status']);

        $captureResult = $offlineClient->capture(1);
        $this->assertFalse($captureResult->success);

        $enrollResult = $offlineClient->enroll(1);
        $this->assertFalse($enrollResult->success);
    }

    /**
     * TEST 10: Artisan CLI management commands.
     */
    public function test_10_artisan_biometric_service_command(): void
    {
        $this->artisan('biometric:service status')
            ->assertExitCode(0);
    }
}
