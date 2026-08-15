@extends('layouts.app')

@section('title', 'Pengaturan Hari Kerja')
@section('page_title', 'Konfigurasi Sistem')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Pengaturan Hari Kerja Sekolah</h2>
            <p class="text-xs text-slate-400">Tentukan hari aktif sekolah. Secara default sekolah menerapkan 6 hari kerja (Senin - Sabtu).</p>
        </div>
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

    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl space-y-6">
        <form method="POST" action="{{ route('settings.working-days.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-3">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">
                    Pilih Hari Aktif Presensi Sekolah:
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($workingDays as $day)
                        <label class="p-4 rounded-xl border {{ $day->is_active ? 'bg-indigo-950/20 border-indigo-500/40' : 'bg-slate-950/40 border-slate-800' }} flex items-center justify-between cursor-pointer hover:border-slate-700 transition">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" name="active_days[]" value="{{ $day->day_of_week }}" {{ $day->is_active ? 'checked' : '' }}
                                    class="w-4 h-4 rounded text-indigo-600 bg-slate-950 border-slate-700 focus:ring-indigo-500">
                                <div>
                                    <span class="text-sm font-bold text-white block">{{ $day->day_name }}</span>
                                    <span class="text-[11px] {{ $day->is_active ? 'text-indigo-300' : 'text-slate-500' }}">
                                        {{ $day->day_name === 'Minggu' ? 'Hari Libur Rutin Mingguan' : ($day->day_name === 'Sabtu' ? 'Hari Sekolah (6 Hari Kerja)' : 'Hari Sekolah Efektif') }}
                                    </span>
                                </div>
                            </div>
                            <span class="text-xs font-mono px-2 py-0.5 rounded {{ $day->is_active ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-slate-800 text-slate-500' }}">
                                {{ $day->is_active ? 'Aktif' : 'Libur' }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-400 space-y-1">
                <span class="font-bold text-white block">ℹ Catatan Sistem:</span>
                <p>• Hari yang <strong>tidak dicentang</strong> akan otomatis menolak pemindaian sidik jari dengan status <em>Bukan Hari Sekolah</em>.</p>
                <p>• Hari <strong>Sabtu</strong> secara default aktif untuk sekolah dengan 6 hari kerja.</p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Simpan Hari Kerja
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
