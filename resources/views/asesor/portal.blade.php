<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Asesor — {{ $pengajuan->prodi?->nama ?? 'Universitas Annuqayah' }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; }
        .topbar { background: #064e3b; color: #fff; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .wrap { max-width: 1180px; margin: 20px auto; padding: 0 20px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; margin-bottom: 18px; }
        .metrik-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-top: 10px; }
        .m-item { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 10px; }
        .m-item .k { font-size: 11px; color: #166534; }
        .m-item .v { font-size: 18px; font-weight: 800; color: #14532d; }
        .butir { border-top: 1px solid #e2e8f0; padding: 14px 0; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #e2e8f0; color: #334155; }
        .badge-sp { background: #fee2e2; color: #991b1b; }
        .bukti-chip { display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 8px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; text-decoration: none; font-size: 12.5px; font-weight: 600; margin: 4px 6px 4px 0; }
        .search { width: 100%; box-sizing: border-box; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; margin-bottom: 16px; }
        .status-ok { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 10px; margin-bottom: 16px; font-size: 13.5px; }
    </style>
</head>
<body>
<div class="topbar">
    <div>
        <div style="font-size:11px; opacity:.85;">PORTAL ASESOR EKSTERNAL (READ-ONLY) · {{ $pengajuan->lembagaAkreditasi?->singkatan }}</div>
        <div style="font-size:19px; font-weight:800;">{{ $pengajuan->prodi?->nama ?? 'Universitas Annuqayah' }} — {{ $pengajuan->versiInstrumen?->nama }}</div>
    </div>
    <div style="text-align:right; font-size:12.5px;">
        <div><strong>Asesor:</strong> {{ $akses->nama_asesor }}</div>
        <div>Akses berlaku s.d. {{ $akses->berlaku_sampai->format('d M Y H:i') }} WIB · Semua akses tercatat</div>
    </div>
</div>

<div class="wrap">
    @if (session('status'))
        <div class="status-ok">{{ session('status') }}</div>
    @endif

    @if ($pengajuan->snapshotData)
        @php $m = $pengajuan->snapshotData->metrik_json ?? []; @endphp
        <div class="card">
            <div style="font-weight:700; font-size:15px;">Ringkasan Data LKPS Terbekukan ({{ $pengajuan->snapshotData->nama_snapshot }} · TS {{ $pengajuan->snapshotData->tahun_ts }})</div>
            <div class="metrik-grid">
                <div class="m-item"><div class="k">Jumlah DTPS</div><div class="v">{{ $m['jumlah_dtps'] ?? 0 }}</div></div>
                <div class="m-item"><div class="k">DTPS Doktor (S3)</div><div class="v">{{ $m['persen_dtps_doktor'] ?? 0 }}%</div></div>
                <div class="m-item"><div class="k">DTPS ≥ Lektor</div><div class="v">{{ $m['persen_dtps_min_lektor'] ?? 0 }}%</div></div>
                <div class="m-item"><div class="k">Rasio Mhs / DTPS</div><div class="v">{{ $m['rasio_mhs_per_dtps'] ?? 0 }}</div></div>
                <div class="m-item"><div class="k">Publikasi (3 Th)</div><div class="v">{{ $m['total_publikasi_3th'] ?? 0 }}</div></div>
                <div class="m-item"><div class="k">Dana Riset / DTPS / Th</div><div class="v">Rp {{ number_format($m['rata_dana_penelitian_per_dtps_per_tahun'] ?? 0, 0, ',', '.') }}</div></div>
            </div>
        </div>
    @endif

    @if (! empty($pengajuan->draf_led_json['ringkasan_eksekutif']))
        <div class="card" style="border-left:4px solid #059669;">
            <div style="font-weight:700; font-size:15px; color:#065f46; margin-bottom:6px;">Ringkasan Eksekutif Laporan Evaluasi Diri (LED)</div>
            <div style="font-size:13.5px; color:#334155; line-height:1.6; white-space:pre-line;">{{ $pengajuan->draf_led_json['ringkasan_eksekutif'] }}</div>
        </div>
    @endif

    <input type="search" id="cariButir" class="search" placeholder="Cari kode butir, kata kunci elemen, atau judul bukti...">

    @foreach ($pengajuan->versiInstrumen->kriteria as $krit)
        @php $ledKrit = $pengajuan->draf_led_json['kriteria'][$krit->kode] ?? null; @endphp
        <div class="card kriteria-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <h2 style="margin:0; font-size:17px; color:#065f46;">{{ $krit->kode }} — {{ $krit->nama }}</h2>
                <span class="badge">Bobot {{ $krit->bobot_total }}</span>
            </div>

            @if (! empty($ledKrit['narasi_evaluasi']))
                <details style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px 12px; margin-bottom:10px;">
                    <summary style="cursor:pointer; font-size:13px; font-weight:700; color:#065f46;">Narasi Evaluasi Diri (LED) — {{ $krit->kode }}</summary>
                    <div style="margin-top:8px; font-size:13px; color:#334155; line-height:1.55; white-space:pre-line;">{{ $ledKrit['narasi_evaluasi'] }}</div>
                </details>
            @endif

            @foreach ($krit->butir as $butir)
                @php
                    $buktis = $buktiPerButir[$butir->id] ?? collect();
                    $skor = $skorPerButir->get($butir->id);
                @endphp
                <div class="butir butir-item" data-search="{{ strtolower($butir->kode . ' ' . $butir->elemen . ' ' . $buktis->pluck('judul')->implode(' ')) }}">
                    <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start;">
                        <div>
                            <strong>[{{ $butir->kode }}]</strong> {{ $butir->elemen }}
                            @if ($butir->is_syarat_perlu)
                                <span class="badge badge-sp">SYARAT PERLU</span>
                            @endif
                        </div>
                        <span class="badge">Bobot {{ $butir->bobot }}</span>
                    </div>

                    @if ($skor && $skor->catatan_prodi)
                        <div style="font-size:12.5px; color:#475569; margin-top:6px; background:#f8fafc; padding:8px 10px; border-radius:6px;">
                            <strong>Narasi / Evaluasi Diri Prodi:</strong> {{ $skor->catatan_prodi }}
                        </div>
                    @endif

                    <div style="margin-top:8px;">
                        @forelse ($buktis as $b)
                            <a class="bukti-chip" target="_blank" href="{{ route('asesor.dokumen', ['token' => $akses->token, 'bukti' => $b->id, 'butir' => $butir->kode]) }}">
                                📄 {{ $b->kode_bukti }} — {{ $b->judul }}
                            </a>
                        @empty
                            <span style="font-size:12px; color:#94a3b8;">Belum ada bukti terverifikasi LPM tertaut pada butir ini.</span>
                        @endforelse
                    </div>

                    <details style="margin-top:8px;">
                        <summary style="cursor:pointer; font-size:12px; color:#0284c7; font-weight:600;">Ajukan Klarifikasi Butir {{ $butir->kode }}</summary>
                        <form method="POST" action="{{ route('asesor.klarifikasi', $akses->token) }}" style="margin-top:8px; display:flex; gap:8px;">
                            @csrf
                            <input type="hidden" name="butir_instrumen_id" value="{{ $butir->id }}">
                            <input type="hidden" name="kode_butir" value="{{ $butir->kode }}">
                            <input type="text" name="pertanyaan_asesor" required placeholder="Tulis pertanyaan klarifikasi untuk prodi..." style="flex:1; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <button type="submit" style="background:#0284c7; color:#fff; border:0; border-radius:6px; padding:7px 14px; font-weight:600; cursor:pointer; font-size:12.5px;">Kirim</button>
                        </form>
                    </details>
                </div>
            @endforeach
        </div>
    @endforeach

    @if ($pengajuan->klarifikasi->isNotEmpty())
        <div class="card">
            <h2 style="margin-top:0; font-size:16px;">Riwayat Klarifikasi Asesor &amp; Jawaban Prodi</h2>
            @foreach ($pengajuan->klarifikasi as $kl)
                <div style="border-top:1px solid #e2e8f0; padding:10px 0; font-size:13px;">
                    <div><strong>[Butir {{ $kl->kode_butir ?: 'Umum' }}] Pertanyaan:</strong> {{ $kl->pertanyaan_asesor }}</div>
                    <div style="margin-top:4px; color:#065f46;"><strong>Jawaban Prodi:</strong> {{ $kl->jawaban_prodi ?: 'Menunggu tanggapan tim prodi.' }}</div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
document.getElementById('cariButir').addEventListener('input', function (e) {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('.butir-item').forEach(el => {
        el.style.display = (!q || el.dataset.search.includes(q)) ? '' : 'none';
    });
});
</script>
</body>
</html>
