@extends('layouts.app')

@section('title', 'Jadwal Tugas Guru')
@section('page_title', 'Jadwal Tugas Guru')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header / Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Jadwal Tugas Guru</h2>
            <p class="text-xs text-slate-400">Kelola penugasan harian guru untuk Mengajar dan Piket Sekolah.</p>
        </div>
        @can('teacher-schedule.create')
            <div>
                <a href="{{ route('teacher-schedules.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Tambah Jadwal Tugas
                </a>
            </div>
        @endcan
    </div>

    <!-- Flash Message -->
    @if (session('success'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/20 p-4 text-sm text-emerald-300 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- Daily Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($dailySummary as $dayNum => $summary)
            @if($dayNum <= 6)
                <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-4 backdrop-blur-sm shadow-lg hover:border-slate-700 transition">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2 mb-2.5">
                        <span class="font-bold text-xs uppercase tracking-wider text-slate-300">{{ $summary['day_name'] }}</span>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium {{ ($summary['teaching_count'] + $summary['duty_count']) > 0 ? 'bg-indigo-500/10 text-indigo-300 border border-indigo-500/20' : 'bg-slate-800 text-slate-400' }}">
                            {{ $summary['teaching_count'] + $summary['duty_count'] }} Tugas
                        </span>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex items-center justify-between text-slate-400">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Mengajar:
                            </span>
                            <span class="font-bold text-white">{{ $summary['teaching_count'] }} Guru</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-400">
                            <span class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Piket:
                            </span>
                            <span class="font-bold text-white">{{ $summary['duty_count'] }} Guru</span>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <!-- Table Container -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl overflow-hidden backdrop-blur-sm shadow-xl">
        <!-- Filter Bar -->
        <div class="p-4 sm:p-5 border-b border-slate-800">
            <form method="GET" action="{{ route('teacher-schedules.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Hari</label>
                    <select name="day_of_week" class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Semua Hari</option>
                        @foreach($workingDays as $wd)
                            <option value="{{ $wd->day_of_week }}" {{ request('day_of_week') == $wd->day_of_week ? 'selected' : '' }}>
                                {{ $wd->day_name }} {{ !$wd->is_active ? '(Non-Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Jenis Tugas</label>
                    <select name="type" class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Semua Jenis Tugas</option>
                        <option value="teaching" {{ request('type') === 'teaching' ? 'selected' : '' }}>Mengajar</option>
                        <option value="duty" {{ request('type') === 'duty' ? 'selected' : '' }}>Piket</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Status</label>
                    <select name="status" class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold rounded-xl transition cursor-pointer">
                        Filter
                    </button>
                    @if(request()->hasAny(['day_of_week', 'type', 'status', 'teacher_id']))
                        <a href="{{ route('teacher-schedules.index') }}" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-xl transition" title="Reset Filter">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/50 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">Hari</th>
                        <th class="py-3.5 px-4">Nama Guru / Pegawai</th>
                        <th class="py-3.5 px-4">Jenis Tugas</th>
                        <th class="py-3.5 px-4">Status</th>
                        @can('teacher-schedule.update')
                            <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($schedules as $schedule)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-4 px-4 sm:px-6 font-semibold text-white">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-800 text-slate-200 border border-slate-700">
                                    {{ $schedule->day_name }}
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-semibold text-white">{{ $schedule->teacher->name ?? '-' }}</div>
                                <div class="font-mono text-[11px] text-slate-400">NIP: {{ $schedule->teacher->nip ?? 'Non-NIP' }}</div>
                            </td>
                            <td class="py-4 px-4">
                                @if($schedule->type === 'teaching')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                        </svg>
                                        Mengajar
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-300 border border-emerald-500/20">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                        Piket
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                @if($schedule->status === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-500/10 text-emerald-400">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-800 text-slate-400">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            @can('teacher-schedule.update')
                                <td class="py-4 px-4 sm:px-6 text-right space-x-2">
                                    <a href="{{ route('teacher-schedules.edit', $schedule) }}" class="inline-flex items-center text-xs text-amber-400 hover:text-amber-300 font-medium">
                                        Edit
                                    </a>
                                    @can('teacher-schedule.delete')
                                        <form action="{{ route('teacher-schedules.destroy', $schedule) }}" method="POST" class="inline" onsubmit="return confirm('Hapus penugasan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-400 hover:text-rose-300 font-medium cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-500 text-sm">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="w-8 h-8 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <p class="font-medium text-slate-400">Belum ada data jadwal tugas guru.</p>
                                    @can('teacher-schedule.create')
                                        <a href="{{ route('teacher-schedules.create') }}" class="text-xs text-indigo-400 hover:text-indigo-300 font-semibold mt-1">
                                            + Tambah Jadwal Tugas Baru
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($schedules->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $schedules->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
