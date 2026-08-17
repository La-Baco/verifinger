@extends('layouts.app')

@section('title', 'Detail Siswa - ' . $student->name)
@section('page_title', 'Profil & Sidik Jari Siswa')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('students.index') }}" class="text-xs text-slate-400 hover:text-white transition">
                    &larr; Daftar Siswa
                </a>
                <span class="text-slate-600">/</span>
                <span class="text-xs text-indigo-400 font-mono">{{ $student->nis }}</span>
            </div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight mt-1">{{ $student->name }}</h2>
        </div>
        <div class="flex items-center gap-2">
            @can('student.update')
                <a href="{{ route('students.edit', $student) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Edit Data
                </a>
            @endcan

            @can('student.delete')
                <form action="{{ route('students.destroy', $student) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus siswa ini beserta data biometriknya?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-semibold border border-rose-500/20 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                        Hapus
                    </button>
                </form>
            @endcan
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Informasi Siswa -->
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800 pb-3">
                Informasi Siswa
            </h3>

            <div class="space-y-3 text-sm">
                <div>
                    <span class="block text-xs text-slate-500">Nomor Induk Siswa (NIS)</span>
                    <span class="font-mono text-sm font-bold text-indigo-400">{{ $student->nis }}</span>
                </div>

                <div>
                    <span class="block text-xs text-slate-500">Nama Lengkap</span>
                    <span class="text-sm font-semibold text-white">{{ $student->name }}</span>
                </div>

                <div>
                    <span class="block text-xs text-slate-500">Kelas</span>
                    @if ($student->schoolClass)
                        <span class="inline-flex items-center px-2.5 py-1 mt-0.5 rounded-lg text-xs font-bold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                            {{ $student->schoolClass->full_name }} ({{ $student->schoolClass->academic_year }})
                        </span>
                    @else
                        <span class="text-xs text-slate-500 italic">Belum Ada Kelas</span>
                    @endif
                </div>

                <div>
                    <span class="block text-xs text-slate-500">Jenis Kelamin</span>
                    <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded text-xs font-medium {{ $student->gender == 'L' ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : 'bg-pink-500/10 text-pink-400 border border-pink-500/20' }}">
                        {{ $student->gender == 'L' ? 'Laki-laki' : 'Perempuan' }}
                    </span>
                </div>

                <div>
                    <span class="block text-xs text-slate-500">No. HP / WhatsApp</span>
                    <span class="text-sm text-slate-300">{{ $student->phone ?? '-' }}</span>
                </div>

                <div>
                    <span class="block text-xs text-slate-500">Status</span>
                    <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded text-xs font-semibold {{ $student->status == 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' }}">
                        {{ $student->status == 'active' ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div>
                    <span class="block text-xs text-slate-500">Alamat</span>
                    <p class="text-xs text-slate-300 leading-relaxed mt-0.5">{{ $student->address ?? '-' }}</p>
                </div>
            </div>
        </div>

        <!-- Biometrik Sidik Jari (ZK4500) -->
        <div class="lg:col-span-2 bg-slate-900/80 border border-slate-800 rounded-2xl p-6 backdrop-blur-sm shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400">
                        Data Sidik Jari Biometrik
                    </h3>
                    <p class="text-xs text-slate-500">ZK4500 Biometric Fingerprint Registry</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-mono px-2.5 py-1 rounded bg-indigo-950/60 text-indigo-300 border border-indigo-500/30 font-bold">
                        {{ $student->fingerprints->count() }} Terdaftar
                    </span>
                    @can('fingerprint.enroll')
                        <a href="{{ route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id]) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-md shadow-indigo-600/30 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Daftar Sidik Jari
                        </a>
                    @endcan
                </div>
            </div>

            <!-- List of Fingerprint Slots -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @php
                    $registeredFingers = $student->fingerprints->keyBy('finger_name');
                    $defaultSlots = [
                        'Jempol Kanan',
                        'Telunjuk Kanan',
                        'Jari Tengah Kanan',
                        'Jempol Kiri',
                        'Telunjuk Kiri',
                        'Jari Tengah Kiri',
                    ];
                    $allFingerNames = array_unique(array_merge($defaultSlots, $registeredFingers->keys()->toArray()));
                @endphp

                @foreach ($allFingerNames as $slotName)
                    @php
                        $isRegistered = $registeredFingers->has($slotName);
                        $fpItem = $isRegistered ? $registeredFingers->get($slotName) : null;
                    @endphp
                    <div class="p-4 rounded-xl border {{ $isRegistered ? 'bg-indigo-950/20 border-indigo-500/30' : 'bg-slate-950/40 border-slate-800/80' }} flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $isRegistered ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/20' : 'bg-slate-800 text-slate-500' }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-white">{{ $slotName }}</h4>
                                <p class="text-xs {{ $isRegistered ? 'text-emerald-400 font-medium' : 'text-slate-500' }}">
                                    {{ $isRegistered ? 'Sudah terdaftar' : 'Belum terdaftar' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($isRegistered && $fpItem)
                                <span class="inline-flex items-center text-xs font-medium text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-lg border border-emerald-500/20">
                                    Aktif
                                </span>
                                @can('fingerprint.delete')
                                    <form action="{{ route('fingerprint.destroy', $fpItem) }}" method="POST" class="inline" onsubmit="return confirm('Hapus data sidik jari ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus sidik jari" class="p-1.5 rounded-lg text-rose-400 hover:bg-rose-500/10 transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                @endcan
                            @else
                                @can('fingerprint.enroll')
                                    <a href="{{ route('fingerprint.enroll', ['type' => 'student', 'id' => $student->id, 'finger' => $slotName]) }}"
                                        class="inline-flex items-center text-xs font-medium text-indigo-400 hover:text-indigo-300 bg-indigo-500/10 hover:bg-indigo-500/20 px-2.5 py-1 rounded-lg border border-indigo-500/20 transition">
                                        + Rekam
                                    </a>
                                @endcan
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
