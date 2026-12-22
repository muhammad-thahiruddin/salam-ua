<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Tugas Auditor AMI</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; line-height: 1.45; margin: 24px 32px; }
        .kop { width: 100%; border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 16px; text-align: center; }
        .kop img { width: 100%; max-height: 95px; object-fit: contain; }
        .judul { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; margin-top: 8px; }
        .nomor { text-align: center; font-size: 10.5px; margin-bottom: 16px; }
        table.info { width: 100%; border-collapse: collapse; margin: 10px 0 16px; }
        table.info td { padding: 4px 6px; vertical-align: top; }
        table.info td.label { width: 32%; font-weight: bold; }
        .ttd-wrap { width: 100%; margin-top: 28px; }
        .ttd-wrap td { vertical-align: top; }
        .qr-box { font-size: 8.5px; color: #444; }
        .qr-box img { width: 88px; height: 88px; }
        .ttd-img { height: 72px; margin: 4px 0; }
    </style>
</head>
<body>
    <div class="kop">
        @if (file_exists($kopPath))
            <img src="{{ $kopPath }}" alt="Kop Surat LPM Universitas Annuqayah">
        @else
            <strong>LEMBAGA PENJAMINAN MUTU (LPM) UNIVERSITAS ANNUQAYAH</strong>
        @endif
    </div>

    <div class="judul">SURAT TUGAS AUDITOR AUDIT MUTU INTERNAL</div>
    <div class="nomor">Nomor: {{ $nomor }}</div>

    <p>Ketua Lembaga Penjaminan Mutu (LPM) Universitas Annuqayah menugaskan kepada:</p>

    <table class="info">
        <tr><td class="label">Nama Auditor</td><td>: {{ $penilai->user?->name }}</td></tr>
        <tr><td class="label">NIDN / Email</td><td>: {{ $penilai->user?->nidn ?: '—' }} / {{ $penilai->user?->email }}</td></tr>
        <tr><td class="label">Peran Penugasan</td><td>: {{ str_replace('_', ' ', strtoupper($penilai->peran)) }}</td></tr>
    </table>

    <p>Untuk melaksanakan Audit Mutu Internal (AMI) pada:</p>

    <table class="info">
        <tr><td class="label">Siklus AMI</td><td>: {{ $sesi->siklusAmi?->nama ?? 'Penilaian Mandiri / Simulasi' }}</td></tr>
        <tr><td class="label">UPPS / Fakultas</td><td>: {{ $sesi->prodi?->unit?->nama }}</td></tr>
        <tr><td class="label">Program Studi</td><td>: {{ $sesi->prodi?->nama }} ({{ $sesi->prodi?->jenjang?->value }})</td></tr>
        <tr><td class="label">Instrumen LAM</td><td>: {{ $sesi->versiInstrumen?->nama }}</td></tr>
        <tr><td class="label">Tanggal & Sesi Visitasi</td><td>: {{ $sesi->tanggal_visitasi?->format('d M Y') ?? 'Menyesuaikan jadwal' }} {{ $sesi->sesi_waktu ? '(Sesi ' . ucfirst($sesi->sesi_waktu) . ')' : '' }}</td></tr>
        <tr><td class="label">Lokasi</td><td>: {{ $sesi->lokasi ?: 'Ruang UPPS / Prodi' }}</td></tr>
    </table>

    <p>Demikian surat tugas ini diterbitkan untuk dilaksanakan dengan penuh integritas, objektivitas, dan tanggung jawab sesuai ketentuan SPMI Universitas Annuqayah.</p>

    <table class="ttd-wrap">
        <tr>
            <td style="width: 55%;" class="qr-box">
                <img src="{{ $qrDataUri }}" alt="QR Verifikasi"><br>
                <strong>Verifikasi Keaslian Dokumen</strong><br>
                Token: {{ substr($verif->token, 0, 16) }}...<br>
                {{ $urlVerifikasi }}
            </td>
            <td style="width: 45%; text-align: left;">
                Sumenep, {{ now()->format('d M Y') }}<br>
                Ketua LPM Universitas Annuqayah,<br>
                @if (file_exists($ttdPath))
                    <img src="{{ $ttdPath }}" class="ttd-img" alt="TTD Stempel LPM"><br>
                @else
                    <br><br><br>
                @endif
                <strong>Syafiqurrahman, M.Pd.I.</strong>
            </td>
        </tr>
    </table>
</body>
</html>
