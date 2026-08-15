@extends('layouts.app')

@section('title', 'Absensi Live - Operator Terminal')
@section('page_title', 'Mesin Presensi Sidik Jari')

@section('content')
<div id="terminal-container" class="w-full max-w-6xl mx-auto flex flex-col justify-between min-h-[calc(100vh-8rem)] space-y-6 select-none">
    
    <!-- Top Header: School Branding, Clock, Period, & Fullscreen Button -->
    <div class="bg-slate-900/95 border border-slate-800 rounded-3xl p-6 sm:p-8 backdrop-blur-2xl shadow-2xl relative overflow-hidden">
        <!-- Ambient Decorative Glow -->
        <div class="absolute -top-16 -right-16 w-80 h-80 bg-indigo-600/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-16 -left-16 w-80 h-80 bg-emerald-600/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row items-center justify-between gap-6 relative z-10">
            <!-- School Brand & Title -->
            <div class="text-center md:text-left space-y-1">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-widest bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                    <span class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse"></span>
                    Terminal Presensi Otomatis
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                    SMA ISLAM BAITURRAHMAN
                </h1>
                <p class="text-xs sm:text-sm font-semibold uppercase tracking-wider text-slate-400">
                    ABSENSI LIVE OPERATOR
                </p>
            </div>

            <!-- Real-time Clock & Date -->
            <div class="text-center md:text-right space-y-1">
                <p id="live-date" class="text-xs sm:text-sm font-bold uppercase tracking-widest text-indigo-400 font-mono">
                    {{ $periodInfo['current_date'] }}
                </p>
                <div class="flex items-baseline justify-center md:justify-end gap-2">
                    <h2 id="live-clock" class="text-4xl sm:text-5xl md:text-6xl font-black text-white font-mono tracking-tight tabular-nums">
                        {{ $periodInfo['current_time'] }}
                    </h2>
                    <span class="text-xs font-bold text-slate-500 font-mono">WIB</span>
                </div>
            </div>
        </div>

        <!-- Period Banner, Reader Status & Fullscreen Actions -->
        <div class="mt-6 pt-5 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <!-- Active Period Badge -->
                <div id="period-badge" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold uppercase tracking-wider shadow-md border {{ $periodInfo['period'] === 'check_in' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-emerald-500/10' : ($periodInfo['period'] === 'check_out' ? 'bg-blue-500/20 text-blue-300 border-blue-500/40 shadow-blue-500/10' : ($periodInfo['period'] === 'holiday' ? 'bg-rose-500/20 text-rose-300 border-rose-500/40' : ($periodInfo['period'] === 'non_working_day' ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' : 'bg-slate-800 text-slate-300 border-slate-700'))) }}">
                    <span id="period-text">{{ $periodInfo['label'] }}</span>
                </div>

                <!-- Live Reader Status Badge -->
                <div id="reader-status-badge" class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border {{ !empty($deviceStatus['connected']) ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border-rose-500/30' }}">
                    <span id="reader-dot" class="w-2.5 h-2.5 rounded-full {{ !empty($deviceStatus['connected']) ? 'bg-emerald-400 animate-pulse' : 'bg-rose-500' }}"></span>
                    <span id="reader-status-text">{{ !empty($deviceStatus['connected']) ? 'ZK4500 READY' : 'ZK4500 TERPUTUS' }}</span>
                </div>
            </div>

            <!-- Fullscreen Toggle Button -->
            <div>
                <button type="button" id="btn-fullscreen" onclick="toggleFullscreen()"
                    class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 active:bg-slate-900 text-white text-xs sm:text-sm font-bold tracking-wide border border-slate-700 shadow-lg inline-flex items-center gap-2 transition-all cursor-pointer">
                    <svg id="fullscreen-icon" class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                    </svg>
                    <span id="fullscreen-text">⛶ Full Screen</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Center Hero Terminal Area (Standby, Processing, Result) -->
    <div id="hero-card" class="bg-slate-900/90 border border-slate-800 rounded-3xl p-8 sm:p-12 backdrop-blur-xl shadow-2xl flex flex-col items-center justify-center text-center relative overflow-hidden min-h-[440px] transition-all duration-300">
        
        <!-- ================= STATE 1: STANDBY (ZK4500 READY) ================= -->
        <div id="view-standby" class="flex flex-col items-center justify-center space-y-6 w-full max-w-xl transition-all duration-300">
            <!-- Pulsing Scanner Graphic -->
            <div class="relative flex items-center justify-center">
                <div class="absolute w-48 h-48 sm:w-56 sm:h-56 rounded-full bg-emerald-500/10 animate-ping pointer-events-none"></div>
                <div class="absolute w-40 h-40 sm:w-48 sm:h-48 rounded-full bg-indigo-500/20 animate-pulse pointer-events-none"></div>
                
                <div id="scanner-halo" class="w-36 h-36 sm:w-44 sm:h-44 rounded-3xl bg-slate-950/90 border-2 border-emerald-500/60 shadow-2xl shadow-emerald-500/20 flex flex-col items-center justify-center relative overflow-hidden transition-all duration-300">
                    <!-- Sensor Laser Beam Scan Line -->
                    <div id="standby-beam" class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-lg shadow-emerald-400 animate-bounce"></div>
                    
                    <svg class="w-20 h-20 sm:w-24 sm:h-24 text-emerald-400 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                    </svg>
                </div>
            </div>

            <!-- Standby Text Indicators -->
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold font-mono bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>● ZK4500 READY</span>
                </div>
                <h3 class="text-2xl sm:text-4xl font-black text-white tracking-wide uppercase">
                    SILAKAN SCAN SIDIK JARI
                </h3>
                <p id="standby-subtext" class="text-xs sm:text-sm text-slate-400 font-medium">
                    {{ $periodInfo['sublabel'] ?? 'Posisikan jari di tengah sensor ZK4500' }}
                </p>
            </div>
        </div>

        <!-- ================= STATE 2: RECONNECTING / DISCONNECTED ================= -->
        <div id="view-disconnected" class="hidden flex-col items-center justify-center space-y-6 w-full max-w-xl transition-all duration-300">
            <div class="w-32 h-32 rounded-3xl bg-rose-950/40 border-2 border-rose-500/60 flex items-center justify-center shadow-2xl shadow-rose-500/20">
                <svg class="w-16 h-16 text-rose-400 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 4.243a9 9 0 01-2.828-5.657m0 0l2.828 2.829m-2.828-2.829L3 3m6.343 6.343a5 5 0 012.829-1.415"></path>
                </svg>
            </div>
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold font-mono bg-rose-500/20 text-rose-300 border border-rose-500/40">
                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                    <span>⚠ ZK4500 TERPUTUS</span>
                </div>
                <h3 class="text-xl sm:text-2xl font-bold text-white">
                    Mencoba menghubungkan kembali ke sensor...
                </h3>
                <p class="text-xs sm:text-sm text-slate-400">
                    Pastikan kabel USB ZK4500 terhubung dan Biometric Service (127.0.0.1:8088) berjalan.
                </p>
            </div>
        </div>

        <!-- ================= STATE 3: IDENTIFYING IN PROGRESS ================= -->
        <div id="view-identifying" class="hidden flex-col items-center justify-center space-y-6 w-full max-w-xl transition-all duration-300">
            <div class="relative w-36 h-36 rounded-3xl bg-indigo-950/60 border-2 border-indigo-400 flex items-center justify-center shadow-2xl shadow-indigo-500/30">
                <div class="absolute inset-0 rounded-3xl bg-indigo-500/20 animate-pulse"></div>
                <svg class="w-20 h-20 text-indigo-300 animate-pulse relative z-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                </svg>
            </div>
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold font-mono bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                    <span>MENGIDENTIFIKASI...</span>
                </div>
                <h3 class="text-xl sm:text-2xl font-bold text-white">
                    Memverifikasi Sidik Jari...
                </h3>
            </div>
        </div>

        <!-- ================= STATE 4: RESULT DISPLAY (DYNAMIC) ================= -->
        <div id="view-result" class="hidden flex-col items-center justify-center space-y-6 w-full max-w-2xl transition-all duration-300">
            
            <!-- Dynamic Result Header Banner -->
            <div id="res-badge-header" class="w-full p-4 sm:p-5 rounded-2xl border flex items-center justify-center gap-3 shadow-xl">
                <span id="res-badge-icon" class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center text-xl sm:text-2xl font-black shrink-0">✓</span>
                <span id="res-badge-title" class="text-lg sm:text-2xl font-black uppercase tracking-wider">ABSENSI BERHASIL</span>
            </div>

            <!-- Person Information Card -->
            <div class="w-full bg-slate-950/80 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-5 text-left shadow-2xl">
                <div class="flex items-center gap-5">
                    <div id="res-avatar" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-indigo-600/20 border border-indigo-500/40 flex items-center justify-center text-indigo-300 font-mono text-2xl sm:text-4xl font-black shrink-0">
                        A
                    </div>
                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span id="res-role-pill" class="px-2.5 py-0.5 rounded-lg text-xs font-black uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                                SISWA
                            </span>
                            <span id="res-class-pill" class="px-2.5 py-0.5 rounded-lg text-xs font-black uppercase tracking-wider bg-slate-800 text-slate-300 border border-slate-700">
                                KELAS X RPL 1
                            </span>
                        </div>
                        <h2 id="res-person-name" class="text-2xl sm:text-3xl font-black text-white truncate tracking-tight">
                            Ahmad Fauzi
                        </h2>
                        <p id="res-identifier" class="text-xs sm:text-sm font-mono text-slate-400">
                            NIS: 1001
                        </p>
                    </div>
                </div>

                <!-- Result Status & Time Metrics -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-3 border-t border-slate-800/80">
                    <div class="p-3 sm:p-4 rounded-2xl bg-slate-900/90 border border-slate-800 text-center">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Status Presensi</span>
                        <span id="res-status-text" class="text-base sm:text-lg font-black text-emerald-400 block mt-0.5 font-mono">
                            HADIR
                        </span>
                    </div>

                    <div class="p-3 sm:p-4 rounded-2xl bg-slate-900/90 border border-slate-800 text-center">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Waktu Presensi</span>
                        <span id="res-time-text" class="text-base sm:text-lg font-black text-white block mt-0.5 font-mono">
                            07:02:15 WIB
                        </span>
                    </div>

                    <div class="col-span-2 sm:col-span-1 p-3 sm:p-4 rounded-2xl bg-slate-900/90 border border-slate-800 text-center">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Kecocokan Sensor</span>
                        <span id="res-score-text" class="text-base sm:text-lg font-black text-cyan-400 block mt-0.5 font-mono">
                            Skor: 85
                        </span>
                    </div>
                </div>

                <!-- Informational Alert Note -->
                <div id="res-info-box" class="hidden p-3.5 rounded-xl text-xs sm:text-sm font-medium border">
                    <p id="res-info-message"></p>
                </div>
            </div>

            <!-- Auto Return Countdown Indicator -->
            <div class="inline-flex items-center gap-2 text-xs font-mono text-slate-400">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-ping"></span>
                <span>Kembali standby dalam <span id="res-countdown" class="font-bold text-indigo-300">3</span> detik...</span>
            </div>
        </div>

    </div>

    <!-- Bottom Section: Aktivitas Terakhir (Last 5-10 Activities) -->
    <div class="bg-slate-900/95 border border-slate-800 rounded-3xl p-6 backdrop-blur-2xl shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800/80 pb-3">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h3 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-300">
                    Aktivitas Terakhir
                </h3>
            </div>
            <span class="text-[11px] font-mono text-slate-500">Maksimal 10 aktivitas hari ini</span>
        </div>

        <!-- Activity Cards Feed -->
        <div id="activity-feed" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse ($recentAttendances as $att)
                @php
                    $isStudent = $att->attendable instanceof \App\Models\Student;
                    $personName = $att->attendable?->name ?? 'Pengguna';
                    $identifier = $isStudent ? ($att->attendable?->schoolClass?->name ?? 'Siswa') : 'Guru';
                    $statusColor = match($att->status) {
                        'present' => 'emerald',
                        'late' => 'amber',
                        'sick' => 'cyan',
                        'permission' => 'indigo',
                        'absent' => 'rose',
                        default => 'slate',
                    };
                    $statusLabel = match($att->status) {
                        'present' => 'Hadir',
                        'late' => 'Terlambat',
                        'sick' => 'Sakit',
                        'permission' => 'Izin',
                        'absent' => 'Alfa',
                        default => ucfirst($att->status),
                    };
                    $time = $att->check_in ?? $att->check_out ?? $att->created_at->format('H:i:s');
                @endphp
                <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-{{ $statusColor }}-500/20 text-{{ $statusColor }}-300 border border-{{ $statusColor }}-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                            ✓
                        </span>
                        <div class="min-w-0">
                            <h4 class="font-bold text-white truncate">{{ $personName }}</h4>
                            <p class="text-[10px] text-slate-400 font-mono">{{ $identifier }}</p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase bg-{{ $statusColor }}-500/20 text-{{ $statusColor }}-300 border border-{{ $statusColor }}-500/30 block mb-0.5">
                            {{ $statusLabel }}
                        </span>
                        <span class="text-[10px] font-mono text-slate-400">{{ $time }}</span>
                    </div>
                </div>
            @empty
                <div id="empty-activity-msg" class="col-span-full py-6 text-center text-slate-500 text-xs font-medium">
                    Belum ada aktivitas presensi hari ini.
                </div>
            @endforelse
        </div>
    </div>
</div>

<script>
    // Global Standby Engine State
    let isStandbyRunning = true;
    let isProcessingScan = false;
    let autoResetTimer = null;
    let countdownInterval = null;
    let consecutiveErrors = 0;

    // Realtime Digital Clock (Indonesian Timezone)
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const clockEl = document.getElementById('live-clock');
        if (clockEl) {
            clockEl.innerText = `${hours}:${minutes}:${seconds}`;
        }
    }

    // Refresh Active Period Info & Reader Status every 3 seconds
    async function updatePeriodAndStatus() {
        try {
            const [periodRes, statusRes] = await Promise.all([
                fetch('{{ route("fingerprint.attendance.current-period") }}'),
                fetch('{{ route("fingerprint.status") }}')
            ]);

            if (periodRes.ok) {
                const periodData = await periodRes.json();
                const pBadge = document.getElementById('period-badge');
                const pText = document.getElementById('period-text');
                const pSubtext = document.getElementById('standby-subtext');

                if (pText) pText.innerText = periodData.label;
                if (pSubtext && periodData.sublabel) pSubtext.innerText = periodData.sublabel;

                if (pBadge) {
                    if (periodData.period === 'check_in') {
                        pBadge.className = 'px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold uppercase tracking-wider shadow-md border bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-emerald-500/10';
                    } else if (periodData.period === 'check_out') {
                        pBadge.className = 'px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold uppercase tracking-wider shadow-md border bg-blue-500/20 text-blue-300 border-blue-500/40 shadow-blue-500/10';
                    } else if (periodData.period === 'holiday') {
                        pBadge.className = 'px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold uppercase tracking-wider shadow-md border bg-rose-500/20 text-rose-300 border-rose-500/40';
                    } else if (periodData.period === 'non_working_day') {
                        pBadge.className = 'px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold uppercase tracking-wider shadow-md border bg-amber-500/20 text-amber-300 border-amber-500/40';
                    } else {
                        pBadge.className = 'px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold uppercase tracking-wider shadow-md border bg-slate-800 text-slate-300 border-slate-700';
                    }
                }
            }

            if (statusRes.ok) {
                const statusData = await statusRes.json();
                updateReaderIndicator(statusData.connected);
            }
        } catch (err) {
            console.error('Status check error:', err);
        }
    }

    function updateReaderIndicator(connected) {
        const badge = document.getElementById('reader-status-badge');
        const dot = document.getElementById('reader-dot');
        const text = document.getElementById('reader-status-text');

        if (!badge || !dot || !text) return;

        if (connected) {
            badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
            dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse';
            text.innerText = 'ZK4500 READY';
            consecutiveErrors = 0;
        } else {
            badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-rose-500/15 text-rose-300 border-rose-500/30';
            dot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
            text.innerText = 'ZK4500 TERPUTUS';
        }
    }

    // Switch Visual Screen States
    function showState(state) {
        const standby = document.getElementById('view-standby');
        const disconnected = document.getElementById('view-disconnected');
        const identifying = document.getElementById('view-identifying');
        const result = document.getElementById('view-result');

        if (standby) standby.classList.add('hidden');
        if (disconnected) disconnected.classList.add('hidden');
        if (identifying) identifying.classList.add('hidden');
        if (result) result.classList.add('hidden');

        if (state === 'standby' && standby) standby.classList.remove('hidden');
        if (state === 'disconnected' && disconnected) disconnected.classList.remove('hidden');
        if (state === 'identifying' && identifying) identifying.classList.remove('hidden');
        if (state === 'result' && result) result.classList.remove('hidden');
    }

    // Prepend a new scan entry to the "Aktivitas Terakhir" feed
    function addActivityItem(item) {
        const feed = document.getElementById('activity-feed');
        const emptyMsg = document.getElementById('empty-activity-msg');
        if (emptyMsg) emptyMsg.remove();
        if (!feed) return;

        const color = item.color || 'emerald';
        const icon = item.icon || '✓';

        const div = document.createElement('div');
        div.className = 'p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 flex items-center justify-between gap-3 text-xs animate-fadeIn';
        div.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-7 h-7 rounded-lg bg-${color}-500/20 text-${color}-300 border border-${color}-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                    ${icon}
                </span>
                <div class="min-w-0">
                    <h4 class="font-bold text-white truncate">${item.name}</h4>
                    <p class="text-[10px] text-slate-400 font-mono">${item.identifier || '-'}</p>
                </div>
            </div>
            <div class="text-right shrink-0">
                <span class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase bg-${color}-500/20 text-${color}-300 border border-${color}-500/30 block mb-0.5">
                    ${item.status}
                </span>
                <span class="text-[10px] font-mono text-slate-400">${item.time}</span>
            </div>
        `;

        feed.insertBefore(div, feed.firstChild);

        // Keep maximum 10 items in feed
        while (feed.children.length > 10) {
            feed.removeChild(feed.lastChild);
        }
    }

    // Render result payload on screen
    function renderResult(data) {
        showState('result');

        const badgeHeader = document.getElementById('res-badge-header');
        const badgeIcon = document.getElementById('res-badge-icon');
        const badgeTitle = document.getElementById('res-badge-title');
        const avatar = document.getElementById('res-avatar');
        const rolePill = document.getElementById('res-role-pill');
        const classPill = document.getElementById('res-class-pill');
        const personName = document.getElementById('res-person-name');
        const identifier = document.getElementById('res-identifier');
        const statusText = document.getElementById('res-status-text');
        const timeText = document.getElementById('res-time-text');
        const scoreText = document.getElementById('res-score-text');
        const infoBox = document.getElementById('res-info-box');
        const infoMsg = document.getElementById('res-info-message');

        const name = data.person_name || 'Tidak Diketahui';
        const role = data.role || 'Pengguna';
        const className = data.class_name || (role === 'Guru' ? 'Guru' : '-');
        const timeStr = (data.time || '00:00:00') + ' WIB';
        const scoreStr = 'Skor: ' + (data.score || '85');

        avatar.innerText = name.charAt(0).toUpperCase();
        personName.innerText = name;
        rolePill.innerText = role;
        classPill.innerText = className;
        identifier.innerText = data.identifier || '-';
        timeText.innerText = timeStr;
        scoreText.innerText = scoreStr;

        infoBox.classList.add('hidden');

        let activityColor = 'emerald';
        let activityIcon = '✓';
        let activityStatus = 'Hadir';

        if (data.success) {
            if (data.action === 'checked_in') {
                if (data.status === 'late') {
                    // Terlambat
                    badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-amber-500/20 border-amber-500/40 text-amber-300 flex items-center justify-center gap-3 shadow-xl';
                    badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-500/30 text-amber-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                    badgeIcon.innerText = '⚠';
                    badgeTitle.innerText = 'ABSENSI TERCATAT (TERLAMBAT)';
                    statusText.innerText = 'TERLAMBAT';
                    statusText.className = 'text-base sm:text-lg font-black text-amber-400 block mt-0.5 font-mono';
                    activityColor = 'amber';
                    activityIcon = '⚠';
                    activityStatus = 'Terlambat';
                } else {
                    // Hadir Tepat Waktu
                    badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-emerald-500/20 border-emerald-500/40 text-emerald-300 flex items-center justify-center gap-3 shadow-xl';
                    badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-emerald-500/30 text-emerald-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                    badgeIcon.innerText = '✓';
                    badgeTitle.innerText = 'ABSENSI MASUK BERHASIL';
                    statusText.innerText = 'HADIR';
                    statusText.className = 'text-base sm:text-lg font-black text-emerald-400 block mt-0.5 font-mono';
                    activityColor = 'emerald';
                    activityIcon = '✓';
                    activityStatus = 'Hadir';
                }
            } else if (data.action === 'checked_out') {
                // Absensi Pulang
                badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-blue-500/20 border-blue-500/40 text-blue-300 flex items-center justify-center gap-3 shadow-xl';
                badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-blue-500/30 text-blue-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                badgeIcon.innerText = '✓';
                badgeTitle.innerText = 'ABSENSI PULANG BERHASIL';
                statusText.innerText = 'PULANG';
                statusText.className = 'text-base sm:text-lg font-black text-blue-400 block mt-0.5 font-mono';
                activityColor = 'blue';
                activityIcon = '✓';
                activityStatus = 'Pulang';
            }
        } else {
            // Unsuccessful Scans / Warnings / Errors
            if (data.action === 'fingerprint_not_found') {
                badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-rose-500/20 border-rose-500/40 text-rose-300 flex items-center justify-center gap-3 shadow-xl';
                badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-rose-500/30 text-rose-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                badgeIcon.innerText = '✕';
                badgeTitle.innerText = 'SIDIK JARI TIDAK DIKENALI';
                personName.innerText = 'Tidak Dikenali';
                classPill.innerText = 'Database Sekolah';
                identifier.innerText = '-';
                statusText.innerText = 'TIDAK COCOK';
                statusText.className = 'text-base sm:text-lg font-black text-rose-400 block mt-0.5 font-mono';
                scoreText.innerText = 'Skor: 0';

                infoBox.className = 'p-3.5 rounded-xl text-xs sm:text-sm font-medium border bg-rose-500/10 text-rose-300 border-rose-500/30 block';
                infoMsg.innerText = 'Sidik jari belum terdaftar atau posisi jari kurang pas. Silakan coba kembali.';
                activityColor = 'rose';
                activityIcon = '✕';
                activityStatus = 'Tidak Dikenali';
            } else if (data.action === 'already_checked_in') {
                badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-amber-500/20 border-amber-500/40 text-amber-300 flex items-center justify-center gap-3 shadow-xl';
                badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-500/30 text-amber-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                badgeIcon.innerText = '⚠';
                badgeTitle.innerText = 'SUDAH MELAKUKAN ABSENSI';
                statusText.innerText = 'SUDAH ABSEN';
                statusText.className = 'text-base sm:text-lg font-black text-amber-400 block mt-0.5 font-mono';

                infoBox.className = 'p-3.5 rounded-xl text-xs sm:text-sm font-medium border bg-amber-500/10 text-amber-300 border-amber-500/30 block';
                infoMsg.innerText = data.message || `Anda sudah absen masuk pada pukul ${data.existing_check_in || data.time}.`;
                activityColor = 'amber';
                activityIcon = '⚠';
                activityStatus = 'Sudah Absen';
            } else if (data.action === 'already_completed') {
                badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-blue-500/20 border-blue-500/40 text-blue-300 flex items-center justify-center gap-3 shadow-xl';
                badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-blue-500/30 text-blue-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                badgeIcon.innerText = '✓';
                badgeTitle.innerText = 'PRESENSI HARI INI LENGKAP';
                statusText.innerText = 'LENGKAP';
                statusText.className = 'text-base sm:text-lg font-black text-blue-400 block mt-0.5 font-mono';

                infoBox.className = 'p-3.5 rounded-xl text-xs sm:text-sm font-medium border bg-blue-500/10 text-blue-300 border-blue-500/30 block';
                infoMsg.innerText = data.message || 'Presensi masuk dan pulang hari ini sudah lengkap.';
                activityColor = 'blue';
                activityIcon = '✓';
                activityStatus = 'Lengkap';
            } else if (data.action === 'no_schedule') {
                badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-amber-500/20 border-amber-500/40 text-amber-300 flex items-center justify-center gap-3 shadow-xl';
                badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-500/30 text-amber-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                badgeIcon.innerText = '⚠';
                badgeTitle.innerText = 'TIDAK MEMILIKI JADWAL TUGAS';
                statusText.innerText = 'TANPA JADWAL';
                statusText.className = 'text-base sm:text-lg font-black text-amber-400 block mt-0.5 font-mono';

                infoBox.className = 'p-3.5 rounded-xl text-xs sm:text-sm font-medium border bg-amber-500/10 text-amber-300 border-amber-500/30 block';
                infoMsg.innerText = 'Guru tidak memiliki jadwal mengajar atau jadwal piket pada hari ini.';
                activityColor = 'amber';
                activityIcon = '⚠';
                activityStatus = 'Tanpa Jadwal';
            } else if (data.action === 'holiday' || data.action === 'non_working_day') {
                badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-rose-500/20 border-rose-500/40 text-rose-300 flex items-center justify-center gap-3 shadow-xl';
                badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-rose-500/30 text-rose-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                badgeIcon.innerText = '🏖';
                badgeTitle.innerText = data.action === 'holiday' ? 'HARI LIBUR SEKOLAH' : 'BUKAN HARI SEKOLAH';
                statusText.innerText = 'LIBUR';
                statusText.className = 'text-base sm:text-lg font-black text-rose-400 block mt-0.5 font-mono';

                infoBox.className = 'p-3.5 rounded-xl text-xs sm:text-sm font-medium border bg-rose-500/10 text-rose-300 border-rose-500/30 block';
                infoMsg.innerText = data.message || 'Absensi tidak tersedia pada hari libur / bukan hari sekolah.';
                activityColor = 'rose';
                activityIcon = '🏖';
                activityStatus = 'Libur';
            } else {
                badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-amber-500/20 border-amber-500/40 text-amber-300 flex items-center justify-center gap-3 shadow-xl';
                badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-500/30 text-amber-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                badgeIcon.innerText = '⚠';
                badgeTitle.innerText = 'PEMBERITAHUAN';
                statusText.innerText = 'PERHATIAN';
                statusText.className = 'text-base sm:text-lg font-black text-amber-400 block mt-0.5 font-mono';

                infoBox.className = 'p-3.5 rounded-xl text-xs sm:text-sm font-medium border bg-amber-500/10 text-amber-300 border-amber-500/30 block';
                infoMsg.innerText = data.message || 'Presensi tidak dapat diproses saat ini.';
                activityColor = 'amber';
                activityIcon = '⚠';
                activityStatus = 'Perhatian';
            }
        }

        // Add to recent activity feed
        addActivityItem({
            name: name,
            identifier: className,
            status: activityStatus,
            time: (data.time || new Date().toLocaleTimeString('id-ID')),
            color: activityColor,
            icon: activityIcon
        });

        // Set 3.5-second countdown to return back to standby
        let secondsLeft = 3;
        const countdownEl = document.getElementById('res-countdown');
        if (countdownEl) countdownEl.innerText = secondsLeft;

        clearInterval(countdownInterval);
        countdownInterval = setInterval(() => {
            secondsLeft--;
            if (countdownEl) countdownEl.innerText = Math.max(0, secondsLeft);
            if (secondsLeft <= 0) {
                clearInterval(countdownInterval);
            }
        }, 1000);
    }

    // Continuous Zero-Click Standby Loop Engine
    async function continuousStandbyLoop() {
        while (isStandbyRunning) {
            // If already handling a scan result pause, wait briefly
            if (isProcessingScan) {
                await new Promise(r => setTimeout(r, 400));
                continue;
            }

            try {
                // Ensure device is connected before requesting scan
                const statusCheck = await fetch('{{ route("fingerprint.status") }}');
                if (statusCheck.ok) {
                    const st = await statusCheck.json();
                    if (!st.connected) {
                        updateReaderIndicator(false);
                        showState('disconnected');
                        await new Promise(r => setTimeout(r, 2500));
                        continue;
                    } else {
                        updateReaderIndicator(true);
                        showState('standby');
                    }
                }
            } catch (statusErr) {
                updateReaderIndicator(false);
                showState('disconnected');
                await new Promise(r => setTimeout(r, 2500));
                continue;
            }

            // Issue Scan Request (blocks up to 15s in C# SDK while waiting for finger touch)
            try {
                const response = await fetch('{{ route("fingerprint.attendance.scan") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const result = await response.json();

                // Check if it was a silent 15-second timeout (no finger touched)
                if (!result.success && result.message && (
                    result.message.toLowerCase().includes('timeout') ||
                    result.message.toLowerCase().includes('waktu habis') ||
                    result.message.toLowerCase().includes('tidak ada sidik jari yang ditempelkan')
                )) {
                    // Silently continue the loop immediately
                    continue;
                }

                // A real scan occurred (success, not found, duplicate, etc.)
                isProcessingScan = true;
                renderResult(result);

                // Pause for 3.5 seconds so the user can see their status
                await new Promise(r => setTimeout(r, 3500));

                // Revert to standby and resume loop
                showState('standby');
                isProcessingScan = false;
            } catch (scanErr) {
                consecutiveErrors++;
                if (consecutiveErrors >= 2) {
                    updateReaderIndicator(false);
                    showState('disconnected');
                }
                await new Promise(r => setTimeout(r, 2000));
            }
        }
    }

    // Fullscreen Toggle Handler
    function toggleFullscreen() {
        const btn = document.getElementById('btn-fullscreen');
        const btnText = document.getElementById('fullscreen-text');

        if (!document.fullscreenElement &&
            !document.webkitFullscreenElement &&
            !document.mozFullScreenElement &&
            !document.msFullscreenElement) {
            
            // Enter Fullscreen
            const docEl = document.documentElement;
            if (docEl.requestFullscreen) {
                docEl.requestFullscreen();
            } else if (docEl.webkitRequestFullscreen) {
                docEl.webkitRequestFullscreen();
            } else if (docEl.mozRequestFullScreen) {
                docEl.mozRequestFullScreen();
            } else if (docEl.msRequestFullscreen) {
                docEl.msRequestFullscreen();
            } else {
                alert('Browser Anda tidak mendukung mode fullscreen.');
            }
        } else {
            // Exit Fullscreen
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.mozCancelFullScreen) {
                document.mozCancelFullScreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
        }
    }

    function onFullscreenChange() {
        const isFull = !!(document.fullscreenElement ||
                          document.webkitFullscreenElement ||
                          document.mozFullScreenElement ||
                          document.msFullscreenElement);

        const btnText = document.getElementById('fullscreen-text');

        if (isFull) {
            document.body.classList.add('fullscreen-terminal-active');
            if (btnText) btnText.innerText = '✖ Keluar Full Screen';
        } else {
            document.body.classList.remove('fullscreen-terminal-active');
            if (btnText) btnText.innerText = '⛶ Full Screen';
        }
    }

    // Attach Event Listeners on Page Load
    document.addEventListener('DOMContentLoaded', () => {
        updateClock();
        setInterval(updateClock, 1000);
        setInterval(updatePeriodAndStatus, 3000);

        // Fullscreen Change Listeners
        document.addEventListener('fullscreenchange', onFullscreenChange);
        document.addEventListener('webkitfullscreenchange', onFullscreenChange);
        document.addEventListener('mozfullscreenchange', onFullscreenChange);
        document.addEventListener('MSFullscreenChange', onFullscreenChange);

        // Start Continuous Standby Loop
        continuousStandbyLoop();
    });

    // Cleanup on window unload
    window.addEventListener('beforeunload', () => {
        isStandbyRunning = false;
        clearInterval(countdownInterval);
    });
</script>
@endsection
