<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Audit Mutu Internal</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; line-height: 1.45; margin: 22px 30px; }
        .kop { width: 100%; border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .kop img { width: 100%; max-height: 90px; object-fit: contain; }
        .judul { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; }
        .nomor { text-align: center; font-size: 10px; margin-bottom: 14px; }
        table.ringkas { width: 100%; border-collapse: collapse; margin: 12px 0; }
        table.ringkas th, table.ringkas td { border: 1px solid #333; padding: 5px 7px; }
        table.ringkas th { background: #ecfdf5; text-align: left; }
        .ttd { width: 100%; margin-top: 26px; }
        .ttd td { vertical-align: top; width: 33%; text-align: center; }
        .qr img { width: 82px; height: 82px; }
    </style>
</head>
<body>
    <div class="kop">
        @if (file_exists($kopPath))
            <img src="{{ $kopPath }}" alt="Kop LPM">
        @else
            <strong>LEMBAGA PENJAMINAN MUTU (LPM) UNIVERSITAS ANNUQAYAH</strong>
        @endif
    </div>

    <div class="judul">BERITA ACARA PELAKSANAAN AUDIT MUTU INTERNAL</div>
    <div class="nomor">Nomor: {{ $nomor }}</div>

    <p>
        Pada hari ini, tanggal <strong>{{ ($sesi->tanggal_visitasi ?? now())->format('d M Y') }}</strong>, bertempat di
        <strong>{{ $sesi->lokasi ?: ($sesi->prodi?->unit?->nama ?? 'Universitas Annuqayah') }}</strong>, telah dilaksanakan
        kegiatan <strong>{{ $sesi->jenis->getLabel() }}</strong> untuk Program Studi <strong>{{ $sesi->prodi?->nama }}</strong>
        ({{ $sesi->prodi?->unit?->nama }}) menggunakan instrumen <strong>{{ $sesi->versiInstrumen?->nama }}</strong>.
    </p>

    @php
        $hasil = $sesi->hasil_evaluasi_json ?? [];
        $rekapKriteria = $hasil['rekap_kriteria'] ?? [];
        $gagalSyarat = $hasil['gagal_syarat_perlu'] ?? [];
        $gagalKrit = $hasil['gagal_kriteria_kunci'] ?? [];
    @endphp

    <table class="ringkas">
        <tr><th style="width: 38%;">Nilai Akhir Terhitung</th><td><strong>{{ $sesi->nilai_akhir ?? '—' }}</strong> (Skala {{ $sesi->versiInstrumen?->skala_maks }})</td></tr>
        <tr><th>Prediksi Status / Peringkat LAM</th><td><strong>{{ $sesi->prediksi_peringkat ?? 'Belum dihitung' }}</strong></td></tr>
        <tr><th>Kelengkapan Penilaian Butir</th><td>{{ $hasil['butir_terisi'] ?? 0 }} / {{ $hasil['butir_aktif'] ?? 0 }} butir aktif (N/A: {{ $hasil['butir_na'] ?? 0 }})</td></tr>
        <tr><th>Jumlah Temuan Tercatat</th><td>{{ $sesi->temuan->count() }} temuan</td></tr>
        <tr><th>Status Syarat Perlu & Kriteria Kunci</th><td>{{ (count($gagalSyarat) === 0 && count($gagalKrit) === 0) ? 'MEMENUHI' : count($gagalSyarat) . ' syarat perlu & ' . count($gagalKrit) . ' kriteria kunci belum terpenuhi' }}</td></tr>
    </table>

    @if (count($rekapKriteria) > 0)
        <p><strong>Rekapitulasi Skor per Kriteria:</strong></p>
        <table class="ringkas">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kriteria</th>
                    <th>Butir Terisi</th>
                    <th>Rerata</th>
                    <th>Nilai Tertimbang</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapKriteria as $kode => $rk)
                    <tr>
                        <td>{{ $kode }}</td>
                        <td>{{ $rk['nama'] }}</td>
                        <td style="text-align: center;">{{ $rk['butir_terisi'] }} / {{ $rk['butir_aktif'] }}</td>
                        <td style="text-align: center;">{{ $rk['rerata'] }}</td>
                        <td style="text-align: right;">{{ $rk['nilai_tertimbang'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p>Demikian Berita Acara ini dibuat dengan sebenar-benarnya sebagai dokumen resmi penjaminan mutu Universitas Annuqayah untuk ditindaklanjuti dalam Rapat Tinjauan Manajemen (RTM).</p>

    <table class="ttd">
        <tr>
            <td class="qr" style="text-align: left;">
                <img src="{{ $qrDataUri }}" alt="QR"><br>
                <span style="font-size: 8px;">Scan verifikasi keaslian:<br>{{ $urlVerifikasi }}</span>
            </td>
            <td>
                Pimpinan UPPS / Kaprodi,<br><br><br><br>
                ( ________________________ )
            </td>
            <td>
                Tim Auditor Internal,<br><br><br><br>
                <strong>{{ $sesi->penilai->first()?->user?->name ?? '________________________' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
