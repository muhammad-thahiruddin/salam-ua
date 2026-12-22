<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $bukti->kode_bukti }} — Penampil Dokumen Asesor</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #1e293b; color: #f8fafc; }
        .bar { background: #064e3b; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .viewer { position: relative; height: calc(100vh - 64px); overflow: hidden; background: #0f172a; }
        iframe { width: 100%; height: 100%; border: 0; }
        .watermark {
            pointer-events: none;
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 20;
            overflow: hidden;
        }
        .watermark span {
            transform: rotate(-28deg);
            font-size: 22px;
            font-weight: 800;
            color: rgba(239, 68, 68, 0.22);
            letter-spacing: 2px;
            text-align: center;
            user-select: none;
        }
        .btn { padding: 7px 14px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 700; }
    </style>
</head>
<body>
<div class="bar">
    <div>
        <strong>{{ $bukti->kode_bukti }}</strong> — {{ $bukti->judul }}
        <span style="font-size:12px; opacity:.8;">(v{{ $bukti->versiAktif?->nomor_versi ?? 1 }})</span>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        @if ($akses->izinkan_unduh && $bukti->versiAktif?->tipe_penyimpanan?->value === 'upload')
            <a class="btn" style="background:#10b981; color:#052e16;" href="{{ route('asesor.berkas', ['token' => $akses->token, 'bukti' => $bukti->id, 'download' => 1]) }}">Unduh Berkas</a>
        @endif
        <a class="btn" style="background:#334155; color:#fff;" href="{{ route('asesor.portal', $akses->token) }}">← Kembali ke Portal</a>
    </div>
</div>

<div class="viewer">
    <div class="watermark"><span>{{ $watermark }}</span></div>

    @if ($bukti->versiAktif?->tipe_penyimpanan?->value === 'upload' && $bukti->versiAktif?->path_file)
        <iframe src="{{ route('asesor.berkas', ['token' => $akses->token, 'bukti' => $bukti->id]) }}#toolbar={{ $akses->izinkan_unduh ? 1 : 0 }}"></iframe>
    @elseif ($bukti->versiAktif?->url_eksternal)
        <div style="padding: 48px; text-align:center;">
            <p style="font-size:15px;">Dokumen ini tersimpan pada repositori Google Drive / eksternal:</p>
            <a href="{{ $bukti->versiAktif->url_eksternal }}" target="_blank" rel="noopener" class="btn" style="background:#10b981; color:#052e16; display:inline-block; margin-top:10px;">
                Buka Tautan Google Drive ↗
            </a>
            <p style="font-size:12px; color:#94a3b8; margin-top:16px;">Watermark sesi: {{ $watermark }}</p>
        </div>
    @else
        <div style="padding:48px; text-align:center; color:#94a3b8;">Berkas aktif belum tersedia.</div>
    @endif
</div>
</body>
</html>
