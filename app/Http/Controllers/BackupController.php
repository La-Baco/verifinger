<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Database\BackupService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    protected BackupService $backupService;

    public function __construct(BackupService $backupService)
    {
        $this->backupService = $backupService;
    }

    /**
     * Display backup & restore management dashboard (Phase 25).
     */
    public function index()
    {
        $backups = $this->backupService->getBackups();

        return view('settings.backup', compact('backups'));
    }

    /**
     * Trigger manual database backup creation.
     */
    public function store()
    {
        try {
            $backup = $this->backupService->createBackup();

            AuditLog::record(
                action: 'Backup Database',
                description: "Membuat backup database lengkap: {$backup['filename']} ({$backup['size_formatted']}).",
                targetType: 'DatabaseBackup',
                targetId: $backup['filename']
            );

            return redirect()->route('settings.backup.index')
                ->with('success', "Backup database berhasil dibuat: {$backup['filename']} ({$backup['size_formatted']}).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat backup database: ' . $e->getMessage());
        }
    }

    /**
     * Download a specific backup file.
     */
    public function download(string $filename): BinaryFileResponse
    {
        try {
            $filepath = $this->backupService->getBackupPath($filename);

            return response()->download($filepath, $filename, [
                'Content-Type' => 'application/sql',
            ]);
        } catch (\Throwable $e) {
            abort(404, 'File backup tidak ditemukan.');
        }
    }

    /**
     * Delete a backup file.
     */
    public function destroy(string $filename)
    {
        try {
            $this->backupService->deleteBackup($filename);

            AuditLog::record(
                action: 'Hapus File Backup',
                description: "Menghapus file cadangan database: {$filename}.",
                targetType: 'DatabaseBackup',
                targetId: $filename
            );

            return redirect()->route('settings.backup.index')
                ->with('success', "File backup {$filename} berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus file backup: ' . $e->getMessage());
        }
    }

    /**
     * Restore database from an uploaded backup file.
     */
    public function restore(Request $request)
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'], // max 50MB
        ], [
            'backup_file.required' => 'Pilih file backup database terlebih dahulu.',
            'backup_file.file' => 'File yang diunggah tidak valid.',
            'backup_file.max' => 'Ukuran file backup maksimal 50 MB.',
        ]);

        try {
            $file = $request->file('backup_file');
            $originalName = $file->getClientOriginalName();
            $result = $this->backupService->restoreBackup($file);

            AuditLog::record(
                action: 'Restore Database',
                description: "Melakukan pemulihan (restore) database dari file {$originalName}. Safety backup otomatis: {$result['safety_backup']}.",
                targetType: 'DatabaseBackup',
                targetId: $originalName
            );

            return redirect()->route('settings.backup.index')
                ->with('success', $result['message'] . " (Safety backup otomatis dibuat: {$result['safety_backup']})");
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal melakukan restore database: ' . $e->getMessage());
        }
    }
}
