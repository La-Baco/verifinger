@extends('layouts.app')

@section('title', 'Rekap Presensi Siswa')
@section('page_title', 'Rekap Presensi Siswa')

@section('content')
@php
    $canEdit = auth()->user()?->can('attendance.recap.update') || auth()->user()?->isAdmin();
@endphp
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Rekap Presensi Siswa</h2>
            <p class="text-xs text-slate-400">
                @if($canEdit)
                    Rekapitulasi kehadiran bulanan siswa per kelas. Klik sel status untuk mengubah/mengoreksi presensi.
                @else
                    Rekapitulasi kehadiran bulanan siswa per kelas (Mode Lihat Saja).
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs font-semibold text-indigo-300">
                Periode: {{ $recap['month_name'] }} {{ $recap['year'] }}
            </span>
            <a href="{{ route('recap.students.pdf', ['month' => $month, 'year' => $year, 'class_id' => $classId]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold shadow-lg shadow-rose-600/30 transition cursor-pointer" title="Cetak Rekap Siswa ke PDF">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-4 sm:p-5 backdrop-blur-sm shadow-xl">
        <form method="GET" action="{{ route('recap.students') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">
            <div>
                <label for="month" class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Bulan</label>
                <select name="month" id="month" class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @php
                        $months = [
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                        ];
                    @endphp
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ $month == $mNum ? 'selected' : '' }}>
                            {{ $mName }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="year" class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Tahun</label>
                <select name="year" id="year" class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @php
                        $curYear = (int) \Carbon\Carbon::now()->year;
                    @endphp
                    @for($y = $curYear - 2; $y <= $curYear + 2; $y++)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="class_id" class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Kelas</label>
                <select name="class_id" id="class_id" class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    <option value="">Semua Kelas (Maks 3 / Halaman)</option>
                    @foreach($classesList as $cls)
                        <option value="{{ $cls->id }}" {{ $classId == $cls->id ? 'selected' : '' }}>
                            {{ $cls->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold rounded-xl shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Tampilkan Rekap
                </button>
                @if(request()->hasAny(['month', 'year', 'class_id']))
                    <a href="{{ route('recap.students') }}" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-xl transition" title="Reset Filter">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Legend Bar -->
    <div class="bg-slate-900/60 border border-slate-800/80 rounded-xl p-3 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-1.5 text-slate-400 font-medium">
            <span class="font-bold text-slate-300 uppercase tracking-wider text-[10px]">
                {{ $canEdit ? 'Keterangan (Klik sel untuk edit):' : 'Keterangan Status Presensi:' }}
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <div class="flex items-center gap-1.5">
                <span class="w-5 h-5 inline-flex items-center justify-center rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold text-[10px]">H</span>
                <span class="text-slate-300">Hadir</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-5 h-5 inline-flex items-center justify-center rounded bg-amber-500/20 text-amber-300 border border-amber-500/30 font-bold text-[10px]">T</span>
                <span class="text-slate-300">Terlambat</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-5 h-5 inline-flex items-center justify-center rounded bg-purple-500/20 text-purple-300 border border-purple-500/30 font-bold text-[10px]">S</span>
                <span class="text-slate-300">Sakit</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-5 h-5 inline-flex items-center justify-center rounded bg-sky-500/20 text-sky-300 border border-sky-500/30 font-bold text-[10px]">I</span>
                <span class="text-slate-300">Izin</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-5 h-5 inline-flex items-center justify-center rounded bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold text-[10px]">A</span>
                <span class="text-slate-300">Alfa</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-5 h-5 inline-flex items-center justify-center rounded bg-slate-800 text-slate-500 border border-slate-700 text-[10px]">-</span>
                <span class="text-slate-400">Libur / Non-Sekolah</span>
            </div>
        </div>
    </div>

    <!-- Class Tables Container -->
    @forelse($recap['classes'] as $class)
        @php
            $classData = $recap['class_matrices'][$class->id] ?? null;
            $studentRows = $classData['student_rows'] ?? [];
        @endphp
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl overflow-hidden backdrop-blur-sm shadow-xl space-y-0">
            <!-- Class Card Header -->
            <div class="px-5 py-3.5 bg-slate-950/70 border-b border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                    <h3 class="font-bold text-sm text-white">{{ $class->full_name }}</h3>
                    <span class="text-xs text-slate-400">({{ count($studentRows) }} Siswa Terdaftar)</span>
                </div>
                <span class="text-xs text-slate-400 font-mono">T.A. {{ $class->academic_year }}</span>
            </div>

            <!-- Table Wrapper (Horizontal scroll localized to table only) -->
            <div class="overflow-x-auto w-full">
                <table class="w-full text-left text-xs border-collapse" style="min-width: {{ 260 + ($recap['total_days'] * 34) + 180 }}px;">
                    <thead class="bg-slate-950/90 text-slate-400 border-b border-slate-800 sticky top-0 z-10">
                        <tr>
                            <!-- Sticky No Column -->
                            <th class="py-3 px-2 text-center font-bold text-[11px] uppercase tracking-wider w-10 sticky left-0 z-20 bg-slate-950 border-r border-slate-800/80">
                                No
                            </th>
                            <!-- Sticky Name Column -->
                            <th class="py-3 px-3 font-bold text-[11px] uppercase tracking-wider w-48 sm:w-56 sticky left-10 z-20 bg-slate-950 border-r border-slate-800">
                                Nama Siswa
                            </th>
                            <!-- Days 1..N Columns -->
                            @foreach($recap['days_info'] as $dNum => $dayMeta)
                                <th class="py-2 px-1 text-center font-semibold border-r border-slate-800/50 {{ $dayMeta['is_off_day'] ? 'bg-slate-950/90 text-rose-400/70' : 'text-slate-300' }}" style="width: 34px; min-width: 34px;">
                                    <div class="text-[11px] font-bold">{{ $dNum }}</div>
                                    <div class="text-[9px] text-slate-500 font-normal leading-none mt-0.5">{{ $dayMeta['day_name_short'] }}</div>
                                </th>
                            @endforeach
                            <!-- Summary Columns -->
                            <th class="py-3 px-1 text-center font-bold text-[11px] text-emerald-400 uppercase tracking-wider w-9 border-r border-slate-800/60 bg-slate-950/95" title="Total Hadir">H</th>
                            <th class="py-3 px-1 text-center font-bold text-[11px] text-amber-400 uppercase tracking-wider w-9 border-r border-slate-800/60 bg-slate-950/95" title="Total Terlambat">T</th>
                            <th class="py-3 px-1 text-center font-bold text-[11px] text-purple-400 uppercase tracking-wider w-9 border-r border-slate-800/60 bg-slate-950/95" title="Total Sakit">S</th>
                            <th class="py-3 px-1 text-center font-bold text-[11px] text-sky-400 uppercase tracking-wider w-9 border-r border-slate-800/60 bg-slate-950/95" title="Total Izin">I</th>
                            <th class="py-3 px-1 text-center font-bold text-[11px] text-rose-400 uppercase tracking-wider w-9 bg-slate-950/95" title="Total Alfa">A</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse($studentRows as $idx => $sRow)
                            @php $std = $sRow['student']; @endphp
                            <tr class="hover:bg-slate-800/30 transition group" id="student-row-{{ $std->id }}">
                                <!-- Sticky No -->
                                <td class="py-2.5 px-2 text-center text-slate-400 font-mono text-xs sticky left-0 z-10 bg-slate-900 group-hover:bg-slate-800/90 border-r border-slate-800/80">
                                    {{ $idx + 1 }}
                                </td>
                                <!-- Sticky Student Name -->
                                <td class="py-2.5 px-3 sticky left-10 z-10 bg-slate-900 group-hover:bg-slate-800/90 border-r border-slate-800">
                                    <div class="font-semibold text-white truncate max-w-[200px]" title="{{ $std->name }}">
                                        {{ $std->name }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $std->nis }}</div>
                                </td>
                                <!-- Day Matrix Cells (Clickable for Status Edit if canEdit) -->
                                @foreach($sRow['days'] as $dNum => $cell)
                                    @php
                                        $dayMeta = $recap['days_info'][$dNum];
                                        $isOffDay = $dayMeta['is_off_day'];
                                    @endphp
                                    <td class="py-2 px-1 text-center border-r border-slate-800/40 p-0.5"
                                        id="cell-student-{{ $std->id }}-{{ $dNum }}"
                                        title="{{ $cell['tooltip'] }}"
                                        @if($canEdit && !$isOffDay)
                                            onclick="openEditStatusModal('student', {{ $std->id }}, '{{ addslashes($std->name) }}', '{{ $dayMeta['date'] }}', '{{ $dNum }} {{ $recap['month_name'] }} {{ $recap['year'] }}', '{{ $cell['status'] }}', '{{ addslashes($cell['label']) }}', false, '')"
                                            class="cursor-pointer hover:bg-slate-700/50 transition active:scale-95"
                                        @elseif($isOffDay)
                                            onclick="openOffDayNotice('{{ addslashes($std->name) }}', '{{ $dNum }} {{ $recap['month_name'] }} {{ $recap['year'] }}', '{{ addslashes($dayMeta['off_reason']) }}')"
                                            class="cursor-pointer hover:bg-slate-800/80 transition"
                                        @else
                                            class="hover:bg-slate-800/50"
                                        @endif>
                                        <span class="w-6 h-6 inline-flex items-center justify-center rounded text-[10px] {{ $cell['badge_class'] }}">
                                            {{ $cell['code'] }}
                                        </span>
                                    </td>
                                @endforeach
                                <!-- Row Summary Totals -->
                                <td class="py-2.5 px-1 text-center font-bold text-emerald-400 border-r border-slate-800/60 bg-slate-950/30 font-mono" id="total-h-{{ $std->id }}">
                                    {{ $sRow['total_h'] }}
                                </td>
                                <td class="py-2.5 px-1 text-center font-bold text-amber-400 border-r border-slate-800/60 bg-slate-950/30 font-mono" id="total-t-{{ $std->id }}">
                                    {{ $sRow['total_t'] }}
                                </td>
                                <td class="py-2.5 px-1 text-center font-bold text-purple-400 border-r border-slate-800/60 bg-slate-950/30 font-mono" id="total-s-{{ $std->id }}">
                                    {{ $sRow['total_s'] }}
                                </td>
                                <td class="py-2.5 px-1 text-center font-bold text-sky-400 border-r border-slate-800/60 bg-slate-950/30 font-mono" id="total-i-{{ $std->id }}">
                                    {{ $sRow['total_i'] }}
                                </td>
                                <td class="py-2.5 px-1 text-center font-bold text-rose-400 bg-slate-950/30 font-mono" id="total-a-{{ $std->id }}">
                                    {{ $sRow['total_a'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 2 + $recap['total_days'] + 5 }}" class="py-8 text-center text-slate-500 text-xs">
                                    Belum ada data siswa terdaftar di kelas {{ $class->full_name }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-12 text-center backdrop-blur-sm shadow-xl">
            <svg class="w-12 h-12 text-slate-600 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <h3 class="text-sm font-bold text-slate-300">Tidak ada data kelas</h3>
            <p class="text-xs text-slate-500 mt-1">Tidak ada data kelas yang cocok dengan filter yang dipilih.</p>
        </div>
    @endforelse

    <!-- Pagination for Classes -->
    @if($recap['classes']->hasPages())
        <div class="p-4 bg-slate-900/80 border border-slate-800 rounded-2xl backdrop-blur-sm shadow-xl">
            {{ $recap['classes']->links() }}
        </div>
    @endif
</div>

<!-- Modal Edit Status Presensi (Compact) -->
<div id="editStatusModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-xl max-w-sm w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between bg-slate-950/60">
            <div>
                <h3 class="text-sm font-bold text-white tracking-tight">Koreksi Status Presensi</h3>
                <p id="modalPersonSub" class="text-[11px] text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeEditStatusModal()" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-slate-800 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Form Body -->
        <form id="editStatusForm" onsubmit="submitEditStatus(event)" class="p-4 space-y-3">
            <input type="hidden" id="editPersonType" value="student">
            <input type="hidden" id="editPersonId" value="">
            <input type="hidden" id="editDate" value="">

            <div id="modalAlertError" class="hidden p-2.5 rounded-lg bg-rose-500/10 border border-rose-500/20 text-[11px] text-rose-300"></div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Pilih Status Baru</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="new_status" value="present" class="text-emerald-600 focus:ring-emerald-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold text-[9px]">H</span>
                            <span class="text-xs font-semibold text-white truncate">Hadir</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="new_status" value="late" class="text-amber-600 focus:ring-amber-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-amber-500/20 text-amber-300 border border-amber-500/30 font-bold text-[9px]">T</span>
                            <span class="text-xs font-semibold text-white truncate">Terlambat</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="new_status" value="sick" class="text-purple-600 focus:ring-purple-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-purple-500/20 text-purple-300 border border-purple-500/30 font-bold text-[9px]">S</span>
                            <span class="text-xs font-semibold text-white truncate">Sakit</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="new_status" value="permission" class="text-sky-600 focus:ring-sky-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-sky-500/20 text-sky-300 border border-sky-500/30 font-bold text-[9px]">I</span>
                            <span class="text-xs font-semibold text-white truncate">Izin</span>
                        </div>
                    </label>
                    <label class="col-span-2 flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="new_status" value="absent" class="text-rose-600 focus:ring-rose-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold text-[9px]">A</span>
                            <span class="text-xs font-semibold text-white">Alfa (Tanpa Keterangan)</span>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label for="editNotes" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Keterangan / Alasan (Opsional)</label>
                <input type="text" id="editNotes" placeholder="Contoh: Sakit flu / Izin dinas" class="w-full px-3 py-1.5 bg-slate-950/60 border border-slate-700/80 rounded-lg text-white text-xs placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
            </div>

            <div class="pt-2 border-t border-slate-800/60 flex items-center justify-end gap-2">
                <button type="button" onclick="closeEditStatusModal()" class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-lg transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btnSaveStatus" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold rounded-lg shadow-md shadow-indigo-600/30 transition cursor-pointer flex items-center gap-1.5">
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Off-day Notice Modal -->
<div id="offDayModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-sm w-full p-5 shadow-2xl space-y-4 text-center">
        <div class="w-12 h-12 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center mx-auto text-slate-400">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <h4 class="text-sm font-bold text-white">Hari Libur / Non-Sekolah</h4>
            <p id="offDayNoticeText" class="text-xs text-slate-400 mt-1"></p>
        </div>
        <button type="button" onclick="document.getElementById('offDayModal').classList.add('hidden')" class="w-full px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-xl transition cursor-pointer">
            Tutup
        </button>
    </div>
</div>

<!-- Toast Feedback -->
<div id="toastSuccess" class="fixed bottom-5 right-5 z-50 hidden px-4 py-3 bg-emerald-600 text-white rounded-xl shadow-2xl text-xs font-semibold flex items-center gap-2 transition-all">
    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
    </svg>
    <span id="toastMsg">Status presensi berhasil diperbarui!</span>
</div>

<script>
    function openEditStatusModal(personType, personId, personName, dateStr, dateFormatted, currentStatus, currentNotes, isOffDay, offReason) {
        if (isOffDay) {
            openOffDayNotice(personName, dateFormatted, offReason);
            return;
        }

        document.getElementById('editPersonType').value = personType;
        document.getElementById('editPersonId').value = personId;
        document.getElementById('editDate').value = dateStr;
        document.getElementById('modalPersonSub').textContent = `${personName} • ${dateFormatted}`;
        document.getElementById('editNotes').value = '';
        document.getElementById('modalAlertError').classList.add('hidden');

        // Select radio matching currentStatus
        const radios = document.getElementsByName('new_status');
        for (let r of radios) {
            r.checked = (r.value === currentStatus);
        }

        document.getElementById('editStatusModal').classList.remove('hidden');
    }

    function closeEditStatusModal() {
        document.getElementById('editStatusModal').classList.add('hidden');
    }

    function openOffDayNotice(personName, dateFormatted, offReason) {
        document.getElementById('offDayNoticeText').textContent = `${dateFormatted} merupakan ${offReason}. Tidak ada kewajiban presensi pada hari ini.`;
        document.getElementById('offDayModal').classList.remove('hidden');
    }

    function showToast(message) {
        const toast = document.getElementById('toastSuccess');
        document.getElementById('toastMsg').textContent = message;
        toast.classList.remove('hidden');
        setTimeout(() => {
            toast.classList.add('hidden');
        }, 3500);
    }

    function submitEditStatus(e) {
        e.preventDefault();
        const personType = document.getElementById('editPersonType').value;
        const personId = document.getElementById('editPersonId').value;
        const dateStr = document.getElementById('editDate').value;
        const notes = document.getElementById('editNotes').value;
        const btn = document.getElementById('btnSaveStatus');
        const alertErr = document.getElementById('modalAlertError');

        let selectedStatus = null;
        for (let r of document.getElementsByName('new_status')) {
            if (r.checked) {
                selectedStatus = r.value;
                break;
            }
        }

        if (!selectedStatus) {
            alertErr.textContent = 'Silakan pilih status baru.';
            alertErr.classList.remove('hidden');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = `
            <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>Menyimpan...</span>
        `;
        alertErr.classList.add('hidden');

        fetch('{{ route("recap.update-status") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                person_type: personType,
                person_id: personId,
                date: dateStr,
                status: selectedStatus,
                notes: notes,
            })
        })
        .then(res => res.json().then(data => ({ status: res.status, body: data })))
        .then(({ status, body }) => {
            btn.disabled = false;
            btn.innerHTML = `<span>Simpan Perubahan</span>`;

            if (status !== 200 || !body.success) {
                alertErr.textContent = body.message || 'Gagal menyimpan perubahan.';
                alertErr.classList.remove('hidden');
                return;
            }

            // Update cell badge
            const cellId = `cell-student-${body.person_id}-${body.day}`;
            const cellEl = document.getElementById(cellId);
            if (cellEl) {
                cellEl.innerHTML = `<span class="w-6 h-6 inline-flex items-center justify-center rounded text-[10px] ${body.badge_class}">${body.code}</span>`;
                cellEl.title = body.tooltip;
            }

            // Update row totals
            if (body.totals) {
                const hEl = document.getElementById(`total-h-${body.person_id}`);
                const tEl = document.getElementById(`total-t-${body.person_id}`);
                const sEl = document.getElementById(`total-s-${body.person_id}`);
                const iEl = document.getElementById(`total-i-${body.person_id}`);
                const aEl = document.getElementById(`total-a-${body.person_id}`);

                if (hEl) hEl.textContent = body.totals.h;
                if (tEl) tEl.textContent = body.totals.t;
                if (sEl) sEl.textContent = body.totals.s;
                if (iEl) iEl.textContent = body.totals.i;
                if (aEl) aEl.textContent = body.totals.a;
            }

            closeEditStatusModal();
            showToast(`Status ${body.person_name} tanggal ${body.day} diubah menjadi ${body.label}!`);
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = `<span>Simpan Perubahan</span>`;
            alertErr.textContent = 'Terjadi kesalahan jaringan atau server.';
            alertErr.classList.remove('hidden');
        });
    }

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeEditStatusModal();
            document.getElementById('offDayModal').classList.add('hidden');
        }
    });
</script>
@endsection
