@extends('layouts.app')

@section('title', 'Test Fingerprint Reader')
@section('page_title', 'Pengujian Sensor ZKTeco ZK4500')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Pengujian Perangkat ZK4500</h2>
            <p class="text-xs text-slate-400">Uji konektivitas hardware USB, diagnostik SDK, dan respons pemindaian sensor secara langsung.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <button id="btn-diagnostic" onclick="runHardwareDiagnostic()"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-indigo-600/20 hover:bg-indigo-600/30 text-xs font-semibold text-indigo-300 border border-indigo-500/30 transition cursor-pointer">
                <svg id="icon-diag" class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Diagnostik Lengkap
            </button>
            <button id="btn-reconnect" onclick="reconnectDevice()"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-300 border border-slate-700 transition cursor-pointer">
                <svg id="icon-refresh" class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Hubungkan Ulang USB
            </button>
        </div>
    </div>

    <!-- Device Status Card (On-Demand) -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <div class="flex items-center gap-3">
                <div id="device-indicator" class="w-4 h-4 rounded-full bg-indigo-500 shadow-lg shadow-indigo-500/50"></div>
                <div>
                    <h3 class="text-base font-bold text-white">Status Perangkat USB</h3>
                    <p id="device-status-text" class="text-xs text-indigo-400 font-semibold">
                        Memeriksa koneksi perangkat...
                    </p>
                </div>
            </div>
            <span class="text-[11px] px-2.5 py-1 rounded-full bg-slate-800 text-slate-400 font-mono">
                Port 8088 (Localhost)
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-5">
            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <span class="block text-[11px] text-slate-500">Nama Perangkat</span>
                <span id="device-name" class="text-xs font-semibold text-slate-200 mt-0.5 block">
                    ZKTeco ZK4500 USB Reader
                </span>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <span class="block text-[11px] text-slate-500">Mode Koneksi</span>
                <span id="device-count" class="text-xs font-bold text-indigo-400 mt-0.5 block font-mono">
                    Lazy / On-Demand
                </span>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <span class="block text-[11px] text-slate-500">Resolusi Sensor</span>
                <span id="device-resolution" class="text-xs font-semibold text-emerald-400 mt-0.5 block font-mono">
                    284 x 369 px
                </span>
            </div>
        </div>
    </div>

    <!-- 7-Point Hardware & Biometric Diagnostic Panel (Phase 41) -->
    <div id="diagnostic-card" class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-2.5 h-2.5 rounded-full bg-indigo-500"></div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider">Audit Jalur Biometrik & Driver ZK4500</h3>
            </div>
            <span id="diag-timestamp" class="text-[11px] text-slate-500 font-mono">Klik "Diagnostik Lengkap" untuk menguji</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800/80 text-slate-400">
                        <th class="pb-2.5 font-semibold">Komponen Pemeriksaan</th>
                        <th class="pb-2.5 font-semibold">Kondisi Target</th>
                        <th class="pb-2.5 font-semibold">Status Saat Ini</th>
                        <th class="pb-2.5 font-semibold text-right">Hasil Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono text-[11px]">
                    <tr>
                        <td class="py-2.5 text-slate-300 font-sans">1. ZK4500 detected by Windows</td>
                        <td class="py-2.5 text-slate-500">USB PnP / Device Manager</td>
                        <td id="diag-win-pnp" class="py-2.5 text-slate-400">Belum diperiksa</td>
                        <td class="py-2.5 text-right"><span id="badge-win-pnp" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">-</span></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-300 font-sans">2. BiometricService</td>
                        <td class="py-2.5 text-slate-500">Process BiometricService.exe</td>
                        <td id="diag-service" class="py-2.5 text-slate-400">Belum diperiksa</td>
                        <td class="py-2.5 text-right"><span id="badge-service" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">-</span></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-300 font-sans">3. Port 8088</td>
                        <td class="py-2.5 text-slate-500">TCP Socket 127.0.0.1:8088</td>
                        <td id="diag-port" class="py-2.5 text-slate-400">Belum diperiksa</td>
                        <td class="py-2.5 text-right"><span id="badge-port" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">-</span></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-300 font-sans">4. SDK DLL</td>
                        <td class="py-2.5 text-slate-500">libzkfp.dll (x64 Native C)</td>
                        <td id="diag-dll" class="py-2.5 text-slate-400">Belum diperiksa</td>
                        <td class="py-2.5 text-right"><span id="badge-dll" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">-</span></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-300 font-sans">5. ZK4500 enumeration</td>
                        <td class="py-2.5 text-slate-500">zkfp2.GetDeviceCount() &gt; 0</td>
                        <td id="diag-enum" class="py-2.5 text-slate-400">Belum diperiksa</td>
                        <td class="py-2.5 text-right"><span id="badge-enum" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">-</span></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-300 font-sans">6. ZK4500 open</td>
                        <td class="py-2.5 text-slate-500">zkfp2.OpenDevice(0) != Zero</td>
                        <td id="diag-open" class="py-2.5 text-slate-400">Belum diperiksa</td>
                        <td class="py-2.5 text-right"><span id="badge-open" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">-</span></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-300 font-sans">7. Fingerprint capture</td>
                        <td class="py-2.5 text-slate-500">zkfp2.AcquireFingerprint()</td>
                        <td id="diag-capture" class="py-2.5 text-slate-400">Belum diperiksa</td>
                        <td class="py-2.5 text-right"><span id="badge-capture" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">-</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="diag-error-box" class="hidden p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-300 space-y-1">
            <p class="font-bold flex items-center gap-1.5">
                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                Catatan Diagnostik SDK ZKTeco:
            </p>
            <p id="diag-error-text" class="text-[11px] text-amber-200/90 font-mono"></p>
        </div>
    </div>

    <!-- Interactive Live Scanner -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl text-center space-y-6">
        <div>
            <h3 class="text-lg font-bold text-white">Uji Pemindaian Sidik Jari Langsung</h3>
            <p class="text-xs text-slate-400 mt-1">Klik tombol di bawah, lalu tempelkan jari Anda ke scanner ZK4500.</p>
        </div>

        <!-- Fingerprint Sensor Animation / Status Box -->
        <div class="relative max-w-xs mx-auto">
            <div id="sensor-card" class="w-36 h-36 mx-auto rounded-3xl bg-slate-950 border-2 border-slate-800 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl">
                <!-- Scan beam line -->
                <div id="scan-beam" class="hidden absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 via-cyan-400 to-indigo-500 shadow-lg shadow-cyan-400/80"></div>

                <svg id="sensor-icon" class="w-16 h-16 text-slate-600 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                </svg>
            </div>
        </div>

        <!-- Real-time Status Text -->
        <div class="space-y-2">
            <div id="status-badge" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-800 text-slate-400 border border-slate-700">
                <span id="status-dot" class="w-2 h-2 rounded-full bg-slate-500"></span>
                <span id="status-message">Siap melakukan pengujian</span>
            </div>
            <p id="status-subtext" class="text-xs text-slate-500 min-h-[18px]">
                Pastikan lampu sensor ZK4500 menyala saat pengujian dimulai.
            </p>
        </div>

        <!-- Trigger Button -->
        <div>
            <button id="btn-scan" onclick="startSingleCapture()"
                class="px-8 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-sm font-bold shadow-xl shadow-indigo-600/30 transition-all cursor-pointer inline-flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                </svg>
                <span>Mulai Scan Sidik Jari</span>
            </button>
        </div>
    </div>
