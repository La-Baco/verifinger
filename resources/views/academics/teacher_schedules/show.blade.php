@extends('layouts.app')

@section('title', 'Detail Jadwal Tugas Guru')
@section('page_title', 'Detail Jadwal Tugas Guru')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('teacher-schedules.index') }}" class="text-xs text-slate-400 hover:text-white transition">
                    &larr; Daftar Jadwal Tugas
                </a>
                <span class="text-slate-600">/</span>
                <span class="text-xs text-indigo-400 font-mono">{{ $teacherSchedule->day_name }}</span>
            </div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight mt-1">Penugasan {{ $teacherSchedule->teacher->name }}</h2>
        </div>
        <div class="flex items-center gap-2">
            @can('teacher-schedule.update')
                <a href="{{ route('teacher-schedules.edit', $teacherSchedule) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Edit Jadwal
                </a>
            @endcan

            @can('teacher-schedule.delete')
                <form action="{{ route('teacher-schedules.destroy', $teacherSchedule) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jadwal tugas ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-semibold border border-rose-500/20 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                        Hapus
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <!-- Detail Card -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 sm:p-8 backdrop-blur-sm shadow-xl space-y-6">
        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800 pb-3">
            Informasi Penugasan Guru
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
            <div>
                <span class="block text-xs text-slate-500">Nama Guru / Pegawai</span>
                <span class="text-base font-bold text-white mt-0.5 block">{{ $teacherSchedule->teacher->name }}</span>
            </div>

            <div>
                <span class="block text-xs text-slate-500">NIP</span>
                <span class="font-mono text-sm text-indigo-400 font-semibold mt-0.5 block">{{ $teacherSchedule->teacher->nip ?? 'Non-NIP' }}</span>
            </div>

            <div>
                <span class="block text-xs text-slate-500">Hari Penugasan</span>
                <span class="inline-flex items-center px-3 py-1 mt-1 rounded-xl text-xs font-bold bg-slate-800 text-slate-200 border border-slate-700">
                    {{ $teacherSchedule->day_name }}
                </span>
            </div>

            <div>
                <span class="block text-xs text-slate-500">Jenis Tugas</span>
                <span class="inline-flex items-center px-3 py-1 mt-1 rounded-xl text-xs font-bold {{ $teacherSchedule->type === 'teaching' ? 'bg-indigo-500/10 text-indigo-300 border border-indigo-500/20' : 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/20' }}">
                    {{ $teacherSchedule->type === 'teaching' ? 'Mengajar (Kegiatan Belajar Mengajar)' : 'Piket Sekolah (Pengawasan & Kedisiplinan)' }}
                </span>
            </div>

            <div>
                <span class="block text-xs text-slate-500">Status Tugas</span>
                <span class="inline-flex items-center px-2.5 py-0.5 mt-1 rounded text-xs font-semibold {{ $teacherSchedule->status === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' }}">
                    {{ $teacherSchedule->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div>
                <span class="block text-xs text-slate-500">Keterangan / Deskripsi</span>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">{{ $teacherSchedule->notes ?? 'Penugasan resmi presensi kehadiran guru.' }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
