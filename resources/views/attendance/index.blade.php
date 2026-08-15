@extends('layouts.app')

@section('title', 'Riwayat Presensi')
@section('page_title', 'Riwayat Presensi')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header / Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Riwayat Presensi Harian</h2>
            <p class="text-xs text-slate-400">Rekapitulasi log kehadiran siswa dan guru berdasarkan pemindaian ZK4500 dan entri manual operator.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('operator.attendance.students') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition">
                Absensi Siswa (Hari Ini)
            </a>
            <a href="{{ route('fingerprint.attendance') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-lg shadow-indigo-600/30 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                </svg>
                Mesin Live
            </a>
        </div>
    </div>

    <!-- Summary Statistic Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-sm shadow-md">
            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Total Data</span>
            <div class="text-xl font-extrabold text-white mt-1 font-mono">{{ $totalToday }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-sm shadow-md">
            <span class="text-[10px] font-semibold text-emerald-400 uppercase tracking-wider">Tepat Waktu</span>
            <div class="text-xl font-extrabold text-emerald-400 mt-1 font-mono">{{ $presentCount }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-sm shadow-md">
            <span class="text-[10px] font-semibold text-amber-400 uppercase tracking-wider">Terlambat</span>
            <div class="text-xl font-extrabold text-amber-400 mt-1 font-mono">{{ $lateCount }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-sm shadow-md">
            <span class="text-[10px] font-semibold text-blue-400 uppercase tracking-wider">Sakit</span>
            <div class="text-xl font-extrabold text-blue-400 mt-1 font-mono">{{ $sickCount }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-sm shadow-md">
            <span class="text-[10px] font-semibold text-purple-400 uppercase tracking-wider">Izin</span>
            <div class="text-xl font-extrabold text-purple-400 mt-1 font-mono">{{ $permissionCount }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-sm shadow-md">
            <span class="text-[10px] font-semibold text-rose-400 uppercase tracking-wider">Alfa</span>
            <div class="text-xl font-extrabold text-rose-400 mt-1 font-mono">{{ $absentCount }}</div>
        </div>
    </div>

    <!-- Filter & Table Container -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl overflow-hidden backdrop-blur-sm shadow-xl">
        <!-- Filter Bar -->
        <div class="p-5 border-b border-slate-800">
            <form method="GET" action="{{ route('attendance.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div>
                    <label for="date" class="block text-[11px] font-semibold text-slate-400 mb-1">Tanggal Presensi</label>
                    <input type="date" id="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>

                <div>
                    <label for="class_id" class="block text-[11px] font-semibold text-slate-400 mb-1">Kelas</label>
                    <select id="class_id" name="class_id" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Semua Kelas</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>
                                {{ $c->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="type" class="block text-[11px] font-semibold text-slate-400 mb-1">Kategori Peran</label>
                    <select id="type" name="type" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Semua (Siswa & Guru)</option>
                        <option value="student" {{ $type === 'student' ? 'selected' : '' }}>Siswa Saja</option>
                        <option value="teacher" {{ $type === 'teacher' ? 'selected' : '' }}>Guru Saja</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-[11px] font-semibold text-slate-400 mb-1">Status Kehadiran</label>
                    <select id="status" name="status" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Semua Status</option>
                        <option value="present" {{ $status === 'present' ? 'selected' : '' }}>Hadir</option>
                        <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Terlambat</option>
                        <option value="sick" {{ $status === 'sick' ? 'selected' : '' }}>Sakit</option>
                        <option value="permission" {{ $status === 'permission' ? 'selected' : '' }}>Izin</option>
                        <option value="absent" {{ $status === 'absent' ? 'selected' : '' }}>Alfa</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="search" class="block text-[11px] font-semibold text-slate-400 mb-1">Pencarian Nama</label>
                    <div class="flex gap-2">
                        <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Cari nama siswa atau guru..."
                            class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold transition cursor-pointer">
                            Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/50 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">Nama Lengkap</th>
                        <th class="py-3.5 px-4">Peran</th>
                        <th class="py-3.5 px-4">Kelas</th>
                        <th class="py-3.5 px-4">NIS / NIP</th>
                        <th class="py-3.5 px-4 font-mono">Masuk</th>
                        <th class="py-3.5 px-4 font-mono">Pulang</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Sumber</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Keterangan / Entri</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse ($attendances as $row)
                        @php
                            $person = $row->attendable;
                            $isStudent = $row->attendable_type === \App\Models\Student::class;
                            $identifier = $isStudent ? ($person->nis ?? '-') : ($person->nip ?? 'Non-NIP');
                            $className = ($isStudent && $person?->schoolClass) ? $person->schoolClass->full_name : '-';
                        @endphp
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-4 px-4 sm:px-6 font-semibold text-white">
                                {{ $person?->name ?? 'Data Dihapus' }}
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium {{ $isStudent ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' }}">
                                    {{ $isStudent ? 'Siswa' : 'Guru' }}
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                @if ($isStudent && $person?->schoolClass)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                                        {{ $className }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-500">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-mono text-xs text-slate-400">
                                {{ $identifier }}
                            </td>
                            <td class="py-4 px-4 font-mono text-xs font-semibold {{ $row->status === 'late' ? 'text-amber-400' : 'text-emerald-400' }}">
                                {{ $row->check_in ? $row->check_in . ' WIB' : '—' }}
                            </td>
                            <td class="py-4 px-4 font-mono text-xs text-slate-300">
                                {{ $row->check_out ? $row->check_out . ' WIB' : '—' }}
                            </td>
                            <td class="py-4 px-4">
                                @if ($row->status === 'present')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        Hadir
                                    </span>
                                @elseif ($row->status === 'late')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        Terlambat
                                    </span>
                                @elseif ($row->status === 'sick')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-500/10 text-blue-400 border border-blue-500/20">
                                        Sakit
                                    </span>
                                @elseif ($row->status === 'permission')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-500/10 text-purple-400 border border-purple-500/20">
                                        Izin
                                    </span>
                                @elseif ($row->status === 'absent')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                        Alfa
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-xs font-mono text-slate-400">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $row->source === 'fingerprint' ? 'bg-indigo-500/10 text-indigo-300' : 'bg-amber-500/10 text-amber-300' }}">
                                    {{ ucfirst($row->source ?? 'fingerprint') }}
                                </span>
                            </td>
                            <td class="py-4 px-4 sm:px-6 text-right text-xs text-slate-400">
                                @if ($row->notes)
                                    <span class="text-white block font-medium">{{ $row->notes }}</span>
                                @endif
                                @if ($row->updatedByUser)
                                    <span class="text-[10px] text-slate-500 block">Oleh: {{ $row->updatedByUser->name }}</span>
                                @else
                                    <span class="text-[10px] text-slate-500">{{ $row->device ?? 'ZK4500 USB' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500 text-sm">
                                Tidak ada catatan presensi pada filter tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attendances->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
