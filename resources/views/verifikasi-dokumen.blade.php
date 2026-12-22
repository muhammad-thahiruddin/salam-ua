<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Dokumen — SIMUTU-UA</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; color: #111827; margin: 0; padding: 24px; }
        .card { max-width: 640px; margin: 32px auto; background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 10px 25px rgba(0,0,0,.06); border: 1px solid #e5e7eb; }
        .badge-ok { display: inline-block; background: #d1fae5; color: #065f46; font-weight: 700; padding: 6px 14px; border-radius: 999px; font-size: 13px; }
        .badge-err { display: inline-block; background: #fee2e2; color: #991b1b; font-weight: 700; padding: 6px 14px; border-radius: 999px; font-size: 13px; }
        h1 { font-size: 20px; margin: 14px 0 6px; }
        .sub { color: #6b7280; font-size: 13px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 8px 6px; border-top: 1px solid #f3f4f6; vertical-align: top; }
        td.k { width: 38%; color: #4b5563; font-weight: 600; }
        .hash { font-family: monospace; font-size: 11px; color: #6b7280; word-break: break-all; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="card">
        <div style="font-weight: 800; color: #059669; letter-spacing: .5px; margin-bottom: 10px;">SIMUTU-UA · LPM UNIVERSITAS ANNUQAYAH</div>

        @if ($dokumen)
            <span class="badge-ok">DOKUMEN SAH &amp; TERVERIFIKASI</span>
            <h1>{{ $dokumen->judul }}</h1>
            <div class="sub">Dokumen ini diterbitkan secara resmi oleh sistem SIMUTU-UA.</div>

            <table>
                <tr><td class="k">Nomor Dokumen</td><td>{{ $dokumen->nomor_dokumen ?: '—' }}</td></tr>
                <tr><td class="k">Jenis Dokumen</td><td>{{ strtoupper(str_replace('_', ' ', $dokumen->jenis_dokumen)) }}</td></tr>
                <tr><td class="k">Penandatangan</td><td>{{ $dokumen->penandatangan }}</td></tr>
                <tr><td class="k">Diterbitkan Pada</td><td>{{ $dokumen->diterbitkan_pada?->format('d M Y H:i') }} WIB</td></tr>
                @foreach ($dokumen->metadata_json ?? [] as $k => $v)
                    <tr><td class="k">{{ ucwords(str_replace('_', ' ', $k)) }}</td><td>{{ is_scalar($v) ? $v : json_encode($v) }}</td></tr>
                @endforeach
            </table>

            <div class="hash">SHA-256: {{ $dokumen->hash_konten }}</div>
        @else
            <span class="badge-err">DOKUMEN TIDAK DITEMUKAN</span>
            <h1>Token verifikasi tidak valid</h1>
            <p class="sub">Pastikan Anda memindai QR Code asli yang tertera pada dokumen resmi LPM Universitas Annuqayah.</p>
        @endif
    </div>
</body>
</html>
