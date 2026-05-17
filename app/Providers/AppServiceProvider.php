<?php

namespace App\Providers;

use App\Services\RatingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerPublicLayoutComposer();
        $this->registerAuthRouteDirective();
    }

    /**
     * Inject `navPendingRatings` ke layout public untuk badge merah di navbar
     * (banner peringatan pelanggan kalau ada order yang belum di-rating —
     * MASTER SPEC § 9: wajib rating sebelum post order baru).
     */
    protected function registerPublicLayoutComposer(): void
    {
        View::composer('layouts.public', function ($view) {
            $count = 0;
            $pelanggan = Auth::guard('pelanggan')->user();
            if ($pelanggan) {
                $count = app(RatingService::class)
                    ->getPendingRatingsForPelanggan($pelanggan)
                    ->count();
            }
            $view->with('navPendingRatings', $count);
        });
    }

    /**
     * Resolve auth route ke domain saat ini.
     *
     * `layouts/public.blade.php` di-share antara domain pelanggan
     * (zasha.online) dan domain mitra (mitra.zasha.online). Pakai
     * `route('login')` polos akan selalu resolve ke domain pelanggan
     * karena route name `login` terdaftar di group pelanggan.
     *
     * Directive ini auto-prefix `mitra.` saat host = config('app.mitra_domain')
     * supaya `@authRoute('login')` di domain mitra → route('mitra.login').
     *
     * Usage: <a href="@authRoute('login')">Masuk</a>
     */
    protected function registerAuthRouteDirective(): void
    {
        Blade::directive('authRoute', function (string $expression): string {
            return "<?php echo route(
                request()->getHost() === config('app.mitra_domain')
                    ? 'mitra.'.{$expression}
                    : {$expression}
            ); ?>";
        });
    }
}
