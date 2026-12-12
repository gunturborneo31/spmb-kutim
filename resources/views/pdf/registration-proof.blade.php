<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pendaftaran {{ $registration->registration_number }}</title>
    <style>
        @page { margin: 28px 36px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #13302c; }
        .kop { border-bottom: 3px double #ca8a04; padding-bottom: 8px; margin-bottom: 14px; }
        .kop td { vertical-align: middle; }
        .kop .name { font-size: 16px; font-weight: bold; }
        .kop .muted { color: #5b726e; font-size: 10px; }
        h1 { font-size: 14px; text-align: center; margin: 6px 0 2px; letter-spacing: 1px; }
        .subtitle { text-align: center; color: #5b726e; margin-bottom: 14px; }
        .number { font-family: DejaVu Sans Mono, monospace; font-size: 18px; font-weight: bold; color: #0f766e; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data td { padding: 4px 6px; border-bottom: 1px solid #dce6e3; vertical-align: top; }
        table.data td.label { width: 34%; color: #5b726e; }
        .section { margin-top: 14px; font-weight: bold; color: #0f3d3a; border-left: 3px solid #0f766e; padding-left: 6px; }
        .note { margin-top: 18px; padding: 8px 10px; background: #fef3c7; border: 1px solid #f5d77a; font-size: 10px; }
        .footer { margin-top: 24px; }
        .footer td { vertical-align: top; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
    <table class="kop" width="100%">
        <tr>
            <td width="70">
                @if ($logo)
                    <img src="{{ $logo }}" alt="Logo" style="height: 60px;">
                @endif
            </td>
            <td>
                <div class="muted">PEMERINTAH KABUPATEN {{ mb_strtoupper(config('spmb.regency')) }}</div>
                <div class="name">{{ mb_strtoupper(config('spmb.organizer')) }}</div>
                <div class="muted">SPMB SMP se-Kabupaten {{ config('spmb.regency') }}</div>
            </td>
        </tr>
    </table>

    <h1>BUKTI PENDAFTARAN</h1>
    <div class="subtitle">Sistem Penerimaan Murid Baru Tahun Pelajaran {{ $registration->academicYear->name }}</div>

    <table width="100%">
        <tr>
            <td>
                <div class="muted" style="color:#5b726e;">Nomor pendaftaran</div>
                <div class="number">{{ $registration->registration_number }}</div>
                <div style="margin-top:4px;">Jalur <strong>{{ $registration->admissionPath?->type->label() }}</strong> · {{ $registration->channel->label() }}</div>
                <div style="color:#5b726e;">Dikirim {{ $registration->submitted_at?->translatedFormat('d F Y, H:i') }} WITA</div>
            </td>
            <td width="120" style="text-align:right;">
                <img src="{{ $qrCode }}" alt="QR" style="width: 110px; height: 110px;">
            </td>
        </tr>
    </table>

    @php($applicant = $registration->applicant)

    <div class="section">Data calon peserta didik</div>
    <table class="data">
        <tr><td class="label">Nama lengkap</td><td>{{ $applicant?->name }}</td></tr>
        <tr><td class="label">NISN</td><td class="mono">{{ $applicant?->nisn }}</td></tr>
        <tr><td class="label">Jenis kelamin</td><td>{{ $applicant?->gender?->label() }}</td></tr>
        <tr><td class="label">Tempat, tanggal lahir</td><td>{{ $applicant?->birth_place }}, {{ $applicant?->birth_date?->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="label">Sekolah asal</td><td>{{ $registration->originSchool?->name }} (NPSN {{ $registration->originSchool?->npsn }})</td></tr>
        <tr><td class="label">Alamat</td><td>{{ $applicant?->address }}, RT {{ $applicant?->rt ?? '-' }}/RW {{ $applicant?->rw ?? '-' }}, {{ $applicant?->village }}, {{ $applicant?->district }}</td></tr>
        <tr><td class="label">Nomor HP</td><td>{{ $applicant?->phone }}</td></tr>
    </table>

    <div class="section">Sekolah tujuan</div>
    <table class="data">
        @forelse ($registration->choices as $choice)
            <tr>
                <td class="label">Pilihan {{ $choice->priority }}</td>
                <td>{{ $choice->school->name }} (NPSN {{ $choice->school->npsn }}) · {{ $choice->distanceLabel() }} garis lurus{{ $choice->in_zone ? ' · dalam zona' : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="2">-</td></tr>
        @endforelse
    </table>

    <div class="section">Berkas yang diunggah</div>
    <table class="data">
        @forelse ($registration->documents as $document)
            <tr><td class="label">{{ $document->type->label() }}</td><td>{{ $document->status->label() }}</td></tr>
        @empty
            <tr><td colspan="2">-</td></tr>
        @endforelse
    </table>

    <div class="note">
        Simpan bukti ini. Status verifikasi dan hasil seleksi dapat dicek di {{ $qrUrl }} dengan nomor pendaftaran dan tanggal lahir.
        Pengumuman hasil: {{ $registration->academicYear->announcement_on->translatedFormat('d F Y') }}.
    </div>

    <table class="footer" width="100%">
        <tr>
            <td></td>
            <td width="45%" style="text-align:center;">
                {{ $applicant?->district ?? config('spmb.regency') }}, {{ $registration->submitted_at?->translatedFormat('d F Y') }}<br>
                Pendaftar,<br><br><br><br>
                <strong>{{ $applicant?->name }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
