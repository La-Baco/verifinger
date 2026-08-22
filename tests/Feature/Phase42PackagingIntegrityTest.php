<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Fingerprint\BiometricProcessManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase42PackagingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * TEST 1: bin/php/php.ini contains ZERO references to Laragon or hardcoded development paths.
     */
    public function test_1_embedded_php_ini_has_zero_laragon_references(): void
    {
        $iniPath = base_path('bin/php/php.ini');
        $this->assertFileExists($iniPath, "bin/php/php.ini must exist.");

        $iniContent = file_get_contents($iniPath);
        $this->assertStringNotContainsStringIgnoringCase('laragon', $iniContent, "bin/php/php.ini must not contain any reference to 'laragon'.");
        $this->assertStringNotContainsStringIgnoringCase('C:/laragon', $iniContent, "bin/php/php.ini must not contain 'C:/laragon'.");
        $this->assertStringNotContainsStringIgnoringCase('C:\laragon', $iniContent, "bin/php/php.ini must not contain 'C:\laragon'.");
    }

    /**
     * TEST 2: bin/php/php.ini uses portable relative extension_dir = "ext".
     */
    public function test_2_embedded_php_ini_uses_portable_extension_dir(): void
    {
        $iniPath = base_path('bin/php/php.ini');
        $iniContent = file_get_contents($iniPath);

        $this->assertMatchesRegularExpression('/^\s*extension_dir\s*=\s*["\']?ext["\']?/m', $iniContent, "php.ini must define extension_dir = \"ext\".");
    }

    /**
     * TEST 3: Embedded PHP executable runs cleanly with zero startup warnings or deprecations.
     */
    public function test_3_embedded_php_executes_without_warnings(): void
    {
        $phpBin = base_path('bin/php/php.exe');
        if (!file_exists($phpBin)) {
            $this->markTestSkipped("Embedded php.exe not found at {$phpBin}");
        }

        $cmd = "\"{$phpBin}\" -d display_startup_errors=1 -v 2>&1";
        $output = shell_exec($cmd);

        $this->assertNotNull($output);
        $this->assertStringContainsString('PHP 8.3', $output);
        $this->assertStringNotContainsStringIgnoringCase('PHP Warning', $output, "PHP output must not contain PHP Startup Warnings.");
        $this->assertStringNotContainsStringIgnoringCase('Unable to load dynamic library', $output, "PHP must not fail to load any dynamic library.");
        $this->assertStringNotContainsStringIgnoringCase('laragon', $output, "PHP output must not contain references to laragon.");
    }

    /**
     * TEST 4: mb_split() is available and required PHP extensions are all loaded.
     */
    public function test_4_embedded_php_has_mb_split_and_required_extensions(): void
    {
        $phpBin = base_path('bin/php/php.exe');
        if (!file_exists($phpBin)) {
            $this->markTestSkipped("Embedded php.exe not found at {$phpBin}");
        }

        // Test mb_split
        $mbSplitCmd = "\"{$phpBin}\" -r \"var_dump(function_exists('mb_split'));\"";
        $mbSplitOut = trim((string) shell_exec($mbSplitCmd));
        $this->assertEquals("bool(true)", $mbSplitOut, "mb_split() function must exist in embedded PHP runtime.");

        // Test loaded modules
        $modulesCmd = "\"{$phpBin}\" -m";
        $modulesOut = (string) shell_exec($modulesCmd);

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
            $this->assertStringContainsString($module, $modulesOut, "PHP module '{$module}' must be loaded.");
        }
    }

    /**
     * TEST 5: Complete native 64-bit ZKTeco SDK dependencies exist in biometric-service folder.
     */
    public function test_5_complete_native_zkteco_sdk_dependencies_bundled(): void
    {
        $baseDir = base_path('biometric-service');

        $requiredFiles = [
            'BiometricService.exe' => "BiometricService executable must exist.",
            'libzkfpcsharp.dll' => ".NET wrapper libzkfpcsharp.dll must exist.",
            'libzkfp.dll' => "Native x64 libzkfp.dll must exist.",
            'ZKFPCap.dll' => "Native x64 ZKFPCap.dll must exist.",
            'zkfpslibLow.dll' => "Native x64 zkfpslibLow.dll must exist.",
            'fpslib.dll' => "Native x64 fpslib.dll must exist.",
            'zkfinger10.dll' => "Native x64 zkfinger10.dll must exist.",
            'libusb0.dll' => "Native x64 libusb0.dll must exist.",
            'ZKFPSensors/libidfprcap.dll' => "ZKFPSensors/libidfprcap.dll must exist.",
            'ZKFPSensors/libsilkidcap.dll' => "ZKFPSensors/libsilkidcap.dll must exist.",
            'ZKFPSensors/libzkfpmodulecap.dll' => "ZKFPSensors/libzkfpmodulecap.dll must exist.",
            'ZKFPSensors/libzklibcap.dll' => "ZKFPSensors/libzklibcap.dll must exist.",
        ];

        foreach ($requiredFiles as $relPath => $message) {
            $this->assertFileExists("{$baseDir}/{$relPath}", $message);
        }
    }

    /**
     * TEST 6: All native binaries in biometric-service have valid PE architectures (x64 or AnyCPU).
     */
    public function test_6_native_binaries_have_valid_pe_architecture(): void
    {
        $baseDir = base_path('biometric-service');

        $binaries = [
            'BiometricService.exe',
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

        foreach ($binaries as $bin) {
            $filePath = "{$baseDir}/{$bin}";
            $this->assertFileExists($filePath);

            $handle = fopen($filePath, 'rb');
            $this->assertNotFalse($handle);

            // Read DOS header to find PE offset
            fseek($handle, 0x3C);
            $peOffsetBytes = fread($handle, 4);
            $peOffset = unpack('V', $peOffsetBytes)[1];

            // Read Machine header
            fseek($handle, $peOffset + 4);
            $machineBytes = fread($handle, 2);
            $machine = unpack('v', $machineBytes)[1];
            fclose($handle);

            // 0x8664 is IMAGE_FILE_MACHINE_AMD64 (x64)
            $this->assertEquals(0x8664, $machine, "Binary {$bin} must be 64-bit x64 architecture (0x8664).");
        }
    }

    /**
     * TEST 7: BiometricProcessManager and /fingerprint/diagnostic endpoint return valid self-contained status.
     */
    public function test_7_biometric_diagnostic_endpoint_and_process_manager(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $this->actingAs($admin);

        $response = $this->getJson(route('fingerprint.diagnostic'));
        $response->assertStatus(200);

        $data = $response->json();
        $this->assertArrayHasKey('matrix', $data);
        $this->assertArrayHasKey('details', $data);

        $manager = new BiometricProcessManager();
        $diag = $manager->getDiagnosticInfo();
        $this->assertTrue($diag['executable_exists']);
        $this->assertStringContainsString('BiometricService.exe', $diag['executable_path']);
    }

    /**
     * TEST 8: start-verifinger.bat launcher and all runtime components exist with zero Electron dependency.
     */
    public function test_8_local_web_app_launcher_and_components_integrity(): void
    {
        $batPath = base_path('start-verifinger.bat');
        $this->assertFileExists($batPath, "start-verifinger.bat startup launcher must exist.");

        $batContent = file_get_contents($batPath);
        $this->assertStringContainsString('http://127.0.0.1:8000/login', $batContent);
        $this->assertStringContainsString('BiometricService', $batContent);
        $this->assertStringNotContainsStringIgnoringCase('electron', $batContent);

        $this->assertFileExists(base_path('artisan'), "artisan must exist.");
        $this->assertFileExists(base_path('.env'), ".env must exist.");
        $this->assertFileExists(base_path('biometric-service/BiometricService.exe'), "BiometricService.exe must exist.");
        $this->assertFileExists(base_path('bin/php/php.exe'), "Embedded PHP must exist.");
    }
}
