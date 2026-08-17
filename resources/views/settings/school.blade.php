@extends('layouts.app')

@section('title', 'Pengaturan Sekolah')
@section('page_title', 'Profil & Identitas Sekolah')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Pengaturan Profil Sekolah</h2>
            <p class="text-xs text-slate-400">Kelola identitas resmi sekolah untuk kop surat, rekapitulasi, dan dokumen PDF presensi.</p>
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

    <!-- Form Container -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-3xl p-6 sm:p-8 backdrop-blur-sm shadow-xl">
        <form method="POST" action="{{ route('settings.school.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Nama Sekolah -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">Nama Sekolah <span class="text-rose-400">*</span></label>
                    <input type="text" name="school_name" value="{{ old('school_name', $school['school_name'] ?? '') }}" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error('school_name')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- NPSN -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">NPSN (Nomor Pokok Sekolah Nasional)</label>
                    <input type="text" name="npsn" value="{{ old('npsn', $school['npsn'] ?? '') }}"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error('npsn')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Nama Kepala Sekolah -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">Nama Kepala Sekolah <span class="text-rose-400">*</span></label>
                    <input type="text" name="headmaster_name" value="{{ old('headmaster_name', $school['headmaster_name'] ?? '') }}" required
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error('headmaster_name')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- NIP Kepala Sekolah -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">NIP Kepala Sekolah</label>
                    <input type="text" name="headmaster_nip" value="{{ old('headmaster_nip', $school['headmaster_nip'] ?? '') }}"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error('headmaster_nip')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tahun Ajaran -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">Tahun Ajaran Aktif <span class="text-rose-400">*</span></label>
                    <input type="text" name="academic_year" value="{{ old('academic_year', $school['academic_year'] ?? '2025/2026') }}" required
                        placeholder="Contoh: 2025/2026"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error('academic_year')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Semester -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">Semester Aktif <span class="text-rose-400">*</span></label>
                    <select name="semester" required
                        class="w-full px-3 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <option value="Ganjil" {{ old('semester', $school['semester'] ?? '') === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                        <option value="Genap" {{ old('semester', $school['semester'] ?? '') === 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                    </select>
                    @error('semester')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- No Telepon -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">Nomor Telepon Sekolah</label>
                    <input type="text" name="phone" value="{{ old('phone', $school['phone'] ?? '') }}"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error('phone')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email Sekolah -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-2">Alamat Email Resmi</label>
                    <input type="email" name="email" value="{{ old('email', $school['email'] ?? '') }}"
                        class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    @error('email')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Alamat Lengkap -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-2">Alamat Lengkap Sekolah</label>
                <textarea name="address" rows="3"
                    class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">{{ old('address', $school['address'] ?? '') }}</textarea>
                @error('address')
                    <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
