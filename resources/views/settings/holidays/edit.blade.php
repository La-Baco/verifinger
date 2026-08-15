@extends('layouts.app')

@section('title', 'Edit Hari Libur')
@section('page_title', 'Pengaturan Hari Libur')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Edit Hari Libur: {{ $holiday->name }}</h2>
            <p class="text-xs text-slate-400">Perbarui tanggal, rentang libur, atau status keaktifan hari libur.</p>
        </div>
        <a href="{{ route('settings.holidays.index') }}" class="text-xs font-semibold text-slate-400 hover:text-white transition">
            &larr; Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 space-y-1">
            <div class="font-semibold">Terjadi kesalahan validasi:</div>
            <ul class="list-disc list-inside text-xs text-rose-400">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl">
        <form method="POST" action="{{ route('settings.holidays.update', $holiday) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <!-- Date Range (Tanggal Mulai & Tanggal Selesai) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="date" class="block text-xs font-semibold text-slate-300 mb-1.5">
                            Tanggal Mulai <span class="text-rose-400">*</span>
                        </label>
                        <input type="date" id="date" name="date" value="{{ old('date', $holiday->date->format('Y-m-d')) }}" required
                            class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    </div>

                    <div>
                        <label for="end_date" class="block text-xs font-semibold text-slate-300 mb-1.5">
                            Tanggal Selesai <span class="text-slate-500 text-[11px]">(Opsional jika 1 hari)</span>
                        </label>
                        <input type="date" id="end_date" name="end_date" value="{{ old('end_date', $holiday->end_date ? $holiday->end_date->format('Y-m-d') : '') }}"
                            class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    </div>
                </div>
                <span class="block text-[11px] text-slate-500">
                    💡 <em>Untuk libur rentang beberapa hari, isi tanggal mulai dan tanggal selesai. Jika libur hanya 1 hari, kosongkan tanggal selesai.</em>
                </span>

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Nama Hari Libur / Acara <span class="text-rose-400">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name', $holiday->name) }}" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Keterangan Tambahan
                    </label>
                    <textarea id="description" name="description" rows="3"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">{{ old('description', $holiday->description) }}</textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $holiday->is_active) ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-indigo-600 bg-slate-950 border-slate-700 focus:ring-indigo-500">
                    <label for="is_active" class="text-xs font-semibold text-slate-300 cursor-pointer">
                        Aktifkan Hari Libur Ini (Sistem absensi libur)
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-800">
                <a href="{{ route('settings.holidays.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Perbarui Hari Libur
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
