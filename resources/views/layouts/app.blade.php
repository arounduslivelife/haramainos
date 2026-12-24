<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    @php $appLogo = \App\Models\Setting::getValue('travel_logo_path', ''); @endphp
    @if (! empty($appLogo))
        <link rel="icon" href="{{ asset('storage/' . $appLogo) }}">
    @endif
    <title>@yield('title', 'Dashboard') — {{ \App\Models\Setting::getValue('travel_name', 'HaramainOS') }}</title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('haramainos_theme') === 'dark' || localStorage.getItem('harmainos_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        window.aiOcrConfig = {
            enabled: @json(\App\Models\Setting::getValue('ai_ocr_enabled', '0') === '1' && ! empty(\App\Models\Setting::getValue('gemini_api_key', ''))),
            url: @json(route('ocr.scan'))
        };
    </script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen text-slate-800 antialiased transition-colors duration-150"
      x-data="{
        mobileMenuOpen: false,
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            try { localStorage.setItem('haramainos_theme', this.darkMode ? 'dark' : 'light'); } catch (e) {}
        }
      }">
    @php
        $travelName = \App\Models\Setting::getValue('travel_name', 'HaramainOS');
        $navItem = fn (bool $active) => $active
            ? 'bg-emerald-500/15 text-emerald-300 ring-1 ring-inset ring-emerald-500/25 font-semibold'
            : 'text-slate-300 hover:bg-slate-800/80 hover:text-white font-medium';
    @endphp

    <div class="min-h-screen flex">
        {{-- Desktop Sidebar (Deep Slate Elegan) --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 bg-[#0f172a] border-r border-slate-800 z-30">
            <div class="h-16 flex items-center gap-3 px-5 border-b border-slate-800">
                <x-company-logo box-class="w-9 h-9 rounded-xl" text-class="text-lg" />
                <div class="min-w-0">
                    <div class="font-bold text-white truncate leading-tight">{{ $travelName }}</div>
                    <div class="text-xs text-emerald-400 font-medium">HaramainOS</div>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Utama</p>
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ $navItem(request()->routeIs('dashboard')) }}">
                        <x-icon name="home" class="w-4 h-4 shrink-0" />
                        <span>Dashboard</span>
                    </a>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Transaksi &amp; Input</p>
                    <div class="space-y-1">
                        <a href="{{ route('registrations.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('registrations.*')) }}">
                            <x-icon name="clipboard-list" class="w-4 h-4 shrink-0" />
                            <span>Registrasi Jemaah</span>
                        </a>
                        <a href="{{ route('operations.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('operations.*')) }}">
                            <x-icon name="plane" class="w-4 h-4 shrink-0" />
                            <span>Operasional Paket</span>
                        </a>
                        <a href="{{ route('pilgrims.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('pilgrims.*')) }}">
                            <x-icon name="users" class="w-4 h-4 shrink-0" />
                            <span>Data Jemaah &amp; Paspor</span>
                        </a>
                        <a href="{{ route('handovers.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('handovers.*')) }}">
                            <x-icon name="package-check" class="w-4 h-4 shrink-0" />
                            <span>Serah Terima Barang</span>
                        </a>
                        <a href="{{ route('purchases.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('purchases.*')) }}">
                            <x-icon name="shopping-cart" class="w-4 h-4 shrink-0" />
                            <span>Pembelian</span>
                        </a>
                        <a href="{{ route('payments.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('payments.*')) }}">
                            <x-icon name="wallet" class="w-4 h-4 shrink-0" />
                            <span>Kwitansi</span>
                        </a>
                        <a href="{{ route('expenses.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('expenses.*')) }}">
                            <x-icon name="receipt" class="w-4 h-4 shrink-0" />
                            <span>Input Biaya Paket</span>
                        </a>
                        <a href="{{ route('journals.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('journals.*')) }}">
                            <x-icon name="book-open" class="w-4 h-4 shrink-0" />
                            <span>Input Jurnal Umum</span>
                        </a>
                    </div>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Laporan &amp; Output</p>
                    <div class="space-y-1">
                        <a href="{{ route('inventory.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('inventory.*')) }}">
                            <x-icon name="boxes" class="w-4 h-4 shrink-0" />
                            <span>Inventori (In / Out)</span>
                        </a>
                        <a href="{{ route('reports.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('reports.*')) }}">
                            <x-icon name="bar-chart" class="w-4 h-4 shrink-0" />
                            <span>Laporan</span>
                        </a>
                        <a href="{{ route('activity-logs.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('activity-logs.*')) }}">
                            <x-icon name="activity" class="w-4 h-4 shrink-0" />
                            <span>Log Aktivitas</span>
                        </a>
                    </div>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Master Data</p>
                    <div class="space-y-1">
                        <a href="{{ route('packages.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('packages.*')) }}">
                            <x-icon name="briefcase" class="w-4 h-4 shrink-0" />
                            <span>Paket Umroh &amp; Haji</span>
                        </a>
                        <a href="{{ route('equipment.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('equipment.*')) }}">
                            <x-icon name="luggage" class="w-4 h-4 shrink-0" />
                            <span>Equipment &amp; Dokumen</span>
                        </a>
                        <a href="{{ route('suppliers.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('suppliers.*')) }}">
                            <x-icon name="truck" class="w-4 h-4 shrink-0" />
                            <span>Master Supplier</span>
                        </a>
                        <a href="{{ route('payment-methods.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('payment-methods.*')) }}">
                            <x-icon name="landmark" class="w-4 h-4 shrink-0" />
                            <span>Kas &amp; Jenis Pembayaran</span>
                        </a>
                        <a href="{{ route('expense-types.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('expense-types.*')) }}">
                            <x-icon name="tags" class="w-4 h-4 shrink-0" />
                            <span>Jenis Biaya Paket</span>
                        </a>
                        <a href="{{ route('coa.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('coa.*')) }}">
                            <x-icon name="folder" class="w-4 h-4 shrink-0" />
                            <span>Daftar Akun (COA)</span>
                        </a>
                    </div>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Sistem</p>
                    <div class="space-y-1">
                        <a href="{{ route('import.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('import.*')) }}">
                            <x-icon name="upload" class="w-4 h-4 shrink-0" />
                            <span>Import Data</span>
                        </a>
                        <a href="{{ route('settings.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('settings.index')) }}">
                            <x-icon name="settings" class="w-4 h-4 shrink-0" />
                            <span>Pengaturan</span>
                        </a>
                        <a href="{{ route('users.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('users.*')) }}">
                            <x-icon name="users" class="w-4 h-4 shrink-0" />
                            <span>Manajemen User</span>
                        </a>
                        <a href="{{ route('system-update.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $navItem(request()->routeIs('system-update.*')) }}">
                            <x-icon name="refresh" class="w-4 h-4 shrink-0" />
                            <span>Pembaruan Sistem</span>
                        </a>
                    </div>
                </div>
            </nav>

            <div class="p-3 border-t border-slate-800">
                <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-800/70 border border-slate-700/60">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-100 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-slate-400 capitalize">{{ auth()->user()->role }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="p-2 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/15 transition">
                            <x-icon name="log-out" class="w-4 h-4" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Mobile Slide-Over Drawer (Deep Slate Seragam) --}}
        <div x-show="mobileMenuOpen" x-cloak class="fixed inset-0 z-50 lg:hidden">
            <div x-show="mobileMenuOpen" x-transition.opacity class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs" @click="mobileMenuOpen = false"></div>
            <div x-show="mobileMenuOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
                 class="relative w-72 max-w-[85vw] h-full bg-[#0f172a] border-r border-slate-800 shadow-xl flex flex-col">
                <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <x-company-logo box-class="w-8 h-8 rounded-lg" text-class="text-base" />
                        <span class="font-bold text-white truncate">{{ $travelName }}</span>
                    </div>
                    <button @click="mobileMenuOpen = false" title="Tutup" class="p-2 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white shrink-0">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>
                <nav class="flex-1 overflow-y-auto p-3 space-y-1">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('dashboard')) }}">
                        <x-icon name="home" class="w-4 h-4 shrink-0" /> <span>Dashboard</span>
                    </a>
                    <p class="px-3 pt-3 pb-1 text-[11px] font-semibold uppercase text-slate-500">Transaksi &amp; Input</p>
                    <a href="{{ route('registrations.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('registrations.*')) }}">
                        <x-icon name="clipboard-list" class="w-4 h-4 shrink-0" /> <span>Registrasi Jemaah</span>
                    </a>
                    <a href="{{ route('operations.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('operations.*')) }}">
                        <x-icon name="plane" class="w-4 h-4 shrink-0" /> <span>Operasional Paket</span>
                    </a>
                    <a href="{{ route('pilgrims.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('pilgrims.*')) }}">
                        <x-icon name="users" class="w-4 h-4 shrink-0" /> <span>Data Jemaah &amp; Paspor</span>
                    </a>
                    <a href="{{ route('handovers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('handovers.*')) }}">
                        <x-icon name="package-check" class="w-4 h-4 shrink-0" /> <span>Serah Terima Barang</span>
                    </a>
                    <a href="{{ route('purchases.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('purchases.*')) }}">
                        <x-icon name="shopping-cart" class="w-4 h-4 shrink-0" /> <span>Pembelian</span>
                    </a>
                    <a href="{{ route('payments.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('payments.*')) }}">
                        <x-icon name="wallet" class="w-4 h-4 shrink-0" /> <span>Kwitansi</span>
                    </a>
                    <a href="{{ route('expenses.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('expenses.*')) }}">
                        <x-icon name="receipt" class="w-4 h-4 shrink-0" /> <span>Input Biaya Paket</span>
                    </a>
                    <a href="{{ route('journals.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('journals.*')) }}">
                        <x-icon name="book-open" class="w-4 h-4 shrink-0" /> <span>Input Jurnal Umum</span>
                    </a>
                    <p class="px-3 pt-3 pb-1 text-[11px] font-semibold uppercase text-slate-500">Laporan &amp; Output</p>
                    <a href="{{ route('inventory.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('inventory.*')) }}">
                        <x-icon name="boxes" class="w-4 h-4 shrink-0" /> <span>Inventori (In / Out)</span>
                    </a>
                    <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('reports.*')) }}">
                        <x-icon name="bar-chart" class="w-4 h-4 shrink-0" /> <span>Laporan</span>
                    </a>
                    <a href="{{ route('activity-logs.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('activity-logs.*')) }}">
                        <x-icon name="activity" class="w-4 h-4 shrink-0" /> <span>Log Aktivitas</span>
                    </a>
                    <p class="px-3 pt-3 pb-1 text-[11px] font-semibold uppercase text-slate-500">Master Data</p>
                    <a href="{{ route('packages.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('packages.*')) }}">
                        <x-icon name="briefcase" class="w-4 h-4 shrink-0" /> <span>Paket Umroh &amp; Haji</span>
                    </a>
                    <a href="{{ route('equipment.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('equipment.*')) }}">
                        <x-icon name="luggage" class="w-4 h-4 shrink-0" /> <span>Equipment &amp; Dokumen</span>
                    </a>
                    <a href="{{ route('suppliers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('suppliers.*')) }}">
                        <x-icon name="truck" class="w-4 h-4 shrink-0" /> <span>Master Supplier</span>
                    </a>
                    <a href="{{ route('payment-methods.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('payment-methods.*')) }}">
                        <x-icon name="landmark" class="w-4 h-4 shrink-0" /> <span>Kas &amp; Jenis Pembayaran</span>
                    </a>
                    <a href="{{ route('expense-types.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('expense-types.*')) }}">
                        <x-icon name="tags" class="w-4 h-4 shrink-0" /> <span>Jenis Biaya Paket</span>
                    </a>
                    <a href="{{ route('coa.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('coa.*')) }}">
                        <x-icon name="folder" class="w-4 h-4 shrink-0" /> <span>Daftar Akun (COA)</span>
                    </a>
                    <p class="px-3 pt-3 pb-1 text-[11px] font-semibold uppercase text-slate-500">Sistem</p>
                    <a href="{{ route('import.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('import.*')) }}">
                        <x-icon name="upload" class="w-4 h-4 shrink-0" /> <span>Import Data</span>
                    </a>
                    <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('settings.index')) }}">
                        <x-icon name="settings" class="w-4 h-4 shrink-0" /> <span>Pengaturan</span>
                    </a>
                    <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('users.*')) }}">
                        <x-icon name="users" class="w-4 h-4 shrink-0" /> <span>Manajemen User</span>
                    </a>
                    <a href="{{ route('system-update.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm {{ $navItem(request()->routeIs('system-update.*')) }}">
                        <x-icon name="refresh" class="w-4 h-4 shrink-0" /> <span>Pembaruan Sistem</span>
                    </a>
                </nav>
                <div class="p-4 border-t border-slate-800">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 font-medium text-sm hover:bg-rose-500/25 transition inline-flex items-center justify-center gap-2">
                            <x-icon name="log-out" class="w-4 h-4 shrink-0" />
                            <span>Keluar ({{ auth()->user()->name }})</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Main Content Area --}}
        <div class="flex-1 flex flex-col lg:pl-64 min-w-0 pb-20 lg:pb-0">
            {{-- Topbar --}}
            <header class="sticky top-0 z-20 h-16 bg-white/90 backdrop-blur border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shadow-2xs">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="mobileMenuOpen = true" title="Buka Menu" class="lg:hidden p-2 -ml-2 rounded-xl text-slate-600 hover:bg-slate-100 shrink-0">
                        <x-icon name="menu" class="w-6 h-6" />
                    </button>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 truncate">@yield('page_title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @yield('header_actions')
                    <button type="button" @click="toggleTheme()"
                            :title="darkMode ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap'"
                            class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 inline-flex items-center justify-center transition shrink-0">
                        <span x-show="!darkMode"><x-icon name="moon" class="w-4 h-4" /></span>
                        <span x-show="darkMode" x-cloak class="text-amber-400"><x-icon name="sun" class="w-4 h-4" /></span>
                    </button>
                </div>
            </header>

            {{-- Flash Messages --}}
            <div class="px-4 sm:px-6 pt-4 space-y-2">
                @if (session('success'))
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2.5">
                        <x-icon name="check" class="w-4 h-4 shrink-0" />
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-2.5">
                        <x-icon name="alert-triangle" class="w-4 h-4 shrink-0" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Page Body --}}
            <main class="flex-1 p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation Bar --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 grid grid-cols-5 h-16">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium {{ request()->routeIs('dashboard') ? 'text-emerald-600' : 'text-slate-500' }}">
            <x-icon name="home" class="w-5 h-5" />
            <span>Home</span>
        </a>
        <a href="{{ route('registrations.index') }}" class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium {{ request()->routeIs('registrations.*') ? 'text-emerald-600' : 'text-slate-500' }}">
            <x-icon name="clipboard-list" class="w-5 h-5" />
            <span>Registrasi</span>
        </a>
        <a href="{{ route('handovers.create') }}" class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium {{ request()->routeIs('handovers.*') ? 'text-emerald-600' : 'text-slate-500' }}">
            <x-icon name="package-check" class="w-5 h-5" />
            <span>Serah</span>
        </a>
        <a href="{{ route('payments.index') }}" class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium {{ request()->routeIs('payments.*') ? 'text-emerald-600' : 'text-slate-500' }}">
            <x-icon name="wallet" class="w-5 h-5" />
            <span>Kwitansi</span>
        </a>
        <button @click="mobileMenuOpen = true" class="flex flex-col items-center justify-center gap-1 text-[10px] font-medium text-slate-500">
            <x-icon name="menu" class="w-5 h-5" />
            <span>Menu</span>
        </button>
    </nav>
</body>
</html>
