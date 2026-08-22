<?php

namespace App\Services\Database;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class BackupService
{
    protected string $backupDir;

    public function __construct(?string $backupDir = null)
    {
        $this->backupDir = $backupDir
            ?? env('BACKUP_DIR')
            ?? env('VERIFINGER_BACKUP_PATH')
            ?? (env('LARAVEL_STORAGE_PATH') ? dirname(env('LARAVEL_STORAGE_PATH')) . DIRECTORY_SEPARATOR . 'backups' : storage_path('app/backups'));

        if (!File::isDirectory($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0755, true);
        }
    }

    /**
     * Create a new SQL backup file containing all tables and data.
     */
    public function createBackup(): array
    {
        $timestamp = Carbon::now()->format('Y-m-d_Hi');
        $filename = "backup_absensi_{$timestamp}.sql";
        $filepath = $this->backupDir . DIRECTORY_SEPARATOR . $filename;

        $sqlContent = $this->generateSqlDump();

        File::put($filepath, $sqlContent);

        $filesize = File::size($filepath);

        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => $filesize,
            'size_formatted' => $this->formatFileSize($filesize),
            'created_at' => Carbon::now()->translatedFormat('d F Y, H:i:s'),
        ];
    }

    /**
     * Get a list of all existing backup files sorted by creation date (newest first).
     */
    public function getBackups(): array
    {
        $files = File::files($this->backupDir);
        $backups = [];

        foreach ($files as $file) {
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, ['sql', 'sqlite'])) {
                continue;
            }

            $size = $file->getSize();
            $mtime = $file->getMTime();

            $backups[] = [
                'filename' => $file->getFilename(),
                'path' => $file->getPathname(),
                'size' => $size,
                'size_formatted' => $this->formatFileSize($size),
                'created_at' => Carbon::createFromTimestamp($mtime)->translatedFormat('d M Y, H:i:s'),
                'timestamp' => $mtime,
            ];
        }

        // Sort latest first
        usort($backups, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return $backups;
    }

    /**
     * Get full absolute path for a specific backup file safely.
     */
    public function getBackupPath(string $filename): string
    {
        $sanitized = basename($filename);
        $filepath = $this->backupDir . DIRECTORY_SEPARATOR . $sanitized;

        if (!File::exists($filepath)) {
            throw new InvalidArgumentException("File backup {$sanitized} tidak ditemukan.");
        }

        return $filepath;
    }

    /**
     * Delete a backup file safely.
     */
    public function deleteBackup(string $filename): bool
    {
        $filepath = $this->getBackupPath($filename);
        return File::delete($filepath);
    }

    /**
     * Restore database from an uploaded or existing backup file.
     */
    public function restoreBackup(UploadedFile|string $source): array
    {
        // 1. Resolve source file path
        if ($source instanceof UploadedFile) {
            $originalName = $source->getClientOriginalName();
            $ext = strtolower($source->getClientOriginalExtension());
            if (!in_array($ext, ['sql', 'sqlite'])) {
                throw new InvalidArgumentException('Format file backup tidak valid. Hanya file .sql atau .sqlite yang diizinkan.');
            }

            $tempPath = $source->getRealPath();
            $content = File::get($tempPath);
        } else {
            $path = $this->getBackupPath($source);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $content = File::get($path);
        }

        // 2. Validate backup integrity & signatures
        $this->validateBackupContent($content, $ext);

        // 3. Create a safety backup of the current database before restoring
        $safetyBackup = $this->createSafetyBackup();

        // 4. Perform the restore
        try {
            if ($ext === 'sql') {
                $this->executeSqlStatements($content);
            } elseif ($ext === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database', database_path('database.sqlite'));
                if ($source instanceof UploadedFile) {
                    File::copy($source->getRealPath(), $dbPath);
                } else {
                    File::copy($this->getBackupPath($source), $dbPath);
                }
            }

            return [
                'success' => true,
                'message' => 'Database berhasil direstore dari file backup.',
                'safety_backup' => $safetyBackup['filename'],
            ];
        } catch (\Throwable $e) {
            throw new RuntimeException('Gagal melakukan restore database: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Generate complete SQL Dump for SQLite.
     */
    protected function generateSqlDump(): string
    {
        $output = [];
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $appName = config('app.name', 'VeriFinger');

        $output[] = "-- ========================================================";
        $output[] = "-- VeriFinger Database Backup";
        $output[] = "-- Aplikasi: {$appName}";
        $output[] = "-- Tanggal: {$now}";
        $output[] = "-- Driver: SQLite / SQL Dump";
        $output[] = "-- ========================================================";
        $output[] = "";
        $output[] = "PRAGMA foreign_keys = OFF;";
        $output[] = "";

        // Query all user tables (exclude sqlite internal tables)
        $tables = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

        foreach ($tables as $table) {
            $tableName = $table->name;
            $createSql = $table->sql;

            if (empty($createSql)) {
                continue;
            }

            $output[] = "--";
            $output[] = "-- Struktur & Data Tabel `{$tableName}`";
            $output[] = "--";
            $output[] = "DROP TABLE IF EXISTS \"{$tableName}\";";
            $output[] = $createSql . ";";
            $output[] = "";

            // Query rows
            $rows = DB::table($tableName)->get();
            if ($rows->isNotEmpty()) {
                foreach ($rows as $row) {
                    $rowArray = (array) $row;
                    $columns = array_map(fn($col) => "\"{$col}\"", array_keys($rowArray));
                    $values = array_map(function ($val) {
                        if ($val === null) {
                            return 'NULL';
                        }
                        if (is_numeric($val) && !str_starts_with((string)$val, '0')) {
                            return $val;
                        }
                        // Escape single quotes for SQL
                        $escaped = str_replace("'", "''", (string)$val);
                        return "'{$escaped}'";
                    }, array_values($rowArray));

                    $colList = implode(', ', $columns);
                    $valList = implode(', ', $values);

                    $output[] = "INSERT INTO \"{$tableName}\" ({$colList}) VALUES ({$valList});";
                }
                $output[] = "";
            }
        }

        // Recreate standalone indexes
        $indexes = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'index' AND name NOT LIKE 'sqlite_%' AND sql IS NOT NULL ORDER BY name");
        if (!empty($indexes)) {
            $output[] = "--";
            $output[] = "-- Indeks Tambahan";
            $output[] = "--";
            foreach ($indexes as $index) {
                $output[] = $index->sql . ";";
            }
            $output[] = "";
        }

        $output[] = "PRAGMA foreign_keys = ON;";
        $output[] = "";

        return implode("\n", $output);
    }

    /**
     * Validate SQL backup content before execution.
     */
    protected function validateBackupContent(string $content, string $ext): void
    {
        if ($ext === 'sql') {
            if (strlen(trim($content)) < 50) {
                throw new InvalidArgumentException('File backup kosong atau terlalu kecil.');
            }

            // Check for critical table signatures
            $requiredSignatures = ['students', 'teachers', 'fingerprints', 'attendances', 'users', 'school_classes'];
            $foundCount = 0;

            foreach ($requiredSignatures as $sig) {
                if (stripos($content, $sig) !== false) {
                    $foundCount++;
                }
            }

            if ($foundCount === 0) {
                throw new InvalidArgumentException('File backup tidak valid. Tidak ditemukan skema tabel aplikasi yang sesuai.');
            }
        }
    }

    /**
     * Execute SQL statements sequentially.
     */
    protected function executeSqlStatements(string $sql): void
    {
        $pdo = DB::connection()->getPdo();

        // 1. Disable foreign key checks outside transaction
        $pdo->exec('PRAGMA foreign_keys = OFF;');

        // 2. Execute SQL batch
        $pdo->exec($sql);

        // 3. Re-enable foreign key checks
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }

    /**
     * Create an emergency safety backup before restoring.
     */
    protected function createSafetyBackup(): array
    {
        $timestamp = Carbon::now()->format('Y-m-d_His');
        $filename = "safety_backup_before_restore_{$timestamp}.sql";
        $filepath = $this->backupDir . DIRECTORY_SEPARATOR . $filename;

        $sqlContent = $this->generateSqlDump();
        File::put($filepath, $sqlContent);

        return [
            'filename' => $filename,
            'path' => $filepath,
        ];
    }

    /**
     * Format byte sizes to human readable format.
     */
    protected function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' B';
    }
}
