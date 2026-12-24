@extends('layouts.app')

@section('title', 'Manajemen User')
@section('page_title', 'Manajemen User')

@section('content')
@php
    $totalUsers = $users->count();
    $activeUsers = $users->where('is_active', true)->count();
    $inactiveUsers = $totalUsers - $activeUsers;
@endphp

<div class="space-y-5 max-w-5xl mx-auto" x-data="{ search: '', statusFilter: 'all', showPassword: false }">
    {{-- 3 Kartu Ringkasan (Tetap rapi 3 kolom di layar portrait smartphone) --}}
    <div class="grid grid-cols-3 gap-2.5 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 sm:p-5 shadow-xs">
            <div class="text-[10px] sm:text-xs font-semibold uppercase text-slate-400">Total User</div>
            <div class="mt-1 text-xl sm:text-2xl font-bold text-slate-900">{{ $totalUsers }}</div>
            <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5 hidden sm:block">Akun terdaftar</div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-3.5 sm:p-5 shadow-xs">
            <div class="text-[10px] sm:text-xs font-semibold uppercase text-emerald-600">Aktif</div>
            <div class="mt-1 text-xl sm:text-2xl font-bold text-emerald-700">{{ $activeUsers }}</div>
            <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5 hidden sm:block">Dapat login</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 sm:p-5 shadow-xs">
            <div class="text-[10px] sm:text-xs font-semibold uppercase text-slate-400">Nonaktif</div>
            <div class="mt-1 text-xl sm:text-2xl font-bold text-slate-600">{{ $inactiveUsers }}</div>
            <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5 hidden sm:block">Akses dibekukan</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Form Tambah User Baru --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-xs space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                    <x-icon name="plus" class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">Tambah User Baru</h2>
                    <p class="text-xs text-slate-500">Buat akun akses untuk admin / staf operasional.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.users.store') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Siti Rahmawati"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="staf@travelanda.id"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password * <span class="font-normal text-slate-400">(min. 6 karakter)</span></label>
                    <div class="flex gap-2">
                        <input :type="showPassword ? 'text' : 'password'" name="password" required minlength="6" placeholder="••••••••"
                               class="flex-1 min-w-0 px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                        <button type="button" @click="showPassword = !showPassword" title="Lihat Password"
                                class="w-10 h-10 rounded-xl border border-slate-300 bg-white text-slate-600 inline-flex items-center justify-center hover:bg-slate-50 shrink-0 cursor-pointer">
                            <x-icon name="eye" class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition inline-flex items-center justify-center gap-2 shadow-xs cursor-pointer">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Tambah User Admin</span>
                </button>
            </form>
        </div>

        {{-- Daftar Pengguna dengan Pencarian & Filter Status --}}
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">Daftar Pengguna</h2>
                    <p class="text-xs text-slate-500">Kelola status aktif/nonaktif akun pengguna HaramainOS.</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="statusFilter = 'all'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="statusFilter === 'all' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">Semua</button>
                    <button type="button" @click="statusFilter = 'active'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="statusFilter === 'active' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">Aktif</button>
                    <button type="button" @click="statusFilter = 'inactive'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="statusFilter === 'inactive' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">Nonaktif</button>
                </div>
            </div>

            <div class="relative">
                <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input type="text" x-model="search" placeholder="Cari nama atau email pengguna..."
                       class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
            </div>

            <div class="space-y-2.5">
                @foreach ($users as $u)
                    @php
                        $initials = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
                        $searchBlob = strtolower($u->name . ' ' . $u->email . ' ' . $u->role);
                        $isMe = $u->id === auth()->id();
                    @endphp
                    <div x-show="(statusFilter === 'all' || (statusFilter === 'active' && {{ $u->is_active ? 'true' : 'false' }}) || (statusFilter === 'inactive' && {{ $u->is_active ? 'false' : 'true' }})) && (!search.trim() || @js($searchBlob).includes(search.trim().toLowerCase()))"
                         class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl font-bold text-xs flex items-center justify-center shrink-0 {{ $u->is_active ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600' }}">
                                {{ $initials ?: 'U' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-sm text-slate-900 truncate">{{ $u->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $u->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-500 truncate mt-0.5">{{ $u->email }} • <span class="uppercase font-semibold">{{ $u->role }}</span></div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-200">
                            @if (! $isMe)
                                <form method="POST" action="{{ route('settings.users.toggle', $u) }}" class="w-full sm:w-auto">
                                    @csrf
                                    <button type="submit"
                                            class="w-full sm:w-auto px-3.5 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $u->is_active ? 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }}">
                                        {{ $u->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Kembali' }}
                                    </button>
                                </form>
                            @else
                                <span class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-700 font-semibold">Akun Anda (Sedang Login)</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

