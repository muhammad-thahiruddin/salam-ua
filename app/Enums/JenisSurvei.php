<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum JenisSurvei: string implements HasColor, HasLabel
{
    case Edom = 'edom';
    case KepuasanMahasiswa = 'kepuasan_mahasiswa';
    case PemahamanVmts = 'pemahaman_vmts';
    case KepuasanDosenTendik = 'kepuasan_dosen_tendik';
    case TracerStudy = 'tracer_study';
    case KepuasanPenggunaLulusan = 'kepuasan_pengguna_lulusan';
    case KepuasanMitra = 'kepuasan_mitra';

    public function getLabel(): string
    {
        return match ($this) {
            self::Edom => 'EDOM (Evaluasi Dosen oleh Mahasiswa)',
            self::KepuasanMahasiswa => 'Kepuasan Layanan Mahasiswa',
            self::PemahamanVmts => 'Pemahaman VMTS',
            self::KepuasanDosenTendik => 'Kepuasan Dosen & Tendik',
            self::TracerStudy => 'Tracer Study Alumni',
            self::KepuasanPenggunaLulusan => 'Kepuasan Pengguna Lulusan',
            self::KepuasanMitra => 'Kepuasan Mitra Kerja Sama',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Edom => 'primary',
            self::KepuasanMahasiswa, self::KepuasanDosenTendik => 'info',
            self::TracerStudy, self::KepuasanPenggunaLulusan => 'success',
            self::PemahamanVmts => 'warning',
            self::KepuasanMitra => 'gray',
        };
    }
}
