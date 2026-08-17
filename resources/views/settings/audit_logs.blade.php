@extends('layouts.app')

@section('title', 'Audit Log Aktivitas Sistem')
@section('page_title', 'Audit Log & Rekam Jejak Keamanan')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-white tracking-tight">Audit Log Aktivitas Sistem</h2>
            <p class="text-xs text-slate-400">Rekam jejak seluruh aktivitas administratif, perubahan data master, modifikasi presensi, dan event keamanan.</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-4 sm:p-5 backdrop-blur-sm shadow-xl">
        <form method="GET" action="{{ route('settings.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Pencarian</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari aktivitas, user, atau IP..."
                        class="w-full bg-slate-950/60 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-slate-200 placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @if($search)
                        <a href="{{ route('settings.audit-logs.index') }}" class="absolute right-3 top-2.5 text-slate-500 hover:text-slate-300 text-xs">✕</a>
                    @endif
                </div>
            </div>

            <!-- Role Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Peran (Role)</label>
                <select name="role" onchange="this.form.submit()"
                    class="w-full bg-slate-950/60 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    <option value="">Semua Role</option>
                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="operator" {{ $role === 'operator' ? 'selected' : '' }}>Operator</option>
                </select>
            </div>

            <!-- Action Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Jenis Aktivitas</label>
                <select name="action" onchange="this.form.submit()"
                    class="w-full bg-slate-950/60 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    <option value="">Semua Aktivitas</option>
                    @foreach ($distinctActions as $act)
                        <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Date Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Tanggal</label>
                <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                    class="w-full bg-slate-950/60 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-slate-900/80 border border-slate-800 rounded-3xl overflow-hidden backdrop-blur-sm shadow-xl space-y-0">
        <div class="p-5 sm:p-6 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300">Catatan Aktivitas Sistem</h3>
            </div>
            <span class="text-xs text-slate-400 font-mono">{{ $auditLogs->total() }} Total Log</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-300">
                <thead class="bg-slate-950/50 text-[11px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4 sm:px-6">Waktu & Tanggal</th>
                        <th class="py-3.5 px-4">Pengguna</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Aktivitas</th>
                        <th class="py-3.5 px-4 sm:px-6">Detail / Data yang Diubah</th>
                        <th class="py-3.5 px-4 text-right">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    @forelse ($auditLogs as $log)
                        <tr class="hover:bg-slate-800/40 transition">
                            <!-- Date & Time -->
                            <td class="py-3.5 px-4 sm:px-6 font-mono text-xs text-slate-400 whitespace-nowrap">
                                <div class="font-semibold text-slate-200">{{ $log->created_at->format('d M Y') }}</div>
                                <div class="text-[10px] text-slate-500">{{ $log->created_at->format('H:i:s') }} WIB</div>
                            </td>

                            <!-- User -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-lg bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-[10px] font-bold text-indigo-400 shrink-0">
                                        {{ strtoupper(substr($log->user_name ?? 'U', 0, 1)) }}
                                    </div>
                                    <span class="text-xs font-semibold text-white whitespace-nowrap">{{ $log->user_name }}</span>
                                </div>
                            </td>

                            <!-- Role -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if ($log->user_role === 'admin')
                                    <span class="px-2 py-0.5 rounded-md bg-indigo-500/20 border border-indigo-500/30 text-indigo-300 font-bold text-[10px] uppercase tracking-wider">
                                        Admin
                                    </span>
                                @elseif ($log->user_role === 'operator')
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/20 border border-emerald-500/30 text-emerald-300 font-bold text-[10px] uppercase tracking-wider">
                                        Operator
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-slate-800 border border-slate-700 text-slate-400 text-[10px] uppercase tracking-wider">
                                        {{ $log->user_role ?? 'System' }}
                                    </span>
                                @endif
                            </td>

                            <!-- Action -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-xl bg-slate-800/80 border border-slate-700/80 text-xs font-semibold text-slate-200">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <!-- Description -->
                            <td class="py-3.5 px-4 sm:px-6 text-xs text-slate-300 max-w-md">
                                <div class="leading-relaxed break-words">
                                    {{ $log->description ?? '—' }}
                                </div>
                            </td>

                            <!-- IP Address -->
                            <td class="py-3.5 px-4 text-right font-mono text-xs text-slate-400 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[11px] text-slate-400">
                                    {{ $log->ip_address ?? '127.0.0.1' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500 text-sm">
                                Tidak ada catatan audit log yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($auditLogs->hasPages())
            <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                {{ $auditLogs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