</div>

<script>
    let isScanning = false;

    async function runHardwareDiagnostic() {
        const icon = document.getElementById('icon-diag');
        const btn = document.getElementById('btn-diagnostic');
        icon.classList.add('animate-spin');
        btn.disabled = true;

        try {
            const res = await fetch('{{ route("fingerprint.diagnostic") }}', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            const matrix = data.matrix || {};
            const details = data.details || {};
            const sdkDiag = details.sdk_diagnostic || {};

            // Timestamp
            document.getElementById('diag-timestamp').innerText = 'Diperbarui: ' + new Date().toLocaleTimeString();

            // 1. Windows USB
            const winPnp = matrix.zk4500_windows_detected === 'YES';
            document.getElementById('diag-win-pnp').innerText = winPnp ? (details.windows_pnp.message || 'Terdeteksi di USB') : 'Tidak terdeteksi';
            setDiagBadge('badge-win-pnp', matrix.zk4500_windows_detected, winPnp);

            // 2. Service
            const srvRun = matrix.biometric_service === 'RUNNING';
            document.getElementById('diag-service').innerText = srvRun ? 'Aktif (PID: ' + (details.service_info.pid || 'running') + ')' : 'Offline';
            setDiagBadge('badge-service', matrix.biometric_service, srvRun);

            // 3. Port 8088
            const portOk = matrix.port_8088 === 'OPEN';
            document.getElementById('diag-port').innerText = portOk ? '127.0.0.1:8088 Terbuka' : 'Tertutup';
            setDiagBadge('badge-port', matrix.port_8088, portOk);

            // 4. SDK DLL
            const dllOk = matrix.sdk_dll === 'LOADED';
            document.getElementById('diag-dll').innerText = dllOk ? 'libzkfp.dll Siap (x64)' : 'Gagal dimuat';
            setDiagBadge('badge-dll', matrix.sdk_dll, dllOk);

            // 5. Enumeration
            const enumOk = matrix.zk4500_enumeration === 'SUCCESS';
            document.getElementById('diag-enum').innerText = enumOk ? (details.device_count + ' perangkat ditemukan') : '0 perangkat';
            setDiagBadge('badge-enum', matrix.zk4500_enumeration, enumOk);

            // 6. Open
            const openOk = matrix.zk4500_open === 'SUCCESS';
            document.getElementById('diag-open').innerText = openOk ? 'Handle aktif (Device Siap)' : (details.last_error_name || 'Gagal buka device');
            setDiagBadge('badge-open', matrix.zk4500_open, openOk);

            // 7. Capture
            const capOk = matrix.fingerprint_capture === 'READY' || matrix.fingerprint_capture === 'SUCCESS';
            document.getElementById('diag-capture').innerText = capOk ? 'Sensor Siap Menerima Sentuhan' : 'Menunggu device aktif';
            setDiagBadge('badge-capture', matrix.fingerprint_capture, capOk);

            // Error notice
            const errBox = document.getElementById('diag-error-box');
            const errText = document.getElementById('diag-error-text');
            if (!openOk || !winPnp || details.last_error_code !== 0) {
                errBox.classList.remove('hidden');
                errText.innerText = `Kode Error SDK: ${details.last_error_code} (${details.last_error_name || 'N/A'}). ` +
                    (!winPnp ? 'Catatan: Pastikan kabel USB ZK4500 terpasang kuat.' : (details.last_error_code === -2 || details.last_error_code === -17 ? 'Jika Windows mendeteksi tapi SDK gagal membuka, instal driver ZKTeco via sdk/setup.exe.' : ''));
            } else {
                errBox.classList.add('hidden');
            }

            // Sync main indicator
            const indicator = document.getElementById('device-indicator');
            const statusText = document.getElementById('device-status-text');
            if (openOk) {
                indicator.className = 'w-4 h-4 rounded-full bg-emerald-500 shadow-lg shadow-emerald-500/50';
                statusText.className = 'text-xs text-emerald-400 font-semibold';
                statusText.innerText = 'Terhubung (Online) & Siap Digunakan';
            } else {
                indicator.className = 'w-4 h-4 rounded-full bg-rose-500';
                statusText.className = 'text-xs text-rose-400 font-semibold';
                statusText.innerText = 'Perangkat Belum Siap (' + (details.last_error_name || 'Disconnected') + ')';
            }
        } catch (e) {
            console.error(e);
        } finally {
            icon.classList.remove('animate-spin');
            btn.disabled = false;
        }
    }

    function setDiagBadge(id, text, isSuccess) {
        const el = document.getElementById(id);
        if (!el) return;
        el.innerText = text;
        if (isSuccess) {
            el.className = 'px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
        } else {
            el.className = 'px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/40';
        }
    }

    async function reconnectDevice() {
        const icon = document.getElementById('icon-refresh');
        icon.classList.add('animate-spin');
        try {
            const res = await fetch('{{ route("fingerprint.reconnect") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            await runHardwareDiagnostic();
        } catch (e) {
            console.error(e);
        } finally {
            icon.classList.remove('animate-spin');
        }
    }

    async function startSingleCapture() {
        if (isScanning) return;
        isScanning = true;

        const btn = document.getElementById('btn-scan');
        const sensorCard = document.getElementById('sensor-card');
        const sensorIcon = document.getElementById('sensor-icon');
        const scanBeam = document.getElementById('scan-beam');
        const statusBadge = document.getElementById('status-badge');
        const statusDot = document.getElementById('status-dot');
        const statusMessage = document.getElementById('status-message');
        const statusSubtext = document.getElementById('status-subtext');

        btn.disabled = true;
        btn.classList.add('opacity-50', 'cursor-not-allowed');

        // State: Waiting for finger
        sensorCard.className = 'w-36 h-36 mx-auto rounded-3xl bg-indigo-950/40 border-2 border-indigo-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-indigo-500/20';
        sensorIcon.className = 'w-16 h-16 text-indigo-400 animate-pulse';
        scanBeam.classList.remove('hidden');
        scanBeam.className = 'absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 via-cyan-400 to-indigo-500 shadow-lg shadow-cyan-400/80 animate-bounce';

        statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/40';
        statusDot.className = 'w-2 h-2 rounded-full bg-indigo-400 animate-ping';
        statusMessage.innerText = 'Silakan tempelkan jari pada sensor ZK4500...';
        statusSubtext.innerText = 'Sensor aktif menunggu sentuhan jari (timeout 5 detik)';

        try {
            const response = await fetch('{{ route("fingerprint.capture") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });

            const result = await response.json();

            if (result.success) {
                // State: Success
                sensorCard.className = 'w-36 h-36 mx-auto rounded-3xl bg-emerald-950/40 border-2 border-emerald-500 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-emerald-500/30';
                sensorIcon.className = 'w-16 h-16 text-emerald-400';
                scanBeam.classList.add('hidden');

                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
                statusDot.className = 'w-2 h-2 rounded-full bg-emerald-400';
                statusMessage.innerText = 'Sidik jari berhasil terbaca!';
                statusSubtext.innerText = result.message || 'Template biometrik berhasil diekstrak oleh SDK ZKTeco.';
            } else {
                // State: Timeout / No Finger (5s)
                sensorCard.className = 'w-36 h-36 mx-auto rounded-3xl bg-amber-950/40 border-2 border-amber-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-amber-500/20';
                sensorIcon.className = 'w-16 h-16 text-amber-400';
                scanBeam.classList.add('hidden');

                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/40';
                statusDot.className = 'w-2 h-2 rounded-full bg-amber-400';
                statusMessage.innerText = 'Waktu Habis (Timeout 5 Detik)';
                statusSubtext.innerText = result.message || 'Tidak ada sidik jari yang ditempelkan dalam 5 detik. Reader siap digunakan kembali.';
            }
        } catch (err) {
            sensorCard.className = 'w-36 h-36 mx-auto rounded-3xl bg-rose-950/40 border-2 border-rose-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-rose-500/20';
            sensorIcon.className = 'w-16 h-16 text-rose-400';
            scanBeam.classList.add('hidden');

            statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/40';
            statusDot.className = 'w-2 h-2 rounded-full bg-rose-400';
            statusMessage.innerText = 'Koneksi error';
            statusSubtext.innerText = 'Gagal menghubungi service biometrik: ' + err.message;
        } finally {
            isScanning = false;
            btn.disabled = false;
            btn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        runHardwareDiagnostic();
    });
</script>
@endsection
