<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Asesor Akreditasi — SIMUTU-UA</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #f8fafc; padding: 24px; }
        .card { max-width: 540px; margin: 40px auto; background: #1e293b; border-radius: 14px; padding: 28px; border: 1px solid #334155; }
        .nda { background: #0f172a; border: 1px solid #334155; border-radius: 10px; padding: 14px; font-size: 13px; color: #cbd5e1; margin: 16px 0; line-height: 1.5; }
        input[type=text] { width: 100%; box-sizing: border-box; padding: 11px; border-radius: 8px; border: 1px solid #475569; background: #0f172a; color: #fff; font-size: 16px; letter-spacing: 3px; text-align: center; }
        .btn { width: 100%; background: #10b981; color: #052e16; border: 0; border-radius: 10px; padding: 12px; font-weight: 800; font-size: 14px; cursor: pointer; margin-top: 14px; }
        .err { background: #7f1d1d; color: #fecaca; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 12px; }
    </style>
</head>
<body>
<div class="card">
    <div style="font-size:12px; color:#34d399; font-weight:700;">PORTAL ASESOR EKSTERNAL (READ-ONLY) · UNIVERSITAS ANNUQAYAH</div>
    <h1 style="margin:8px 0 4px; font-size:21px;">Selamat Datang, {{ $akses->nama_asesor }}</h1>
    <p style="margin:0; font-size:13px; color:#94a3b8;">
        Instansi: {{ $akses->instansi ?: 'Lembaga Akreditasi Mandiri' }} · Masa Akses: s.d. {{ $akses->berlaku_sampai->format('d M Y H:i') }} WIB
    </p>

    <div class="nda">
        <strong>Pernyataan Kerahasiaan (NDA):</strong><br>
        Seluruh dokumen bukti, data mahasiswa, SDM, keuangan, dan laporan evaluasi diri pada portal ini bersifat rahasia dan hanya digunakan untuk keperluan penilaian akreditasi (AK/AL). Setiap aktivitas akses dicatat secara otomatis pada log sistem dan dokumen ditampilkan dengan watermark identitas asesor.
    </div>

    @if ($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('asesor.masuk', $akses->token) }}">
        @csrf
        <label style="display:block; font-size:13px; margin-bottom:6px; font-weight:600;">Masukkan Kode PIN Akses (6 digit)</label>
        <input type="text" name="kode_pin" required autocomplete="off" placeholder="••••••">

        <label style="display:flex; gap:10px; align-items:flex-start; margin-top:14px; font-size:13px; cursor:pointer;">
            <input type="checkbox" name="setuju_nda" value="1" required style="margin-top:3px;">
            <span>Saya menyetujui pernyataan kerahasiaan dan memahami bahwa seluruh akses dokumen tercatat pada log sistem.</span>
        </label>

        <button type="submit" class="btn">Masuk ke Portal Bukti Akreditasi</button>
    </form>
</div>
</body>
</html>
