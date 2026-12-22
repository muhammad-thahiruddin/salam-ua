<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Temuan Audit Mutu Internal</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; line-height: 1.4; margin: 20px 26px; }
        .kop { width: 100%; border-bottom: 2px solid #065f46; padding-bottom: 6px; margin-bottom: 12px; text-align: center; }
        .kop img { width: 100%; max-height: 85px; object-fit: contain; }
        .judul { text-align: center; font-size: 12px; font-weight: bold; margin-bottom: 4px; }
        .sub { text-align: center; font-size: 9.5px; margin-bottom: 12px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 3px 5px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #333; padding: 5px; vertical-align: top; }
        table.data th { background: #ecfdf5; text-align: left; }
        .ttd { width: 100%; margin-top: 22px; }
        .ttd td { vertical-align: top; text-align: center; width: 33%; }
        .qr img { width: 78px; height: 78px; }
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

    <div class="judul">FORMULIR TEMUAN & PERMINTAAN TINDAKAN KOREKSI (PTK) AMI</div>
    <div class="sub">Nomor: {{ $nomor }}</div>

    <table class="meta">
        <tr>
            <td><strong>UPPS / Prodi:</strong> {{ $sesi->prodi?->unit?->nama }} / {{ $sesi->prodi?->nama }}</td>
            <td><strong>Instrumen:</strong> {{ $sesi->versiInstrumen?->nama }}</td>
        </tr>
        <tr>
            <td><strong>Tanggal Visitasi:</strong> {{ $sesi->tanggal_visitasi?->format('d M Y') ?? '—' }}</td>
            <td><strong>Nilai & Prediksi:</strong> {{ $sesi->nilai_akhir ?? '—' }} ({{ $sesi->prediksi_peringkat ?? 'Belum dinilai' }})</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 11%;">Kode / Kategori</th>
                <th style="width: 12%;">Butir / Standar</th>
                <th style="width: 27%;">Uraian Temuan</th>
                <th style="width: 22%;">Akar Masalah & PTK</th>
                <th style="width: 14%;">PJ & Tenggat</th>
                <th style="width: 14%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sesi->temuan as $t)
                <tr>
                    <td><strong>{{ $t->kode_temuan }}</strong><br>{{ $t->kategori->getLabel() }}</td>
                    <td>{{ $t->butir?->kode ?? '—' }}<br>{{ $t->standarSpmi?->kode ?? '' }}</td>
                    <td>{{ $t->uraian_temuan }}</td>
                    <td>
                        <strong>Akar:</strong> {{ $t->akar_masalah ?: '—' }}<br>
                        <strong>PTK:</strong> {{ $t->rencana_perbaikan ?: '—' }}
                    </td>
                    <td>{{ $t->penanggung_jawab ?: '—' }}<br>{{ $t->tenggat_perbaikan?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $t->status->getLabel() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">Tidak ada temuan ketidaksesuaian yang dicatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td class="qr" style="text-align: left;">
                <img src="{{ $qrDataUri }}" alt="QR"><br>
                <span style="font-size: 8px;">Verifikasi: {{ $urlVerifikasi }}</span>
            </td>
            <td>
                Pimpinan UPPS / Kaprodi (Auditee),<br><br><br><br>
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
