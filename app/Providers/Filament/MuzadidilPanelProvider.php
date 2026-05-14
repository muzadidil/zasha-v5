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

            /* ---------- Color theme: Zasha Navy + Gold ----------
             | Match palette dari layout pelanggan (resources/views/layouts/public.blade.php):
             |
             | #172548 — navy.800       (sidebar dominan, heading)
             | #1f2f65 — navy.700       (primary button, link active)
             | #3a4f9d — navy.500       (info, link)
             | #c9a227 — gold.500       (warning/accent CTA, highlight)
             |
             | Komposisi: ~70% navy + ~25% putih + ~5% gold.
             | success/danger tetap hijau/merah universal untuk status badge.
             */
            ->colors([
                'primary' => Color::hex('#1f2f65'),
                'info'    => Color::hex('#3a4f9d'),
                'warning' => Color::hex('#c9a227'),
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
