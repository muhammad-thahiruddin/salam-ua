<?php

namespace App\Services;

use App\Models\PenilaiSesi;
use App\Models\SesiPenilaian;
use App\Models\VerifikasiDokumen;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Response;

class DokumenPdfService
{
    public function buatQrDataUri(string $url): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'scale' => 4,
            'quietzoneSize' => 1,
        ]);

        return (new QRCode($options))->render($url);
    }

    public function suratTugas(PenilaiSesi $penilai): Response
    {
        $penilai->loadMissing(['user', 'sesiPenilaian.prodi.unit', 'sesiPenilaian.siklusAmi', 'sesiPenilaian.versiInstrumen.lembagaAkreditasi']);
        $sesi = $penilai->sesiPenilaian;
        $token = $penilai->token_surat_tugas;
        $urlVerifikasi = url("/verifikasi/{$token}");

        $nomor = $penilai->nomor_surat_tugas ?: sprintf('ST-AMI/%03d/LPM-UA/%d', $penilai->id, now()->year);

        $verif = VerifikasiDokumen::updateOrCreate(
            ['token' => $token],
            [
                'jenis_dokumen' => 'surat_tugas_ami',
                'nomor_dokumen' => $nomor,
                'judul' => "Surat Tugas Auditor AMI — {$sesi->prodi?->nama}",
                'penandatangan' => 'Ketua LPM Universitas Annuqayah',
                'metadata_json' => [
                    'auditor' => $penilai->user?->name,
                    'peran' => $penilai->peran,
                    'prodi' => $sesi->prodi?->nama,
                    'upps' => $sesi->prodi?->unit?->nama,
                    'instrumen' => $sesi->versiInstrumen?->nama,
                    'tanggal_visitasi' => $sesi->tanggal_visitasi?->format('d M Y'),
                    'sesi_waktu' => $sesi->sesi_waktu,
                ],
                'hash_konten' => hash('sha256', "{$nomor}|{$penilai->user_id}|{$sesi->id}"),
                'diterbitkan_pada' => now(),
            ]
        );

        $pdf = Pdf::loadView('pdf.surat-tugas-ami', [
            'penilai' => $penilai,
            'sesi' => $sesi,
            'nomor' => $nomor,
            'verif' => $verif,
            'qrDataUri' => $this->buatQrDataUri($urlVerifikasi),
            'urlVerifikasi' => $urlVerifikasi,
            'kopPath' => public_path('images/lpm/kop_surat_lpm.png'),
            'ttdPath' => public_path('images/lpm/ttd_stempel_lpm.png'),
        ])->setPaper('a4');

        return $pdf->download("Surat_Tugas_AMI_{$sesi->prodi?->kode}_{$penilai->id}.pdf");
    }

    public function formulirTemuan(SesiPenilaian $sesi): Response
    {
        $sesi->loadMissing([
            'prodi.unit',
            'siklusAmi',
            'versiInstrumen.lembagaAkreditasi',
            'penilai.user',
            'temuan.butir',
            'temuan.standarSpmi',
        ]);

        $token = 'FT-' . substr($sesi->token_verifikasi, 0, 36);
        $urlVerifikasi = url("/verifikasi/{$token}");
        $nomor = sprintf('FT-AMI/%s/%d/%03d', $sesi->prodi?->kode ?? 'UA', $sesi->siklusAmi?->tahun_ts ?? now()->year, $sesi->id);

        $verif = VerifikasiDokumen::updateOrCreate(
            ['token' => $token],
            [
                'jenis_dokumen' => 'formulir_temuan',
                'nomor_dokumen' => $nomor,
                'judul' => "Formulir Temuan & PTK AMI — {$sesi->prodi?->nama}",
                'penandatangan' => 'Ketua LPM & Tim Auditor Universitas Annuqayah',
                'metadata_json' => [
                    'prodi' => $sesi->prodi?->nama,
                    'upps' => $sesi->prodi?->unit?->nama,
                    'instrumen' => $sesi->versiInstrumen?->nama,
                    'jumlah_temuan' => $sesi->temuan->count(),
                    'nilai_akhir' => $sesi->nilai_akhir,
                    'prediksi_peringkat' => $sesi->prediksi_peringkat,
                ],
                'hash_konten' => hash('sha256', "{$nomor}|{$sesi->id}|{$sesi->temuan->count()}"),
                'diterbitkan_pada' => now(),
            ]
        );

        $pdf = Pdf::loadView('pdf.formulir-temuan-ami', [
            'sesi' => $sesi,
            'nomor' => $nomor,
            'verif' => $verif,
            'qrDataUri' => $this->buatQrDataUri($urlVerifikasi),
            'urlVerifikasi' => $urlVerifikasi,
            'kopPath' => public_path('images/lpm/kop_surat_lpm.png'),
            'ttdPath' => public_path('images/lpm/ttd_stempel_lpm.png'),
        ])->setPaper('a4');

        return $pdf->download("Formulir_Temuan_AMI_{$sesi->prodi?->kode}.pdf");
    }

    public function beritaAcaraAmi(SesiPenilaian $sesi): Response
    {
        $sesi->loadMissing([
            'prodi.unit',
            'siklusAmi',
            'versiInstrumen.lembagaAkreditasi',
            'penilai.user',
            'temuan',
        ]);

        $token = $sesi->token_verifikasi;
        $urlVerifikasi = url("/verifikasi/{$token}");
        $nomor = sprintf('BA-AMI/%s/%d/%03d', $sesi->prodi?->kode ?? 'UA', $sesi->siklusAmi?->tahun_ts ?? now()->year, $sesi->id);

        $verif = VerifikasiDokumen::updateOrCreate(
            ['token' => $token],
            [
                'jenis_dokumen' => 'berita_acara_ami',
                'nomor_dokumen' => $nomor,
                'judul' => "Berita Acara Audit Mutu Internal — {$sesi->prodi?->nama}",
                'penandatangan' => 'Ketua LPM, Auditor & Pimpinan UPPS/Prodi',
                'metadata_json' => [
                    'prodi' => $sesi->prodi?->nama,
                    'upps' => $sesi->prodi?->unit?->nama,
                    'instrumen' => $sesi->versiInstrumen?->nama,
                    'nilai_akhir' => $sesi->nilai_akhir,
                    'prediksi_peringkat' => $sesi->prediksi_peringkat,
                    'jumlah_temuan' => $sesi->temuan->count(),
                ],
                'hash_konten' => hash('sha256', "{$nomor}|{$sesi->id}|{$sesi->nilai_akhir}|{$sesi->prediksi_peringkat}"),
                'diterbitkan_pada' => now(),
            ]
        );

        $pdf = Pdf::loadView('pdf.berita-acara-ami', [
            'sesi' => $sesi,
            'nomor' => $nomor,
            'verif' => $verif,
            'qrDataUri' => $this->buatQrDataUri($urlVerifikasi),
            'urlVerifikasi' => $urlVerifikasi,
            'kopPath' => public_path('images/lpm/kop_surat_lpm.png'),
            'ttdPath' => public_path('images/lpm/ttd_stempel_lpm.png'),
        ])->setPaper('a4');

        return $pdf->download("Berita_Acara_AMI_{$sesi->prodi?->kode}.pdf");
    }
}
