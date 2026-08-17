@extends('layouts.app')

@section('title', 'Detail Kelas - ' . $class->full_name)
@section('page_title', 'Detail Data Kelas')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('classes.index') }}" class="text-xs text-slate-400 hover:text-white transition">
                    &larr; Daftar Kelas
                </a>
                <span class="text-slate-600">/</span>
                <span class="text-xs text-indigo-400 font-mono">Tingkat {{ $class->grade }}</span>
            </div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight mt-1">{{ $class->full_name }}</h2>
        </div>
        <div class="flex items-center gap-2">
            @can('class.update')
                <a href="{{ route('classes.edit', $class) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Edit Data
                </a>
            @endcan

            @can('class.delete')
                <form action="{{ route('classes.destroy', $class) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kelas ini? Siswa di kelas ini tidak akan terhapus.');">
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

    <!-- Class Details & Student List -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Class Meta -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800 pb-3">
                Informasi Rombel
            </h3>

            <div class="space-y-3 text-sm">
                <div>
                    <span class="block text-xs text-slate-500">Nama Lengkap Kelas</span>
                    <span class="text-base font-bold text-white">{{ $class->full_name }}</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500">Tingkat Pendidikan</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 mt-0.5 rounded text-xs font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 font-mono">
                        Kelas {{ $class->grade }}
                    </span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500">Tahun Ajaran</span>
                    <span class="text-sm font-mono text-slate-300">{{ $class->academic_year }}</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500">Jumlah Siswa Terdaftar</span>
                    <span class="text-base font-bold text-emerald-400 font-mono">{{ $class->students->count() }} Siswa</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500">Status Kelas</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 mt-0.5 rounded text-xs font-semibold {{ $class->status === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' }}">
                        {{ $class->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Student Roster Table -->
        <div class="lg:col-span-2 bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400">
                        Daftar Anggota Siswa
                    </h3>
                    <p class="text-xs text-slate-500">Siswa yang terdaftar dalam rombel {{ $class->full_name }}</p>
                </div>
                <span class="text-xs font-mono px-2.5 py-1 rounded bg-indigo-950/60 text-indigo-300 border border-indigo-500/30 font-bold">
                    {{ $class->students->count() }} Anggota
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-800/80">
                        <tr>
                            <th class="py-2.5 px-3">NIS</th>
                            <th class="py-2.5 px-3">Nama Siswa</th>
                            <th class="py-2.5 px-3">Gender</th>
                            <th class="py-2.5 px-3 text-center">Sidik Jari</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/50 font-medium">
                        @forelse ($class->students as $student)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 px-3 font-mono font-semibold text-indigo-400">
                                    {{ $student->nis }}
                                </td>
                                <td class="py-3 px-3 font-bold text-white">
                                    <a href="{{ route('students.show', $student) }}" class="hover:text-indigo-400 transition">
                                        {{ $student->name }}
                                    </a>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] {{ $student->gender == 'L' ? 'bg-blue-500/10 text-blue-400' : 'bg-pink-500/10 text-pink-400' }}">
                                        {{ $student->gender == 'L' ? 'L' : 'P' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if ($student->fingerprints_count > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                            {{ $student->fingerprints_count }} Jari
                                        </span>
                                    @else
                                        <span class="text-[10px] text-slate-500">Belum Ada</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <a href="{{ route('students.show', $student) }}" title="Lihat Detail Siswa"
                                        class="p-1.5 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition inline-flex">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 text-xs">
                                    Belum ada siswa yang ditempatkan di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
