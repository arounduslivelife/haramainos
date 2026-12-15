@extends('layouts.app')

@section('title', 'Biaya Paket (Kas Keluar)')
@section('page_title', 'Kas Keluar Biaya Paket')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Form Catat Kas Keluar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs h-fit space-y-4">
        <div>
            <h2 class="font-bold text-slate-900">Catat Pengeluaran Paket</h2>
            <p class="text-xs text-slate-500">Tiket pesawat, hotel, visa, muthowif, bus, dll. Otomatis terjurnal ke akun beban &amp; masuk Laba/Rugi Paket.</p>
        </div>

        <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Untuk Paket *</label>
                <select name="package_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">-- Pilih Paket --</option>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}">{{ $pkg->code }} — {{ $pkg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Biaya *</label>
                <select name="expense_type_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    @foreach ($expenseTypes as $et)
                        <option value="{{ $et->id }}">{{ $et->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
                    <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal (Rp) *</label>
                    <input type="text" name="amount" data-rupiah required placeholder="15.000.000" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm font-bold">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keluar dari Kas / Bank *</label>
                <select name="payment_method_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
                    @foreach ($paymentMethods as $pm)
                        <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Vendor / Penerima</label>
                <input type="text" name="vendor_name" placeholder="Contoh: Garuda / Provider Visa" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Nota / Bukti (opsional)</label>
                <input type="file" name="proof_photo" accept="image/*" capture="environment" class="text-xs text-slate-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Keterangan tambahan..." class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                Simpan Kas Keluar
            </button>
        </form>
    </div>

    {{-- Daftar Pengeluaran --}}
    <div class="lg:col-span-2 space-y-4">
        <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-3.5 flex flex-wrap gap-2.5 items-center justify-between">
            <div class="flex flex-wrap gap-2 flex-1">
                <select name="package_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Paket</option>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}" @selected((string) request('package_id') === (string) $pkg->id)>{{ $pkg->name }}</option>
                    @endforeach
                </select>
                <select name="expense_type_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white">
                    <option value="">Semua Jenis Biaya</option>
                    @foreach ($expenseTypes as $et)
                        <option value="{{ $et->id }}" @selected((string) request('expense_type_id') === (string) $et->id)>{{ $et->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="text-xs font-semibold text-slate-600">
                Total: <span class="text-rose-600 font-mono text-sm">{{ \App\Support\Format::rupiah($totalFiltered) }}</span>
            </div>
        </form>

        <div class="space-y-2.5">
            @forelse ($expenses as $exp)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs text-slate-400">{{ $exp->expense_no }}</span>
                            <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 text-xs font-semibold">{{ $exp->expenseType->name }}</span>
                        </div>
                        <div class="font-bold text-slate-900 mt-1">{{ $exp->package->name }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $exp->expense_date->format('d M Y') }} • {{ $exp->paymentMethod->name }}
                            @if ($exp->vendor_name) • Vendor: {{ $exp->vendor_name }} @endif
                        </div>
                    </div>
                    <div class="text-left sm:text-right">
                        <div class="font-mono font-bold text-rose-600">{{ \App\Support\Format::rupiah($exp->amount) }}</div>
                        @if ($exp->proof_photo_path)
                            <a href="{{ asset('storage/' . $exp->proof_photo_path) }}" target="_blank" class="text-xs text-emerald-700 hover:underline">Lihat Bukti</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">Belum ada catatan pengeluaran paket.</div>
            @endforelse
        </div>

        <div>{{ $expenses->links() }}</div>
    </div>
</div>
@endsection

