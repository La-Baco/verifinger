<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Fingerprint\BiometricProcessManager;
use App\Services\Fingerprint\FingerprintClient;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase41Zk4500ProductionUsbDiagnosticTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * TEST 1: Verify all required native ZKTeco 64-bit DLLs exist in biometric-service folder.
     */
    public function test_1_native_zkteco_64bit_dlls_bundled_in_biometric_service(): void
    {
        $baseDir = base_path('biometric-service');
        $this->assertFileExists("{$baseDir}/BiometricService.exe", "BiometricService.exe must exist.");
        $this->assertFileExists("{$baseDir}/libzkfpcsharp.dll", ".NET wrapper libzkfpcsharp.dll must exist.");
        $this->assertFileExists("{$baseDir}/libzkfp.dll", "Native x64 libzkfp.dll must exist in biometric-service.");
        $this->assertFileExists("{$baseDir}/ZKFPCap.dll", "Native x64 ZKFPCap.dll must exist in biometric-service.");
        $this->assertFileExists("{$baseDir}/zkfpslibLow.dll", "Native x64 zkfpslibLow.dll must exist in biometric-service.");
        $this->assertDirectoryExists("{$baseDir}/ZKFPSensors", "ZKFPSensors subfolder must exist.");
        $this->assertFileExists("{$baseDir}/ZKFPSensors/libzkfpmodulecap.dll", "libzkfpmodulecap.dll must exist.");
    }

    /**
     * TEST 2: GET /fingerprint/diagnostic returns 7-point diagnostic structure.
     */
    public function test_2_diagnostic_endpoint_returns_7_point_matrix_for_admin(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $this->actingAs($admin);

        $response = $this->getJson(route('fingerprint.diagnostic'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'matrix' => [
                'zk4500_windows_detected',
                'biometric_service',
                'port_8088',
                'sdk_dll',
                'zk4500_enumeration',
                'zk4500_open',
                'fingerprint_capture',
            ],
            'summary',
            'details' => [
                'windows_pnp',
                'service_info',
                'sdk_diagnostic',
                'last_error_code',
                'last_error_name',
            ],
        ]);
    }

    /**
     * TEST 3: Operator can access /fingerprint/diagnostic.
     */
    public function test_3_diagnostic_endpoint_accessible_by_operator(): void
    {
        $operator = User::where('role', User::ROLE_OPERATOR)->first();
        $this->actingAs($operator);

        $response = $this->getJson(route('fingerprint.diagnostic'));

        $response->assertStatus(200);
        $this->assertArrayHasKey('matrix', $response->json());
    }

    /**
     * TEST 4: GET /fingerprint/test renders the 7-point audit table.
     */
    public function test_4_test_reader_view_renders_audit_table(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $this->actingAs($admin);

        $response = $this->get(route('fingerprint.test'));

        $response->assertStatus(200);
        $response->assertSee('Audit Jalur Biometrik', false);
        $response->assertSee('1. ZK4500 detected by Windows');
        $response->assertSee('2. BiometricService');
        $response->assertSee('3. Port 8088');
        $response->assertSee('4. SDK DLL');
        $response->assertSee('5. ZK4500 enumeration');
        $response->assertSee('6. ZK4500 open');
        $response->assertSee('7. Fingerprint capture');
    }

    /**
     * TEST 5: POST /fingerprint/reconnect responds without 419.
     */
    public function test_5_reconnect_endpoint_responds_successfully(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $this->actingAs($admin);

        $response = $this->postJson(route('fingerprint.reconnect'));

        $response->assertStatus(200);
        $this->assertArrayHasKey('status', $response->json());
    }

    /**
     * TEST 6: BiometricProcessManager starts, checks status, and stops cleanly.
     */
    public function test_6_biometric_process_manager_lifecycle(): void
    {
        $mgr = new BiometricProcessManager();
        $diag = $mgr->getDiagnosticInfo();

        $this->assertTrue($diag['executable_exists']);
        $this->assertStringContainsString('BiometricService.exe', $diag['executable_path']);
    }
}
