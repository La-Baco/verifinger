<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Database\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Phase25BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected BackupService $backupService;

    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\AttendanceSetting::getSettings();
        \App\Models\WorkingDay::seedDefaults();

        $this->admin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin@backup.test',
            'role' => 'admin',
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Operator Staf',
            'email' => 'operator@backup.test',
            'role' => 'operator',
        ]);

        $this->backupService = app(BackupService::class);
    }

    /**
     * TEST 1: Admin can access Backup & Restore page, Operator is 403 Forbidden.
     */
    public function test_backup_page_access_control(): void
    {
        // Admin access
        $resAdmin = $this->actingAs($this->admin)->get(route('settings.backup.index'));
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('Backup & Restore Database');
        $resAdmin->assertSee('Backup Database Sekarang');
        $resAdmin->assertSee('Restore Database');

        // Operator access
        $resOp = $this->actingAs($this->operator)->get(route('settings.backup.index'));
        $resOp->assertStatus(403);
    }

    /**
     * TEST 2: Admin can create, download, and delete a database backup.
     */
    public function test_admin_can_create_download_and_delete_backup(): void
    {
        // 1. Create Backup
        $resStore = $this->actingAs($this->admin)->post(route('settings.backup.store'));
        $resStore->assertRedirect(route('settings.backup.index'));
        $resStore->assertSessionHas('success');

        $backups = $this->backupService->getBackups();
        $this->assertNotEmpty($backups);

        $firstBackup = $backups[0];
        $this->assertStringStartsWith('backup_absensi_', $firstBackup['filename']);
        $this->assertFileExists($firstBackup['path']);

        // 2. Download Backup
        $resDownload = $this->actingAs($this->admin)->get(route('settings.backup.download', $firstBackup['filename']));
        $resDownload->assertStatus(200);
        $resDownload->assertHeader('content-disposition');

        // 3. Delete Backup
        $resDelete = $this->actingAs($this->admin)->delete(route('settings.backup.destroy', $firstBackup['filename']));
        $resDelete->assertRedirect(route('settings.backup.index'));
        $this->assertFileDoesNotExist($firstBackup['path']);
    }

    /**
     * TEST 3: Admin can restore database from a valid SQL backup file.
     */
    public function test_admin_can_restore_database_from_backup(): void
    {
        $class = SchoolClass::create([
            'name' => 'XII RPL 1',
            'grade' => 'XII',
            'academic_year' => '2025/2026',
            'status' => 'active',
        ]);

        $student = Student::create([
            'nis' => '8888',
            'name' => 'Siswa Sebelum Backup',
            'class_id' => $class->id,
            'gender' => 'L',
            'status' => 'active',
        ]);

        // Create backup containing Student 8888
        $backupData = $this->backupService->createBackup();
        $backupPath = $backupData['path'];

        // Modify database: delete student 8888 and create student 9999
        $student->delete();
        $this->assertDatabaseMissing('students', ['nis' => '8888']);

        $studentNew = Student::create([
            'nis' => '9999',
            'name' => 'Siswa Setelah Backup',
            'class_id' => $class->id,
            'gender' => 'P',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('students', ['nis' => '9999']);

        // Upload and restore backup
        $uploadedFile = new UploadedFile(
            $backupPath,
            $backupData['filename'],
            'application/sql',
            null,
            true
        );

        $resRestore = $this->actingAs($this->admin)->post(route('settings.backup.restore'), [
            'backup_file' => $uploadedFile,
        ]);

        $resRestore->assertStatus(302);

        // Verify restored state: Student 8888 is restored
        $this->assertDatabaseHas('students', ['nis' => '8888', 'name' => 'Siswa Sebelum Backup']);

        // Clean up backup file
        $this->backupService->deleteBackup($backupData['filename']);
    }

    /**
     * TEST 4: Non-valid backup file is rejected safely.
     */
    public function test_invalid_backup_file_is_rejected(): void
    {
        $fakeFile = UploadedFile::fake()->create('fake_file.txt', 10);

        $response = $this->actingAs($this->admin)->post(route('settings.backup.restore'), [
            'backup_file' => $fakeFile,
        ]);

        $response->assertSessionHas('error');
    }

    /**
     * TEST 5: Operator is forbidden from all backup & restore endpoints.
     */
    public function test_operator_is_forbidden_from_all_backup_actions(): void
    {
        $this->actingAs($this->operator)->post(route('settings.backup.store'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('settings.backup.download', 'dummy.sql'))->assertStatus(403);
        $this->actingAs($this->operator)->delete(route('settings.backup.destroy', 'dummy.sql'))->assertStatus(403);
        $this->actingAs($this->operator)->post(route('settings.backup.restore'), [])->assertStatus(403);
    }
}
