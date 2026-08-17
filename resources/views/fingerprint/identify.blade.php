@extends('layouts.app')

@section('title', 'Identifikasi Sidik Jari (1:N)')
@section('page_title', 'Identifikasi Sidik Jari Biometrik')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Uji Identifikasi Biometrik (1:N)</h2>
            <p class="text-xs text-slate-400">Mencocokkan sidik jari yang dipindai dengan data biometrik terdaftar tanpa mencatat presensi.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs px-3 py-1.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-300">
                Database: <strong class="text-indigo-400 font-mono">{{ $totalRegistered }}</strong> template
            </span>
        </div>
    </div>

    <!-- Scanner & Match Result Box -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Interactive Scanner Card -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl text-center space-y-6">
            <div>
                <h3 class="text-base font-bold text-white">Sensor Pemindaian</h3>
                <p class="text-xs text-slate-400 mt-1">Tempelkan jari yang sudah terdaftar pada scanner.</p>
            </div>

            <!-- Fingerprint Animation Box -->
            <div class="relative max-w-xs mx-auto">
                <div id="sensor-card" class="w-32 h-32 mx-auto rounded-3xl bg-slate-950 border-2 border-slate-800 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl">
                    <div id="scan-beam" class="hidden absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 via-cyan-400 to-indigo-500 shadow-lg shadow-cyan-400/80"></div>

                    <svg id="sensor-icon" class="w-14 h-14 text-slate-600 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                    </svg>
                </div>
            </div>

            <div class="space-y-2">
                <div id="status-badge" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-800 text-slate-400 border border-slate-700">
                    <span id="status-dot" class="w-2 h-2 rounded-full bg-slate-500"></span>
                    <span id="status-message">Siap mengidentifikasi</span>
                </div>
                <p id="status-subtext" class="text-xs text-slate-500">
                    Sistem akan membandingkan sidik jari dengan seluruh siswa dan guru.
                </p>
            </div>

            <button id="btn-identify" onclick="startIdentification()" {{ $totalRegistered == 0 ? 'disabled' : '' }}
                class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-bold shadow-xl shadow-indigo-600/30 transition-all cursor-pointer inline-flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
                <span>{{ $totalRegistered > 0 ? 'Mulai Identifikasi Sidik Jari' : 'Belum Ada Sidik Jari Terdaftar' }}</span>
            </button>
        </div>

        <!-- Result Card -->
        <div id="result-container" class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl flex flex-col justify-between">
            <div>
                <h3 class="text-base font-bold text-white border-b border-slate-800 pb-3">Hasil Identifikasi Biometrik</h3>

                <!-- Placeholder Empty State -->
                <div id="result-placeholder" class="py-12 text-center text-slate-500">
                    <svg class="w-12 h-12 mx-auto text-slate-700 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    <p class="text-sm font-medium text-slate-400">Belum ada pemindaian</p>
                    <p class="text-xs text-slate-500 mt-1">Data pemilik sidik jari yang cocok akan ditampilkan di sini.</p>
                </div>

                <!-- Match Found State -->
                <div id="result-match" class="hidden space-y-4 pt-4">
                    <div class="p-4 rounded-2xl bg-emerald-950/30 border border-emerald-500/30 flex items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center text-emerald-400 font-bold text-2xl font-mono">
                            <span id="match-avatar">A</span>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span id="match-role" class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    Siswa
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                    Sidik Jari Terdaftar
                                </span>
                            </div>
                            <h4 id="match-name" class="text-lg font-extrabold text-white">Ahmad Santoso</h4>
                            <p id="match-identifier" class="text-xs text-slate-400 font-mono">NIS: 1001</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-slate-500 block text-[11px]">Kelas</span>
                            <span id="match-class" class="font-bold text-indigo-300 mt-0.5 block">X RPL 1</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-slate-500 block text-[11px]">Posisi Jari</span>
                            <span id="match-finger" class="font-semibold text-white mt-0.5 block">Jempol Kanan</span>
                        </div>
                        <div class="col-span-2 p-3 rounded-xl bg-slate-950/60 border border-slate-800 flex items-center justify-between">
                            <span class="text-slate-400 text-[11px]">Tingkat Kecocokan (Score)</span>
                            <span id="match-score" class="font-bold text-emerald-400 font-mono text-sm">Skor: 85</span>
                        </div>
                    </div>
                </div>

                <!-- Match Not Found State -->
                <div id="result-nomatch" class="hidden py-8 text-center space-y-2">
                    <div class="w-14 h-14 rounded-2xl bg-rose-500/10 border border-rose-500/30 flex items-center justify-center text-rose-400 mx-auto text-2xl font-bold">
                        ✕
                    </div>
                    <h4 class="text-base font-bold text-rose-400">✕ SIDIK JARI TIDAK DIKENALI</h4>
                    <p class="text-xs text-slate-300 max-w-xs mx-auto">Tidak ditemukan data fingerprint yang cocok di database.</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800 text-[11px] text-slate-500 flex items-center justify-between font-mono">
                <span>Algoritma: ZKTeco 1:N Biometric</span>
                <span class="text-emerald-400">Mode: Diagnostic Only</span>
            </div>
        </div>
    </div>
