@extends('layouts.app')

@section('title', 'Pengaturan Waktu Absensi')
@section('page_title', 'Konfigurasi Sistem')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Pengaturan Waktu Absensi</h2>
            <p class="text-xs text-slate-400">
                @can('attendance-settings.update')
                    Tentukan jendela waktu absensi masuk, jam masuk resmi, batas toleransi, dan absensi pulang.
                @else
                    Informasi jadwal dan rentang waktu operasional presensi sekolah (Mode Baca).
                @endcan
            </p>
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

    @if ($errors->any())
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 space-y-1">
            <div class="font-semibold">Periksa kembali data yang dimasukkan:</div>
            <ul class="list-disc list-inside text-xs text-rose-400 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl">
        @can('attendance-settings.update')
            <form method="POST" action="{{ route('settings.attendance.update') }}" class="space-y-8">
                @csrf
                @method('PUT')

                <!-- Bagian 1: Absensi Masuk -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-slate-800">
                        <span class="p-1.5 rounded-lg bg-indigo-500/10 text-indigo-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">1. Periode Absensi Masuk</h3>
                            <p class="text-xs text-slate-400">Konfigurasi jendela pemindaian masuk dan jam resmi sekolah.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        <div>
                            <label for="check_in_start" class="block text-xs font-semibold text-slate-300 mb-1.5">
                                Mesin Mulai Menerima <span class="text-rose-400">*</span>
                            </label>
                            <input type="time" id="check_in_start" name="check_in_start" value="{{ old('check_in_start', $setting->check_in_start) }}" required
                                class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <span class="block text-[11px] text-slate-500 mt-1">Awal mesin sensor aktif (Contoh: 05:00)</span>
                        </div>

                        <div>
                            <label for="official_check_in_time" class="block text-xs font-semibold text-indigo-300 mb-1.5">
                                Jam Masuk Resmi Sekolah <span class="text-rose-400">*</span>
                            </label>
                            <input type="time" id="official_check_in_time" name="official_check_in_time" value="{{ old('official_check_in_time', $setting->official_check_in_time) }}" required
                                class="w-full px-4 py-2.5 bg-indigo-950/30 border border-indigo-500/50 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <span class="block text-[11px] text-slate-500 mt-1">Patokan hadir tepat waktu (Contoh: 07:00)</span>
                        </div>

                        <div>
                            <label for="check_in_end" class="block text-xs font-semibold text-slate-300 mb-1.5">
                                Batas Akhir Periode Masuk <span class="text-rose-400">*</span>
                            </label>
                            <input type="time" id="check_in_end" name="check_in_end" value="{{ old('check_in_end', $setting->check_in_end) }}" required
                                class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <span class="block text-[11px] text-slate-500 mt-1">Setelah jam ini masuk tidak diterima (Contoh: 09:00)</span>
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Toleransi Keterlambatan -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-slate-800">
                        <span class="p-1.5 rounded-lg bg-amber-500/10 text-amber-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">2. Toleransi Keterlambatan</h3>
                            <p class="text-xs text-slate-400">Waktu dispensasi toleransi sebelum status dinyatakan Terlambat.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="late_tolerance" class="block text-xs font-semibold text-slate-300 mb-1.5">
                                Toleransi Keterlambatan (Menit) <span class="text-rose-400">*</span>
                            </label>
                            <div class="relative">
                                <input type="number" id="late_tolerance" name="late_tolerance" min="0" max="120" value="{{ old('late_tolerance', $setting->late_tolerance) }}" required
                                    class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition pr-16">
                                <span class="absolute inset-y-0 right-0 pr-4 flex items-center text-xs text-slate-500 pointer-events-none">
                                    Menit
                                </span>
                            </div>
                            <span class="block text-[11px] text-slate-500 mt-1">
                                Contoh: Jam 07:00 + toleransi 15 menit $\rightarrow$ Scan s.d. 07:15 = <strong>Hadir</strong>, setelah 07:15 = <strong>Terlambat</strong>.
                            </span>
                        </div>

                        <div>
                            <label for="cooldown_seconds" class="block text-xs font-semibold text-slate-300 mb-1.5">
                                Jeda Anti Duplicate Scan (Detik) <span class="text-rose-400">*</span>
                            </label>
                            <div class="relative">
                                <input type="number" id="cooldown_seconds" name="cooldown_seconds" min="5" max="300" value="{{ old('cooldown_seconds', $setting->cooldown_seconds) }}" required
                                    class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition pr-16">
                                <span class="absolute inset-y-0 right-0 pr-4 flex items-center text-xs text-slate-500 pointer-events-none">
                                    Detik
                                </span>
                            </div>
                            <span class="block text-[11px] text-slate-500 mt-1">
                                Mencegah scan berulang tak sengaja dari orang yang sama dalam waktu singkat.
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Bagian 3: Absensi Pulang -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-slate-800">
                        <span class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">3. Periode Absensi Pulang (Check-Out)</h3>
                            <p class="text-xs text-slate-400">Waktu mulai dan batas akhir pemindaian kepulangan.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="check_out_start" class="block text-xs font-semibold text-slate-300 mb-1.5">
                                Mulai Absensi Pulang <span class="text-rose-400">*</span>
                            </label>
                            <input type="time" id="check_out_start" name="check_out_start" value="{{ old('check_out_start', $setting->check_out_start) }}" required
                                class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <span class="block text-[11px] text-slate-500 mt-1">Scan sebelum jam ini tidak diizinkan pulang (Contoh: 13:00)</span>
                        </div>

                        <div>
                            <label for="check_out_end" class="block text-xs font-semibold text-slate-300 mb-1.5">
                                Batas Akhir Absensi Pulang <span class="text-rose-400">*</span>
                            </label>
                            <input type="time" id="check_out_end" name="check_out_end" value="{{ old('check_out_end', $setting->check_out_end) }}" required
                                class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                            <span class="block text-[11px] text-slate-500 mt-1">Akhir penerimaan absensi pulang harian (Contoh: 18:00)</span>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-800">
                    <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        @else
            <!-- Read-Only View for Operator -->
            <div class="space-y-8">
                <!-- Absensi Masuk -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-slate-800">
                        <span class="p-1.5 rounded-lg bg-indigo-500/10 text-indigo-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Absensi Masuk</h3>
                            <p class="text-xs text-slate-400">Rentang waktu penerimaan kedatangan siswa dan guru.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-xs text-slate-500 block">Mulai</span>
                            <span class="text-xl font-bold font-mono text-white mt-1 block">{{ $setting->check_in_start }} WIB</span>
                            <span class="text-[11px] text-slate-500">Mesin mulai aktif</span>
                        </div>
                        <div class="p-4 rounded-xl bg-indigo-950/30 border border-indigo-500/40">
                            <span class="text-xs text-indigo-300 font-semibold block">Jam Masuk Resmi</span>
                            <span class="text-xl font-bold font-mono text-indigo-300 mt-1 block">{{ $setting->official_check_in_time }} WIB</span>
                            <span class="text-[11px] text-indigo-400">Batas tepat waktu</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-xs text-slate-500 block">Batas Akhir</span>
                            <span class="text-xl font-bold font-mono text-white mt-1 block">{{ $setting->check_in_end }} WIB</span>
                            <span class="text-[11px] text-slate-500">Penutupan presensi masuk</span>
                        </div>
                    </div>
                </div>

                <!-- Absensi Pulang -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-slate-800">
                        <span class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Absensi Pulang</h3>
                            <p class="text-xs text-slate-400">Rentang waktu penerimaan kepulangan siswa dan guru.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-xs text-slate-500 block">Mulai</span>
                            <span class="text-xl font-bold font-mono text-white mt-1 block">{{ $setting->check_out_start }} WIB</span>
                            <span class="text-[11px] text-slate-500">Mesin mulai menerima check-out</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-xs text-slate-500 block">Batas Akhir</span>
                            <span class="text-xl font-bold font-mono text-white mt-1 block">{{ $setting->check_out_end }} WIB</span>
                            <span class="text-[11px] text-slate-500">Penutupan presensi pulang</span>
                        </div>
                    </div>
                </div>

                <!-- Toleransi & Cooldown -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2 border-b border-slate-800">
                        <span class="p-1.5 rounded-lg bg-amber-500/10 text-amber-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Toleransi & Keamanan Sensor</h3>
                            <p class="text-xs text-slate-400">Pengaturan toleransi keterlambatan dan jeda sensor.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-xs text-slate-500 block">Toleransi Keterlambatan</span>
                            <span class="text-xl font-bold font-mono text-amber-400 mt-1 block">{{ $setting->late_tolerance }} Menit</span>
                            <span class="text-[11px] text-slate-500">Dispensasi setelah {{ $setting->official_check_in_time }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-xs text-slate-500 block">Jeda Anti Duplicate Scan</span>
                            <span class="text-xl font-bold font-mono text-white mt-1 block">{{ $setting->cooldown_seconds }} Detik</span>
                            <span class="text-[11px] text-slate-500">Proteksi pemindaian berulang</span>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-950/40 border border-slate-800 text-xs text-slate-400">
                    <span class="font-semibold text-slate-300">Catatan Hak Akses:</span> Akun Operator memiliki akses baca untuk jam absensi. Perubahan konfigurasi waktu hanya dapat dilakukan oleh Administrator Sekolah.
                </div>
            </div>
        @endcan
    </div>
</div>
@endsection
