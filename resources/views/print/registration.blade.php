<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Pendaftaran — {{ $registration->registration_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; margin: 0; padding: 22px 28px; }
        .kop { border-bottom: 2px solid #059669; padding-bottom: 10px; margin-bottom: 14px; text-align: center; }
        .brand { font-size: 16px; font-weight: bold; color: #065f46; text-transform: uppercase; }
        .ppiu { font-size: 10px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .sub { font-size: 9px; color: #475569; margin-top: 2px; }
        .title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 10px 0 4px; }
        .regno { text-align: center; font-size: 10px; color: #059669; font-weight: bold; margin-bottom: 14px; }
        table.form { width: 100%; border-collapse: collapse; }
        table.form td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .no { width: 5%; color: #64748b; }
        .lbl { width: 32%; color: #475569; font-weight: bold; }
        .val { color: #0f172a; }
        .statement { margin-top: 16px; font-size: 10px; line-height: 1.5; color: #334155; }
        .sign { width: 100%; margin-top: 26px; }
        .sign td { width: 50%; text-align: center; font-size: 10px; }
        .space { height: 55px; }
    </style>
</head>
<body>
    @php
        $p = $registration->pilgrim;
        $histMap = ['belum' => 'Belum', '1_kali' => '1 Kali', '2_kali' => '2 Kali', 'lebih_3_kali' => 'Lebih dari 3 Kali'];
    @endphp

    <div class="kop">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                @if (! empty($travel['logo_abs_path']))
                    <td style="width:54px; vertical-align:middle; text-align:left;">
                        <img src="{{ $travel['logo_abs_path'] }}" alt="Logo" style="width:46px; height:46px; object-fit:contain;">
                    </td>
                @endif
                <td style="text-align:{{ ! empty($travel['logo_abs_path']) ? 'left' : 'center' }}; vertical-align:middle;">
                    <div class="brand">{{ $travel['name'] }}</div>
                    @if (! empty($travel['ppiu']))
                        <div class="ppiu">NO. PPIU : {{ $travel['ppiu'] }}</div>
                    @endif
                    <div class="sub">
                        {{ $travel['address'] }} • Telp: {{ $travel['phone'] }} • {{ $travel['email'] }}
                        @if (! empty($travel['website'])) • {{ $travel['website'] }} @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title">Formulir Pendaftaran {{ strtoupper($registration->package->type) }}</div>
    <div class="regno">No. Registrasi: {{ $registration->registration_no }} • Tanggal: {{ $registration->created_at->format('d/m/Y') }}</div>

    <table class="form">
        <tr><td class="no">1.</td><td class="lbl">Nama Lengkap</td><td class="val"><strong>{{ $p->full_name }}</strong> (NIK: {{ $p->nik }})</td></tr>
        <tr><td class="no">2.</td><td class="lbl">Tempat / Tanggal Lahir</td><td class="val">{{ $p->birth_place ?? '-' }}, {{ $p->birth_date?->format('d F Y') ?? '-' }}</td></tr>
        <tr><td class="no">3.</td><td class="lbl">Jenis Kelamin</td><td class="val">{{ $p->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}</td></tr>
        <tr><td class="no">4.</td><td class="lbl">Alamat Lengkap</td><td class="val">{{ $p->address ?? '-' }}</td></tr>
        <tr><td class="no">5.</td><td class="lbl">No. Telepon / WhatsApp</td><td class="val">{{ $p->phone ?? '-' }}</td></tr>
        <tr><td class="no">6.</td><td class="lbl">Pekerjaan</td><td class="val">{{ $p->occupation ?? '-' }}</td></tr>
        <tr><td class="no">7.</td><td class="lbl">Nama Mahrom</td><td class="val">{{ $registration->mahrom_name ?? '-' }}</td></tr>
        <tr><td class="no">8.</td><td class="lbl">Hubungan Mahrom</td><td class="val">{{ $registration->mahrom_relation ?? '-' }}</td></tr>
        <tr><td class="no">9.</td><td class="lbl">Nama Ayah Kandung</td><td class="val">{{ $p->father_name ?? '-' }}</td></tr>
        <tr><td class="no">10.</td><td class="lbl">Nama Ibu Kandung</td><td class="val">{{ $p->mother_name ?? '-' }}</td></tr>
        <tr><td class="no">11.</td><td class="lbl">Nama Kakek</td><td class="val">{{ $p->grandfather_name ?? '-' }}</td></tr>
        <tr><td class="no">12.</td><td class="lbl">Sudah Pernah Haji</td><td class="val">{{ $histMap[$p->haji_history ?? 'belum'] ?? 'Belum' }}</td></tr>
        <tr><td class="no">13.</td><td class="lbl">Sudah Pernah Umroh</td><td class="val">{{ $histMap[$p->umroh_history ?? 'belum'] ?? 'Belum' }}</td></tr>
        <tr><td class="no">14.</td><td class="lbl">Status Paspor</td><td class="val">{{ $registration->passport ? 'Ya — No. ' . $registration->passport->passport_number . ($registration->passport->expiry_date ? ' (Exp: ' . $registration->passport->expiry_date->format('d/m/Y') . ')' : '') : 'Belum Memiliki / Belum Diinput' }}</td></tr>
        <tr><td class="no">15.</td><td class="lbl">Program Paket</td><td class="val"><strong>{{ $registration->package->name }}</strong> (Berangkat: {{ $registration->package->departure_date->format('d M Y') }})</td></tr>
        <tr><td class="no">16.</td><td class="lbl">Tipe Kamar</td><td class="val">{{ strtoupper($registration->room_type) }}</td></tr>
        <tr><td class="no">17.</td><td class="lbl">Riwayat Penyakit</td><td class="val">{{ $p->medical_history ?: 'Tidak Ada' }}</td></tr>
        <tr><td class="no">18.</td><td class="lbl">Menggunakan Kursi Roda</td><td class="val">{{ $registration->needs_wheelchair ? 'Ya' : 'Tidak' }}</td></tr>
        <tr><td class="no">19.</td><td class="lbl">Referensi / Sumber Info</td><td class="val">{{ $registration->referral_source ?? '-' }}{{ $registration->referral_name ? ' — ' . $registration->referral_name : '' }}</td></tr>
    </table>

    <div class="statement">
        Dengan ini saya menyatakan akan turut serta dalam rombongan {{ ucfirst($registration->package->type) }} bersama
        <strong>{{ $travel['name'] }}</strong>, dan akan mematuhi seluruh peraturan serta kebijakan yang berlaku.
    </div>

    <table class="sign">
        <tr>
            <td>
                Petugas Pendaftaran
                <div class="space"></div>
                ( {{ $registration->registrar?->name ?? 'Admin' }} )
            </td>
            <td>
                Calon Jemaah {{ ucfirst($registration->package->type) }}
                <div class="space"></div>
                ( {{ $p->full_name }} )
            </td>
        </tr>
    </table>
</body>
</html>

