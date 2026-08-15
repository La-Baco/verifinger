@extends('layouts.app')

@section('title', 'Tambah Kelas Baru')
@section('page_title', 'Data Master Kelas')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Tambah Kelas Baru</h2>
            <p class="text-xs text-slate-400">Daftarkan rombongan belajar baru ke dalam sistem sekolah.</p>
        </div>
        <a href="{{ route('classes.index') }}" class="text-xs font-semibold text-slate-400 hover:text-white transition">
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
        <form method="POST" action="{{ route('classes.store') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="grade" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Tingkat Kelas <span class="text-rose-400">*</span>
                    </label>
                    <select id="grade" name="grade" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Pilih Tingkat...</option>
                        <option value="X" {{ old('grade') === 'X' ? 'selected' : '' }}>X (Sepuluh)</option>
                        <option value="XI" {{ old('grade') === 'XI' ? 'selected' : '' }}>XI (Sebelas)</option>
                        <option value="XII" {{ old('grade') === 'XII' ? 'selected' : '' }}>XII (Dua Belas)</option>
                    </select>
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Nama Jurusan / Rombel <span class="text-rose-400">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: RPL 1, TKJ 2, IPA 1" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="academic_year" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Tahun Ajaran <span class="text-rose-400">*</span>
                    </label>
                    <input type="text" id="academic_year" name="academic_year" value="{{ old('academic_year', '2026/2027') }}" placeholder="Contoh: 2026/2027" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-slate-300 mb-1.5">
                        Status Kelas <span class="text-rose-400">*</span>
                    </label>
                    <select id="status" name="status" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-800">
                <a href="{{ route('classes.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Simpan Kelas
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
