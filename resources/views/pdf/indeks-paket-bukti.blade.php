<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Isi Paket Bukti Akreditasi — {{ $pengajuan->kode }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 28px; color: #111827; font-size: 13px; }
        h1 { font-size: 20px; color: #065f46; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #d1d5db; padding: 7px 9px; text-align: left; }
        th { background: #ecfdf5; }
    </style>
</head>
<body>
    <h1>Paket Bukti Akreditasi Terverifikasi — {{ $pengajuan->prodi?->nama ?? 'Universitas Annuqayah' }}</h1>
    <p>Kode Pengajuan: <strong>{{ $pengajuan->kode }}</strong> · Lembaga: <strong>{{ $pengajuan->lembagaAkreditasi?->singkatan }}</strong> · Instrumen: <strong>{{ $pengajuan->versiInstrumen?->nama }}</strong> · TS {{ $pengajuan->tahun_ts }}</p>

    <table>
        <thead>
            <tr>
                <th>Kriteria</th>
                <th>Butir</th>
                <th>Kode Bukti</th>
                <th>Judul Dokumen</th>
                <th>Berkas / Tautan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($indeksBaris as $b)
                <tr>
                    <td>{{ $b['kriteria'] }}</td>
                    <td><strong>{{ $b['butir'] }}</strong></td>
                    <td>{{ $b['kode_bukti'] }}</td>
                    <td>{{ $b['judul'] }}</td>
                    <td>
                        @if (str_starts_with($b['tautan'], 'http'))
                            <a href="{{ $b['tautan'] }}" target="_blank">{{ $b['tautan'] }}</a>
                        @else
                            <a href="{{ $b['tautan'] }}">{{ $b['tautan'] }}</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada bukti terverifikasi LPM yang ditautkan pada butir instrumen ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
