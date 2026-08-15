@extends('layouts.app')

@section('title', 'Edit Jadwal Tugas Guru')
@section('page_title', 'Edit Jadwal Tugas Guru')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Edit Jadwal Tugas Guru</h2>
            <p class="text-xs text-slate-400">Perbarui data penugasan harian guru.</p>
        </div>
        <a href="{{ route('teacher-schedules.index') }}" class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Kembali ke Daftar
        </a>
    </div>

    @if (session('error'))
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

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

    <!-- Form Card -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl">
        <form action="{{ route('teacher-schedules.update', $teacherSchedule) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Guru -->
            <div>
                <label for="teacher_id" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Pilih Guru / Pegawai <span class="text-rose-400">*</span>
                </label>
                <select name="teacher_id" id="teacher_id" required
                    class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition @error('teacher_id') border-rose-500 @enderror">
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" {{ old('teacher_id', $teacherSchedule->teacher_id) == $teacher->id ? 'selected' : '' }}>
                            {{ $teacher->name }} (NIP: {{ $teacher->nip ?? 'Non-NIP' }})
                        </option>
                    @endforeach
                </select>
                @error('teacher_id')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Hari -->
            <div>
                <label for="day_of_week" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Hari Penugasan <span class="text-rose-400">*</span>
                </label>
                <select name="day_of_week" id="day_of_week" required
                    class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition @error('day_of_week') border-rose-500 @enderror">
                    @foreach($workingDays as $wd)
                        <option value="{{ $wd->day_of_week }}" {{ old('day_of_week', $teacherSchedule->day_of_week) == $wd->day_of_week ? 'selected' : '' }}>
                            {{ $wd->day_name }}
                        </option>
                    @endforeach
                </select>
                @error('day_of_week')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Jenis Tugas -->
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">
                    Jenis Tugas <span class="text-rose-400">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="relative flex flex-col p-4 border rounded-xl cursor-pointer hover:border-indigo-500 transition {{ old('type', $teacherSchedule->type) === 'teaching' ? 'border-indigo-500 bg-indigo-500/10 ring-1 ring-indigo-500' : 'border-slate-800 bg-slate-950/40' }}">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-sm text-white">Mengajar</span>
                            <input type="radio" name="type" value="teaching" {{ old('type', $teacherSchedule->type) === 'teaching' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500 bg-slate-900 border-slate-700">
                        </div>
                        <p class="text-xs text-slate-400">Tugas mengajar kelas.</p>
                    </label>

                    <label class="relative flex flex-col p-4 border rounded-xl cursor-pointer hover:border-emerald-500 transition {{ old('type', $teacherSchedule->type) === 'duty' ? 'border-emerald-500 bg-emerald-500/10 ring-1 ring-emerald-500' : 'border-slate-800 bg-slate-950/40' }}">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-sm text-white">Piket</span>
                            <input type="radio" name="type" value="duty" {{ old('type', $teacherSchedule->type) === 'duty' ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500 bg-slate-900 border-slate-700">
                        </div>
                        <p class="text-xs text-slate-400">Tugas piket operasional sekolah harian.</p>
                    </label>
                </div>
                @error('type')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status -->
            <div>
                <label for="status" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Status Penugasan <span class="text-rose-400">*</span>
                </label>
                <select name="status" id="status" required
                    class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    <option value="active" {{ old('status', $teacherSchedule->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ old('status', $teacherSchedule->status) === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                @error('status')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <a href="{{ route('teacher-schedules.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800 text-sm font-medium transition cursor-pointer">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    Perbarui Jadwal Tugas
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
