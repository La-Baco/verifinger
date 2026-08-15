@extends('layouts.app')

@section('title', 'Absensi Guru Hari Ini')
@section('page_title', 'Absensi Guru (Hari Ini)')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                    HARI INI: {{ $today->translatedFormat('l, d F Y') }}
                </span>
            </div>
            <h2 class="text-xl font-bold text-white tracking-tight mt-1.5">Kelola Absensi Guru & Pegawai Manual</h2>
            <p class="text-xs text-slate-400">Pencatatan manual kehadiran dewan guru khusus untuk guru yang memiliki kewajiban mengajar atau piket hari ini.</p>
        </div>

        <div>
            <a href="{{ route('fingerprint.attendance') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition cursor-pointer">
                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                </svg>
                Mesin Absensi Live
            </a>
        </div>
    </div>

    <!-- Alert / Banner for Holiday or Non-Working Day -->
    @if ($holiday)
        <div class="rounded-2xl bg-rose-500/10 border border-rose-500/30 p-4 text-sm text-rose-300 flex items-center gap-3">
            <span class="text-2xl">🏖</span>
            <div>
                <h4 class="font-bold text-rose-200">Hari Libur Sekolah: {{ $holiday->name }}</h4>
                <p class="text-xs text-rose-300/90 mt-0.5">Hari ini adalah hari libur. Sistem menonaktifkan pencatatan absensi.</p>
            </div>
        </div>
    @elseif ($workingDay && !$workingDay->is_active)
        <div class="rounded-2xl bg-amber-500/10 border border-amber-500/30 p-4 text-sm text-amber-300 flex items-center gap-3">
            <span class="text-2xl">📅</span>
            <div>
                <h4 class="font-bold text-amber-200">Hari Bukan Sekolah ({{ $workingDay->day_name }})</h4>
                <p class="text-xs text-amber-300/90 mt-0.5">Hari ini bukan hari kerja sekolah. Absensi tidak tersedia.</p>
            </div>
        </div>
    @endif

    <!-- Flash Messages -->
    @if (session('success'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/20 p-4 text-sm text-emerald-300 flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 flex items-center gap-2">
            <svg class="w-5 h-5 text-rose-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Filter & Table Container -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl overflow-hidden backdrop-blur-sm shadow-xl">
        <!-- Filter Bar -->
        <div class="p-5 border-b border-slate-800">
            <form method="GET" action="{{ route('operator.attendance.teachers') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="status" class="block text-[11px] font-semibold text-slate-400 mb-1">Status Kehadiran</label>
                    <select id="status" name="status" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Semua Status</option>
                        <option value="present" {{ $statusFilter === 'present' ? 'selected' : '' }}>Hadir</option>
                        <option value="late" {{ $statusFilter === 'late' ? 'selected' : '' }}>Terlambat</option>
                        <option value="sick" {{ $statusFilter === 'sick' ? 'selected' : '' }}>Sakit</option>
                        <option value="permission" {{ $statusFilter === 'permission' ? 'selected' : '' }}>Izin</option>
                        <option value="absent" {{ $statusFilter === 'absent' ? 'selected' : '' }}>Alfa</option>
                        <option value="not_checked_in" {{ $statusFilter === 'not_checked_in' ? 'selected' : '' }}>Belum Hadir</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="search" class="block text-[11px] font-semibold text-slate-400 mb-1">Cari Guru / Pegawai</label>
                    <div class="flex gap-2">
                        <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Cari nama atau NIP guru..."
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
                        <th class="py-3.5 px-4 sm:px-6">Nama Guru / Pegawai</th>
                        <th class="py-3.5 px-4">Kewajiban Hari Ini</th>
                        <th class="py-3.5 px-4 font-mono">Masuk</th>
                        <th class="py-3.5 px-4 font-mono">Pulang</th>
                        <th class="py-3.5 px-4">Status Hari Ini</th>
                        <th class="py-3.5 px-4">Sumber</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse ($teachers as $teacher)
                        @php
                            $att = $teacher->attendances->first();
                            $hasAtt = ($att !== null);
                            $status = $hasAtt ? $att->status : 'not_checked_in';
                            $todaySchedule = $teacher->teacherSchedules->first();
                            $hasObligation = ($todaySchedule !== null);
                        @endphp
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-4 px-4 sm:px-6 font-semibold text-white">
                                <div>{{ $teacher->name }}</div>
                                <div class="font-mono text-[11px] text-slate-400 font-normal">NIP: {{ $teacher->nip ?? 'Non-NIP' }}</div>
                            </td>
                            <td class="py-4 px-4 text-xs">
                                @if ($todaySchedule && $todaySchedule->type === 'teaching')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                                        Mengajar
                                    </span>
                                @elseif ($todaySchedule && $todaySchedule->type === 'duty')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/10 text-emerald-300 border border-emerald-500/20">
                                        Piket
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-800 text-slate-500 border border-slate-700">
                                        Tanpa Tugas
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-mono text-xs font-semibold {{ $hasAtt && $att->check_in ? ($status === 'late' ? 'text-amber-400' : 'text-emerald-400') : 'text-slate-500' }}">
                                {{ $hasAtt && $att->check_in ? $att->check_in . ' WIB' : '—' }}
                            </td>
                            <td class="py-4 px-4 font-mono text-xs text-slate-300">
                                {{ $hasAtt && $att->check_out ? $att->check_out . ' WIB' : '—' }}
                            </td>
                            <td class="py-4 px-4">
                                @if ($status === 'present')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        Hadir
                                    </span>
                                @elseif ($status === 'late')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        Terlambat
                                    </span>
                                @elseif ($status === 'sick')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-500/10 text-blue-400 border border-blue-500/20">
                                        Sakit
                                    </span>
                                @elseif ($status === 'permission')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-500/10 text-purple-400 border border-purple-500/20">
                                        Izin
                                    </span>
                                @elseif ($status === 'absent')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                        Alfa
                                    </span>
                                @elseif ($hasObligation)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-800 text-slate-300 border border-slate-700">
                                        Belum Hadir
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-900/60 text-slate-500 border border-slate-800">
                                        Tanpa Tugas
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-xs font-mono text-slate-400">
                                @if ($hasAtt)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $att->source === 'fingerprint' ? 'bg-indigo-500/10 text-indigo-300' : 'bg-amber-500/10 text-amber-300' }}">
                                        {{ ucfirst($att->source) }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-4 px-4 sm:px-6 text-right">
                                @if ($hasObligation || $hasAtt)
                                    <button type="button"
                                        onclick="openModal({{ $teacher->id }}, '{{ addslashes($teacher->name) }}', '{{ $teacher->nip ?? 'Non-NIP' }}', '{{ $status }}', '{{ $hasAtt ? substr($att->check_in ?? '', 0, 5) : '' }}', '{{ $hasAtt ? substr($att->check_out ?? '', 0, 5) : '' }}', '{{ $hasAtt ? addslashes($att->notes ?? '') : '' }}')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-md shadow-indigo-600/20 transition cursor-pointer">
                                        Atur Status
                                    </button>
                                @else
                                    <span class="text-xs text-slate-600 italic">Tidak Wajib Hadir</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500 text-sm">
                                Tidak ada data guru ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($teachers->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $teachers->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Atur Status Guru -->
<div id="modal-status" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl space-y-6 relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
            <div>
                <h3 class="text-lg font-bold text-white tracking-tight">Atur Status Kehadiran Guru</h3>
                <p class="text-xs text-slate-400 mt-0.5">Tanggal: <strong class="text-indigo-400">{{ $today->translatedFormat('d F Y') }}</strong> (Hari Ini)</p>
            </div>
            <button type="button" onclick="closeModal()" class="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
                ✕
            </button>
        </div>

        <form id="form-update-status" method="POST" action="" class="space-y-5">
            @csrf

            <!-- Teacher Info Summary -->
            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800 flex items-center justify-between text-xs">
                <div>
                    <span class="text-slate-500 block">Nama Guru:</span>
                    <strong id="modal-teacher-name" class="text-white text-sm">Budi Santoso</strong>
                </div>
                <div class="text-right">
                    <span class="text-slate-500 block">NIP:</span>
                    <span id="modal-teacher-meta" class="font-mono text-indigo-300">198501012010011001</span>
                </div>
            </div>

            <!-- Radio Options for Status -->
            <div class="space-y-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">Pilih Status Kehadiran:</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                    <label class="p-3 rounded-xl border border-slate-800 bg-slate-950/40 flex items-center gap-2 cursor-pointer hover:border-indigo-500/50 transition">
                        <input type="radio" name="status" value="present" onchange="toggleTimeFields()" class="text-indigo-600 focus:ring-indigo-500">
                        <span class="font-semibold text-emerald-400">Hadir</span>
                    </label>

                    <label class="p-3 rounded-xl border border-slate-800 bg-slate-950/40 flex items-center gap-2 cursor-pointer hover:border-indigo-500/50 transition">
                        <input type="radio" name="status" value="late" onchange="toggleTimeFields()" class="text-indigo-600 focus:ring-indigo-500">
                        <span class="font-semibold text-amber-400">Terlambat</span>
                    </label>

                    <label class="p-3 rounded-xl border border-slate-800 bg-slate-950/40 flex items-center gap-2 cursor-pointer hover:border-indigo-500/50 transition">
                        <input type="radio" name="status" value="sick" onchange="toggleTimeFields()" class="text-indigo-600 focus:ring-indigo-500">
                        <span class="font-semibold text-blue-400">Sakit</span>
                    </label>

                    <label class="p-3 rounded-xl border border-slate-800 bg-slate-950/40 flex items-center gap-2 cursor-pointer hover:border-indigo-500/50 transition">
                        <input type="radio" name="status" value="permission" onchange="toggleTimeFields()" class="text-indigo-600 focus:ring-indigo-500">
                        <span class="font-semibold text-purple-400">Izin</span>
                    </label>

                    <label class="p-3 rounded-xl border border-slate-800 bg-slate-950/40 flex items-center gap-2 cursor-pointer hover:border-indigo-500/50 transition">
                        <input type="radio" name="status" value="absent" onchange="toggleTimeFields()" class="text-indigo-600 focus:ring-indigo-500">
                        <span class="font-semibold text-rose-400">Alfa</span>
                    </label>
                </div>
            </div>

            <!-- Optional Check-in & Check-out inputs (Visible when Present or Late is chosen) -->
            <div id="time-fields" class="space-y-3 pt-2 border-t border-slate-800/80">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="modal-check-in" class="block text-[11px] font-semibold text-slate-400 mb-1">Jam Masuk (Check-In)</label>
                        <input type="time" id="modal-check-in" name="check_in"
                            class="w-full px-3 py-2 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="modal-check-out" class="block text-[11px] font-semibold text-slate-400 mb-1">Jam Pulang (Check-Out)</label>
                        <input type="time" id="modal-check-out" name="check_out"
                            class="w-full px-3 py-2 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>
            </div>

            <!-- Notes / Keterangan -->
            <div class="space-y-1.5">
                <label for="modal-notes" class="block text-[11px] font-semibold text-slate-400">Keterangan / Alasan</label>
                <textarea id="modal-notes" name="notes" rows="2" placeholder="Contoh: Sakit, Tugas Dinas Luar, Fingerprint Error..."
                    class="w-full px-3 py-2 bg-slate-950 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="button" onclick="closeModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Simpan Status
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id, name, nip, currentStatus, checkIn, checkOut, notes) {
        document.getElementById('modal-teacher-name').innerText = name;
        document.getElementById('modal-teacher-meta').innerText = nip;
        document.getElementById('form-update-status').action = `/operator/attendance/teachers/${id}`;

        const radios = document.getElementsByName('status');
        let matched = false;
        radios.forEach(r => {
            if (r.value === currentStatus) {
                r.checked = true;
                matched = true;
            } else {
                r.checked = false;
            }
        });
        if (!matched && radios.length > 0) {
            radios[0].checked = true; // default Hadir
        }

        document.getElementById('modal-check-in').value = checkIn || '';
        document.getElementById('modal-check-out').value = checkOut || '';
        document.getElementById('modal-notes').value = notes || '';

        toggleTimeFields();
        document.getElementById('modal-status').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('modal-status').classList.add('hidden');
    }

    function toggleTimeFields() {
        const selected = document.querySelector('input[name="status"]:checked')?.value;
        const timeBox = document.getElementById('time-fields');
        if (selected === 'present' || selected === 'late') {
            timeBox.classList.remove('hidden');
        } else {
            timeBox.classList.add('hidden');
        }
    }
</script>
@endsection
