@extends('layouts.app')

@section('title', 'Master Hari Libur')
@section('page_title', 'Pengaturan Hari Libur')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Daftar Hari Libur Sekolah</h2>
            <p class="text-xs text-slate-400">
                @can('holiday.create')
                    Atur hari libur nasional atau khusus sekolah di mana sistem absensi ditiadakan.
                @else
                    Daftar hari libur nasional atau khusus sekolah (Mode Baca Operator).
                @endcan
            </p>
        </div>
        @can('holiday.create')
            <a href="{{ route('settings.holidays.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Tambah Hari Libur
            </a>
        @endcan
    </div>

    <!-- Flash Message -->
    @if (session('success'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/20 p-4 text-sm text-emerald-300 flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Table Container -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl overflow-hidden backdrop-blur-sm shadow-xl">
        <!-- Filter Bar -->
        <div class="p-5 border-b border-slate-800">
            <form method="GET" action="{{ route('settings.holidays.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama hari libur atau keterangan..."
                        class="w-full px-4 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>
                <div class="flex gap-2">
                    <input type="number" name="year" value="{{ $year }}" placeholder="Tahun (Contoh: 2026)" min="2020" max="2050"
                        class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold transition cursor-pointer">
                        Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/50 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">Tanggal</th>
                        <th class="py-3.5 px-4">Nama Hari Libur</th>
                        <th class="py-3.5 px-4">Keterangan</th>
                        <th class="py-3.5 px-4">Status</th>
                        @can('holiday.update')
                            <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse ($holidays as $holiday)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-4 px-4 sm:px-6 font-mono text-xs font-bold text-indigo-400 whitespace-nowrap">
                                @if($holiday->is_range)
                                    <div>{{ $holiday->formatted_range }}</div>
                                    <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded text-[10px] font-bold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 font-sans">
                                        {{ $holiday->total_days }} Hari
                                    </span>
                                @else
                                    {{ $holiday->date->translatedFormat('d F Y') }}
                                    <span class="block text-[11px] text-slate-500 font-sans font-normal">{{ $holiday->date->translatedFormat('l') }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-bold text-white">
                                {{ $holiday->name }}
                            </td>
                            <td class="py-4 px-4 text-xs text-slate-400">
                                {{ $holiday->description ?? '-' }}
                            </td>
                            <td class="py-4 px-4">
                                @can('holiday.update')
                                    <form action="{{ route('settings.holidays.toggle', $holiday) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="cursor-pointer" title="Klik untuk ubah status">
                                            @if ($holiday->is_active)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 hover:bg-emerald-500/20 transition">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Libur Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-800 text-slate-400 border border-slate-700 hover:bg-slate-700 transition">
                                                    Nonaktif (Hari Sekolah)
                                                </span>
                                            @endif
                                        </button>
                                    </form>
                                @else
                                    @if ($holiday->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Libur Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-800 text-slate-400 border border-slate-700">
                                            Nonaktif
                                        </span>
                                    @endif
                                @endcan
                            </td>
                            @can('holiday.update')
                                <td class="py-4 px-4 sm:px-6 text-right space-x-2">
                                    <a href="{{ route('settings.holidays.edit', $holiday) }}" class="inline-flex p-1.5 text-slate-400 hover:text-amber-400 hover:bg-slate-800/60 rounded-lg transition" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>
                                    <form action="{{ route('settings.holidays.destroy', $holiday) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus hari libur ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-slate-800/60 rounded-lg transition cursor-pointer" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-500 text-sm">
                                Tidak ada data hari libur pada tahun {{ $year }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($holidays->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $holidays->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
