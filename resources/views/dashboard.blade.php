@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Top Greeting Banner with Realtime Clock -->
    <div class="bg-gradient-to-r from-indigo-900/60 via-slate-900/80 to-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 backdrop-blur-md shadow-2xl relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                    {{ $user->isAdmin() ? 'Panel Administrator' : 'Panel Operasional Presensi' }}
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                    Selamat datang, {{ $user->name }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">
                    {{ $user->isAdmin() ? 'Pantau data master, presensi harian, dan konektivitas perangkat biometrik ZK4500.' : 'Lakukan presensi harian, pemantauan log kehadiran, dan uji sensor ZK4500.' }}
                </p>
            </div>

            <!-- Date and Realtime Clock Card -->
            <div class="bg-slate-950/70 border border-slate-800 rounded-2xl px-5 py-4 flex items-center gap-4 shrink-0 shadow-lg">
                <div class="w-11 h-11 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-indigo-400">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <div id="realtime-clock" class="font-mono text-xl sm:text-2xl font-bold text-white tracking-wider">--:--:--</div>
                    <div class="text-xs text-slate-400">{{ $todayDayName }}, {{ $todayDateFormatted }}</div>
                </div>
            </div>
        </div>
    </div>

    @if ($user->isAdmin())
        <!-- ============================================== -->
        <!-- ADMIN DASHBOARD CONTENT -->
        <!-- ============================================== -->

        <!-- Section 1: Data Master Counts -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3 px-1">Ringkasan Data Master</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- Siswa -->
                <a href="{{ route('students.index') }}" class="bg-slate-900/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 rounded-2xl p-5 backdrop-blur-sm shadow-xl transition group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Total Siswa Aktif</span>
                        <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white mt-2">{{ $totalStudents }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Data siswa terdaftar di sistem</div>
                </a>

                <!-- Guru -->
                <a href="{{ route('teachers.index') }}" class="bg-slate-900/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 rounded-2xl p-5 backdrop-blur-sm shadow-xl transition group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Total Guru & Pegawai</span>
                        <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white mt-2">{{ $totalTeachers }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Tenaga pendidik aktif</div>
                </a>

                <!-- Kelas -->
                <a href="{{ route('classes.index') }}" class="bg-slate-900/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 rounded-2xl p-5 backdrop-blur-sm shadow-xl transition group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Total Rombel Kelas</span>
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white mt-2">{{ $totalClasses }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Kelas aktif tahun ajaran berjalan</div>
                </a>
            </div>
        </div>

        <!-- Section 2: Presensi Hari Ini (Siswa & Guru Breakdown) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Siswa Presensi Breakdown -->
            <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 backdrop-blur-sm shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-white">Presensi Siswa Hari Ini</h3>
                    </div>
                    <a href="{{ route('operator.attendance.students') }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">
                        Kelola &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-emerald-400 font-semibold">Hadir Tepat Waktu</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $studentStats['present'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-amber-400 font-semibold">Terlambat</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $studentStats['late'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-blue-400 font-semibold">Sakit</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $studentStats['sick'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-purple-400 font-semibold">Izin</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $studentStats['permission'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-rose-400 font-semibold">Alfa (Tanpa Ket.)</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $studentStats['absent'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-slate-400 font-semibold">Belum Absen</span>
                        <span class="text-xl font-extrabold text-slate-300 mt-1 block font-mono">{{ $studentStats['unrecorded'] }}</span>
                    </div>
                </div>
            </div>

            <!-- Guru Presensi Breakdown -->
            <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 backdrop-blur-sm shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-white">Presensi Guru Hari Ini</h3>
                    </div>
                    <a href="{{ route('operator.attendance.teachers') }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">
                        Kelola &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-emerald-400 font-semibold">Hadir Tepat Waktu</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $teacherStats['present'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-amber-400 font-semibold">Terlambat</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $teacherStats['late'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-blue-400 font-semibold">Sakit</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $teacherStats['sick'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-purple-400 font-semibold">Izin</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $teacherStats['permission'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-rose-400 font-semibold">Alfa (Tanpa Ket.)</span>
                        <span class="text-xl font-extrabold text-white mt-1 block font-mono">{{ $teacherStats['absent'] }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <span class="block text-[11px] text-slate-400 font-semibold">Belum Absen</span>
                        <span class="text-xl font-extrabold text-slate-300 mt-1 block font-mono">{{ $teacherStats['unrecorded'] }}</span>
                    </div>
                </div>
            </div>
        </div>

    @else
        <!-- ============================================== -->
        <!-- OPERATOR DASHBOARD CONTENT -->
        <!-- ============================================== -->

        <!-- Section 1: Presensi Ringkas Hari Ini -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3 px-1">Presensi Hari Ini</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 backdrop-blur-sm shadow-xl">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-400">Total Hadir</span>
                        <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white mt-2 font-mono">{{ $combinedStats['present'] }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Siswa & Guru hadir tepat waktu</div>
                </div>

                <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 backdrop-blur-sm shadow-xl">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-amber-400">Total Terlambat</span>
                        <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white mt-2 font-mono">{{ $combinedStats['late'] }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Melebihi batas toleransi keterlambatan</div>
                </div>

                <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 backdrop-blur-sm shadow-xl">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-400">Belum Absen</span>
                        <span class="w-3 h-3 rounded-full bg-slate-600"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white mt-2 font-mono">{{ $combinedStats['unrecorded'] }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Belum tercatat kehadiran hari ini</div>
                </div>
            </div>
        </div>

        <!-- Section 2: Quick Action Buttons for Operator -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3 px-1">Aksi Cepat Operasional</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <a href="{{ route('fingerprint.attendance') }}" class="flex items-center gap-4 p-5 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white shadow-xl shadow-indigo-600/30 transition cursor-pointer group">
                    <div class="w-12 h-12 rounded-xl bg-white/10 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="font-bold text-sm">Absensi Live</div>
                        <div class="text-xs text-indigo-100 mt-0.5">Buka kiosk terminal scan</div>
                    </div>
                </a>

                <a href="{{ route('operator.attendance.students') }}" class="flex items-center gap-4 p-5 rounded-2xl bg-slate-900/80 hover:bg-slate-800/80 border border-slate-800 text-white shadow-xl transition cursor-pointer group">
                    <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="font-bold text-sm">Absensi Siswa</div>
                        <div class="text-xs text-slate-400 mt-0.5">Input izin / sakit manual</div>
                    </div>
                </a>

                <a href="{{ route('operator.attendance.teachers') }}" class="flex items-center gap-4 p-5 rounded-2xl bg-slate-900/80 hover:bg-slate-800/80 border border-slate-800 text-white shadow-xl transition cursor-pointer group">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="font-bold text-sm">Absensi Guru</div>
                        <div class="text-xs text-slate-400 mt-0.5">Input kehadiran jadwal guru</div>
                    </div>
                </a>
            </div>
        </div>

    @endif

    <!-- Section: Status Reader ZK4500 & Aktivitas Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Status Sensor ZK4500 Card (On-Demand) -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 backdrop-blur-sm shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-white">Sensor Biometrik ZK4500</h3>
                </div>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-400">USB 2.0</span>
            </div>

            <!-- Device Connection Indicator (On-Demand) -->
            <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div id="dash-device-indicator" class="w-3.5 h-3.5 rounded-full bg-slate-600"></div>
                    <div>
                        <div id="dash-device-text" class="text-xs font-bold text-slate-300">
                            Siap Digunakan (On-Demand)
                        </div>
                        <div class="text-[11px] text-slate-500">
                            Koneksi aktif otomatis saat presensi dibuka
                        </div>
                    </div>
                </div>
            </div>

            <!-- Device Details -->
            <div class="space-y-2.5 text-xs">
                <div class="flex items-center justify-between text-slate-400 py-1 border-b border-slate-800/50">
                    <span>Layanan Biometrik</span>
                    <span class="font-mono text-emerald-400 font-semibold">127.0.0.1:8088</span>
                </div>
                <div class="flex items-center justify-between text-slate-400 py-1 border-b border-slate-800/50">
                    <span>Mode Integrasi</span>
                    <span class="font-mono text-indigo-400 font-semibold">Lazy / On-Demand</span>
                </div>
                <div class="flex items-center justify-between text-slate-400 py-1">
                    <span>Alur Pemindaian</span>
                    <span class="font-mono text-slate-300">Absensi Live & Uji Sensor</span>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="pt-2 flex gap-2">
                <a href="{{ route('fingerprint.test') }}" class="flex-1 text-center py-2.5 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white border border-slate-700 transition cursor-pointer">
                    Uji Sensor
                </a>
                <button onclick="checkHardwareStatus()" id="btn-dash-check" class="py-2.5 px-3 rounded-xl bg-indigo-600/20 hover:bg-indigo-600/30 text-indigo-300 text-xs font-semibold border border-indigo-500/30 transition cursor-pointer">
                    Cek Status
                </button>
            </div>
        </div>

        <!-- Aktivitas Presensi Terbaru (5 - 10 records) -->
        <div class="lg:col-span-2 bg-slate-900/80 border border-slate-800 rounded-3xl p-6 backdrop-blur-sm shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white">Aktivitas Presensi Terbaru</h3>
                        <p class="text-[11px] text-slate-500">Log transaksi kehadiran hari ini</p>
                    </div>
                </div>
                <a href="{{ route('attendance.index') }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-800/80">
                        <tr>
                            <th class="py-2.5 px-3">Nama</th>
                            <th class="py-2.5 px-3">Tipe</th>
                            <th class="py-2.5 px-3">Waktu</th>
                            <th class="py-2.5 px-3">Metode</th>
                            <th class="py-2.5 px-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/50 font-medium">
                        @forelse ($recentActivities as $item)
                            @php
                                $person = $item->attendable;
                                $isStudent = ($item->attendable_type === \App\Models\Student::class);
                                $statusBadge = match($item->status) {
                                    'present' => ['Hadir', 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'],
                                    'late' => ['Terlambat', 'bg-amber-500/10 text-amber-400 border-amber-500/20'],
                                    'sick' => ['Sakit', 'bg-blue-500/10 text-blue-400 border-blue-500/20'],
                                    'permission' => ['Izin', 'bg-purple-500/10 text-purple-400 border-purple-500/20'],
                                    'absent' => ['Alfa', 'bg-rose-500/10 text-rose-400 border-rose-500/20'],
                                    default => [$item->status, 'bg-slate-800 text-slate-400 border-slate-700'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 px-3">
                                    <div class="font-bold text-white">{{ $person->name ?? 'Tidak Dikenal' }}</div>
                                    <div class="text-[10px] text-slate-500 font-mono">
                                        {{ $isStudent ? ($person->nis ?? '-') : ($person->nip ?? 'Non-NIP') }}
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold {{ $isStudent ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20' : 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' }}">
                                        {{ $isStudent ? 'Siswa' : 'Guru' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-mono">
                                    <span class="text-white">{{ $item->check_in ?? ($item->check_out ?? '-') }}</span>
                                    @if ($item->check_out && $item->check_in)
                                        <span class="text-slate-500"> / {{ $item->check_out }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <span class="text-[11px] text-slate-400">{{ $item->device ?? $item->source }}</span>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $statusBadge[1] }}">
                                        {{ $statusBadge[0] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 text-xs">
                                    Belum ada catatan presensi hari ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<script>
    // Realtime digital clock
    function updateClock() {
        const now = new Date();
        const hrs = String(now.getHours()).padStart(2, '0');
        const mins = String(now.getMinutes()).padStart(2, '0');
        const secs = String(now.getSeconds()).padStart(2, '0');
        const clockElem = document.getElementById('realtime-clock');
        if (clockElem) {
            clockElem.innerText = `${hrs}:${mins}:${secs}`;
        }
    }
    setInterval(updateClock, 1000);
    updateClock();

    async function checkHardwareStatus() {
        const btn = document.getElementById('btn-dash-check');
        const indicator = document.getElementById('dash-device-indicator');
        const text = document.getElementById('dash-device-text');

        if (btn) btn.innerText = 'Mengecek...';
        if (indicator) indicator.className = 'w-3.5 h-3.5 rounded-full bg-amber-400 animate-ping';
        if (text) text.innerText = 'Menghubungi hardware...';

        try {
            const resp = await fetch('{{ route("fingerprint.status") }}');
            const data = await resp.json();

            if (data.connected) {
                if (indicator) indicator.className = 'w-3.5 h-3.5 rounded-full bg-emerald-500 shadow-lg shadow-emerald-500/50';
                if (text) {
                    text.className = 'text-xs font-bold text-emerald-400';
                    text.innerText = 'ZK4500 Online (' + (data.device_count || 1) + ' Unit)';
                }
            } else {
                if (indicator) indicator.className = 'w-3.5 h-3.5 rounded-full bg-rose-500 shadow-lg shadow-rose-500/50';
                if (text) {
                    text.className = 'text-xs font-bold text-rose-400';
                    text.innerText = 'ZK4500 Offline / Belum Ditancapkan';
                }
            }
        } catch (e) {
            if (indicator) indicator.className = 'w-3.5 h-3.5 rounded-full bg-rose-500';
            if (text) {
                text.className = 'text-xs font-bold text-rose-400';
                text.innerText = 'Layanan Biometrik Offline';
            }
        } finally {
            if (btn) btn.innerText = 'Cek Status';
        }
    }
</script>
@endsection