</div>

<script>
    let isIdentifying = false;

    async function startIdentification() {
        if (isIdentifying) return;
        isIdentifying = true;

        const btn = document.getElementById('btn-identify');
        const sensorCard = document.getElementById('sensor-card');
        const sensorIcon = document.getElementById('sensor-icon');
        const scanBeam = document.getElementById('scan-beam');
        const statusBadge = document.getElementById('status-badge');
        const statusDot = document.getElementById('status-dot');
        const statusMessage = document.getElementById('status-message');
        const statusSubtext = document.getElementById('status-subtext');

        const placeholder = document.getElementById('result-placeholder');
        const matchCard = document.getElementById('result-match');
        const nomatchCard = document.getElementById('result-nomatch');

        btn.disabled = true;

        // Reset results view
        placeholder.classList.remove('hidden');
        matchCard.classList.add('hidden');
        nomatchCard.classList.add('hidden');

        // State: Waiting for finger
        sensorCard.className = 'w-32 h-32 mx-auto rounded-3xl bg-indigo-950/40 border-2 border-indigo-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-indigo-500/20';
        sensorIcon.className = 'w-14 h-14 text-indigo-400 animate-pulse';
        scanBeam.classList.remove('hidden');
        scanBeam.className = 'absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 via-cyan-400 to-indigo-500 shadow-lg shadow-cyan-400/80 animate-bounce';

        statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/40';
        statusDot.className = 'w-2 h-2 rounded-full bg-indigo-400 animate-ping';
        statusMessage.innerText = 'Silakan tempelkan jari pada sensor ZK4500...';
        statusSubtext.innerText = 'Sensor aktif menunggu sentuhan (timeout 5 detik)';

        try {
            const response = await fetch('{{ route("fingerprint.identify.process") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });

            const result = await response.json();

            scanBeam.classList.add('hidden');

            if (result.success && result.person_name) {
                // Match Success
                sensorCard.className = 'w-32 h-32 mx-auto rounded-3xl bg-emerald-950/40 border-2 border-emerald-500 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-emerald-500/30';
                sensorIcon.className = 'w-14 h-14 text-emerald-400';

                statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
                statusDot.className = 'w-2 h-2 rounded-full bg-emerald-400';
                statusMessage.innerText = '✓ SIDIK JARI DIKENALI';
                statusSubtext.innerText = 'Data biometrik cocok dengan arsip sekolah.';

                placeholder.classList.add('hidden');
                nomatchCard.classList.add('hidden');
                matchCard.classList.remove('hidden');

                document.getElementById('match-avatar').innerText = result.person_name.charAt(0);
                document.getElementById('match-name').innerText = result.person_name;
                document.getElementById('match-role').innerText = result.role;
                document.getElementById('match-identifier').innerText = result.identifier;
                document.getElementById('match-class').innerText = result.class_name || '-';
                document.getElementById('match-finger').innerText = result.finger_name || 'Sidik Jari Terdaftar';
                document.getElementById('match-score').innerText = 'Skor: ' + (result.score || '-');
            } else {
                // Check if timeout or unrecognised finger
                const isTimeout = (result.message && (result.message.toLowerCase().includes('timeout') || result.message.toLowerCase().includes('waktu habis')));

                if (isTimeout) {
                    sensorCard.className = 'w-32 h-32 mx-auto rounded-3xl bg-amber-950/40 border-2 border-amber-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-amber-500/20';
                    sensorIcon.className = 'w-14 h-14 text-amber-400';

                    statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/40';
                    statusDot.className = 'w-2 h-2 rounded-full bg-amber-400';
                    statusMessage.innerText = 'Waktu Habis (Timeout 5 Detik)';
                    statusSubtext.innerText = result.message || 'Tidak ada sentuhan jari dalam 5 detik. Sensor siap digunakan kembali.';
                } else {
                    sensorCard.className = 'w-32 h-32 mx-auto rounded-3xl bg-rose-950/40 border-2 border-rose-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-rose-500/20';
                    sensorIcon.className = 'w-14 h-14 text-rose-400';

                    statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/40';
                    statusDot.className = 'w-2 h-2 rounded-full bg-rose-400';
                    statusMessage.innerText = '✕ Tidak Dikenali';
                    statusSubtext.innerText = result.message || 'Sidik jari tidak cocok.';

                    placeholder.classList.add('hidden');
                    matchCard.classList.add('hidden');
                    nomatchCard.classList.remove('hidden');
                }
            }
        } catch (err) {
            sensorCard.className = 'w-32 h-32 mx-auto rounded-3xl bg-rose-950/40 border-2 border-rose-500/80 flex flex-col items-center justify-center transition-all duration-300 relative overflow-hidden shadow-2xl shadow-rose-500/20';
            sensorIcon.className = 'w-14 h-14 text-rose-400';

            statusBadge.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/40';
            statusDot.className = 'w-2 h-2 rounded-full bg-rose-400';
            statusMessage.innerText = 'Koneksi error';
            statusSubtext.innerText = 'Gagal menghubungi service biometrik: ' + err.message;
        } finally {
            isIdentifying = false;
            btn.disabled = false;
        }
    }
</script>
@endsection
