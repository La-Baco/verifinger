@extends('layouts.app')

@section('title', 'Pendaftaran Sidik Jari - ' . $person->name)
@section('page_title', 'Pendaftaran Sidik Jari Biometrik')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ $type === 'student' ? route('students.show', $person) : route('teachers.show', $person) }}" class="text-xs text-slate-400 hover:text-white transition">
                    &larr; Kembali ke Profil
                </a>
                <span class="text-slate-600">/</span>
                <span class="text-xs text-indigo-400 font-mono">{{ $type === 'student' ? $person->nis : ($person->nip ?? 'Non-NIP') }}</span>
            </div>
            <h2 class="text-xl font-bold text-white tracking-tight mt-1">Daftarkan Sidik Jari: {{ $person->name }}</h2>
            <p class="text-xs text-slate-400">Perekaman 3x pemindaian jari untuk menghasilkan template biometrik presisi tinggi.</p>
        </div>
    </div>

    <!-- Alert / Errors -->
    @if (session('error'))
        <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-300 flex items-center gap-2">
            <svg class="w-5 h-5 text-rose-400 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-6 sm:p-8 backdrop-blur-sm shadow-xl space-y-6">
        <!-- Form Info -->
        <form id="enroll-form" method="POST" action="{{ route('fingerprint.enroll.store', ['type' => $type, 'id' => $id]) }}" class="space-y-6">
            @csrf

            <!-- Target Person Info -->
            <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold text-sm">
                        {{ substr($person->name, 0, 1) }}
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-white">{{ $person->name }}</h4>
                        <p class="text-xs text-slate-400">
                            {{ $type === 'student' ? 'Siswa (NIS: ' . $person->nis . ')' : 'Guru (NIP: ' . ($person->nip ?? 'Non-NIP') . ')' }}
                        </p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $person->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400' }}">
                    {{ ucfirst($person->status) }}
                </span>
            </div>

            <!-- Finger Selection -->
            <div>
                <label for="finger_select" class="block text-sm font-medium text-slate-300 mb-1.5">
                    Pilih Posisi Jari yang Didaftarkan <span class="text-rose-400">*</span>
                </label>
                <select id="finger_select" onchange="updateFingerSelection()"
                    class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    <option value="Jempol Kanan|1" {{ in_array('Jempol Kanan', $existingFingers) ? 'disabled' : '' }}>Jempol Kanan {{ in_array('Jempol Kanan', $existingFingers) ? '(Sudah Ada)' : '' }}</option>
                    <option value="Telunjuk Kanan|2" {{ in_array('Telunjuk Kanan', $existingFingers) ? 'disabled' : '' }}>Telunjuk Kanan {{ in_array('Telunjuk Kanan', $existingFingers) ? '(Sudah Ada)' : '' }}</option>
                    <option value="Jari Tengah Kanan|3" {{ in_array('Jari Tengah Kanan', $existingFingers) ? 'disabled' : '' }}>Jari Tengah Kanan {{ in_array('Jari Tengah Kanan', $existingFingers) ? '(Sudah Ada)' : '' }}</option>
                    <option value="Jempol Kiri|6" {{ in_array('Jempol Kiri', $existingFingers) ? 'disabled' : '' }}>Jempol Kiri {{ in_array('Jempol Kiri', $existingFingers) ? '(Sudah Ada)' : '' }}</option>
                    <option value="Telunjuk Kiri|7" {{ in_array('Telunjuk Kiri', $existingFingers) ? 'disabled' : '' }}>Telunjuk Kiri {{ in_array('Telunjuk Kiri', $existingFingers) ? '(Sudah Ada)' : '' }}</option>
                    <option value="Jari Tengah Kiri|8" {{ in_array('Jari Tengah Kiri', $existingFingers) ? 'disabled' : '' }}>Jari Tengah Kiri {{ in_array('Jari Tengah Kiri', $existingFingers) ? '(Sudah Ada)' : '' }}</option>
                </select>

                <input type="hidden" name="finger_name" id="finger_name" value="Jempol Kanan">
                <input type="hidden" name="finger_index" id="finger_index" value="1">
            </div>

            <!-- Enrollment Steps Visual Guidance -->
            <div class="p-5 rounded-2xl bg-indigo-950/20 border border-indigo-500/30 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                    Prosedur Perekaman 3 Tahap Resmi ZKTeco
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <div class="flex items-center gap-2 font-semibold text-white">
                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px]">1</span>
                            <span>Sentuhan 1</span>
                        </div>
                        <p class="text-slate-400 mt-1 text-[11px]">Tempelkan jari pertama kali pada sensor.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <div class="flex items-center gap-2 font-semibold text-white">
                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px]">2</span>
                            <span>Sentuhan 2</span>
                        </div>
                        <p class="text-slate-400 mt-1 text-[11px]">Angkat sebentar, lalu tempelkan kembali.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                        <div class="flex items-center gap-2 font-semibold text-white">
                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px]">3</span>
                            <span>Sentuhan 3</span>
                        </div>
                        <p class="text-slate-400 mt-1 text-[11px]">Penggabungan master template & simpan.</p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <a href="{{ $type === 'student' ? route('students.show', $person) : route('teachers.show', $person) }}"
                    class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800 text-sm font-medium transition cursor-pointer">
                    Batal
                </a>
                <button type="submit" id="btn-submit-enroll" onclick="showEnrollLoading()"
                    class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-sm font-semibold shadow-lg shadow-indigo-600/30 transition cursor-pointer inline-flex items-center gap-2">
                    <svg id="icon-finger" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0c0 1.554.26 3.048.739 4.437M12 11a4 4 0 01-4-4"></path>
                    </svg>
                    <span id="btn-text">Mulai Perekaman Sidik Jari</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function updateFingerSelection() {
        const select = document.getElementById('finger_select');
        const [name, index] = select.value.split('|');
        document.getElementById('finger_name').value = name;
        document.getElementById('finger_index').value = index;
    }

    function showEnrollLoading() {
        const btn = document.getElementById('btn-submit-enroll');
        const text = document.getElementById('btn-text');
        const icon = document.getElementById('icon-finger');

        btn.disabled = true;
        text.innerText = 'Perekaman aktif... Tempelkan jari 3x pada sensor';
        icon.classList.add('animate-pulse');

        document.getElementById('enroll-form').submit();
    }

    document.addEventListener('DOMContentLoaded', updateFingerSelection);
</script>
@endsection
