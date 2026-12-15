@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page_title', 'Log Aktivitas User')

@section('content')
<div class="space-y-5">
    {{-- Filter Bar --}}
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi aktivitas..."
               class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">

        <select name="module" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Modul</option>
            @foreach ($modules as $mod)
                <option value="{{ $mod }}" @selected(request('module') === $mod)>{{ ucfirst($mod) }}</option>
            @endforeach
        </select>

        <select name="action" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Aksi</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected(request('action') === $act)>{{ ucfirst($act) }}</option>
            @endforeach
        </select>

        <select name="user_id" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua User</option>
            @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" title="Filter" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shrink-0">
                <x-icon name="filter" class="w-4 h-4" />
            </button>
            <a href="{{ route('activity-logs.index') }}" title="Reset Filter" class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center hover:bg-slate-50 shrink-0">
                <x-icon name="rotate-ccw" class="w-4 h-4" />
            </a>
        </div>
    </form>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Modul / Aksi</th>
                    <th class="px-4 py-3">Deskripsi</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50/70" x-data="{ open: false }">
                        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-500">
                            {{ $log->created_at->format('d M Y H:i:s') }}
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-800 whitespace-nowrap">
                            {{ $log->user?->name ?? 'Sistem' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-semibold">{{ $log->module }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-semibold ml-1">{{ $log->action }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <div>{{ $log->description }}</div>
                            @if ($log->old_values || $log->new_values)
                                <button type="button" @click="open = !open" class="text-xs text-emerald-600 font-medium mt-1 hover:underline">
                                    <span x-show="!open">Lihat detail perubahan</span>
                                    <span x-show="open" x-cloak>Tutup detail</span>
                                </button>
                                <div x-show="open" x-cloak class="mt-2 grid grid-cols-2 gap-2 text-xs font-mono">
                                    <pre class="p-2 rounded bg-rose-50 text-rose-900 overflow-x-auto">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    <pre class="p-2 rounded bg-emerald-50 text-emerald-900 overflow-x-auto">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-400 font-mono whitespace-nowrap">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada catatan aktivitas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards (Table-to-Card) --}}
    <div class="md:hidden space-y-3">
        @forelse ($logs as $log)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-sm text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</span>
                    <span class="text-xs text-slate-400">{{ $log->created_at->format('d M H:i') }}</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-semibold">{{ $log->module }}</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-xs font-semibold">{{ $log->action }}</span>
                </div>
                <p class="text-sm text-slate-700">{{ $log->description }}</p>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada catatan aktivitas.
            </div>
        @endforelse
    </div>

    <div>{{ $logs->links() }}</div>
</div>
@endsection

