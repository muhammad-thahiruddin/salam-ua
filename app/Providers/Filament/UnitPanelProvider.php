<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfilPengguna;
use App\Filament\Pages\BuktiPerButirLam;
use App\Filament\Pages\MatriksKelengkapanBukti;
use App\Filament\Pages\SimulasiWhatIf;
use App\Filament\Unit\Widgets\UnitKesiapanProdiTableWidget;
use App\Filament\Unit\Widgets\UnitKesiapanStatsWidget;
use App\Filament\Resources\DokumenBuktiResource;
use App\Filament\Resources\DosenResource;
use App\Filament\Resources\ImporBatchResource;
use App\Filament\Resources\KerjaSamaResource;
use App\Filament\Resources\KeuanganProdiResource;
use App\Filament\Resources\PenelitianPkmResource;
use App\Filament\Resources\PengajuanAkreditasiResource;
use App\Filament\Resources\PrestasiMahasiswaResource;
use App\Filament\Resources\PublikasiResource;
use App\Filament\Resources\RekapMahasiswaResource;
use App\Filament\Resources\SesiPenilaianResource;
use App\Filament\Resources\SnapshotDataResource;
use App\Filament\Resources\TargetCapaianSpmiResource;
use App\Filament\Resources\TemuanAuditResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class UnitPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('unit')
            ->path('unit')
            ->brandName('SALAM-UA · Portal Unit')
            ->login()
            ->profile(EditProfilPengguna::class, isSimple: false)
            ->databaseNotifications()
            ->colors([
                'primary' => Color::Teal,
            ])
            ->navigationGroups([
                'PPEPP / SPMI',
                'Data Induk',
                'Bank Bukti',
                'Audit Mutu Internal',
                'Akreditasi & Simulasi',
            ])
            ->resources([
                TargetCapaianSpmiResource::class,
                DosenResource::class,
                RekapMahasiswaResource::class,
                PublikasiResource::class,
                PenelitianPkmResource::class,
                KerjaSamaResource::class,
                PrestasiMahasiswaResource::class,
                KeuanganProdiResource::class,
                ImporBatchResource::class,
                SnapshotDataResource::class,
                DokumenBuktiResource::class,
                SesiPenilaianResource::class,
                TemuanAuditResource::class,
                PengajuanAkreditasiResource::class,
            ])
            ->pages([
                Dashboard::class,
                MatriksKelengkapanBukti::class,
                BuktiPerButirLam::class,
                SimulasiWhatIf::class,
            ])
            ->widgets([
                AccountWidget::class,
                UnitKesiapanStatsWidget::class,
                UnitKesiapanProdiTableWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
