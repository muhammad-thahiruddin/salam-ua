<?php

namespace App\Providers\Filament;

use App\Filament\Audit\Widgets\AuditorSesiAktifWidget;
use App\Filament\Audit\Widgets\AuditorTugasStatsWidget;
use App\Filament\Pages\Auth\EditProfilPengguna;
use App\Filament\Resources\DokumenBuktiResource;
use App\Filament\Resources\SesiPenilaianResource;
use App\Filament\Resources\SnapshotDataResource;
use App\Filament\Resources\TemuanAuditResource;
use App\Http\Middleware\AuthenticatePanel;
use Filament\Actions\Action;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AuditPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('audit')
            ->path('audit')
            ->brandName('SALAM-UA · Portal Auditor')
            ->profile(EditProfilPengguna::class, isSimple: false)
            ->databaseNotifications()
            ->userMenuItems([
                Action::make('ke_panel_admin')
                    ->label('Pindah ke Panel LPM (/admin)')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->url('/admin')
                    ->visible(fn (): bool => auth()->user()?->bolehAksesPanelId('admin') ?? false),
                Action::make('ke_portal_unit')
                    ->label('Pindah ke Portal Unit (/unit)')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->url('/unit')
                    ->visible(fn (): bool => auth()->user()?->bolehAksesPanelId('unit') ?? false),
            ])
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->navigationGroups([
                'Audit Mutu Internal',
                'Bank Bukti',
                'Data Induk',
            ])
            ->resources([
                SesiPenilaianResource::class,
                TemuanAuditResource::class,
                DokumenBuktiResource::class,
                SnapshotDataResource::class,
            ])
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
                AuditorTugasStatsWidget::class,
                AuditorSesiAktifWidget::class,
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
                AuthenticatePanel::class,
            ]);
    }
}
