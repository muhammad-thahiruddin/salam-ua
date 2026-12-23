<?php

namespace App\Filament\Widgets;

use App\Enums\JenisUnit;
use App\Models\LembagaAkreditasi;
use App\Models\Prodi;
use App\Models\StatusAkreditasi;
use App\Models\Unit;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class SalamStatsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $jumlahUpps = Unit::whereIn('jenis', [
            JenisUnit::Fakultas->value,
            JenisUnit::Pascasarjana->value,
        ])->count();

        $jumlahProdi = Prodi::count();
        $jumlahProdiBaru = Prodi::where('status', 'baru')->count();
        $jumlahLembaga = LembagaAkreditasi::count();

        $hariIni = Carbon::today();
        $batas12Bulan = $hariIni->copy()->addMonths(12);
        $segeraBerakhir = StatusAkreditasi::whereDate('berlaku_sampai', '>=', $hariIni)
            ->whereDate('berlaku_sampai', '<', $batas12Bulan)
            ->count();

        return [
            Stat::make('UPPS (Fakultas & Pascasarjana)', $jumlahUpps)
                ->description('Unit pengelola program studi')
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->color('primary'),
            Stat::make('Program Studi', $jumlahProdi)
                ->description($jumlahProdiBaru > 0 ? "Termasuk {$jumlahProdiBaru} prodi baru" : 'Seluruh jenjang S1 & S2')
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->color('info'),
            Stat::make('Lembaga Akreditasi', $jumlahLembaga)
                ->description('LAM & BAN-PT terdaftar')
                ->descriptionIcon(Heroicon::OutlinedShieldCheck)
                ->color('success'),
            Stat::make('SK Berakhir < 12 Bulan', $segeraBerakhir)
                ->description($segeraBerakhir > 0 ? 'Perlu persiapan re-akreditasi' : 'Belum ada SK dalam batas 12 bln')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($segeraBerakhir > 0 ? 'danger' : 'gray'),
        ];
    }
}
