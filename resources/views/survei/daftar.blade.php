<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Survei &amp; Kuesioner — SIMUTU-UA</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; color: #111827; margin: 0; padding: 20px; }
        .wrap { max-width: 840px; margin: 0 auto; }
        .header { background: #065f46; color: #fff; padding: 24px; border-radius: 14px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 6px; font-size: 22px; }
        .card { background: #fff; border-radius: 12px; padding: 18px 20px; margin-bottom: 14px; border: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        .badge { display: inline-block; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; background: #ecfdf5; color: #065f46; margin-right: 6px; }
        .badge-wajib { background: #fef3c7; color: #92400e; }
        .btn { display: inline-block; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px; }
        .btn-primary { background: #059669; color: #fff; }
        .btn-outline { border: 1px solid #d1d5db; color: #374151; background: #fff; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>Portal Kuesioner &amp; Survei Mutu — Universitas Annuqayah</h1>
        <p style="margin:0; opacity:.9; font-size:14px;">Seluruh jawaban disimpan secara <strong>anonim</strong> dan terpisah dari identitas responden.</p>
    </div>

    @forelse ($surveis as $s)
        <div class="card">
            <div style="flex:1; min-width: 240px;">
                <div style="margin-bottom: 6px;">
                    <span class="badge">{{ $s->jenis->getLabel() }}</span>
                    @if ($s->wajib_siakad)
                        <span class="badge badge-wajib">Syarat SIAKAD</span>
                    @endif
                </div>
                <div style="font-size:16px; font-weight:700;">{{ $s->judul }}</div>
                <div style="font-size:13px; color:#6b7280; margin-top:4px;">{{ $s->deskripsi }}</div>
                <div style="font-size:12px; color:#9ca3af; margin-top:6px;">{{ $s->pertanyaan_count }} pertanyaan · {{ $s->partisipasi_count }} partisipan</div>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="{{ route('survei.form', $s->slug) }}" class="btn btn-primary">Isi Survei</a>
                <a href="{{ route('survei.ringkasan', $s->slug) }}" class="btn btn-outline">Ringkasan Publik</a>
            </div>
        </div>
    @empty
        <div class="card">Belum ada survei yang dibuka saat ini.</div>
    @endforelse
</div>
</body>
</html>
