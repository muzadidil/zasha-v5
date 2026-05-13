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
            ->brandName('Zasha Tower')
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.ico'))
            ->theme(asset('css/filament/muzadidil/theme.css'))

            /* ---------- Color theme: Trio BCA (Navy + Sky + Kuning) ----------
             | Primary : #0060AF (BCA navy blue) — header, sidebar active, button
             | Info    : #00A0E9 (BCA light blue) — accent badge & link
             | Warning : #FFC72C (BCA yellow)    — CTA hangat & highlight
             | Trio ini diturunkan ke palette 50–950 lewat Color::hex().
             */
            ->colors([
                'primary' => Color::hex('#0060AF'),
                'info'    => Color::hex('#00A0E9'),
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
