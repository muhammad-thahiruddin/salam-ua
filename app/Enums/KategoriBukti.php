<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum KategoriBukti: string implements HasLabel
{
    case SkKebijakan = 'sk_kebijakan';
    case PedomanSop = 'pedoman_sop';
    case KurikulumRps = 'kurikulum_rps';
    case LaporanMonev = 'laporan_monev';
    case NotulenDaftarHadir = 'notulen_daftar_hadir';
    case SertifikatPrestasi = 'sertifikat_prestasi';
    case KerjasamaMou = 'kerjasama_mou';
    case LuaranPublikasi = 'luaran_publikasi';
    case KeuanganSarpras = 'keuangan_sarpras';
    case DokumentasiFoto = 'dokumentasi_foto';
    case Lainnya = 'lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::SkKebijakan => 'SK / Kebijakan / Peraturan',
            self::PedomanSop => 'Pedoman / Manual / SOP',
            self::KurikulumRps => 'Kurikulum / RPS / Perangkat OBE',
            self::LaporanMonev => 'Laporan / Hasil Monev / Evaluasi',
            self::NotulenDaftarHadir => 'Notulen / Berita Acara / Daftar Hadir',
            self::SertifikatPrestasi => 'Sertifikat / Piagam / Rekognisi',
            self::KerjasamaMou => 'MoU / MoA / IA / Laporan Kerja Sama',
            self::LuaranPublikasi => 'Luaran Riset / PkM / HKI / Buku',
            self::KeuanganSarpras => 'Keuangan / Sarpras / K3L',
            self::DokumentasiFoto => 'Dokumentasi / Foto Kegiatan',
            self::Lainnya => 'Lainnya',
        };
    }
}
