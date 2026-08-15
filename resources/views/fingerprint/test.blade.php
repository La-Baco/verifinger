@extends('layouts.app')

@section('title', 'Test Fingerprint Reader')
@section('page_title', 'Pengujian Sensor ZKTeco ZK4500')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Pengujian Perangkat ZK4500</h2>
            <p class="text-xs text-slate-400">Uji konektivitas hardware USB dan respons pemindaian sensor secara langsung.</p>
        </div>
        <button id="btn-reconnect" onclick="reconnectDevice()"
            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-300 border border-slate-700 transition cursor-pointer">
            <svg id="icon-refresh" class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            Hubungkan Ulang USB
        </button>
    </div>

    <!-- Device Status Card -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <div class="flex items-center gap-3">
                <div id="device-indicator" class="w-4 h-4 rounded-full {{ !empty($deviceStatus['connected']) ? 'bg-emerald-500 shadow-lg shadow-emerald-500/50 animate-pulse' : 'bg-rose-500 shadow-lg shadow-rose-500/50' }}"></div>
                <div>
                    <h3 class="text-base font-bold text-white">Status Perangkat USB</h3>
                    <p id="device-status-text" class="text-xs {{ !empty($deviceStatus['connected']) ? 'text-emerald-400 font-semibold' : 'text-rose-400 font-semibold' }}">
                        {{ !empty($deviceStatus['connected']) ? 'Terhubung (Connected)' : 'Terputus (Disconnected)' }}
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
                    {{ $deviceStatus['device_name'] ?? 'ZKTeco ZK4500 USB Reader' }}
                </span>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <span class="block text-[11px] text-slate-500">Jumlah Sensor Terdeteksi</span>
                <span id="device-count" class="text-xs font-bold text-indigo-400 mt-0.5 block font-mono">
                    {{ $deviceStatus['device_count'] ?? 0 }} Unit
                </span>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <span class="block text-[11px] text-slate-500">Dimensi Resolusi Sensor</span>
                <span id="device-resolution" class="text-xs font-semibold text-slate-200 mt-0.5 block font-mono">
                    {{ !empty($deviceStatus['image_width']) ? $deviceStatus['image_width'] . ' x ' . $deviceStatus['image_height'] . ' px' : '-' }}
                </span>
            </div>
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
                Pastikan lampu sensor ZK4500 menyala hijau saat menunggu jari.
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
            await checkDeviceStatus();
        } catch (e) {
            console.error(e);
        } finally {
            icon.classList.remove('animate-spin');
        }
    }

    async function checkDeviceStatus() {
        try {
            const res = await fetch('{{ route("fingerprint.status") }}');
            const data = await res.json();

            const indicator = document.getElementById('device-indicator');
            const statusText = document.getElementById('device-status-text');
            const deviceCount = document.getElementById('device-count');
            const resolution = document.getElementById('device-resolution');

            const btnScan = document.getElementById('btn-scan');

            if (data.connected) {
                indicator.className = 'w-4 h-4 rounded-full bg-emerald-500 shadow-lg shadow-emerald-500/50 animate-pulse';
                statusText.className = 'text-xs text-emerald-400 font-semibold';
                statusText.innerText = 'Terhubung (Connected)';
                if (!isScanning) {
                    btnScan.disabled = false;
                    btnScan.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            } else {
                indicator.className = 'w-4 h-4 rounded-full bg-rose-500 shadow-lg shadow-rose-500/50';
                statusText.className = 'text-xs text-rose-400 font-semibold';
                statusText.innerText = 'Terputus (Disconnected)';
                if (!isScanning) {
                    btnScan.disabled = true;
                    btnScan.classList.add('opacity-50', 'cursor-not-allowed');
                }
            }

            deviceCount.innerText = (data.device_count || 0) + ' Unit';
            resolution.innerText = data.image_width ? `${data.image_width} x ${data.image_height} px` : '-';
        } catch (e) {
            console.error(e);
        }
    }

    // Auto poll device status every 2.5 seconds
    document.addEventListener('DOMContentLoaded', () => {
        checkDeviceStatus();
        setInterval(checkDeviceStatus, 2500);
    });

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
        statusSubtext.innerText = 'Sensor aktif menunggu sentuhan jari (timeout 15 detik)';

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
                // State: Failed / Timeout
                sensorCard.className = 'w-36 h-36 mx-auto rounded-3xl bg-rose-950/40 border-2 border-rose-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-rose-500/20';
                sensorIcon.className = 'w-16 h-16 text-rose-400';
                scanBeam.classList.add('hidden');

                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/40';
                statusDot.className = 'w-2 h-2 rounded-full bg-rose-400';
                statusMessage.innerText = 'Pemindaian gagal';
                statusSubtext.innerText = result.message || 'Tidak ada respons dari sensor.';
            }
        } catch (err) {
            statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/40';
            statusDot.className = 'w-2 h-2 rounded-full bg-rose-400';
            statusMessage.innerText = 'Koneksi error';
            statusSubtext.innerText = 'Gagal menghubungi server lokal: ' + err.message;
        } finally {
            isScanning = false;
            btn.disabled = false;
            btn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }
</script>
@endsection
