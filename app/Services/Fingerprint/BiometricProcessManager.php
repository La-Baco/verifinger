<?php

namespace App\Services\Fingerprint;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class BiometricProcessManager
{
    protected string $baseUrl;
    protected string $exePath;
    protected string $workDir;
    protected string $pidFile;

    public function __construct(?string $baseUrl = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? config('services.biometric.url', 'http://127.0.0.1:8088'), '/');
        
        $primaryPath = base_path('biometric-service/BiometricService.exe');
        $altPath1 = base_path('app/biometric-service/BiometricService.exe');
        $altPath2 = base_path('../biometric-service/BiometricService.exe');

        if (file_exists($primaryPath)) {
            $this->exePath = $primaryPath;
            $this->workDir = base_path('biometric-service');
        } elseif (file_exists($altPath1)) {
            $this->exePath = $altPath1;
            $this->workDir = base_path('app/biometric-service');
        } elseif (file_exists($altPath2)) {
            $this->exePath = $altPath2;
            $this->workDir = base_path('../biometric-service');
        } else {
            $this->exePath = $primaryPath;
            $this->workDir = base_path('biometric-service');
        }

        $this->pidFile = storage_path('app/biometric_service.pid');
    }

    /**
     * Check if Biometric Service HTTP server is responsive.
     */
    public function isRunning(int $timeoutSeconds = 1): bool
    {
        try {
            $response = Http::timeout($timeoutSeconds)->get("{$this->baseUrl}/device/status");
            return $response->successful();
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Ensure the BiometricService is running and ready.
     */
    public function ensureRunning(int $maxWaitSeconds = 6): bool
    {
        if ($this->isRunning()) {
            return true;
        }

        $result = $this->startService($maxWaitSeconds);
        return !empty($result['success']);
    }

    /**
     * Start the BiometricService.exe process in the background.
     */
    public function startService(int $maxWaitSeconds = 6): array
    {
        // 1. Check if already running
        if ($this->isRunning()) {
            Log::info('[BiometricProcessManager] BiometricService sudah berjalan di port 8088.');
            return [
                'success' => true,
                'started_by_us' => false,
                'message' => 'Biometric Service sudah berjalan.',
            ];
        }

        // 2. Validate executable file exists
        if (!file_exists($this->exePath)) {
            $errorMsg = "Biometric Service tidak ditemukan di path: {$this->exePath}";
            Log::error("[BiometricProcessManager] {$errorMsg}");
            return [
                'success' => false,
                'error' => 'not_found',
                'message' => $errorMsg,
            ];
        }

        // 3. Launch process in background (Windows hidden process)
        Log::info('[BiometricProcessManager] Memulai BiometricService.exe secara otomatis di latar belakang...');

        $normalizedExe = str_replace('/', '\\', $this->exePath);
        $normalizedDir = str_replace('/', '\\', $this->workDir);

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $cmd = "powershell -NoProfile -WindowStyle Hidden -Command \"Start-Process -FilePath '{$normalizedExe}' -WorkingDirectory '{$normalizedDir}' -WindowStyle Hidden -PassThru | Select-Object -ExpandProperty Id\"";
            $output = @shell_exec($cmd);
            $pid = $output ? (int) trim($output) : null;

            if ($pid && $pid > 0) {
                @file_put_contents($this->pidFile, (string) $pid);
                Cache::put('biometric_service_spawned_pid', $pid, 86400);
                Log::info("[BiometricProcessManager] Proses BiometricService.exe berhasil diluncurkan dengan PID: {$pid}");
            } else {
                // Fallback using popen / start
                pclose(popen("start /B \"\" \"{$normalizedExe}\"", "r"));
                @file_put_contents($this->pidFile, 'running');
                Log::info('[BiometricProcessManager] Proses BiometricService.exe diluncurkan via fallback launcher.');
            }
        } else {
            // Non-Windows environment (e.g. Linux test runner)
            return [
                'success' => false,
                'error' => 'unsupported_os',
                'message' => 'Auto-start BiometricService.exe hanya didukung pada sistem operasi Windows.',
            ];
        }

        // 4. Poll health check until port 8088 is ready or timeout expires
        $startTime = microtime(true);
        $deadline = $startTime + $maxWaitSeconds;
        $isReady = false;

        while (microtime(true) < $deadline) {
            usleep(100000); // 100ms
            if ($this->isRunning(1)) {
                $isReady = true;
                break;
            }
        }

        $elapsed = round(microtime(true) - $startTime, 2);

        if ($isReady) {
            Log::info("[BiometricProcessManager] BiometricService.exe siap dan merespons di {$this->baseUrl} dalam {$elapsed}s.");
            return [
                'success' => true,
                'started_by_us' => true,
                'elapsed_seconds' => $elapsed,
                'message' => "Biometric Service berhasil dijalankan ({$elapsed}s).",
            ];
        }

        $timeoutMsg = "Biometric Service belum siap setelah menunggu {$maxWaitSeconds}s.";
        Log::warning("[BiometricProcessManager] {$timeoutMsg}");

        return [
            'success' => false,
            'error' => 'startup_timeout',
            'message' => $timeoutMsg,
        ];
    }

    /**
     * Stop the BiometricService if it was started by this application instance.
     */
    public function stopService(bool $force = false): array
    {
        $spawnedPid = Cache::get('biometric_service_spawned_pid');
        if (!$spawnedPid && file_exists($this->pidFile)) {
            $content = trim(@file_get_contents($this->pidFile));
            if (is_numeric($content)) {
                $spawnedPid = (int) $content;
            }
        }

        if (!$force && !$spawnedPid && !file_exists($this->pidFile)) {
            Log::info('[BiometricProcessManager] Tidak menghentikan service karena bukan dijalankan oleh instance ini.');
            return [
                'success' => false,
                'message' => 'Service tidak dimulai oleh instance aplikasi ini (tidak dihentikan).',
            ];
        }

        // Graceful device close first
        try {
            Http::timeout(2)->post("{$this->baseUrl}/device/close");
        } catch (Throwable $e) {
            // Ignore error if service already stopped
        }

        if ($spawnedPid && is_numeric($spawnedPid) && (int) $spawnedPid > 0) {
            $pid = (int) $spawnedPid;
            @shell_exec("taskkill /F /PID {$pid} 2>&1");
            Log::info("[BiometricProcessManager] Menghentikan proses BiometricService PID: {$pid}");
        } elseif ($force) {
            @shell_exec("taskkill /F /IM BiometricService.exe 2>&1");
            Log::info('[BiometricProcessManager] Menghentikan seluruh proses BiometricService.exe (force).');
        }

        @unlink($this->pidFile);
        Cache::forget('biometric_service_spawned_pid');

        return [
            'success' => true,
            'message' => 'Biometric Service berhasil dihentikan.',
        ];
    }

    /**
     * Get diagnostic info about the BiometricService executable and status.
     */
    public function getDiagnosticInfo(): array
    {
        $running = $this->isRunning();
        return [
            'executable_exists' => file_exists($this->exePath),
            'executable_path' => $this->exePath,
            'is_running' => $running,
            'base_url' => $this->baseUrl,
            'pid_file' => $this->pidFile,
            'spawned_by_us' => Cache::has('biometric_service_spawned_pid') || file_exists($this->pidFile),
        ];
    }
}
