<?php

namespace App\Filament\Audit\Widgets;

use App\Enums\StatusTemuan;
use App\Filament\Resources\SesiPenilaianResource;
use App\Filament\Resources\TemuanAuditResource;
use App\Models\SesiPenilaian;
use App\Models\SkorButir;
use App\Models\TemuanAudit;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AuditorTugasStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = auth()->user();
        $sesiQuery = SesiPenilaian::query();

        if ($user && ! $user->hasAnyRole(['super_admin', 'lpm'])) {
            $sesiQuery->whereHas('penilai', fn ($q) => $q->where('user_id', $user->id));
        }

        $sesiIds = (clone $sesiQuery)->pluck('id')->all();
        $jumlahSesi = count($sesiIds);

        $visitasiTerdekat = (clone $sesiQuery)
            ->whereNotNull('tanggal_visitasi')
            ->whereDate('tanggal_visitasi', '>=', now()->toDateString())
            ->orderBy('tanggal_visitasi')
            ->first();

        $totalButir = SkorButir::whereIn('sesi_penilaian_id', $sesiIds === [] ? [0] : $sesiIds)->count();
        $sudahDinilai = SkorButir::whereIn('sesi_penilaian_id', $sesiIds === [] ? [0] : $sesiIds)
            ->where(function ($q): void {
                $q->whereNotNull('skor_auditor')->orWhere('is_na', true);
            })
            ->count();
        $persenDinilai = $totalButir > 0 ? round(($sudahDinilai / $totalButir) * 100, 1) : 0;

        $deviasiTinggi = SkorButir::whereIn('sesi_penilaian_id', $sesiIds === [] ? [0] : $sesiIds)
            ->whereNotNull('skor_asesor_1')
            ->whereNotNull('skor_asesor_2')
            ->whereNull('skor_auditor')
            ->whereRaw('ABS(skor_asesor_1 - skor_asesor_2) >= 1.0')
            ->count();

        $ptkVerifikasi = TemuanAudit::whereIn('sesi_penilaian_id', $sesiIds === [] ? [0] : $sesiIds)
            ->where('status', StatusTemuan::MenungguVerifikasi->value)
            ->count();

        return [
            Stat::make('Sesi AMI / Simulasi Ditugaskan', (string) $jumlahSesi)
                ->description($visitasiTerdekat?->tanggal_visitasi ? 'Visitasi terdekat: ' . $visitasiTerdekat->tanggal_visitasi->format('d M Y') : 'Belum ada jadwal visitasi mendatang')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('primary')
                ->url(SesiPenilaianResource::getUrl(panel: 'audit')),

            Stat::make('Progres Penilaian Butir', "{$sudahDinilai} / {$totalButir}")
                ->description("{$persenDinilai}% butir telah memiliki skor final")
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color($persenDinilai >= 80 ? 'success' : ($persenDinilai > 0 ? 'warning' : 'gray'))
                ->url(SesiPenilaianResource::getUrl(panel: 'audit')),

            Stat::make('Deviasi 2 Asesor (≥ 1,00)', (string) $deviasiTinggi)
                ->description($deviasiTinggi > 0 ? 'Butir perlu rekonsiliasi skor' : 'Tidak ada selisih asesor tinggi')
                ->descriptionIcon(Heroicon::OutlinedScale)
                ->color($deviasiTinggi > 0 ? 'danger' : 'success'),

            Stat::make('PTK Menunggu Verifikasi', (string) $ptkVerifikasi)
                ->description($ptkVerifikasi > 0 ? 'Perlu verifikasi bukti perbaikan auditee' : 'Antrean verifikasi PTK bersih')
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color($ptkVerifikasi > 0 ? 'warning' : 'success')
                ->url(TemuanAuditResource::getUrl(panel: 'audit')),
        ];
    }
}
