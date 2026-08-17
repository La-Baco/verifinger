@extends('layouts.app')

@section('title', 'Backup & Restore Database')
@section('page_title', 'Backup & Restore Database')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Backup & Restore Database</h2>
            <p class="text-xs text-slate-400">Cadangkan seluruh data master, template sidik jari, dan catatan presensi untuk mencegah kehilangan data.</p>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session('success'))
        <div class="rounded-2xl bg-emerald-500/10 border border-emerald-500/20 p-4 text-sm text-emerald-300 flex items-center gap-3 shadow-lg shadow-emerald-500/5">
            <svg class="w-5 h-5 text-emerald-400 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 flex items-center gap-3 shadow-lg shadow-rose-500/5">
            <svg class="w-5 h-5 text-rose-400 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 space-y-1">
            <div class="font-semibold">Periksa kembali data yang diunggah:</div>
            <ul class="list-disc list-inside text-xs text-rose-400 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- CARD 1: BACKUP DATABASE -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 sm:p-8 backdrop-blur-sm shadow-xl flex flex-col justify-between space-y-6">
            <div class="space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-800">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-indigo-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-white uppercase tracking-wider">Backup Database</h3>
                        <p class="text-xs text-slate-400">Ekspor seluruh skema dan catatan data sistem.</p>
                    </div>
                </div>

                <p class="text-xs text-slate-300 leading-relaxed">
                    Proses backup akan menghasilkan file dump SQL lengkap yang mencakup:
                </p>

                <div class="grid grid-cols-2 gap-2 text-xs text-slate-400">
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Data Siswa & Kelas
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Data Guru & Pegawai
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Template Sidik Jari
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Riwayat & Log Presensi
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Jadwal Tugas & Piket
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Waktu, Libur & Profil
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.backup.store') }}" class="pt-4 border-t border-slate-800/80">
                @csrf
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-xs font-bold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    <span>Backup Database Sekarang</span>
                </button>
            </form>
        </div>

        <!-- CARD 2: RESTORE DATABASE -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 sm:p-8 backdrop-blur-sm shadow-xl flex flex-col justify-between space-y-6">
            <div class="space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-800">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/20 border border-amber-500/30 flex items-center justify-center text-amber-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-white uppercase tracking-wider">Restore Database</h3>
                        <p class="text-xs text-slate-400">Pulihkan database dari file cadangan sebelumnya.</p>
                    </div>
                </div>

                <!-- Warning Alert -->
                <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-300 space-y-1">
                    <div class="flex items-center gap-2 font-bold text-amber-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span>Peringatan Penting:</span>
                    </div>
                    <p class="leading-relaxed">
                        Restore database akan mengganti data saat ini dengan data dari backup. Pastikan Anda sudah memiliki backup terbaru sebelum melanjutkan.
                    </p>
                </div>
            </div>

            <!-- Restore Form -->
            <form id="restore-form" method="POST" action="{{ route('settings.backup.restore') }}" enctype="multipart/form-data" class="space-y-4 pt-4 border-t border-slate-800/80">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">Pilih File Backup (.sql / .sqlite)</label>
                    <input type="file" id="backup_file_input" name="backup_file" accept=".sql,.sqlite" required
                        class="w-full text-xs text-slate-300 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700 bg-slate-950/60 border border-slate-700/80 rounded-xl cursor-pointer">
                </div>

                <button type="button" onclick="openRestoreModal()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-amber-600 hover:bg-amber-500 active:bg-amber-700 text-white text-xs font-bold shadow-lg shadow-amber-600/30 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                    </svg>
                    <span>Restore Database</span>
                </button>
            </form>
        </div>
    </div>

    <!-- BACKUP LIST TABLE -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-3xl overflow-hidden backdrop-blur-sm shadow-xl space-y-0">
        <div class="p-5 sm:p-6 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300">Daftar File Backup Tersimpan</h3>
            </div>
            <span class="text-xs text-slate-400 font-mono">{{ count($backups) }} File</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/50 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">Nama File</th>
                        <th class="py-3.5 px-4">Tanggal Pembuatan</th>
                        <th class="py-3.5 px-4">Ukuran</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @forelse ($backups as $b)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-4 px-4 sm:px-6 font-mono text-xs font-semibold text-white">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    <span>{{ $b['filename'] }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-xs text-slate-400 font-mono">
                                {{ $b['created_at'] }}
                            </td>
                            <td class="py-4 px-4 font-mono text-xs text-slate-300">
                                <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300 font-semibold">
                                    {{ $b['size_formatted'] }}
                                </span>
                            </td>
                            <td class="py-4 px-4 sm:px-6 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Download Button -->
                                    <a href="{{ route('settings.backup.download', $b['filename']) }}" title="Unduh File Backup"
                                        class="p-2 text-indigo-400 hover:text-indigo-300 hover:bg-indigo-500/10 rounded-xl transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                        </svg>
                                    </a>

                                    <!-- Delete Button -->
                                    <form action="{{ route('settings.backup.destroy', $b['filename']) }}" method="POST" class="inline" onsubmit="return confirm('Hapus file cadangan database ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus File Backup"
                                            class="p-2 text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 rounded-xl transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-500 text-sm">
                                Belum ada file backup database yang dibuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- RESTORE CONFIRMATION MODAL -->
<div id="restore-modal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-md hidden items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl space-y-6 animate-fadeIn">
        <div class="w-14 h-14 rounded-2xl bg-rose-500/20 border border-rose-500/40 text-rose-400 flex items-center justify-center mx-auto">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </div>

        <div class="text-center space-y-2">
            <h3 class="text-lg font-extrabold text-white">Konfirmasi Restore Database</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                Restore database akan mengganti seluruh data saat ini dengan data dari backup. Pastikan Anda sudah memiliki backup terbaru sebelum melanjutkan.
            </p>
        </div>

        <div class="flex items-center justify-center gap-3 pt-2">
            <button type="button" onclick="closeRestoreModal()" class="w-1/2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="submitRestoreForm()" class="w-1/2 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 active:bg-rose-700 text-white text-xs font-bold shadow-lg shadow-rose-600/30 transition cursor-pointer">
                Ya, Restore
            </button>
        </div>
    </div>
</div>

<script>
    function openRestoreModal() {
        const fileInput = document.getElementById('backup_file_input');
        if (!fileInput.files || fileInput.files.length === 0) {
            alert('Silakan pilih file backup (.sql / .sqlite) terlebih dahulu.');
            return;
        }

        const modal = document.getElementById('restore-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRestoreModal() {
        const modal = document.getElementById('restore-modal');
        modal.classList.remove('flex');
        modal.classList.add('hidden');
    }

    function submitRestoreForm() {
        closeRestoreModal();
        document.getElementById('restore-form').submit();
    }
</script>
@endsection
