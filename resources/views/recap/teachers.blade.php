@extends('layouts.app')

@section('title', 'Rekap Presensi Guru')
@section('page_title', 'Rekap Presensi Guru')

@section('content')
@php
    $canEdit = auth()->user()?->can('attendance.recap.update') || auth()->user()?->isAdmin();
@endphp
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Rekap Presensi Guru</h2>
            <p class="text-xs text-slate-400">
                @if($canEdit)
                    Rekapitulasi kehadiran guru berdasarkan kewajiban Jadwal Tugas Guru (Mengajar & Piket).
                @else
                    Rekapitulasi kehadiran guru berdasarkan kewajiban Jadwal Tugas Guru (Mode Lihat Saja).
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs font-semibold text-indigo-300">
                Periode: {{ $recap['month_name'] }} {{ $recap['year'] }}
            </span>
            <a href="{{ route('recap.teachers.pdf', ['month' => $month, 'year' => $year, 'teacher_id' => $teacherId]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold shadow-lg shadow-rose-600/30 transition cursor-pointer" title="Cetak Rekap Guru ke PDF">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-4 sm:p-5 backdrop-blur-sm shadow-xl">
        <form method="GET" action="{{ route('recap.teachers') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 items-end">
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
                <label for="teacher_id" class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Guru / Pegawai</label>
                <select name="teacher_id" id="teacher_id" class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    <option value="">Semua Guru</option>
                    @foreach($teachersList as $tch)
                        <option value="{{ $tch->id }}" {{ $teacherId == $tch->id ? 'selected' : '' }}>
                            {{ $tch->name }} (NIP: {{ $tch->nip ?? 'Non-NIP' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold rounded-xl shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Tampilkan Rekap
                </button>
                @if(request()->hasAny(['month', 'year', 'teacher_id']))
                    <a href="{{ route('recap.teachers') }}" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-xl transition" title="Reset Filter">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Info Notice -->
    <div class="bg-indigo-500/10 border border-indigo-500/20 rounded-xl p-3 text-xs text-indigo-300 flex items-center gap-2">
        <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>
            <strong>Aturan Perhitungan:</strong> Guru hanya memiliki kewajiban hadir pada hari kerja sekolah dimana Jadwal Tugas Guru (Mengajar/Piket) aktif dan bukan hari libur nasional. Hari tanpa tugas tidak dihitung sebagai Alfa. Klik nama guru atau tombol Detail untuk mengoreksi status presensi.
        </span>
    </div>

    <!-- Teacher Recap Table -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl overflow-hidden backdrop-blur-sm shadow-xl">
        <div class="overflow-x-auto w-full">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/70 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4">Nama Guru / Pegawai</th>
                        <th class="py-3.5 px-4 text-center">Jadwal Tugas</th>
                        <th class="py-3.5 px-3 text-center text-emerald-400">Hadir</th>
                        <th class="py-3.5 px-3 text-center text-amber-400">Terlambat</th>
                        <th class="py-3.5 px-3 text-center text-purple-400">Sakit</th>
                        <th class="py-3.5 px-3 text-center text-sky-400">Izin</th>
                        <th class="py-3.5 px-3 text-center text-rose-400">Alfa</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($recap['teacher_rows'] as $idx => $row)
                        @php $tch = $row['teacher']; @endphp
                        <tr class="hover:bg-slate-800/40 transition" id="teacher-row-{{ $tch->id }}">
                            <td class="py-4 px-4 text-center font-mono text-xs text-slate-400">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-4 px-4">
                                <button type="button" onclick="showTeacherDetail({{ $tch->id }}, '{{ addslashes($tch->name) }}', '{{ $tch->nip ?? 'Non-NIP' }}')" class="font-semibold text-white hover:text-indigo-300 text-left transition cursor-pointer">
                                    {{ $tch->name }}
                                </button>
                                <div class="font-mono text-[11px] text-slate-400">NIP: {{ $tch->nip ?? 'Non-NIP' }}</div>
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-800 text-slate-200 border border-slate-700" id="teacher-duty-{{ $tch->id }}">
                                    {{ $row['total_duty_days'] }} Hari
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center font-bold text-emerald-400 font-mono">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs {{ $row['total_h'] > 0 ? 'bg-emerald-500/10 border border-emerald-500/20' : 'text-slate-500' }}" id="teacher-h-{{ $tch->id }}">
                                    {{ $row['total_h'] }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center font-bold text-amber-400 font-mono">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs {{ $row['total_t'] > 0 ? 'bg-amber-500/10 border border-amber-500/20' : 'text-slate-500' }}" id="teacher-t-{{ $tch->id }}">
                                    {{ $row['total_t'] }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center font-bold text-purple-400 font-mono">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs {{ $row['total_s'] > 0 ? 'bg-purple-500/10 border border-purple-500/20' : 'text-slate-500' }}" id="teacher-s-{{ $tch->id }}">
                                    {{ $row['total_s'] }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center font-bold text-sky-400 font-mono">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs {{ $row['total_i'] > 0 ? 'bg-sky-500/10 border border-sky-500/20' : 'text-slate-500' }}" id="teacher-i-{{ $tch->id }}">
                                    {{ $row['total_i'] }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center font-bold text-rose-400 font-mono">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs {{ $row['total_a'] > 0 ? 'bg-rose-500/10 border border-rose-500/20' : 'text-slate-500' }}" id="teacher-a-{{ $tch->id }}">
                                    {{ $row['total_a'] }}
                                </span>
                            </td>
                            <td class="py-4 px-4 sm:px-6 text-right">
                                <button type="button"
                                    onclick="showTeacherDetail({{ $tch->id }}, '{{ addslashes($tch->name) }}', '{{ $tch->nip ?? 'Non-NIP' }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-md shadow-indigo-600/20 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-500 text-sm">
                                Tidak ada data guru yang cocok dengan filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail Presensi Guru -->
<div id="detailModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-xl max-w-2xl w-full max-h-[85vh] flex flex-col shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between bg-slate-950/60">
            <div>
                <h3 id="modalTeacherName" class="text-sm font-bold text-white tracking-tight">Detail Presensi Guru</h3>
                <p id="modalTeacherSub" class="text-[11px] text-slate-400">Periode: {{ $recap['month_name'] }} {{ $recap['year'] }}</p>
            </div>
            <button type="button" onclick="closeTeacherDetail()" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-slate-800 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Modal Body (Table of duty logs) -->
        <div class="p-4 overflow-y-auto space-y-3">
            <div id="modalLoading" class="py-10 text-center text-xs text-slate-400 flex flex-col items-center justify-center gap-2">
                <svg class="animate-spin h-5 w-5 text-indigo-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Memuat data detail kehadiran...</span>
            </div>

            <div id="modalContent" class="hidden overflow-x-auto rounded-lg border border-slate-800">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-950/70 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="py-2.5 px-3">Tanggal / Hari</th>
                            <th class="py-2.5 px-3">Tugas</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 font-mono">Masuk</th>
                            <th class="py-2.5 px-3 font-mono">Pulang</th>
                            <th class="py-2.5 px-3">Keterangan</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="modalTableBody" class="divide-y divide-slate-800/60">
                        <!-- Filled by JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-4 py-2.5 border-t border-slate-800 bg-slate-950/40 flex justify-end">
            <button type="button" onclick="closeTeacherDetail()" class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-lg transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Modal Edit Status Guru (Compact) -->
<div id="editTeacherStatusModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-xl max-w-sm w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between bg-slate-950/60">
            <div>
                <h3 class="text-sm font-bold text-white tracking-tight">Koreksi Presensi Guru</h3>
                <p id="modalTeacherEditSub" class="text-[11px] text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeTeacherEditModal()" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-slate-800 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="editTeacherStatusForm" onsubmit="submitTeacherEditStatus(event)" class="p-4 space-y-3">
            <input type="hidden" id="editTeacherId" value="">
            <input type="hidden" id="editTeacherDate" value="">

            <div id="modalTeacherAlertError" class="hidden p-2.5 rounded-lg bg-rose-500/10 border border-rose-500/20 text-[11px] text-rose-300"></div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Pilih Status Baru</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="teacher_new_status" value="present" class="text-emerald-600 focus:ring-emerald-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold text-[9px]">H</span>
                            <span class="text-xs font-semibold text-white truncate">Hadir</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="teacher_new_status" value="late" class="text-amber-600 focus:ring-amber-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-amber-500/20 text-amber-300 border border-amber-500/30 font-bold text-[9px]">T</span>
                            <span class="text-xs font-semibold text-white truncate">Terlambat</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="teacher_new_status" value="sick" class="text-purple-600 focus:ring-purple-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-purple-500/20 text-purple-300 border border-purple-500/30 font-bold text-[9px]">S</span>
                            <span class="text-xs font-semibold text-white truncate">Sakit</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="teacher_new_status" value="permission" class="text-sky-600 focus:ring-sky-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-sky-500/20 text-sky-300 border border-sky-500/30 font-bold text-[9px]">I</span>
                            <span class="text-xs font-semibold text-white truncate">Izin</span>
                        </div>
                    </label>
                    <label class="col-span-2 flex items-center gap-2 p-2 rounded-lg border border-slate-800 bg-slate-950/40 hover:bg-slate-800/60 cursor-pointer transition">
                        <input type="radio" name="teacher_new_status" value="absent" class="text-rose-600 focus:ring-rose-500 focus:ring-offset-slate-900 w-3.5 h-3.5">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-4 h-4 shrink-0 inline-flex items-center justify-center rounded bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold text-[9px]">A</span>
                            <span class="text-xs font-semibold text-white">Alfa (Tanpa Keterangan)</span>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label for="editTeacherNotes" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Keterangan / Alasan (Opsional)</label>
                <input type="text" id="editTeacherNotes" placeholder="Contoh: Sakit / Izin dinas" class="w-full px-3 py-1.5 bg-slate-950/60 border border-slate-700/80 rounded-lg text-white text-xs placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
            </div>

            <div class="pt-2 border-t border-slate-800/60 flex items-center justify-end gap-2">
                <button type="button" onclick="closeTeacherEditModal()" class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-lg transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btnSaveTeacherStatus" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold rounded-lg shadow-md shadow-indigo-600/30 transition cursor-pointer flex items-center gap-1.5">
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Toast Feedback -->
<div id="toastSuccess" class="fixed bottom-5 right-5 z-50 hidden px-4 py-3 bg-emerald-600 text-white rounded-xl shadow-2xl text-xs font-semibold flex items-center gap-2 transition-all">
    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
    </svg>
    <span id="toastMsg">Status presensi guru berhasil diperbarui!</span>
</div>

<script>
    let currentActiveTeacherId = null;
    let currentActiveTeacherName = '';

    function showTeacherDetail(teacherId, teacherName, teacherNip) {
        currentActiveTeacherId = teacherId;
        currentActiveTeacherName = teacherName;

        const modal = document.getElementById('detailModal');
        const modalName = document.getElementById('modalTeacherName');
        const modalSub = document.getElementById('modalTeacherSub');
        const modalLoading = document.getElementById('modalLoading');
        const modalContent = document.getElementById('modalContent');
        const tbody = document.getElementById('modalTableBody');

        modalName.textContent = teacherName;
        modalSub.textContent = `NIP: ${teacherNip} • Periode: {{ $recap['month_name'] }} {{ $recap['year'] }}`;
        
        modalLoading.classList.remove('hidden');
        modalContent.classList.add('hidden');
        tbody.innerHTML = '';
        modal.classList.remove('hidden');

        const url = `{{ url('/recap/teachers') }}/${teacherId}/detail?month={{ $month }}&year={{ $year }}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                modalLoading.classList.add('hidden');
                modalContent.classList.remove('hidden');

                if (!data.logs || data.logs.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-slate-500">Tidak ada data penugasan atau presensi pada bulan ini.</td></tr>`;
                    return;
                }

                renderTeacherDetailRows(data.logs);
            })
            .catch(err => {
                modalLoading.classList.add('hidden');
                modalContent.classList.remove('hidden');
                tbody.innerHTML = `<tr><td colspan="7" class="py-6 text-center text-rose-400">Gagal memuat data detail. Silakan coba kembali.</td></tr>`;
            });
    }

    function renderTeacherDetailRows(logs) {
        const tbody = document.getElementById('modalTableBody');
        tbody.innerHTML = logs.map(log => `
            <tr class="hover:bg-slate-800/30 transition" id="teacher-log-row-${log.day}">
                <td class="py-2.5 px-3">
                    <span class="font-semibold text-white">${log.date}</span>
                    <span class="text-[10px] text-slate-400 block">${log.day_name}</span>
                </td>
                <td class="py-2.5 px-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold ${log.duty_type === 'Mengajar' ? 'bg-indigo-500/10 text-indigo-300 border border-indigo-500/20' : (log.duty_type === 'Piket' ? 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/20' : 'bg-slate-800 text-slate-400')}">
                        ${log.duty_type}
                    </span>
                </td>
                <td class="py-2.5 px-3" id="log-status-badge-${log.day}">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold ${log.badge_class}">
                        ${log.status_label}
                    </span>
                </td>
                <td class="py-2.5 px-3 font-mono text-slate-300">${log.check_in}</td>
                <td class="py-2.5 px-3 font-mono text-slate-300">${log.check_out}</td>
                <td class="py-2.5 px-3 text-slate-400" id="log-notes-${log.day}">${log.notes}</td>
                <td class="py-2.5 px-3 text-right">
                    ${@json($canEdit) ? `
                        <button type="button"
                            onclick="openTeacherEditModal(${currentActiveTeacherId}, '${currentActiveTeacherName.replace(/'/g, "\\'")}', '${log.date}', '${log.day}', '${log.status}', '${(log.notes || '').replace(/'/g, "\\'")}')"
                            class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-indigo-600 text-slate-300 hover:text-white text-[11px] font-semibold transition cursor-pointer">
                            Edit
                        </button>
                    ` : `<span class="text-slate-600 font-mono text-xs">—</span>`}
                </td>
            </tr>
        `).join('');
    }

    function openTeacherEditModal(teacherId, teacherName, dateStr, dayNum, currentStatus, currentNotes) {
        document.getElementById('editTeacherId').value = teacherId;
        document.getElementById('editTeacherDate').value = dateStr;
        document.getElementById('modalTeacherEditSub').textContent = `${teacherName} • ${dateStr}`;
        document.getElementById('editTeacherNotes').value = (currentNotes && currentNotes !== '—') ? currentNotes : '';
        document.getElementById('modalTeacherAlertError').classList.add('hidden');

        const radios = document.getElementsByName('teacher_new_status');
        for (let r of radios) {
            r.checked = (r.value === currentStatus);
        }

        document.getElementById('editTeacherStatusModal').classList.remove('hidden');
    }

    function closeTeacherEditModal() {
        document.getElementById('editTeacherStatusModal').classList.add('hidden');
    }

    function closeTeacherDetail() {
        document.getElementById('detailModal').classList.add('hidden');
    }

    function showToast(message) {
        const toast = document.getElementById('toastSuccess');
        document.getElementById('toastMsg').textContent = message;
        toast.classList.remove('hidden');
        setTimeout(() => {
            toast.classList.add('hidden');
        }, 3500);
    }

    function submitTeacherEditStatus(e) {
        e.preventDefault();
        const teacherId = document.getElementById('editTeacherId').value;
        const dateStr = document.getElementById('editTeacherDate').value;
        const notes = document.getElementById('editTeacherNotes').value;
        const btn = document.getElementById('btnSaveTeacherStatus');
        const alertErr = document.getElementById('modalTeacherAlertError');

        let selectedStatus = null;
        for (let r of document.getElementsByName('teacher_new_status')) {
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
        btn.textContent = 'Menyimpan...';
        alertErr.classList.add('hidden');

        fetch('{{ route("recap.update-status") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                person_type: 'teacher',
                person_id: teacherId,
                date: dateStr,
                status: selectedStatus,
                notes: notes,
            })
        })
        .then(res => res.json().then(data => ({ status: res.status, body: data })))
        .then(({ status, body }) => {
            btn.disabled = false;
            btn.textContent = 'Simpan Perubahan';

            if (status !== 200 || !body.success) {
                alertErr.textContent = body.message || 'Gagal menyimpan perubahan.';
                alertErr.classList.remove('hidden');
                return;
            }

            // Update log row badge in modal
            const statusCell = document.getElementById(`log-status-badge-${body.day}`);
            if (statusCell) {
                statusCell.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold ${body.badge_class}">${body.label}</span>`;
            }
            const notesCell = document.getElementById(`log-notes-${body.day}`);
            if (notesCell && notes) {
                notesCell.textContent = notes;
            }

            // Update main table teacher totals in real time!
            if (body.totals) {
                const dutyEl = document.getElementById(`teacher-duty-${body.person_id}`);
                const hEl = document.getElementById(`teacher-h-${body.person_id}`);
                const tEl = document.getElementById(`teacher-t-${body.person_id}`);
                const sEl = document.getElementById(`teacher-s-${body.person_id}`);
                const iEl = document.getElementById(`teacher-i-${body.person_id}`);
                const aEl = document.getElementById(`teacher-a-${body.person_id}`);

                if (dutyEl && body.totals.duty_days !== undefined) dutyEl.textContent = `${body.totals.duty_days} Hari`;
                if (hEl) hEl.textContent = body.totals.h;
                if (tEl) tEl.textContent = body.totals.t;
                if (sEl) sEl.textContent = body.totals.s;
                if (iEl) iEl.textContent = body.totals.i;
                if (aEl) aEl.textContent = body.totals.a;
            }

            closeTeacherEditModal();
            showToast(`Status ${body.person_name} tanggal ${body.day} diubah menjadi ${body.label}!`);
        })
        .catch(err => {
            btn.disabled = false;
            btn.textContent = 'Simpan Perubahan';
            alertErr.textContent = 'Terjadi kesalahan jaringan atau server.';
            alertErr.classList.remove('hidden');
        });
    }

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeTeacherEditModal();
            closeTeacherDetail();
        }
    });
</script>
@endsection
