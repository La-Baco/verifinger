<?php

namespace Tests\Feature;

use App\Models\AttendanceSetting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WorkingDay;
use App\Services\Database\BackupService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class Phase37WritableStorageAndDatabaseTest extends TestCase
{
    use RefreshDatabase;

    protected string $tempTestDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempTestDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'verifinger_phase37_test_' . uniqid();
        if (!File::isDirectory($this->tempTestDir)) {
            File::makeDirectory($this->tempTestDir, 0755, true);
        }
    }

    protected function tearDown(): void
    {
        if (File::isDirectory($this->tempTestDir)) {
            File::deleteDirectory($this->tempTestDir);
        }

        parent::tearDown();
    }

    /**
     * TEST 1: Storage path configuration dynamically respects custom writable storage path.
     */
    public function test_storage_path_respects_custom_writable_storage_path(): void
    {
        $customStorage = $this->tempTestDir . DIRECTORY_SEPARATOR . 'storage';
        File::makeDirectory($customStorage, 0755, true);

        $app = app();
        $originalStorage = $app->storagePath();

        $app->useStoragePath($customStorage);
        $this->assertEquals($customStorage, $app->storagePath());
        $this->assertEquals($customStorage . DIRECTORY_SEPARATOR . 'logs', $app->storagePath('logs'));

        // Restore original
        $app->useStoragePath($originalStorage);
    }

    /**
     * TEST 2: Blade view compilation writes cleanly into writable compiled views path.
     */
    public function test_blade_views_compile_into_writable_path_without_error(): void
    {
        $customViewsDir = $this->tempTestDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'views';
        File::makeDirectory($customViewsDir, 0755, true);

        config(['view.compiled' => $customViewsDir]);

        $bladeCompiler = app('blade.compiler');
        $viewContent = '<h1>VeriFinger Writable Blade Test {{ $name }}</h1>';
        $compiled = $bladeCompiler->compileString($viewContent);

        $this->assertNotEmpty($compiled);
        $this->assertStringContainsString('VeriFinger Writable Blade Test', $compiled);

        // Test rendering a standard blade view through HTTP
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('VeriFinger');
    }

    /**
     * TEST 3: Logging writes directly to writable storage directory.
     */
    public function test_logging_writes_to_custom_storage_logs_directory(): void
    {
        $customLogsDir = $this->tempTestDir . DIRECTORY_SEPARATOR . 'logs';
        File::makeDirectory($customLogsDir, 0755, true);
        $logFile = $customLogsDir . DIRECTORY_SEPARATOR . 'test_laravel.log';

        config(['logging.channels.single.path' => $logFile]);

        Log::channel('single')->info('Phase 37 Writable Storage Verification Log');

        $this->assertFileExists($logFile);
        $logContent = File::get($logFile);
        $this->assertStringContainsString('Phase 37 Writable Storage Verification Log', $logContent);
    }

    /**
     * TEST 4: BackupService uses custom writable backups folder and generates valid backups.
     */
    public function test_backup_service_uses_custom_backup_directory(): void
    {
        $customBackupDir = $this->tempTestDir . DIRECTORY_SEPARATOR . 'backups';
        
        $backupService = new BackupService($customBackupDir);
        $this->assertTrue(File::isDirectory($customBackupDir));

        // Initial backup list must be empty
        $initialBackups = $backupService->getBackups();
        $this->assertEmpty($initialBackups);

        // Create backup
        $backup = $backupService->createBackup();
        $this->assertFileExists($backup['path']);
        $this->assertStringStartsWith($customBackupDir, $backup['path']);

        // Check listing
        $backups = $backupService->getBackups();
        $this->assertCount(1, $backups);

        // Clean up backup
        $backupService->deleteBackup($backup['filename']);
        $this->assertFileDoesNotExist($backup['path']);
    }

    /**
     * TEST 5: DatabaseSeeder is the sole entry point and contains NO dummy school data.
     */
    public function test_database_seeder_contains_no_dummy_school_data(): void
    {
        $seeder = new DatabaseSeeder();
        $seeder->run();

        // Admin & Operator must exist
        $this->assertDatabaseHas('users', [
            'email' => 'admin@sekolah.id',
            'role' => User::ROLE_ADMIN,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'operator@sekolah.id',
            'role' => User::ROLE_OPERATOR,
        ]);

        // Default settings and working days seeded
        $this->assertNotNull(AttendanceSetting::getSettings());
        $this->assertEquals(7, WorkingDay::count());

        // Zero dummy school data
        $this->assertEquals(0, Student::count(), 'DatabaseSeeder must not seed dummy students');
        $this->assertEquals(0, Teacher::count(), 'DatabaseSeeder must not seed dummy teachers');
        $this->assertEquals(0, SchoolClass::count(), 'DatabaseSeeder must not seed dummy classes');
    }

    /**
     * TEST 6: SQLite database can be created and operated on a custom writable file path.
     */
    public function test_sqlite_database_operations_in_custom_writable_path(): void
    {
        $customDbPath = $this->tempTestDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database.sqlite';
        File::makeDirectory(dirname($customDbPath), 0755, true);
        touch($customDbPath);

        $this->assertFileExists($customDbPath);

        // Connect via PDO and test write/read
        $pdo = new \PDO("sqlite:{$customDbPath}");
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $pdo->exec("CREATE TABLE phase37_test (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT);");
        $pdo->exec("INSERT INTO phase37_test (name) VALUES ('VeriFinger Non-Admin Test');");

        $stmt = $pdo->query("SELECT name FROM phase37_test WHERE id = 1");
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        $this->assertEquals('VeriFinger Non-Admin Test', $row['name']);
        unset($pdo);
    }
}
