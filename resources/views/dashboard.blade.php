@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Welcome Card -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-900/60 via-slate-900 to-slate-900 border border-indigo-500/20 p-6 md:p-8 shadow-xl">
        <div class="absolute -right-10 -bottom-10 w-60 h-60 bg-indigo-500/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="relative z-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 mb-3">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                Sistem Aktif & Terintegrasi
            </span>
            <h2 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight">Selamat Datang, {{ auth()->user()->name }}!</h2>
            <p class="mt-2 text-slate-300 text-sm md:text-base max-w-2xl leading-relaxed">
                Sistem Presensi ZKTeco ZK4500 terhubung dengan modul Jadwal Tugas Guru (Mengajar & Piket).
            </p>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 backdrop-blur-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Siswa Aktif</span>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-extrabold text-white">{{ $totalStudents }}</div>
                <span class="text-xs text-indigo-400 font-semibold">Siswa</span>
            </div>
        </div>

        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 backdrop-blur-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Guru Aktif</span>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-extrabold text-white">{{ $totalTeachers }}</div>
                <span class="text-xs text-emerald-400 font-semibold">Guru</span>
            </div>
        </div>

        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 backdrop-blur-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Rombel Kelas</span>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-extrabold text-white">{{ $totalClasses }}</div>
                <span class="text-xs text-cyan-400 font-semibold">Kelas</span>
            </div>
        </div>

        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 backdrop-blur-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Jadwal Tugas Aktif</span>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-extrabold text-white">{{ $totalSchedules }}</div>
                <span class="text-xs text-violet-400 font-semibold">Tugas</span>
            </div>
        </div>
    </div>

    <!-- Today Schedules Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Guru Mengajar Hari Ini -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white">Guru Mengajar Hari Ini ({{ $todayDayName }})</h3>
                        <p class="text-[11px] text-slate-400">{{ $todayTeachingTeachers->count() }} guru bertugas</p>
                    </div>
                </div>
                <a href="{{ route('teacher-schedules.index', ['day_of_week' => \Carbon\Carbon::now()->dayOfWeekIso, 'type' => 'teaching']) }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold">
                    Kelola Jadwal &rarr;
                </a>
            </div>

            <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                @forelse ($todayTeachingTeachers as $ts)
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80 flex items-center justify-between">
                        <div class="space-y-0.5">
                            <p class="text-xs font-bold text-white">{{ $ts->teacher->name }}</p>
                            <p class="text-[11px] text-slate-400 font-mono">NIP: {{ $ts->teacher->nip ?? 'Non-NIP' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                            Mengajar
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">
                        Tidak ada guru bertugas mengajar pada hari {{ $todayDayName }}.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Guru Piket Hari Ini -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white">Guru Piket Hari Ini ({{ $todayDayName }})</h3>
                        <p class="text-[11px] text-slate-400">{{ $todayDutyTeachers->count() }} guru piket bertugas</p>
                    </div>
                </div>
                <a href="{{ route('teacher-schedules.index', ['day_of_week' => \Carbon\Carbon::now()->dayOfWeekIso, 'type' => 'duty']) }}" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold">
                    Kelola Jadwal &rarr;
                </a>
            </div>

            <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                @forelse ($todayDutyTeachers as $dt)
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80 flex items-center justify-between">
                        <div class="space-y-0.5">
                            <p class="text-xs font-bold text-white">{{ $dt->teacher->name }}</p>
                            <p class="text-[11px] text-slate-400 font-mono">NIP: {{ $dt->teacher->nip ?? 'Non-NIP' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-500/10 text-emerald-300 border border-emerald-500/20">
                            Piket
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">
                        Tidak ada guru piket terjadwal pada hari {{ $todayDayName }}.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
