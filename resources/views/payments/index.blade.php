@extends('layouts.app')

@section('title', 'Kwitansi Pembayaran')
@section('page_title', 'Kwitansi Pembayaran & Tabungan')

@section('header_actions')
    <a href="{{ route('payments.create') }}" title="Buat Kwitansi Baru"
       class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 transition shadow-xs shrink-0">
        <x-icon name="plus" class="w-5 h-5" />
    </a>
@endsection

@section('content')
<div class="space-y-4">
    <form method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. kwitansi, nama pembayar, atau jemaah..."
               class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        <select name="payment_method_id" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">Semua Metode Pembayaran</option>
            @foreach ($paymentMethods as $pm)
                <option value="{{ $pm->id }}" @selected((string) request('payment_method_id') === (string) $pm->id)>{{ $pm->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" title="Filter" class="w-10 h-10 rounded-xl bg-emerald-600 text-white inline-flex items-center justify-center shrink-0">
                <x-icon name="filter" class="w-4 h-4" />
            </button>
            <a href="{{ route('payments.index') }}" title="Reset" class="w-10 h-10 rounded-xl border border-slate-300 text-slate-600 inline-flex items-center justify-center shrink-0">
                <x-icon name="rotate-ccw" class="w-4 h-4" />
            </a>
        </div>
    </form>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-4 py-3">No. Kwitansi / Tanggal</th>
                    <th class="px-4 py-3">Pembayar (Disetor Oleh)</th>
                    <th class="px-4 py-3">Alokasi Jemaah</th>
                    <th class="px-4 py-3">Jenis &amp; Kas / Bank</th>
                    <th class="px-4 py-3 text-right">Total Nominal</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payments as $pay)
                    @php
                        $payerDisplay = $pay->payer_name ?: ($pay->registration?->pilgrim?->full_name ?? '-');
                        $typeLabel = \App\Support\Format::paymentTypeLabel($pay->payment_type);
                        $typeClass = match ($pay->payment_type) {
                            'dp' => 'bg-amber-50 text-amber-700',
                            'full' => 'bg-emerald-50 text-emerald-700',
                            'savings' => 'bg-indigo-50 text-indigo-700',
                            'multi' => 'bg-purple-50 text-purple-700',
                            default => 'bg-sky-50 text-sky-700',
                        };
                        $firstPhone = $pay->items->first()?->pilgrim?->phone ?? $pay->registration?->pilgrim?->phone ?? '';
                        $waNumber = \App\Support\Format::whatsappPhone($firstPhone);
                        $signedPdfUrl = route('share.payment', ['payment' => $pay->id, 'token' => \App\Support\Format::paymentShareToken($pay->id, (string) $pay->receipt_no)]);
                        $travelLabel = \App\Models\Setting::getValue('travel_name', 'HaramainOS');
                        $waLines = [
                            "*KWITANSI PEMBAYARAN — {$travelLabel}*",
                            "No: {$pay->receipt_no}",
                            "Tanggal: {$pay->payment_date->format('d/m/Y')}",
                            "Diterima dari: {$payerDisplay}",
                            "Jenis: {$typeLabel}",
                            "Total: *" . \App\Support\Format::rupiah($pay->amount) . "*",
                            "Terbilang: _" . \App\Support\Format::terbilang($pay->amount) . "_",
                            "",
                            "Download / Lihat PDF Kwitansi:",
                            $signedPdfUrl,
                        ];
                        $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode(implode("\n", $waLines));
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-mono font-bold text-slate-800 text-xs">{{ $pay->receipt_no }}</div>
                            <div class="text-xs text-slate-400">{{ $pay->payment_date->format('d M Y') }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900">{{ $payerDisplay }}</div>
                            @if ($pay->notes)
                                <div class="text-xs text-slate-500 truncate max-w-[200px]">{{ $pay->notes }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs space-y-1">
                            @if ($pay->items->isNotEmpty())
                                @foreach ($pay->items as $it)
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-semibold text-slate-800">{{ $it->pilgrim?->full_name }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $it->allocation_type === 'savings' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700' }}">
                                            {{ $it->allocation_type === 'savings' ? 'Tabungan' : ($it->registration?->package?->name ?? 'Paket') }}
                                        </span>
                                        <span class="font-mono text-slate-500">({{ \App\Support\Format::rupiah($it->amount) }})</span>
                                    </div>
                                @endforeach
                            @elseif ($pay->registration)
                                <a href="{{ route('registrations.show', $pay->registration) }}" class="font-semibold text-slate-800 hover:text-emerald-700">
                                    {{ $pay->registration->pilgrim?->full_name }}
                                </a>
                                <div class="text-[11px] text-slate-500">{{ $pay->registration->package?->name }}</div>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs space-y-1">
                            <div><span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $typeClass }}">{{ $typeLabel }}</span></div>
                            <div class="text-slate-600">{{ $pay->paymentMethod?->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">{{ \App\Support\Format::rupiah($pay->amount) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ $waUrl }}" target="_blank" title="Kirim Link PDF Kwitansi ke WhatsApp"
                                   class="w-8 h-8 rounded-lg bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                                    <x-icon name="message-circle" class="w-4 h-4" />
                                </a>
                                <a href="{{ route('print.payment', $pay) }}" target="_blank" title="Cetak Kwitansi PDF"
                                   class="w-8 h-8 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center hover:bg-slate-900 shrink-0">
                                    <x-icon name="printer" class="w-4 h-4" />
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada kwitansi yang diterbitkan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse ($payments as $pay)
            @php
                $payerDisplay = $pay->payer_name ?: ($pay->registration?->pilgrim?->full_name ?? '-');
                $typeLabel = \App\Support\Format::paymentTypeLabel($pay->payment_type);
                $typeClass = match ($pay->payment_type) {
                    'dp' => 'bg-amber-50 text-amber-700',
                    'full' => 'bg-emerald-50 text-emerald-700',
                    'savings' => 'bg-indigo-50 text-indigo-700',
                    'multi' => 'bg-purple-50 text-purple-700',
                    default => 'bg-sky-50 text-sky-700',
                };
                $firstPhone = $pay->items->first()?->pilgrim?->phone ?? $pay->registration?->pilgrim?->phone ?? '';
                $waNumber = \App\Support\Format::whatsappPhone($firstPhone);
                $signedPdfUrl = route('share.payment', ['payment' => $pay->id, 'token' => \App\Support\Format::paymentShareToken($pay->id, (string) $pay->receipt_no)]);
                $travelLabel = \App\Models\Setting::getValue('travel_name', 'HaramainOS');
                $waLines = [
                    "*KWITANSI PEMBAYARAN — {$travelLabel}*",
                    "No: {$pay->receipt_no}",
                    "Tanggal: {$pay->payment_date->format('d/m/Y')}",
                    "Diterima dari: {$payerDisplay}",
                    "Jenis: {$typeLabel}",
                    "Total: *" . \App\Support\Format::rupiah($pay->amount) . "*",
                    "Terbilang: _" . \App\Support\Format::terbilang($pay->amount) . "_",
                    "",
                    "Download / Lihat PDF Kwitansi:",
                    $signedPdfUrl,
                ];
                $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode(implode("\n", $waLines));
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-mono text-xs text-slate-400">{{ $pay->receipt_no }} • {{ $pay->payment_date->format('d M Y') }}</div>
                        <div class="font-bold text-slate-900">{{ $payerDisplay }}</div>
                        <div class="flex items-center gap-1.5 flex-wrap mt-1">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $typeClass }}">{{ $typeLabel }}</span>
                            <span class="text-xs text-slate-500">{{ $pay->paymentMethod?->name }}</span>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-mono font-bold text-emerald-700">{{ \App\Support\Format::rupiah($pay->amount) }}</div>
                    </div>
                </div>
                <div class="text-xs text-slate-600 space-y-0.5 pt-1 border-t border-slate-100">
                    @if ($pay->items->isNotEmpty())
                        @foreach ($pay->items as $it)
                            <div>• <strong>{{ $it->pilgrim?->full_name }}</strong> — {{ $it->allocation_type === 'savings' ? 'Tabungan' : ($it->registration?->package?->name ?? 'Paket') }} ({{ \App\Support\Format::rupiah($it->amount) }})</div>
                        @endforeach
                    @elseif ($pay->registration)
                        <div>• <strong>{{ $pay->registration->pilgrim?->full_name }}</strong> — {{ $pay->registration->package?->name }}</div>
                    @endif
                </div>
                <div class="pt-1 flex justify-end gap-1.5">
                    <a href="{{ $waUrl }}" target="_blank" title="Kirim Link PDF Kwitansi ke WhatsApp"
                       class="w-8 h-8 rounded-lg bg-emerald-600 text-white inline-flex items-center justify-center hover:bg-emerald-700 shrink-0">
                        <x-icon name="message-circle" class="w-4 h-4" />
                    </a>
                    <a href="{{ route('print.payment', $pay) }}" target="_blank" title="Cetak Kwitansi"
                       class="w-8 h-8 rounded-lg bg-slate-800 text-white inline-flex items-center justify-center shrink-0">
                        <x-icon name="printer" class="w-4 h-4" />
                    </a>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">Belum ada kwitansi.</div>
        @endforelse
    </div>

    <div>{{ $payments->links() }}</div>
</div>
@endsection
