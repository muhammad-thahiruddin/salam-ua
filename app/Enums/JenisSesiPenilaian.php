<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum JenisSesiPenilaian: string implements HasColor, HasLabel
{
    case EvaluasiDiri = 'evaluasi_diri';
    case Ami = 'ami';
    case SimulasiAk = 'simulasi_ak';
    case SimulasiAl = 'simulasi_al';

    public function getLabel(): string
    {
        return match ($this) {
            self::EvaluasiDiri => 'Evaluasi Diri Prodi',
            self::Ami => 'Audit Mutu Internal (AMI)',
            self::SimulasiAk => 'Simulasi Asesmen Kecukupan (AK)',
            self::SimulasiAl => 'Simulasi Asesmen Lapangan (AL)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EvaluasiDiri => 'gray',
            self::Ami => 'primary',
            self::SimulasiAk => 'info',
            self::SimulasiAl => 'warning',
        };
    }
}
