<?php

namespace Tests\Feature;

use App\Models\AttendanceSetting;
use App\Models\User;
use App\Models\WorkingDay;
use App\Services\Fingerprint\BiometricProcessManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase43LocalWebAppMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * TEST 1: Electron is completely removed from project structure and package.json.
     */
    public function test_1_electron_completely_removed(): void
    {
        // 1. Files & directories
        $this->assertDirectoryDoesNotExist(base_path('electron'), "The 'electron/' directory must be completely removed.");
        $this->assertFileDoesNotExist(base_path('electron-builder.json'), "electron-builder.json must be completely removed.");
        $this->assertDirectoryDoesNotExist(base_path('dist_electron'), "dist_electron/ packaging directory must be completely removed.");

        // 2. package.json inspection
        $pkgPath = base_path('package.json');
        $this->assertFileExists($pkgPath);
        $pkg = json_decode(file_get_contents($pkgPath), true);

        $this->assertArrayNotHasKey('main', $pkg, "package.json must not have 'main' pointing to Electron.");
        
        $devDeps = $pkg['devDependencies'] ?? [];
        $deps = $pkg['dependencies'] ?? [];

        $this->assertArrayNotHasKey('electron', $devDeps, "electron must be removed from devDependencies.");
        $this->assertArrayNotHasKey('electron-builder', $devDeps, "electron-builder must be removed from devDependencies.");
        $this->assertArrayNotHasKey('electron', $deps, "electron must not exist in dependencies.");

        $scripts = $pkg['scripts'] ?? [];
        $this->assertArrayNotHasKey('electron', $scripts, "electron script must be removed.");
        $this->assertArrayNotHasKey('electron:dev', $scripts, "electron:dev script must be removed.");
        $this->assertArrayNotHasKey('pack', $scripts, "pack script must be removed.");
        $this->assertArrayNotHasKey('dist', $scripts, "dist script must be removed.");
    }

    /**
     * TEST 2: start-verifinger.bat launcher and stop-verifinger.bat integrity.
     */
    public function test_2_start_verifinger_bat_launcher_integrity(): void
    {
        $batPath = base_path('start-verifinger.bat');
        $this->assertFileExists($batPath, "start-verifinger.bat must exist.");

        $batContent = file_get_contents($batPath);

        // Deduplication & health check keywords
        $this->assertStringContainsString('8000', $batContent, "Must manage port 8000.");
        $this->assertStringContainsString('8088', $batContent, "Must manage port 8088.");
        $this->assertStringContainsString('http://127.0.0.1:8000/login', $batContent, "Must target /login endpoint.");
        $this->assertStringContainsString('Invoke-WebRequest', $batContent, "Must perform active health-checks via PowerShell.");
        $this->assertStringContainsString('chrome.exe', $batContent, "Must detect Google Chrome.");
        $this->assertStringContainsString('msedge.exe', $batContent, "Must detect Microsoft Edge.");
        $this->assertStringNotContainsStringIgnoringCase('electron', $batContent, "Must not reference Electron.");

        // Stop batch script
        $stopBatPath = base_path('stop-verifinger.bat');
        $this->assertFileExists($stopBatPath, "stop-verifinger.bat must exist.");
        $stopContent = file_get_contents($stopBatPath);
        $this->assertStringContainsString('BiometricService.exe', $stopContent);
    }

    /**
     * TEST 3: Embedded PHP runtime is portable, clean, and loads all required extensions.
     */
    public function test_3_embedded_php_runtime_integrity_and_zero_warnings(): void
    {
        $phpBin = base_path('bin/php/php.exe');
        $iniPath = base_path('bin/php/php.ini');

        $this->assertFileExists($phpBin, "Embedded PHP binary must exist.");
        $this->assertFileExists($iniPath, "Embedded php.ini must exist.");

        // Zero laragon references in php.ini
        $iniContent = file_get_contents($iniPath);
        $this->assertStringNotContainsStringIgnoringCase('laragon', $iniContent);
        $this->assertMatchesRegularExpression('/^\s*extension_dir\s*=\s*["\']?ext["\']?/m', $iniContent);

        // Execute embedded PHP cleanly
        $output = shell_exec("\"{$phpBin}\" -d display_startup_errors=1 -v 2>&1");
        $this->assertNotNull($output);
        $this->assertStringContainsString('PHP 8.3', $output);
        $this->assertStringNotContainsStringIgnoringCase('PHP Warning', $output);
        $this->assertStringNotContainsStringIgnoringCase('Unable to load dynamic library', $output);

        // Extension check
        $modulesOut = (string) shell_exec("\"{$phpBin}\" -m");
        $requiredModules = [
            'mbstring',
            'pdo_sqlite',
            'sqlite3',
            'openssl',
            'curl',
            'fileinfo',
            'gd',
            'intl',
            'zip',
        ];

        foreach ($requiredModules as $module) {
            $this->assertStringContainsString($module, $modulesOut, "Extension '{$module}' must be loaded.");
        }
    }

    /**
     * TEST 4: BiometricService and all 64-bit ZKTeco ZK4500 SDK DLLs are intact.
     */
    public function test_4_biometric_service_and_zk4500_native_sdk_intact(): void
    {
        $bioDir = base_path('biometric-service');
        $requiredFiles = [
            'BiometricService.exe',
            'libzkfpcsharp.dll',
            'libzkfp.dll',
            'ZKFPCap.dll',
            'zkfpslibLow.dll',
            'fpslib.dll',
            'zkfinger10.dll',
            'libusb0.dll',
            'ZKFPSensors/libidfprcap.dll',
            'ZKFPSensors/libsilkidcap.dll',
            'ZKFPSensors/libzkfpmodulecap.dll',
            'ZKFPSensors/libzklibcap.dll',
        ];

        foreach ($requiredFiles as $file) {
            $this->assertFileExists("{$bioDir}/{$file}", "Missing biometric dependency: {$file}");
        }

        // PE 64-bit validation
        $x64Binaries = [
            'BiometricService.exe',
            'libzkfp.dll',
            'ZKFPCap.dll',
            'zkfpslibLow.dll',
            'fpslib.dll',
            'zkfinger10.dll',
            'libusb0.dll',
        ];

        foreach ($x64Binaries as $bin) {
            $filePath = "{$bioDir}/{$bin}";
            $handle = fopen($filePath, 'rb');
            $this->assertNotFalse($handle);
            fseek($handle, 0x3C);
            $peOffset = unpack('V', fread($handle, 4))[1];
            fseek($handle, $peOffset + 4);
            $machine = unpack('v', fread($handle, 2))[1];
            fclose($handle);

            $this->assertEquals(0x8664, $machine, "{$bin} must be 64-bit x64 binary.");
        }
    }

    /**
     * TEST 5: GET /login renders with HTTP 200, valid session, and CSRF token.
     */
    public function test_5_login_page_renders_with_http_200_and_csrf(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk ke Dashboard');
        $response->assertSee('name="_token"', false);

        $this->assertNotEmpty(session()->token(), "Session token must exist.");
    }

    /**
     * TEST 6: Admin and Operator authentication workflows succeed without 419 errors.
     */
    public function test_6_admin_and_operator_authentication(): void
    {
        // 1. Admin Login
        $adminRes = $this->post('/login', [
            'email' => 'admin@sekolah.id',
            'password' => 'password',
        ]);
        $adminRes->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertEquals('admin', auth()->user()->role);

        // 2. Admin Logout
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // 3. Operator Login
        $opRes = $this->post('/login', [
            'email' => 'operator@sekolah.id',
            'password' => 'password',
        ]);
        $opRes->assertRedirect(route('fingerprint.attendance'));
        $this->assertAuthenticated();
        $this->assertEquals('operator', auth()->user()->role);

        // 4. Operator Logout
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * TEST 7: BiometricProcessManager and /fingerprint/diagnostic return valid diagnostics.
     */
    public function test_7_biometric_process_manager_and_diagnostic(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $this->actingAs($admin);

        $diagRes = $this->getJson(route('fingerprint.diagnostic'));
        $diagRes->assertStatus(200);
        $diagRes->assertJsonStructure([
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
            'details',
        ]);

        $manager = new BiometricProcessManager();
        $diag = $manager->getDiagnosticInfo();
        $this->assertTrue($diag['executable_exists']);
        $this->assertStringContainsString('BiometricService.exe', $diag['executable_path']);
    }

    /**
     * TEST 8: SQLite database persistence, settings, and working days remain 100% intact.
     */
    public function test_8_sqlite_database_and_storage_persistence(): void
    {
        $this->assertEquals('sqlite', config('database.default'));

        $this->assertGreaterThan(0, User::count(), "User table must have data.");
        $this->assertNotNull(AttendanceSetting::getSettings(), "Attendance settings must be configured.");
        $this->assertGreaterThanOrEqual(5, WorkingDay::count(), "Working days must be seeded.");
    }
}
