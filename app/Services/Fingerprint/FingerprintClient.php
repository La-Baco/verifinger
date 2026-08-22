<?php

namespace App\Services\Fingerprint;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FingerprintClient
{
    protected string $baseUrl;
    protected int $timeout;
    protected BiometricProcessManager $processManager;

    public function __construct(?string $baseUrl = null, int $timeout = 15, ?BiometricProcessManager $processManager = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? config('services.biometric.url', 'http://127.0.0.1:8088'), '/');
        $this->timeout = $timeout;
        $this->processManager = $processManager ?? new BiometricProcessManager($this->baseUrl);
    }

    /**
     * Get the BiometricProcessManager instance.
     */
    public function getProcessManager(): BiometricProcessManager
    {
        return $this->processManager;
    }

    /**
     * Get real-time status of the ZKTeco ZK4500 USB reader.
     */
    public function getDeviceStatus(): array
    {
        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/device/status");

            if ($response->successful()) {
                $data = $response->json();
                Log::info('[ZK4500 Diagnostic] Status query success', [
                    'bridge' => 'ZKTeco ZK4500 Biometric Microservice (C# Bridge + libzkfp.dll)',
                    'url' => "{$this->baseUrl}/device/status",
                    'connected' => !empty($data['connected']),
                    'status' => $data['status'] ?? 'unknown',
                    'device_name' => $data['device_name'] ?? 'ZK4500',
                    'resolution' => (!empty($data['image_width']) && !empty($data['image_height'])) ? "{$data['image_width']}x{$data['image_height']}" : 'N/A',
                ]);
                return $data;
            }

            Log::warning('[ZK4500 Diagnostic] Biometric service returned non-200 HTTP status', [
                'bridge' => 'ZKTeco ZK4500 Biometric Microservice',
                'url' => "{$this->baseUrl}/device/status",
                'http_status' => $response->status(),
            ]);

            return [
                'connected' => false,
                'status' => 'disconnected',
                'message' => 'Layanan biometrik merespons dengan status error: ' . $response->status(),
            ];
        } catch (Throwable $e) {
            // Auto-start recovery attempt if service is offline
            if ($this->processManager->ensureRunning(5)) {
                try {
                    $retryResponse = Http::timeout(3)->get("{$this->baseUrl}/device/status");
                    if ($retryResponse->successful()) {
                        return $retryResponse->json();
                    }
                } catch (Throwable $retryEx) {
                    // Fall through to failure response
                }
            }

            Log::warning('[ZK4500 Diagnostic] Cannot reach Biometric Service HTTP server', [
                'bridge' => 'ZKTeco ZK4500 Biometric Microservice (127.0.0.1:8088)',
                'url' => "{$this->baseUrl}/device/status",
                'error' => $e->getMessage(),
            ]);

            return [
                'connected' => false,
                'status' => 'offline',
                'message' => 'Tidak dapat terhubung ke Biometric Service (127.0.0.1:8088). Pastikan service telah dijalankan.',
            ];
        }
    }

    /**
     * Connect and Open the ZK4500 USB device on demand.
     */
    public function openDevice(): array
    {
        try {
            $response = Http::timeout(5)->post("{$this->baseUrl}/device/open");

            if ($response->successful()) {
                $data = $response->json();
                Log::info('[ZK4500 Diagnostic] Device open executed', [
                    'url' => "{$this->baseUrl}/device/open",
                    'result' => $data,
                ]);
                return $data;
            }

            return [
                'success' => false,
                'message' => 'Gagal membuka perangkat ZK4500.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Close the ZK4500 USB device session cleanly.
     */
    public function closeDevice(): array
    {
        try {
            $response = Http::timeout(3)->post("{$this->baseUrl}/device/close");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'message' => 'Gagal menutup perangkat ZK4500.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Start background persistent attendance listening session on ZK4500.
     */
    public function startAttendanceSession(array $registeredTemplates): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/attendance/session/start", [
                'templates' => $registeredTemplates,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'message' => 'Gagal memulai sesi listening absensi: ' . $response->status(),
            ];
        } catch (Throwable $e) {
            // Attempt auto-start if offline
            if ($this->processManager->ensureRunning(5)) {
                try {
                    $retry = Http::timeout(10)->post("{$this->baseUrl}/attendance/session/start", [
                        'templates' => $registeredTemplates,
                    ]);
                    if ($retry->successful()) {
                        return $retry->json();
                    }
                } catch (Throwable $retryEx) {
                    // Fall through
                }
            }

            return [
                'success' => false,
                'message' => 'Error memulai sesi listening: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Poll for newly captured fingerprint events from persistent session.
     */
    public function pollAttendanceSession(): array
    {
        try {
            $response = Http::timeout(2)->get("{$this->baseUrl}/attendance/session/poll");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'active' => false,
                'has_event' => false,
                'status' => 'error',
                'message' => 'Gagal membaca status sesi listening.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'active' => false,
                'has_event' => false,
                'status' => 'offline',
                'message' => 'Service offline: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Stop background persistent attendance listening session on ZK4500.
     */
    public function stopAttendanceSession(): array
    {
        try {
            $response = Http::timeout(3)->post("{$this->baseUrl}/attendance/session/stop");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'message' => 'Gagal menghentikan sesi listening absensi.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error menghentikan sesi: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Reconnect to the USB device.
     */
    public function reconnect(): array
    {
        $this->processManager->ensureRunning(3);

        try {
            $response = Http::timeout(5)->post("{$this->baseUrl}/device/reconnect");

            if ($response->successful()) {
                $data = $response->json();
                Log::info('[ZK4500 Diagnostic] Device reconnect executed', [
                    'url' => "{$this->baseUrl}/device/reconnect",
                    'result' => $data,
                ]);
                return $data;
            }

            Log::warning('[ZK4500 Diagnostic] Device reconnect failed with HTTP status ' . $response->status());

            return [
                'success' => false,
                'message' => 'Gagal menghubungkan ulang ke perangkat.',
            ];
        } catch (Throwable $e) {
            Log::warning('[ZK4500 Diagnostic] Device reconnect exception: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Trigger a single fingerprint capture on ZK4500.
     */
    public function capture(int $timeoutSeconds = 5): FingerprintResult
    {
        try {
            $response = Http::timeout($timeoutSeconds + 3)->post("{$this->baseUrl}/fingerprint/capture", [
                'timeout_seconds' => $timeoutSeconds,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data['success'])) {
                    return FingerprintResult::success(
                        message: $data['message'] ?? 'Sidik jari berhasil diambil.',
                        template: $data['template'] ?? null,
                        raw: $data
                    );
                }

                return FingerprintResult::failure(
                    message: $data['message'] ?? 'Gagal mengambil sidik jari.'
                );
            }

            return FingerprintResult::failure(
                message: $response->json('message') ?? 'Gagal mengambil sidik jari.'
            );
        } catch (Throwable $e) {
            // Auto-start recovery attempt if offline
            if ($this->processManager->ensureRunning(5)) {
                try {
                    $retry = Http::timeout($timeoutSeconds + 3)->post("{$this->baseUrl}/fingerprint/capture", [
                        'timeout_seconds' => $timeoutSeconds,
                    ]);
                    if ($retry->successful()) {
                        $data = $retry->json();
                        if (!empty($data['success'])) {
                            return FingerprintResult::success(
                                message: $data['message'] ?? 'Sidik jari berhasil diambil.',
                                template: $data['template'] ?? null,
                                raw: $data
                            );
                        }
                        return FingerprintResult::failure(message: $data['message'] ?? 'Gagal mengambil sidik jari.');
                    }
                } catch (Throwable $retryEx) {
                    // Fall through
                }
            }

            return FingerprintResult::failure('Gagal berkomunikasi dengan Biometric Service: ' . $e->getMessage());
        }
    }

    /**
     * Perform 3-step enrollment workflow on ZK4500 to produce high-quality template.
     */
    public function enroll(int $timeoutSeconds = 30): FingerprintResult
    {
        try {
            $response = Http::timeout($timeoutSeconds + 5)->post("{$this->baseUrl}/fingerprint/enroll");

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data['success'])) {
                    return FingerprintResult::success(
                        message: $data['message'] ?? 'Pendaftaran template sidik jari berhasil.',
                        template: $data['template'] ?? null,
                        raw: $data
                    );
                }

                return FingerprintResult::failure(
                    message: $data['message'] ?? 'Pendaftaran template sidik jari gagal.'
                );
            }

            return FingerprintResult::failure(
                message: $response->json('message') ?? 'Proses enrollment sidik jari gagal.'
            );
        } catch (Throwable $e) {
            // Auto-start recovery attempt if offline
            if ($this->processManager->ensureRunning(5)) {
                try {
                    $retry = Http::timeout($timeoutSeconds + 5)->post("{$this->baseUrl}/fingerprint/enroll");
                    if ($retry->successful()) {
                        $data = $retry->json();
                        if (!empty($data['success'])) {
                            return FingerprintResult::success(
                                message: $data['message'] ?? 'Pendaftaran template sidik jari berhasil.',
                                template: $data['template'] ?? null,
                                raw: $data
                            );
                        }
                        return FingerprintResult::failure(message: $data['message'] ?? 'Pendaftaran template sidik jari gagal.');
                    }
                } catch (Throwable $retryEx) {
                    // Fall through
                }
            }

            return FingerprintResult::failure('Gagal berkomunikasi dengan Biometric Service: ' . $e->getMessage());
        }
    }

    /**
     * 1:N Identification matching captured fingerprint against a pool of templates.
     */
    public function identify(array $registeredTemplates, int $timeoutSeconds = 5): FingerprintResult
    {
        try {
            $response = Http::timeout($timeoutSeconds + 3)->post("{$this->baseUrl}/fingerprint/identify", [
                'templates' => $registeredTemplates,
                'timeout_seconds' => $timeoutSeconds,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data['success'])) {
                    return FingerprintResult::success(
                        message: $data['message'] ?? 'Identifikasi sidik jari berhasil.',
                        matchedId: $data['matched_id'] ?? null,
                        matchedType: $data['matched_type'] ?? null,
                        score: $data['score'] ?? null,
                        raw: $data
                    );
                }

                return FingerprintResult::failure(
                    message: $data['message'] ?? 'Sidik jari tidak cocok dengan data terdaftar.',
                    raw: $data
                );
            }

            return FingerprintResult::failure(
                message: $response->json('message') ?? 'Sidik jari tidak cocok dengan data terdaftar.',
                raw: (array) $response->json()
            );
        } catch (Throwable $e) {
            // Auto-start recovery attempt if offline
            if ($this->processManager->ensureRunning(5)) {
                try {
                    $retry = Http::timeout($timeoutSeconds + 3)->post("{$this->baseUrl}/fingerprint/identify", [
                        'templates' => $registeredTemplates,
                        'timeout_seconds' => $timeoutSeconds,
                    ]);
                    if ($retry->successful()) {
                        $data = $retry->json();
                        if (!empty($data['success'])) {
                            return FingerprintResult::success(
                                message: $data['message'] ?? 'Identifikasi sidik jari berhasil.',
                                matchedId: $data['matched_id'] ?? null,
                                matchedType: $data['matched_type'] ?? null,
                                score: $data['score'] ?? null,
                                raw: $data
                            );
                        }
                        return FingerprintResult::failure(message: $data['message'] ?? 'Sidik jari tidak cocok dengan data terdaftar.', raw: $data);
                    }
                } catch (Throwable $retryEx) {
                    // Fall through
                }
            }

            return FingerprintResult::failure('Gagal berkomunikasi dengan Biometric Service: ' . $e->getMessage());
        }
    }

    /**
     * 1:1 Verification matching two fingerprint templates.
     */
    public function verify(string $sourceTemplate, string $targetTemplate): FingerprintResult
    {
        try {
            $response = Http::timeout($this->timeout)->post("{$this->baseUrl}/fingerprint/verify", [
                'source_template' => $sourceTemplate,
                'target_template' => $targetTemplate,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data['success'])) {
                    return FingerprintResult::success(
                        message: $data['message'] ?? 'Verifikasi sidik jari cocok.',
                        score: $data['score'] ?? null,
                        raw: $data
                    );
                }

                return FingerprintResult::failure(
                    message: $data['message'] ?? 'Verifikasi sidik jari tidak cocok.'
                );
            }

            return FingerprintResult::failure(
                message: $response->json('message') ?? 'Verifikasi sidik jari tidak cocok.'
            );
        } catch (Throwable $e) {
            return FingerprintResult::failure('Gagal berkomunikasi dengan Biometric Service: ' . $e->getMessage());
        }
    }

    /**
     * Complete 7-point diagnostic pipeline for ZK4500 USB, SDK, and Microservice.
     */
    public function getHardwareDiagnostic(): array
    {
        // 1. Windows USB Hardware PnP Detection
        $windowsPnp = $this->checkWindowsUsbDevice();

        // 2. BiometricService process status
        $serviceRunning = $this->processManager->isRunning();
        if (!$serviceRunning) {
            $this->processManager->ensureRunning(4);
            $serviceRunning = $this->processManager->isRunning();
        }
        $diagInfo = $this->processManager->getDiagnosticInfo();

        // 3. Port 8088 TCP Status
        $portOpen = false;
        try {
            $connection = @fsockopen('127.0.0.1', 8088, $errno, $errstr, 1);
            if (is_resource($connection)) {
                $portOpen = true;
                fclose($connection);
            }
        } catch (Throwable $e) {
            $portOpen = false;
        }

        // 4. Query Microservice detailed diagnostic
        $sdkDiag = [];
        if ($serviceRunning || $portOpen) {
            try {
                $response = Http::timeout(3)->get("{$this->baseUrl}/device/diagnostic");
                if ($response->successful()) {
                    $sdkDiag = $response->json() ?? [];
                }
            } catch (Throwable $e) {
                // Ignore
            }
        }

        $sdkDllLoaded = !empty($sdkDiag['sdk_dll_loaded']);
        $deviceCount = (int) ($sdkDiag['device_count'] ?? 0);
        $enumerationSuccess = $deviceCount > 0;
        $deviceOpened = !empty($sdkDiag['device_opened']) || !empty($sdkDiag['connected']);
        $lastErrorCode = $sdkDiag['last_error_code'] ?? ($serviceRunning ? -3 : -1000);
        $lastErrorName = $sdkDiag['last_error_name'] ?? ($serviceRunning ? 'ZKFP_ERR_NO_DEVICE (-3): Tidak ada perangkat scanner ZK4500 yang terhubung' : 'SERVICE_OFFLINE');

        // 7-Point Matrix as requested by Phase 41
        $matrix = [
            'zk4500_windows_detected' => $windowsPnp['detected'] ? 'YES' : 'NO',
            'biometric_service' => $serviceRunning ? 'RUNNING' : 'FAILED',
            'port_8088' => $portOpen ? 'OPEN' : 'CLOSED',
            'sdk_dll' => $sdkDllLoaded ? 'LOADED' : 'FAILED',
            'zk4500_enumeration' => $enumerationSuccess ? 'SUCCESS' : 'FAILED',
            'zk4500_open' => $deviceOpened ? 'SUCCESS' : 'FAILED',
            'fingerprint_capture' => $deviceOpened ? 'READY' : 'FAILED',
        ];

        return [
            'matrix' => $matrix,
            'summary' => [
                'zk4500_detected_by_windows' => $matrix['zk4500_windows_detected'],
                'biometric_service' => $matrix['biometric_service'],
                'port_8088' => $matrix['port_8088'],
                'sdk_dll' => $matrix['sdk_dll'],
                'zk4500_enumeration' => $matrix['zk4500_enumeration'],
                'zk4500_open' => $matrix['zk4500_open'],
                'fingerprint_capture' => $matrix['fingerprint_capture'],
            ],
            'details' => [
                'windows_pnp' => $windowsPnp,
                'service_info' => $diagInfo,
                'sdk_diagnostic' => $sdkDiag,
                'last_error_code' => $lastErrorCode,
                'last_error_name' => $lastErrorName,
                'device_count' => $deviceCount,
                'device_opened' => $deviceOpened,
            ],
        ];
    }

    /**
     * Check if Windows Device Manager / PnP detects ZKTeco USB device.
     */
    public function checkWindowsUsbDevice(): array
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            return [
                'detected' => false,
                'devices' => [],
                'message' => 'Sistem operasi bukan Windows.',
            ];
        }

        try {
            $cmd = 'powershell -NoProfile -Command "Get-PnpDevice -PresentOnly -ErrorAction SilentlyContinue | Where-Object { $_.FriendlyName -like \'*ZK4500*\' -or $_.FriendlyName -like \'*Fingerprint*\' -or $_.Class -eq \'Biometric\' -or $_.InstanceId -like \'*VID_1B55*\' -or $_.InstanceId -like \'*VID_0483*\' } | Select-Object -Property FriendlyName, InstanceId, Status, Class | ConvertTo-Json"';
            $output = @shell_exec($cmd);
            if ($output) {
                $data = json_decode(trim($output), true);
                if ($data) {
                    if (isset($data['FriendlyName'])) {
                        $data = [$data];
                    }
                    return [
                        'detected' => count($data) > 0,
                        'devices' => $data,
                        'message' => count($data) . ' perangkat scanner ZK4500 / biometrik terdeteksi di Windows PnP.',
                    ];
                }
            }
        } catch (Throwable $e) {
            // Ignore
        }

        return [
            'detected' => false,
            'devices' => [],
            'message' => 'Tidak ada scanner ZK4500 yang terdeteksi di port USB Windows.',
        ];
    }
}

