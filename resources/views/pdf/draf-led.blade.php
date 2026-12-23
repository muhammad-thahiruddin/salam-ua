<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Draf LED — {{ $draf['prodi'] ?? '' }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5pt; color: #1e293b; line-height: 1.5; margin: 22px 26px; }
        .kop { text-align: center; border-bottom: 2px solid #065f46; padding-bottom: 8px; margin-bottom: 16px; }
        .kop img { max-width: 100%; max-height: 92px; }
        .judul { text-align: center; margin-bottom: 18px; }
        .judul h1 { font-size: 14pt; margin: 0 0 4px; color: #064e3b; text-transform: uppercase; }
        .judul p { margin: 2px 0; font-size: 10pt; color: #475569; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 9.5pt; }
        table.meta td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        table.meta td.lbl { width: 28%; background: #f0fdf4; font-weight: bold; color: #065f46; }
        h2.bab { font-size: 12pt; color: #064e3b; border-bottom: 1.5px solid #10b981; padding-bottom: 4px; margin-top: 20px; margin-bottom: 10px; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px 12px; margin-bottom: 12px; }
        .narasi { text-align: justify; white-space: pre-line; margin-bottom: 10px; }
        table.bukti { width: 100%; border-collapse: collapse; font-size: 9pt; margin-top: 8px; }
        table.bukti th, table.bukti td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        table.bukti th { background: #ecfdf5; color: #065f46; }
        .badge-warn { color: #991b1b; font-weight: bold; }
        .footer { margin-top: 24px; font-size: 8.5pt; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 6px; text-align: right; }
    </style>
</head>
<body>
@if (! empty($kopPath) && file_exists($kopPath))
    <div class="kop">
        <img src="{{ $kopPath }}" alt="Kop Surat LPM Universitas Annuqayah">
    </div>
@else
    <div class="kop">
        <div style="font-weight:bold; font-size:13pt; color:#064e3b;">LEMBAGA PENJAMINAN MUTU (LPM) UNIVERSITAS ANNUQAYAH</div>
        <div style="font-size:9pt; color:#475569;">Sistem Administrasi Layanan Akreditasi dan Mutu (SALAM-UA) · Guluk-Guluk, Sumenep</div>
    </div>
@endif

<div class="judul">
    <h1>Draf Laporan Evaluasi Diri (LED)</h1>
    <p>{{ $draf['prodi'] ?? '' }} — {{ $draf['upps'] ?? '' }}</p>
    <p>Instrumen {{ $draf['versi_instrumen'] ?? '' }} ({{ $draf['lembaga'] ?? '' }}) · Tahun Sekarang (TS) {{ $draf['tahun_ts'] ?? '' }}</p>
</div>

<table class="meta">
    <tr>
        <td class="lbl">Kode Pengajuan</td>
        <td>{{ $draf['kode_pengajuan'] ?? '-' }}</td>
        <td class="lbl">Tanggal Pembuatan Draf</td>
        <td>{{ $draf['dibuat_pada'] ?? '-' }}</td>
    </tr>
    <tr>
        <td class="lbl">Lembaga Akreditasi</td>
        <td>{{ $draf['lembaga'] ?? '-' }}</td>
        <td class="lbl">Nilai / Prediksi Simulasi</td>
        <td><strong>{{ $draf['nilai_simulasi'] ?? '—' }}</strong> ({{ $draf['prediksi_simulasi'] ?? 'Belum disimulasikan' }})</td>
    </tr>
    <tr>
        <td class="lbl">Bukti Terverifikasi LPM</td>
        <td colspan="3">{{ $draf['total_bukti_terverifikasi'] ?? 0 }} dokumen sahih siap ditautkan pada Portal Asesor</td>
    </tr>
</table>

<h2 class="bab">RINGKASAN EKSEKUTIF</h2>
<div class="box narasi">{{ $draf['ringkasan_eksekutif'] ?? '' }}</div>

@if (! empty($draf['metrik_lkps']))
    @php $m = $draf['metrik_lkps']; @endphp
    <h2 class="bab">IKHTISAR DATA KUANTITATIF (LKPS TS {{ $draf['tahun_ts'] ?? '' }})</h2>
    <table class="bukti">
        <thead>
            <tr>
                <th>Indikator Kuantitatif</th>
                <th>Capaian</th>
                <th>Indikator Kuantitatif</th>
                <th>Capaian</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Jumlah DTPS</td>
                <td>{{ $m['jumlah_dtps'] ?? 0 }} orang</td>
                <td>Rasio Mahasiswa / DTPS</td>
                <td>{{ $m['rasio_mhs_per_dtps'] ?? 0 }}</td>
            </tr>
            <tr>
                <td>DTPS Kualifikasi Doktor (S3)</td>
                <td>{{ $m['persen_dtps_doktor'] ?? 0 }}%</td>
                <td>Rerata IPK Lulusan (3 Th)</td>
                <td>{{ $m['ipk_rata_rata_3th'] ?? 0 }}</td>
            </tr>
            <tr>
                <td>DTPS Minimal Lektor</td>
                <td>{{ $m['persen_dtps_min_lektor'] ?? 0 }}%</td>
                <td>Kelulusan Tepat Waktu</td>
                <td>{{ $m['persen_lulus_tepat_waktu'] ?? 0 }}%</td>
            </tr>
            <tr>
                <td>Total Publikasi (3 Th)</td>
                <td>{{ $m['total_publikasi_3th'] ?? 0 }} karya</td>
                <td>Dana Riset / DTPS / Th</td>
                <td>Rp {{ number_format($m['rata_dana_penelitian_per_dtps_per_tahun'] ?? 0, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
@endif

@foreach ($draf['kriteria'] ?? [] as $krit)
    <h2 class="bab">{{ $krit['kode'] }} — {{ $krit['nama'] }}</h2>
    <div style="font-size:9pt; color:#475569; margin-bottom:6px;">
        Jumlah Butir: <strong>{{ $krit['jumlah_butir'] }}</strong> ·
        Bobot Kriteria: <strong>{{ $krit['bobot_total'] }}</strong> ·
        Rerata Skor Internal: <strong>{{ $krit['rerata_skor'] ?? 'Belum dinilai' }}</strong> ·
        Bukti Terverifikasi: <strong>{{ $krit['jumlah_bukti_terverifikasi'] }}</strong>
        @if (! empty($krit['diperkaya_ai']))
            · <strong style="color:#065f46;">[Diperkaya Asisten Mutu]</strong>
        @endif
    </div>

    <div class="narasi">{{ $krit['narasi_evaluasi'] }}</div>

    @if (! empty($krit['butir_prioritas']))
        <div class="box">
            <div class="badge-warn">Butir Prioritas Penguatan / Syarat Perlu:</div>
            <ul style="margin:4px 0 0 16px; padding:0; font-size:9pt;">
                @foreach (array_slice($krit['butir_prioritas'], 0, 8) as $bp)
                    <li>
                        <strong>[{{ $bp['kode'] }}]</strong> {{ $bp['elemen'] }}
                        (Skor: {{ $bp['skor'] ?? 'Belum dinilai' }}{{ ! empty($bp['is_syarat_perlu']) ? ' · SYARAT PERLU' : '' }})
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! empty($krit['daftar_bukti']))
        <table class="bukti">
            <thead>
                <tr>
                    <th style="width:22%;">Kode Bukti</th>
                    <th>Judul Dokumen Terverifikasi LPM</th>
                    <th style="width:18%;">Lingkup</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($krit['daftar_bukti'] as $b)
                    <tr>
                        <td>{{ $b['kode'] }}</td>
                        <td>{{ $b['judul'] }}</td>
                        <td>{{ $b['lingkup'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endforeach

<div class="footer">
    Dihasilkan otomatis oleh SALAM-UA · Lembaga Penjaminan Mutu Universitas Annuqayah · {{ now()->format('d M Y H:i') }} WIB
</div>
</body>
</html>
