<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfilPengguna;
use App\Filament\Widgets\PetaKesiapanProdiWidget;
use App\Filament\Widgets\ProdiPerLembagaChart;
use App\Filament\Widgets\SalamStatsOverview;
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

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('SALAM-UA')
            ->profile(EditProfilPengguna::class, isSimple: false)
            ->databaseNotifications()
            ->userMenuItems([
                Action::make('ke_portal_unit')
                    ->label('Pindah ke Portal Unit (/unit)')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->url('/unit')
                    ->visible(fn (): bool => auth()->user()?->bolehAksesPanelId('unit') ?? false),
                Action::make('ke_portal_audit')
                    ->label('Pindah ke Portal Auditor (/audit)')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->url('/audit')
                    ->visible(fn (): bool => auth()->user()?->bolehAksesPanelId('audit') ?? false),
            ])
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->navigationGroups([
                'Master Data',
                'PPEPP / SPMI',
                'Data Induk',
                'Bank Bukti',
                'Mesin Instrumen',
                'Audit Mutu Internal',
                'Akreditasi & Simulasi',
                'Kuesioner & Survei',
                'Pengguna',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                SalamStatsOverview::class,
                ProdiPerLembagaChart::class,
                PetaKesiapanProdiWidget::class,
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
