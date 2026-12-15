@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="max-w-md w-full mx-auto">
    <div class="text-center mb-6">
        <div class="inline-flex justify-center mb-3">
            <x-company-logo box-class="w-16 h-16 rounded-2xl" text-class="text-2xl" />
        </div>
        <h1 class="text-2xl font-bold text-slate-900">{{ \App\Models\Setting::getValue('travel_name', 'HaramainOS') }}</h1>
        <p class="text-sm text-slate-500 mt-1">Masuk untuk mengelola pendataan jemaah, perlengkapan, dan keuangan.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-7">
        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="admin@haramainos.local"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
                @error('email')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input id="password" type="password" name="password" required
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-emerald-600 text-white font-semibold text-sm hover:bg-emerald-700 transition shadow-sm">
                Masuk ke Dashboard
            </button>
        </form>
    </div>
</div>
@endsection

