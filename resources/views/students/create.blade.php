@extends('layouts.app')

@section('title', 'Tambah Siswa')
@section('page_title', 'Tambah Data Siswa')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Formulir Tambah Siswa</h2>
            <p class="text-xs text-slate-400">Lengkapi data pokok siswa baru dan pilih rombel kelas.</p>
        </div>
        <a href="{{ route('students.index') }}" class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300">
            <div class="font-semibold mb-1">Periksa kembali data yang dimasukkan:</div>
            <ul class="list-disc list-inside text-xs space-y-1 text-rose-400">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl">
        <form method="POST" action="{{ route('students.store') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="nis" class="block text-sm font-medium text-slate-300 mb-1.5">
                        NIS (Nomor Induk Siswa) <span class="text-rose-400">*</span>
                    </label>
                    <input type="text" id="nis" name="nis" value="{{ old('nis') }}" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-300 mb-1.5">
                        Nama Lengkap <span class="text-rose-400">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>

                <div>
                    <label for="class_id" class="block text-sm font-medium text-slate-300 mb-1.5">
                        Kelas Siswa
                    </label>
                    <select id="class_id" name="class_id"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="">Pilih Kelas (Opsional)...</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" {{ old('class_id') == $class->id ? 'selected' : '' }}>
                                {{ $class->full_name }} ({{ $class->academic_year }})
                            </option>
                        @endforeach
                    </select>
                    @if ($classes->isEmpty())
                        <p class="text-[11px] text-amber-400 mt-1">
                            Belum ada kelas aktif. <a href="{{ route('classes.create') }}" class="underline hover:text-amber-300">Tambahkan kelas terlebih dahulu</a>.
                        </p>
                    @endif
                </div>

                <div>
                    <label for="gender" class="block text-sm font-medium text-slate-300 mb-1.5">
                        Jenis Kelamin <span class="text-rose-400">*</span>
                    </label>
                    <select id="gender" name="gender" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="L" {{ old('gender') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('gender') == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-300 mb-1.5">
                        Nomor HP / WhatsApp
                    </label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-slate-300 mb-1.5">
                        Status Siswa <span class="text-rose-400">*</span>
                    </label>
                    <select id="status" name="status" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="block text-sm font-medium text-slate-300 mb-1.5">
                        Alamat Tinggal
                    </label>
                    <textarea id="address" name="address" rows="3"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">{{ old('address') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <a href="{{ route('students.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800 text-sm font-medium transition cursor-pointer">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Simpan Siswa
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
