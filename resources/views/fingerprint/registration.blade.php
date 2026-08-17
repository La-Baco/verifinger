@extends('layouts.app')

@section('title', 'Registrasi Sidik Jari')
@section('page_title', 'Hub Perekaman Sidik Jari ZK4500')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Hub Registrasi Sidik Jari</h2>
            <p class="text-xs text-slate-400">Pilih Siswa atau Guru untuk mendaftarkan template biometrik pada scanner ZKTeco ZK4500.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('fingerprint.test') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-300 border border-slate-700 transition cursor-pointer">
                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                </svg>
                Uji Sensor Reader
            </a>
        </div>
    </div>

    <!-- Type Switcher Tabs -->
    <div class="flex border-b border-slate-800 gap-2">
        <a href="{{ route('fingerprint.registration', ['type' => 'student']) }}"
            class="px-5 py-2.5 text-xs font-bold border-b-2 transition flex items-center gap-2 {{ $type === 'student' ? 'border-indigo-500 text-white bg-indigo-500/10 rounded-t-xl' : 'border-transparent text-slate-400 hover:text-slate-200' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            <span>Daftar Siswa</span>
        </a>
        <a href="{{ route('fingerprint.registration', ['type' => 'teacher']) }}"
            class="px-5 py-2.5 text-xs font-bold border-b-2 transition flex items-center gap-2 {{ $type === 'teacher' ? 'border-indigo-500 text-white bg-indigo-500/10 rounded-t-xl' : 'border-transparent text-slate-400 hover:text-slate-200' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
            </svg>
            <span>Daftar Guru & Pegawai</span>
        </a>
    </div>

    <!-- Table Container -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl overflow-hidden backdrop-blur-sm shadow-xl">
        <!-- Search & Filter Bar -->
        <div class="p-4 sm:p-5 border-b border-slate-800">
            <form method="GET" action="{{ route('fingerprint.registration') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="hidden" name="type" value="{{ $type }}">

                <div>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau {{ $type === 'student' ? 'NIS' : 'NIP' }}..."
                        class="w-full px-4 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>

                @if ($type === 'student')
                    <div>
                        <select name="class_id" onchange="this.form.submit()"
                            class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <option value="">Semua Kelas</option>
                            @foreach ($classes as $c)
                                <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>
                                    {{ $c->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div></div>
                @endif

                <div class="flex items-center justify-between sm:justify-end gap-3">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        Filter
                    </button>
                    <div class="text-xs text-slate-400">
                        Total: <span class="font-bold text-white">{{ $records->total() }}</span> {{ $type === 'student' ? 'siswa' : 'guru' }}
                    </div>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/50 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">{{ $type === 'student' ? 'NIS' : 'NIP' }}</th>
                        <th class="py-3.5 px-4">Nama Lengkap</th>
                        @if ($type === 'student')
                            <th class="py-3.5 px-4">Kelas</th>
                        @endif
                        <th class="py-3.5 px-4 text-center">Status Sidik Jari</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @forelse ($records as $item)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-4 px-4 sm:px-6 font-mono text-xs font-semibold text-indigo-400">
                                {{ $type === 'student' ? $item->nis : ($item->nip ?? 'Non-NIP') }}
                            </td>
                            <td class="py-4 px-4 font-semibold text-white">
                                {{ $item->name }}
                            </td>
                            @if ($type === 'student')
                                <td class="py-4 px-4">
                                    @if ($item->schoolClass)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                                            {{ $item->schoolClass->full_name }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-500 italic">Belum Ada Kelas</span>
                                    @endif
                                </td>
                            @endif
                            <td class="py-4 px-4 text-center">
                                @if ($item->fingerprints_count > 0)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        {{ $item->fingerprints_count }} Jari Terdaftar
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                        Belum Ada Jari
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 sm:px-6 text-right">
                                <a href="{{ route('fingerprint.enroll', ['type' => $type, 'id' => $item->id]) }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-md shadow-indigo-600/30 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                                    </svg>
                                    <span>Perekaman Sidik Jari</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500 text-sm">
                                Tidak ada data ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $records->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
