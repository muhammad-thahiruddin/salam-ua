<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pengisian Survei — SIMUTU-UA</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f3f4f6; color: #111827; padding: 20px; }
        .card { max-width: 520px; margin: 24px auto; background: #fff; border-radius: 14px; padding: 26px; text-align: center; border: 1px solid #d1fae5; box-shadow: 0 8px 20px rgba(0,0,0,.05); }
        .badge { display: inline-block; background: #d1fae5; color: #065f46; padding: 6px 14px; border-radius: 999px; font-weight: 700; font-size: 13px; }
        .qr { margin: 18px auto; width: 150px; height: 150px; }
        table { width: 100%; text-align: left; font-size: 13.5px; border-collapse: collapse; margin-top: 12px; }
        td { padding: 7px 4px; border-top: 1px solid #f3f4f6; }
    </style>
</head>
<body>
<div class="card">
    <span class="badge">BUKTI PENGISIAN SURVEI SAH</span>
    <h1 style="font-size: 19px; margin: 12px 0 4px;">{{ $partisipasi->survei->judul }}</h1>
    <p style="font-size: 13px; color: #6b7280; margin: 0;">Tunjukkan halaman atau QR ini bila diminta sebagai syarat layanan SIAKAD/KHS.</p>

    <img class="qr" src="{{ $qrDataUri }}" alt="QR Bukti Survei">

    <table>
        <tr><td><strong>Token Bukti</strong></td><td style="font-family:monospace;">{{ $partisipasi->token_bukti }}</td></tr>
        <tr><td><strong>Responden</strong></td><td>{{ $partisipasi->kode_responden }}</td></tr>
        <tr><td><strong>Program Studi</strong></td><td>{{ $partisipasi->prodi?->nama ?? 'Universitas Annuqayah' }}</td></tr>
        <tr><td><strong>Waktu Selesai</strong></td><td>{{ $partisipasi->selesai_pada->format('d M Y H:i') }} WIB</td></tr>
    </table>

    <div style="margin-top: 18px;">
        <a href="{{ route('survei.daftar') }}" style="color:#059669; font-weight:600; font-size:13px;">← Kembali ke Daftar Survei</a>
    </div>
</div>
</body>
</html>
