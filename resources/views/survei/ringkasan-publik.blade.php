<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ringkasan Publik — {{ $survei->judul }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f3f4f6; color: #111827; padding: 20px; }
        .wrap { max-width: 820px; margin: 0 auto; }
        .card { background: #fff; border-radius: 12px; padding: 20px; border: 1px solid #e5e7eb; margin-bottom: 16px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-top: 12px; }
        .stat { background: #ecfdf5; border-radius: 10px; padding: 14px; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th, td { border-top: 1px solid #e5e7eb; padding: 9px 8px; text-align: left; }
        th { background: #f9fafb; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div style="font-size:12px; font-weight:700; color:#059669;">PUBLIKASI HASIL SURVEI MUTU · LPM UNIVERSITAS ANNUQAYAH</div>
        <h1 style="margin:6px 0 4px; font-size:21px;">{{ $survei->judul }}</h1>
        <div class="grid">
            <div class="stat"><div style="font-size:12px; color:#065f46;">Total Respons</div><div style="font-size:24px; font-weight:800;">{{ $analisis['jumlah_respons'] }}</div></div>
            <div class="stat"><div style="font-size:12px; color:#065f46;">Rerata Skor</div><div style="font-size:24px; font-weight:800;">{{ $analisis['rerata_keseluruhan'] ?? '—' }}</div></div>
            <div class="stat"><div style="font-size:12px; color:#065f46;">Indeks Kepuasan</div><div style="font-size:24px; font-weight:800;">{{ $analisis['indeks_kepuasan_persen'] !== null ? $analisis['indeks_kepuasan_persen'] . '%' : '—' }}</div></div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0; font-size:16px;">Rincian per Butir Pertanyaan</h2>
        <table>
            <thead><tr><th>Kode</th><th>Dimensi</th><th>Pertanyaan</th><th>N</th><th>Rerata</th><th>Indeks</th></tr></thead>
            <tbody>
                @foreach ($analisis['per_pertanyaan'] as $p)
                    <tr>
                        <td style="font-family:monospace;">{{ $p['kode'] }}</td>
                        <td>{{ $p['dimensi'] }}</td>
                        <td>{{ $p['teks'] }}</td>
                        <td>{{ $p['n'] }}</td>
                        <td><strong>{{ $p['rerata'] ?? '—' }}</strong></td>
                        <td>{{ $p['persen'] !== null ? $p['persen'] . '%' : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
