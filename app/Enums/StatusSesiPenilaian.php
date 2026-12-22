<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusSesiPenilaian: string implements HasColor, HasLabel
{
    case Persiapan = 'persiapan';
    case EvaluasiDiri = 'evaluasi_diri';
    case DeskEvaluation = 'desk_evaluation';
    case Visitasi = 'visitasi';
    case KonfirmasiTemuan = 'konfirmasi_temuan';
    case Selesai = 'selesai';

    public function getLabel(): string
    {
        return match ($this) {
            self::Persiapan => 'Persiapan',
            self::EvaluasiDiri => 'Pengisian Evaluasi Diri',
            self::DeskEvaluation => 'Desk Evaluation Auditor',
            self::Visitasi => 'Visitasi Lapangan',
            self::KonfirmasiTemuan => 'Konfirmasi Temuan & BA',
            self::Selesai => 'Selesai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Persiapan => 'gray',
            self::EvaluasiDiri => 'warning',
            self::DeskEvaluation, self::Visitasi => 'info',
            self::KonfirmasiTemuan => 'primary',
            self::Selesai => 'success',
        };
    }
}
