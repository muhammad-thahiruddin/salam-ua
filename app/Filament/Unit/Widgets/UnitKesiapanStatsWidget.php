<?php

namespace App\Filament\Unit\Widgets;

use App\Enums\StatusTemuan;
use App\Enums\StatusValidasiBukti;
use App\Filament\Pages\BuktiPerButirLam;
use App\Filament\Resources\DokumenBuktiResource;
use App\Filament\Resources\TemuanAuditResource;
use App\Models\ButirInstrumen;
use App\Models\DokumenBukti;
use App\Models\Prodi;
use App\Models\TemuanAudit;
use App\Models\VersiInstrumen;
use App\Support\PemetaBuktiButir;
use App\Support\ScopeAksesUnit;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UnitKesiapanStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $prodis = ScopeAksesUnit::opsiProdiQuery(
            Prodi::query()->with(['unit', 'lembagaAkreditasi', 'akreditasiTerbaru'])
        )->get();

        $prodiIds = $prodis->pluck('id')->all();
        $singleProdi = $prodis->count() === 1 ? $prodis->first() : null;

        // 1. Kesiapan Bukti Butir LAM
        if ($singleProdi) {
            $versi = VersiInstrumen::aktifUntukProdi($singleProdi);
            $semuaBukti = DokumenBukti::berlakuUntukProdi($singleProdi)
                ->with(['standarSpmi:id', 'tagButir'])
                ->get();

            $totalButir = 0;
            $butirVerif = 0;
            if ($versi) {
                $butirs = ButirInstrumen::whereHas('kriteria', fn ($q) => $q->where('versi_instrumen_id', $versi->id))
                    ->with('standarSpmi:id')
                    ->get();
                $totalButir = $butirs->count();
                foreach ($butirs as $b) {
                    $cocok = PemetaBuktiButir::saringUntukButir($semuaBukti, $b, (int) $singleProdi->lembaga_akreditasi_id);
                    if ($cocok->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)->isNotEmpty()) {
                        $butirVerif++;
                    }
                }
            }
            $persen = $totalButir > 0 ? round(($butirVerif / $totalButir) * 100, 1) : 0;

            $statBukti = Stat::make('Bukti Butir LAM (' . ($singleProdi->lembagaAkreditasi?->singkatan ?? 'LAM') . ')', "{$butirVerif} / {$totalButir}")
                ->description("{$persen}% butir terverifikasi LPM · Klik untuk melengkapi")
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color($persen >= 75 ? 'success' : ($persen >= 35 ? 'warning' : 'danger'))
                ->url(BuktiPerButirLam::getUrl(panel: 'unit'));
        } else {
            $buktiQuery = DokumenBukti::query();
            $user = auth()->user();
            if ($user && ! $user->hasAnyRole(['super_admin', 'lpm']) && $user->unit_id) {
                $buktiQuery->where(function ($q) use ($user, $prodiIds): void {
                    $q->where('unit_id', $user->unit_id)->orWhereIn('prodi_id', $prodiIds);
                });
            }
            $totalBukti = (clone $buktiQuery)->count();
            $verifBukti = (clone $buktiQuery)->where('status_validasi', StatusValidasiBukti::TerverifikasiLpm)->count();

            $statBukti = Stat::make('Bank Bukti Unit', "{$verifBukti} / {$totalBukti}")
                ->description("Terverifikasi LPM di {$prodis->count()} program studi binaan")
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color($verifBukti > 0 ? 'success' : 'warning')
                ->url(BuktiPerButirLam::getUrl(panel: 'unit'));
        }

        // 2. Antrean Validasi & Revisi Bank Bukti
        $antreanQuery = DokumenBukti::query();
        $user = auth()->user();
        if ($user && ! $user->hasAnyRole(['super_admin', 'lpm'])) {
            if ($user->prodi_id) {
                $antreanQuery->where('prodi_id', $user->prodi_id);
            } elseif ($user->unit_id) {
                $antreanQuery->where(function ($q) use ($user, $prodiIds): void {
                    $q->where('unit_id', $user->unit_id)->orWhereIn('prodi_id', $prodiIds);
                });
            }
        }
        $menungguUpm = (clone $antreanQuery)->where('status_validasi', StatusValidasiBukti::DiajukanGpm)->count();
        $perluRevisi = (clone $antreanQuery)->where('status_validasi', StatusValidasiBukti::Ditolak)->count();
        $totalAntrean = $menungguUpm + $perluRevisi;

        $statAntrean = Stat::make('Antrean Validasi Bukti', (string) $totalAntrean)
            ->description("{$menungguUpm} menunggu UPM · {$perluRevisi} perlu revisi")
            ->descriptionIcon(Heroicon::OutlinedDocumentCheck)
            ->color($perluRevisi > 0 ? 'danger' : ($menungguUpm > 0 ? 'warning' : 'success'))
            ->url(DokumenBuktiResource::getUrl(panel: 'unit'));

        // 3. Temuan & PTK Aktif
        $ptkQuery = TemuanAudit::whereHas('sesiPenilaian', fn ($q) => $q->whereIn('prodi_id', $prodiIds === [] ? [0] : $prodiIds))
            ->where('status', '!=', StatusTemuan::Selesai->value);
        $ptkAktif = (clone $ptkQuery)->count();
        $ptkTerlambat = (clone $ptkQuery)->where(function ($q): void {
            $q->where('status', StatusTemuan::Terlambat->value)
                ->orWhereDate('tenggat_perbaikan', '<', now()->toDateString());
        })->count();

        $statPtk = Stat::make('Temuan & PTK Aktif', (string) $ptkAktif)
            ->description($ptkTerlambat > 0 ? "{$ptkTerlambat} melewati tenggat perbaikan" : ($ptkAktif > 0 ? 'Segera selesaikan & ajukan verifikasi' : 'Tidak ada temuan terbuka'))
            ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
            ->color($ptkTerlambat > 0 ? 'danger' : ($ptkAktif > 0 ? 'warning' : 'success'))
            ->url(TemuanAuditResource::getUrl(panel: 'unit'));

        // 4. Status SK Akreditasi
        if ($singleProdi) {
            $sk = $singleProdi->akreditasiTerbaru;
            $statSk = Stat::make('Status SK Akreditasi', $sk?->peringkat?->getLabel() ?? 'Belum Ada SK')
                ->description($sk?->berlaku_sampai ? 'Berlaku s.d. ' . $sk->berlaku_sampai->format('d M Y') : 'Hubungi LPM untuk pemutakhiran SK')
                ->descriptionIcon(Heroicon::OutlinedShieldCheck)
                ->color($sk?->warnaPeringatan() ?? 'gray');
        } else {
            $segera = $prodis->filter(fn (Prodi $p) => $p->akreditasiTerbaru && $p->akreditasiTerbaru->sisaBulan() !== null && $p->akreditasiTerbaru->sisaBulan() < 12)->count();
            $statSk = Stat::make('SK Berakhir < 12 Bulan', (string) $segera)
                ->description($segera > 0 ? 'Prioritas persiapan re-akreditasi UPPS' : "Seluruh {$prodis->count()} prodi dalam batas aman")
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($segera > 0 ? 'danger' : 'success');
        }

        return [
            $statBukti,
            $statAntrean,
            $statPtk,
            $statSk,
        ];
    }
}
