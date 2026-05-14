<?php

namespace App\Providers\Filament;

use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel admin Zasha Tower.
 *
 * Theme: Emerald primary + Zinc accent (growth & uang).
 * Brand: Zasha Tower — kontrol pusat marketplace Zasha v5.
 */
class MuzadidilPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('muzadidil')
            ->path('muzadidil')
            ->login()

            /* ---------- Branding ---------- */
            ->brandName('Zasha.Online')
            ->brandLogo(asset('images/logo.png'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.png'))
            ->theme(asset('css/filament/muzadidil/theme.css'))

            /* ---------- Color theme: Palette BCA Official ----------
             | Komposisi 70% navy + 25% putih + 5% kuning (premium look).
             |
             | #003D7A — BCA Blue Dark   (header, sidebar dominan)
             | #0060AF — BCA Blue        (primary button, badge primary)
             | #1E88E5 — BCA Blue Light  (link, info)
             | #FFC72C — BCA Yellow      (accent CTA, highlight)
             |
             | success/danger pakai semantik UI universal (hijau/merah)
             | bukan brand BCA — supaya status badge tetap mudah dibaca.
             */
            ->colors([
                'primary' => Color::hex('#0060AF'),
                'info'    => Color::hex('#1E88E5'),
                'warning' => Color::hex('#FFC72C'),
                'gray'    => Color::Slate,
                'success' => Color::Emerald,
                'danger'  => Color::Red,
            ])

            /* ---------- Theme mode ---------- */
            ->defaultThemeMode(ThemeMode::System)

            /* ---------- Layout / sidebar ---------- */
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->navigationGroups([
                NavigationGroup::make('Pengguna')
                    ->icon('heroicon-o-users')
                    ->collapsible(),
                NavigationGroup::make('Marketplace')
                    ->icon('heroicon-o-shopping-cart')
                    ->collapsible(),
                NavigationGroup::make('Master Data')
                    ->icon('heroicon-o-cube')
                    ->collapsible(),
                NavigationGroup::make('Moderasi')
                    ->icon('heroicon-o-shield-check')
                    ->collapsible(),
                NavigationGroup::make('Keuangan')
                    ->icon('heroicon-o-banknotes')
                    ->collapsible(),
            ])

            /* ---------- Resources & Pages ---------- */
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])

            /* ---------- Middleware stack ---------- */
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
