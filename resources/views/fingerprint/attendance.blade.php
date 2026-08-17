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
                    <span id="reader-status-text">{{ !empty($deviceStatus['connected']) ? 'ZK4500 ONLINE' : 'ZK4500 OFFLINE' }}</span>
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

    <!-- Center Hero Terminal Area (Standby, Disconnected, Result) -->
    <div id="hero-card" class="bg-slate-900/90 border border-slate-800 rounded-3xl p-8 sm:p-12 backdrop-blur-xl shadow-2xl flex flex-col items-center justify-center text-center relative overflow-hidden min-h-[440px] transition-all duration-300">
        
        <!-- ================= STATE 1: STANDBY (ZK4500 ONLINE & READY) ================= -->
        <div id="view-standby" class="{{ !empty($deviceStatus['connected']) ? 'flex' : 'hidden' }} flex-col items-center justify-center space-y-6 w-full max-w-xl transition-all duration-300">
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
                    <span id="standby-status-pill-text">● ZK4500 ONLINE</span>
                </div>
                <h3 class="text-2xl sm:text-4xl font-black text-white tracking-wide uppercase">
                    SILAKAN SCAN SIDIK JARI
                </h3>
                <p id="standby-subtext" class="text-xs sm:text-sm text-slate-400 font-medium">
                    {{ $periodInfo['sublabel'] ?? 'Silakan tempelkan jari pada sensor ZK4500...' }}
                </p>
            </div>
        </div>

        <!-- ================= STATE 2: OFFLINE / CONNECTING ================= -->
        <div id="view-disconnected" class="{{ !empty($deviceStatus['connected']) ? 'hidden' : 'flex' }} flex-col items-center justify-center space-y-6 w-full max-w-xl transition-all duration-300">
            <div class="w-32 h-32 rounded-3xl bg-rose-950/40 border-2 border-rose-500/60 flex items-center justify-center shadow-2xl shadow-rose-500/20">
                <svg class="w-16 h-16 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 4.243a9 9 0 01-2.828-5.657m0 0l2.828 2.829m-2.828-2.829L3 3m6.343 6.343a5 5 0 012.829-1.415"></path>
                </svg>
            </div>
            <div class="space-y-2">
                <div id="disconnected-status-pill" class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold font-mono bg-rose-500/20 text-rose-300 border border-rose-500/40">
                    <span id="disconnected-status-dot" class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span id="disconnected-status-pill-text">● ZK4500 OFFLINE</span>
                </div>
                <h3 id="disconnected-title" class="text-xl sm:text-2xl font-bold text-white">
                    Scanner ZK4500 Belum Terdeteksi
                </h3>
                <p id="disconnected-subtext" class="text-xs sm:text-sm text-slate-400 max-w-md mx-auto">
                    Hubungkan ZK4500 untuk memulai absensi. Terminal akan otomatis aktif dan standby saat sensor terhubung.
                </p>
            </div>
            <div class="pt-2">
                <button type="button" onclick="reconnectDevice()" id="btn-terminal-reconnect"
                    class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-lg shadow-indigo-600/30 transition cursor-pointer inline-flex items-center gap-2">
                    <svg id="reconnect-icon" class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span id="reconnect-btn-text">Cek Ulang Koneksi Sensor</span>
                </button>
            </div>
        </div>

        <!-- ================= STATE 3: RESULT DISPLAY (DYNAMIC PROCESSING) ================= -->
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
    /**
     * Absensi Live Finite State Machine
     * States: OFFLINE | CONNECTING | READY | SCANNING | PROCESSING | ERROR
     */
    const STATES = {
        OFFLINE: 'OFFLINE',
        CONNECTING: 'CONNECTING',
        READY: 'READY',
        SCANNING: 'SCANNING',
        PROCESSING: 'PROCESSING',
        ERROR: 'ERROR'
    };

    // State Variables
    let currentState = '{{ !empty($deviceStatus["connected"]) ? "READY" : "OFFLINE" }}';
    let isScanning = false;           // Mutex lock preventing concurrent / multiple / fast scan requests
    let isProcessing = false;         // Mutex lock preventing scan while displaying result countdown
    let countdownInterval = null;     // Countdown interval for result card
    let statusPollingTimer = null;    // Periodic reader status check timer
    let periodUpdateTimer = null;     // Periodic attendance period check timer
    let isTerminated = false;         // Set on page unload to prevent orphaned async callbacks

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

    // Refresh Active Period Info (Independent from Fingerprint Scanner)
    async function updatePeriod() {
        if (isTerminated) return;
        try {
            const periodRes = await fetch('{{ route("fingerprint.attendance.current-period") }}', {
                headers: { 'Accept': 'application/json' }
            });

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
        } catch (err) {
            console.error('Period check error:', err);
        }
    }

    /**
     * Apply State Machine Transitions and update UI elements accordingly
     */
    function applyState(state) {
        currentState = state;

        const badge = document.getElementById('reader-status-badge');
        const dot = document.getElementById('reader-dot');
        const text = document.getElementById('reader-status-text');

        const standbyView = document.getElementById('view-standby');
        const disconnectedView = document.getElementById('view-disconnected');
        const resultView = document.getElementById('view-result');

        const discPill = document.getElementById('disconnected-status-pill');
        const discDot = document.getElementById('disconnected-status-dot');
        const discPillText = document.getElementById('disconnected-status-pill-text');
        const discTitle = document.getElementById('disconnected-title');
        const discSubtext = document.getElementById('disconnected-subtext');

        // Hide all hero view panels first
        if (standbyView) {
            standbyView.classList.add('hidden');
            standbyView.classList.remove('flex');
        }
        if (disconnectedView) {
            disconnectedView.classList.add('hidden');
            disconnectedView.classList.remove('flex');
        }
        if (resultView) {
            resultView.classList.add('hidden');
            resultView.classList.remove('flex');
        }

        switch (state) {
            case STATES.OFFLINE:
                if (badge) badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-rose-500/15 text-rose-300 border-rose-500/30';
                if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
                if (text) text.innerText = 'ZK4500 OFFLINE';

                if (discPill) discPill.className = 'inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold font-mono bg-rose-500/20 text-rose-300 border border-rose-500/40';
                if (discDot) discDot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
                if (discPillText) discPillText.innerText = '● ZK4500 OFFLINE';
                if (discTitle) discTitle.innerText = 'Scanner ZK4500 Belum Terdeteksi';
                if (discSubtext) discSubtext.innerText = 'Hubungkan ZK4500 untuk memulai absensi. Terminal akan otomatis aktif saat sensor terhubung.';

                if (disconnectedView) {
                    disconnectedView.classList.remove('hidden');
                    disconnectedView.classList.add('flex');
                }
                break;

            case STATES.CONNECTING:
                if (badge) badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-amber-500/15 text-amber-300 border-amber-500/30';
                if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse';
                if (text) text.innerText = 'MENGHUBUNGKAN...';

                if (discPill) discPill.className = 'inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold font-mono bg-amber-500/20 text-amber-300 border border-amber-500/40';
                if (discDot) discDot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse';
                if (discPillText) discPillText.innerText = '⏳ MENGHUBUNGKAN ZK4500...';
                if (discTitle) discTitle.innerText = 'Menghubungkan Scanner ZK4500...';
                if (discSubtext) discSubtext.innerText = 'Sedang mendeteksi port USB scanner ZK4500...';

                if (disconnectedView) {
                    disconnectedView.classList.remove('hidden');
                    disconnectedView.classList.add('flex');
                }
                break;

            case STATES.READY:
                if (badge) badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
                if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse';
                if (text) text.innerText = 'ZK4500 ONLINE';

                if (standbyView) {
                    standbyView.classList.remove('hidden');
                    standbyView.classList.add('flex');
                }
                break;

            case STATES.SCANNING:
                if (badge) badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-emerald-500/20 text-emerald-300 border-emerald-500/40 shadow-emerald-500/10';
                if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping';
                if (text) text.innerText = 'ZK4500 SCANNING';

                if (standbyView) {
                    standbyView.classList.remove('hidden');
                    standbyView.classList.add('flex');
                }
                break;

            case STATES.PROCESSING:
                if (badge) badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-indigo-500/15 text-indigo-300 border-indigo-500/30';
                if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-indigo-400 animate-pulse';
                if (text) text.innerText = 'MEMPROSES...';

                if (resultView) {
                    resultView.classList.remove('hidden');
                    resultView.classList.add('flex');
                }
                break;

            case STATES.ERROR:
                if (badge) badge.className = 'inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold font-mono border bg-rose-500/15 text-rose-300 border-rose-500/30';
                if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
                if (text) text.innerText = 'ZK4500 ERROR';

                if (discPill) discPill.className = 'inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold font-mono bg-rose-500/20 text-rose-300 border border-rose-500/40';
                if (discDot) discDot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
                if (discPillText) discPillText.innerText = '⚠ GAGAL KONEKSI';
                if (discTitle) discTitle.innerText = 'Layanan Biometrik Tidak Merespons';
                if (discSubtext) discSubtext.innerText = 'Pastikan perangkat ZK4500 terhubung dan Biometric Service sedang aktif.';

                if (disconnectedView) {
                    disconnectedView.classList.remove('hidden');
                    disconnectedView.classList.add('flex');
                }
                break;
        }
    }

    let sessionPollTimer = null;
    let isPolling = false;

    /**
     * Check Reader Hardware Status (Lightweight polling source of truth)
     */
    async function checkReaderStatus() {
        if (isTerminated) return;

        try {
            const res = await fetch('{{ route("fingerprint.attendance.reader-status") }}', {
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }

            const data = await res.json();
            const isConnected = !!(data && data.connected);

            if (isConnected) {
                if (currentState === STATES.OFFLINE || currentState === STATES.CONNECTING || currentState === STATES.ERROR) {
                    initializeReaderSession();
                }
            } else {
                if (currentState !== STATES.OFFLINE && currentState !== STATES.CONNECTING) {
                    applyState(STATES.OFFLINE);
                }
            }
        } catch (err) {
            if (currentState !== STATES.OFFLINE && currentState !== STATES.CONNECTING) {
                applyState(STATES.OFFLINE);
            }
        }
    }

    /**
     * Poll Session Event from background persistent listening worker
     */
    async function pollSessionEvent() {
        if (isTerminated || isProcessing || isPolling) return;
        if (currentState !== STATES.READY && currentState !== STATES.SCANNING) return;

        isPolling = true;

        try {
            const res = await fetch('{{ route("fingerprint.attendance.session.poll") }}', {
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) throw new Error('HTTP ' + res.status);

            const data = await res.json();

            // Case 1: Active waiting for finger (Normal standby)
            if (data.has_event === false) {
                if (currentState !== STATES.READY) {
                    applyState(STATES.READY);
                }
                return;
            }

            // Case 2: Fingerprint event captured by hardware listener!
            isProcessing = true;
            applyState(STATES.PROCESSING);
            renderResult(data);

            // Display result for 1.5s then return to STANDBY
            setTimeout(() => {
                isProcessing = false;
                if (currentState === STATES.PROCESSING) {
                    applyState(STATES.READY);
                }
            }, 1500);

        } catch (err) {
            console.error('Session poll error:', err);
        } finally {
            isPolling = false;
        }
    }

    /**
     * Manual Reconnect Handler
     */
    async function reconnectDevice() {
        const btn = document.getElementById('btn-terminal-reconnect');
        const btnText = document.getElementById('reconnect-btn-text');
        const icon = document.getElementById('reconnect-icon');

        if (btn) btn.disabled = true;
        if (btnText) btnText.innerText = 'Menghubungkan...';
        if (icon) icon.classList.add('animate-spin');

        applyState(STATES.CONNECTING);

        try {
            await initializeReaderSession();
        } finally {
            if (btn) btn.disabled = false;
            if (btnText) btnText.innerText = 'Hubungkan Ulang USB';
            if (icon) icon.classList.remove('animate-spin');
        }
    }

    // Prepend a new scan entry to the "Aktivitas Terakhir" feed
    function addActivityItem(item) {
        const feed = document.getElementById('activity-feed');
        const emptyMsg = document.getElementById('empty-activity-msg');
        if (emptyMsg) emptyMsg.remove();
        if (!feed) return;

        const el = document.createElement('div');
        el.className = 'p-3 rounded-2xl bg-slate-950/70 border border-slate-800/80 flex items-center justify-between gap-3 text-xs shadow-md transition-all';
        el.innerHTML = `
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-indigo-600/20 text-indigo-400 flex items-center justify-center font-bold text-xs shrink-0">
                    ${item.name.charAt(0).toUpperCase()}
                </div>
                <div class="min-w-0">
                    <p class="font-bold text-white truncate text-xs">${item.name}</p>
                    <p class="text-[10px] text-slate-400 font-mono truncate">${item.identifier} ${item.class ? '• ' + item.class : ''}</p>
                </div>
            </div>
            <div class="text-right shrink-0">
                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-extrabold uppercase ${item.pillClass}">
                    ${item.status}
                </span>
                <span class="text-[10px] font-mono text-slate-400 block mt-0.5">${item.time}</span>
            </div>
        `;

        feed.insertBefore(el, feed.firstChild);

        // Keep maximum 10 recent items
        while (feed.children.length > 10) {
            feed.removeChild(feed.lastChild);
        }
    }

    // Render Full Scan Result Card
    function renderResult(data) {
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

        if (avatar) avatar.innerText = name.charAt(0).toUpperCase();
        if (personName) personName.innerText = name;
        if (rolePill) rolePill.innerText = role;
        if (classPill) classPill.innerText = className;
        if (identifier) identifier.innerText = data.identifier || '-';
        if (timeText) timeText.innerText = timeStr;
        if (scoreText) scoreText.innerText = scoreStr;

        if (infoBox) infoBox.classList.add('hidden');

        let activityPillClass = 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
        let activityStatus = 'Hadir';

        if (data.success) {
            if (data.action === 'checked_in') {
                if (data.attendance_status === 'late' || data.status === 'late') {
                    // Terlambat
                    badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-amber-500/20 border-amber-500/40 text-amber-300 flex items-center justify-center gap-3 shadow-xl';
                    badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-500/30 text-amber-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                    badgeIcon.innerText = '⚠';
                    badgeTitle.innerText = 'ABSENSI TERCATAT (TERLAMBAT)';
                    statusText.innerText = 'TERLAMBAT';
                    statusText.className = 'text-base sm:text-lg font-black text-amber-400 block mt-0.5 font-mono';
                    activityPillClass = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
                    activityStatus = 'Terlambat';
                } else {
                    // Hadir Tepat Waktu
                    badgeHeader.className = 'w-full p-4 sm:p-5 rounded-2xl border bg-emerald-500/20 border-emerald-500/40 text-emerald-300 flex items-center justify-center gap-3 shadow-xl';
                    badgeIcon.className = 'w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-emerald-500/30 text-emerald-300 flex items-center justify-center text-xl sm:text-2xl font-black shrink-0';
                    badgeIcon.innerText = '✓';
                    badgeTitle.innerText = 'ABSENSI MASUK BERHASIL';
                    statusText.innerText = 'HADIR';
                    statusText.className = 'text-base sm:text-lg font-black text-emerald-400 block mt-0.5 font-mono';
                    activityPillClass = 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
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
                activityPillClass = 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
                activityStatus = 'Pulang';
            }
        } else {
            // Unsuccessful Scans / Warnings / Unrecognized
            if (data.action === 'fingerprint_not_found' || data.status === 'fingerprint_not_found') {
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
                activityPillClass = 'bg-rose-500/20 text-rose-300 border border-rose-500/30';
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
                activityPillClass = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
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
                activityPillClass = 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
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
                activityPillClass = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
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
                activityPillClass = 'bg-rose-500/20 text-rose-300 border border-rose-500/30';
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
                activityPillClass = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
                activityStatus = 'Perhatian';
            }
        }

        // Add to recent activity feed
        addActivityItem({
            name: name,
            identifier: className,
            class: (role === 'Siswa' ? className : ''),
            status: activityStatus,
            time: (data.time || new Date().toLocaleTimeString('id-ID')),
            pillClass: activityPillClass
        });

        // 1.5-second countdown to return back to standby
        let secondsLeft = 1;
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

    /**
     * Complete lifecycle reader initialization on entry
     */
    async function initializeReaderSession() {
        if (isTerminated) return;

        applyState(STATES.CONNECTING);

        try {
            const res = await fetch('{{ route("fingerprint.attendance.session.start") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });

            if (!res.ok) throw new Error('HTTP ' + res.status);

            const data = await res.json();
            const isListening = !!(data && (data.success || data.status === 'listening'));

            if (isListening) {
                applyState(STATES.READY);
                if (sessionPollTimer) clearInterval(sessionPollTimer);
                sessionPollTimer = setInterval(pollSessionEvent, 600);
            } else {
                applyState(STATES.OFFLINE);
            }
        } catch (err) {
            console.error('Reader initialization error:', err);
            applyState(STATES.OFFLINE);
        }
    }

    /**
     * Release and close reader device on kiosk exit
     */
    function closeReaderSession() {
        isTerminated = true;
        if (sessionPollTimer) clearInterval(sessionPollTimer);
        clearInterval(countdownInterval);
        clearInterval(statusPollingTimer);
        clearInterval(periodUpdateTimer);

        try {
            fetch('{{ route("fingerprint.attendance.session.stop") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                keepalive: true
            }).catch(() => {});
        } catch (e) {}
    }

    // Initialization on DOM ready
    document.addEventListener('DOMContentLoaded', () => {
        updateClock();
        setInterval(updateClock, 1000);

        updatePeriod();
        periodUpdateTimer = setInterval(updatePeriod, 10000);

        // Fullscreen Change Listeners
        document.addEventListener('fullscreenchange', onFullscreenChange);
        document.addEventListener('webkitfullscreenchange', onFullscreenChange);
        document.addEventListener('mozfullscreenchange', onFullscreenChange);
        document.addEventListener('MSFullscreenChange', onFullscreenChange);

        // Start periodic reader-status polling (Lightweight source of truth every 2.5s)
        statusPollingTimer = setInterval(checkReaderStatus, 2500);

        // Run full ZK4500 lifecycle connection on kiosk entry
        initializeReaderSession();
    });

    // Cleanup on window unload / page navigation
    window.addEventListener('beforeunload', closeReaderSession);
    window.addEventListener('pagehide', closeReaderSession);
</script>
@endsection
