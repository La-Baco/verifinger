<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Fingerprint\BiometricProcessManager;
use App\Services\Fingerprint\FingerprintClient;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase38ProductionPerformanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TEST 1: PHP Embedded runtime has mbstring and mb_split() is available.
     */
    public function test_1_mbstring_and_mb_split_are_available(): void
    {
        $this->assertTrue(function_exists('mb_split'), "Function mb_split() must exist in runtime.");
        $this->assertTrue(extension_loaded('mbstring'), "Extension mbstring must be loaded.");
        
        // Test standard mb_split behavior
        $result = mb_split('\s+', 'VeriFinger Production Optimization');
        $this->assertEquals(['VeriFinger', 'Production', 'Optimization'], $result);
    }

    /**
     * TEST 2: All required PHP extensions for production are active.
     */
    public function test_2_required_php_extensions_are_active(): void
    {
        $requiredExtensions = [
            'pdo_sqlite',
            'sqlite3',
            'openssl',
            'curl',
            'fileinfo',
            'gd',
            'intl',
            'zip',
            'mbstring',
            'Zend OPcache',
        ];

        foreach ($requiredExtensions as $ext) {
            $this->assertTrue(
                extension_loaded($ext),
                "Required extension [{$ext}] must be loaded in the PHP runtime."
            );
        }
    }

    /**
     * TEST 3: SQLite connection is configured for WAL mode and performance.
     */
    public function test_3_sqlite_is_configured_with_wal_and_performance_pragmas(): void
    {
        $sqliteConfig = config('database.connections.sqlite');

        $this->assertEquals('WAL', $sqliteConfig['journal_mode']);
        $this->assertEquals('NORMAL', $sqliteConfig['synchronous']);
        $this->assertEquals(5000, $sqliteConfig['busy_timeout']);
    }

    /**
     * TEST 4: Root route redirects to dashboard and is compatible with route:cache.
     */
    public function test_4_root_route_redirects_to_dashboard(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('dashboard'));
    }

    /**
     * TEST 5: Production Vite manifest and assets are generated.
     */
    public function test_5_production_vite_manifest_exists(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath, 'Vite production manifest must exist in public/build.');

        $manifestContent = json_decode(File::get($manifestPath), true);
        $this->assertIsArray($manifestContent);
        $this->assertArrayHasKey('resources/css/app.css', $manifestContent);
        $this->assertArrayHasKey('resources/js/app.js', $manifestContent);
    }

    /**
     * TEST 6: Biometric service is configured to 127.0.0.1:8088 and lazy loaded.
     */
    public function test_6_biometric_service_configured_and_intact(): void
    {
        $client = app(FingerprintClient::class);
        $manager = $client->getProcessManager();

        $this->assertInstanceOf(BiometricProcessManager::class, $manager);
        
        $diag = $manager->getDiagnosticInfo();
        $this->assertStringContainsString('8088', $diag['base_url']);
        $this->assertEquals('http://127.0.0.1:8088', $diag['base_url']);
        $this->assertStringContainsString('BiometricService.exe', $diag['executable_path']);
    }

    /**
     * TEST 7: DatabaseSeeder contains zero dummy data.
     */
    public function test_7_database_seeder_has_no_dummy_data(): void
    {
        $seeder = new DatabaseSeeder();
        $seeder->run();

        $this->assertEquals(0, Student::count(), 'Zero dummy students in database.');
        $this->assertEquals(0, Teacher::count(), 'Zero dummy teachers in database.');
        $this->assertEquals(0, SchoolClass::count(), 'Zero dummy classes in database.');
        $this->assertEquals(2, User::count(), 'Only Admin and Operator users created.');
    }
}
