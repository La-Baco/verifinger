<?php

namespace App\Services\Fingerprint;

use Illuminate\Support\Facades\Http;
use Throwable;

class FingerprintClient
{
    protected string $baseUrl;
    protected int $timeout;

    public function __construct(?string $baseUrl = null, int $timeout = 15)
    {
        $this->baseUrl = rtrim($baseUrl ?? config('services.biometric.url', 'http://127.0.0.1:8088'), '/');
        $this->timeout = $timeout;
    }

    /**
     * Get real-time status of the ZKTeco ZK4500 USB reader.
     */
    public function getDeviceStatus(): array
    {
        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/device/status");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'connected' => false,
                'status' => 'disconnected',
                'message' => 'Layanan biometrik merespons dengan status error: ' . $response->status(),
            ];
        } catch (Throwable $e) {
            return [
                'connected' => false,
                'status' => 'offline',
                'message' => 'Tidak dapat terhubung ke Biometric Service (127.0.0.1:8088). Pastikan service telah dijalankan.',
            ];
        }
    }

    /**
     * Reconnect to the USB device.
     */
    public function reconnect(): array
    {
        try {
            $response = Http::timeout(5)->post("{$this->baseUrl}/device/reconnect");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'message' => 'Gagal menghubungkan ulang ke perangkat.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Trigger a single fingerprint capture on ZK4500.
     */
    public function capture(int $timeoutSeconds = 15): FingerprintResult
    {
        try {
            $response = Http::timeout($timeoutSeconds + 2)->post("{$this->baseUrl}/fingerprint/capture");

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
            return FingerprintResult::failure('Gagal berkomunikasi dengan Biometric Service: ' . $e->getMessage());
        }
    }

    /**
     * 1:N Identification matching captured fingerprint against a pool of templates.
     */
    public function identify(array $registeredTemplates, int $timeoutSeconds = 15): FingerprintResult
    {
        try {
            $response = Http::timeout($timeoutSeconds + 5)->post("{$this->baseUrl}/fingerprint/identify", [
                'templates' => $registeredTemplates,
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
                    message: $data['message'] ?? 'Sidik jari tidak cocok dengan data terdaftar.'
                );
            }

            return FingerprintResult::failure(
                message: $response->json('message') ?? 'Sidik jari tidak cocok dengan data terdaftar.'
            );
        } catch (Throwable $e) {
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
}
