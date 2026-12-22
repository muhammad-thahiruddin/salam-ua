<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DomainImpor: string implements HasLabel
{
    case Dosen = 'dosen';
    case RekapMahasiswa = 'rekap_mahasiswa';
    case Publikasi = 'publikasi';
    case PenelitianPkm = 'penelitian_pkm';
    case KerjaSama = 'kerja_sama';
    case PrestasiMahasiswa = 'prestasi_mahasiswa';
    case KeuanganProdi = 'keuangan_prodi';

    public function getLabel(): string
    {
        return match ($this) {
            self::Dosen => 'Data Dosen (DTPS/DTPR)',
            self::RekapMahasiswa => 'Rekap Mahasiswa & Lulusan (TS)',
            self::Publikasi => 'Publikasi, Sitasi & HKI',
            self::PenelitianPkm => 'Penelitian & PkM',
            self::KerjaSama => 'Kerja Sama (MoU/MoA/IA)',
            self::PrestasiMahasiswa => 'Prestasi Mahasiswa',
            self::KeuanganProdi => 'Keuangan Program Studi',
        };
    }
}
