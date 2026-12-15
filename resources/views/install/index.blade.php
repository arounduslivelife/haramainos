@extends('layouts.guest')

@section('title', 'Instalasi Awal HaramainOS')

@section('content')
<div class="max-w-2xl w-full mx-auto"
     x-data="{
        step: 1,
        testing: false,
        testOk: false,
        testMessage: '',
        submitting: false,
        db_host: @js(old('db_host', $defaults['db_host'])),
        db_port: @js(old('db_port', $defaults['db_port'])),
        db_database: @js(old('db_database', $defaults['db_database'])),
        db_username: @js(old('db_username', $defaults['db_username'])),
        db_password: '',
        async testDb() {
            this.testing = true;
            this.testMessage = '';
            try {
                const res = await fetch('{{ route('install.test') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        db_host: this.db_host,
                        db_port: this.db_port,
                        db_database: this.db_database,
                        db_username: this.db_username,
                        db_password: this.db_password
                    })
                });
                const data = await res.json();
                this.testOk = res.ok && data.success;
                this.testMessage = data.message || 'Gagal memeriksa koneksi.';
            } catch (e) {
                this.testOk = false;
                this.testMessage = 'Terjadi kesalahan jaringan saat tes koneksi.';
            } finally {
                this.testing = false;
            }
        }
     }">

    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-600 text-white font-bold text-2xl shadow-md mb-3 shrink-0">
            H
        </div>
        <h1 class="text-2xl font-bold text-slate-900">Setup Wizard HaramainOS</h1>
        <p class="text-sm text-slate-500 mt-1">Inisiasi database, akun admin, dan data bawaan (COA, pembayaran, perlengkapan) secara otomatis.</p>
    </div>

    {{-- Step Indicator --}}
    <div class="grid grid-cols-3 gap-2 mb-6">
        <button type="button" @click="step = 1" class="p-2.5 rounded-xl border text-left transition"
                :class="step === 1 ? 'bg-emerald-50 border-emerald-500 text-emerald-800' : 'bg-white border-slate-200 text-slate-500'">
            <div class="text-[11px] font-semibold uppercase">Langkah 1</div>
            <div class="text-xs sm:text-sm font-bold truncate">Cek Server</div>
        </button>
        <button type="button" @click="step = 2" class="p-2.5 rounded-xl border text-left transition"
                :class="step === 2 ? 'bg-emerald-50 border-emerald-500 text-emerald-800' : 'bg-white border-slate-200 text-slate-500'">
            <div class="text-[11px] font-semibold uppercase">Langkah 2</div>
            <div class="text-xs sm:text-sm font-bold truncate">Database</div>
        </button>
        <button type="button" @click="step = 3" class="p-2.5 rounded-xl border text-left transition"
                :class="step === 3 ? 'bg-emerald-50 border-emerald-500 text-emerald-800' : 'bg-white border-slate-200 text-slate-500'">
            <div class="text-[11px] font-semibold uppercase">Langkah 3</div>
            <div class="text-xs sm:text-sm font-bold truncate">Admin &amp; Install</div>
        </button>
    </div>

    @if (session('error'))
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('install.run') }}" @submit="submitting = true"
          class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-7">
        @csrf

        {{-- STEP 1: Server Check --}}
        <div x-show="step === 1" class="space-y-5">
            <div>
                <h2 class="text-lg font-bold text-slate-900">1. Pemeriksaan Kebutuhan Server</h2>
                <p class="text-sm text-slate-500">Pastikan semua ekstensi PHP dan izin folder berstatus siap.</p>
            </div>

            <div class="space-y-2 text-sm">
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50">
                    <span class="font-medium">PHP Version (Min. 8.2)</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $requirements['php_ok'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                        {{ $requirements['php_version'] }} {{ $requirements['php_ok'] ? '✓' : '✗' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2">
                    @foreach ($requirements['extensions'] as $ext => $ok)
                        <div class="flex items-center justify-between px-3 py-2 rounded-xl border {{ $ok ? 'border-emerald-200 bg-emerald-50/50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }} text-xs font-medium">
                            <span>{{ $ext }}</span>
                            <span>{{ $ok ? '✓' : '✗' }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2 space-y-1.5">
                    @foreach ($requirements['permissions'] as $dir => $ok)
                        <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50 text-xs">
                            <span class="font-mono text-slate-700">{{ $dir }}</span>
                            <span class="font-semibold {{ $ok ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $ok ? 'Writable ✓' : 'Tidak bisa ditulis ✗' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button type="button" @click="step = 2" @disabled(! $allPassed)
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-semibold text-sm hover:bg-emerald-700 disabled:opacity-50 transition">
                    Lanjut ke Konfigurasi Database →
                </button>
            </div>
        </div>

        {{-- STEP 2: Database & App --}}
        <div x-show="step === 2" x-cloak class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">2. Konfigurasi Aplikasi &amp; Database</h2>
                <p class="text-sm text-slate-500">Masukkan detail koneksi MariaDB / MySQL Anda.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Travel / Aplikasi</label>
                    <input type="text" name="travel_name" value="{{ old('travel_name', $defaults['app_name']) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">URL Aplikasi</label>
                    <input type="url" name="app_url" value="{{ old('app_url', $defaults['app_url']) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tipe Database</label>
                    <select name="db_connection" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                        <option value="mariadb" @selected(old('db_connection', $defaults['db_connection']) === 'mariadb')>MariaDB</option>
                        <option value="mysql" @selected(old('db_connection', $defaults['db_connection']) === 'mysql')>MySQL</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Host Database</label>
                    <input type="text" name="db_host" x-model="db_host" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Port</label>
                    <input type="number" name="db_port" x-model="db_port" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Database</label>
                    <input type="text" name="db_database" x-model="db_database" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Username Database</label>
                    <input type="text" name="db_username" x-model="db_username" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Password Database</label>
                    <input type="password" name="db_password" x-model="db_password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
            </div>

            <div class="pt-1">
                <button type="button" @click="testDb()" :disabled="testing"
                        class="px-4 py-2 rounded-xl border border-emerald-600 text-emerald-700 font-semibold text-xs hover:bg-emerald-50 transition">
                    <span x-show="!testing">Tes Koneksi Database</span>
                    <span x-show="testing">Menguji koneksi...</span>
                </button>
                <div x-show="testMessage" x-cloak class="mt-2 p-3 rounded-xl text-xs font-medium"
                     :class="testOk ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200'"
                     x-text="testMessage"></div>
            </div>

            <div class="pt-3 flex items-center justify-between">
                <button type="button" @click="step = 1" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                    ← Kembali
                </button>
                <button type="button" @click="step = 3" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-semibold text-sm hover:bg-emerald-700 transition">
                    Lanjut ke Akun Admin →
                </button>
            </div>
        </div>

        {{-- STEP 3: Admin Account & Install --}}
        <div x-show="step === 3" x-cloak class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">3. Buat Akun Admin &amp; Inisiasi Data</h2>
                <p class="text-sm text-slate-500">Sistem akan otomatis membuat tabel, COA standar travel umroh, jenis pembayaran, jenis biaya, checklist dokumen, dan template perlengkapan.</p>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Admin</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name', 'Administrator') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email Login</label>
                    <input type="email" name="admin_email" value="{{ old('admin_email', 'admin@haramainos.local') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                        <input type="password" name="admin_password" required minlength="6"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password</label>
                        <input type="password" name="admin_password_confirmation" required minlength="6"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                    </div>
                </div>
            </div>

            <div class="pt-3 flex items-center justify-between">
                <button type="button" @click="step = 2" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                    ← Kembali
                </button>
                <button type="submit" :disabled="submitting"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 text-white font-semibold text-sm hover:bg-emerald-700 disabled:opacity-60 transition shadow-sm">
                    <span x-show="!submitting">Install &amp; Inisiasi Database</span>
                    <span x-show="submitting">Sedang menginstall...</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

