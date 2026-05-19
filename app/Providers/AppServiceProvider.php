<?php

namespace App\Providers;

use App\Events\NotifikasiBaru;
use App\Events\NotifikasiBaruZasha;
use App\Listeners\PersistNotifikasiToDatabase;
use App\Models\Order;
use App\Policies\OrderPolicy;
use App\Services\RatingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Model → Policy mapping.
     * Laravel 12 tidak auto-discover policy kalau kita pakai guard non-default
     * (pelanggan). Daftarkan explicit di sini.
     */
    protected array $policies = [
        Order::class => OrderPolicy::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerPolicies();
        $this->registerPublicLayoutComposer();
        $this->registerAuthRouteDirective();

        // Closure listener dengan debug log (class reference tidak ke-trigger di L12 minimal)
        Event::listen(NotifikasiBaru::class, function (NotifikasiBaru $event) {
            \Illuminate\Support\Facades\Log::info('[NotifikasiBaru] listener fired', [
                'pelanggan_id' => $event->pelangganId,
                'title'        => $event->title,
            ]);

            try {
                \App\Models\Notifikasi::create([
                    'pelanggan_id' => $event->pelangganId,
                    'type'         => $event->type ?? 'order',
                    'title'        => $event->title,
                    'body'         => $event->body,
                    'url'          => $event->url ?? null,
                ]);

                \Illuminate\Support\Facades\Log::info('[NotifikasiBaru] persisted to DB');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('[NotifikasiBaru] persist failed', [
                    'pelanggan_id' => $event->pelangganId,
                    'error'        => $e->getMessage(),
                ]);
            }
        });

        // Listener mirror untuk mitra/zasha — persist ke `notifikasi_zashas`.
        Event::listen(NotifikasiBaruZasha::class, function (NotifikasiBaruZasha $event) {
            \Illuminate\Support\Facades\Log::info('[NotifikasiBaruZasha] listener fired', [
                'zasha_id' => $event->zashaId,
                'title'    => $event->title,
            ]);

            try {
                \App\Models\NotifikasiZasha::create([
                    'zasha_id' => $event->zashaId,
                    'type'     => $event->type ?? 'order',
                    'title'    => $event->title,
                    'body'     => $event->body,
                    'url'      => $event->url ?? null,
                ]);

                \Illuminate\Support\Facades\Log::info('[NotifikasiBaruZasha] persisted to DB');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('[NotifikasiBaruZasha] persist failed', [
                    'zasha_id' => $event->zashaId,
                    'error'    => $e->getMessage(),
                ]);
            }
        });

        $this->registerMitraLayoutComposer();
    }

    protected function registerPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    /**
     * Inject `navPendingRatings` ke layout pelanggan + public untuk badge
     * merah di navbar (banner peringatan pelanggan kalau ada order yang belum
     * di-rating — MASTER SPEC § 9: wajib rating sebelum post order baru).
     *
     * Compose untuk dua layout:
     *   - layouts.public    → guest pages (landing/about/auth)
     *   - layouts.pelanggan → halaman fitur pelanggan logged-in
     */
    protected function registerPublicLayoutComposer(): void
    {
        View::composer(['layouts.public', 'layouts.pelanggan'], function ($view) {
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
     * Inject `navUnreadNotifZasha` ke layouts.mitra untuk badge bell mitra.
     * Counter unread notifikasi dari table notifikasi_zashas.
     */
    protected function registerMitraLayoutComposer(): void
    {
        View::composer('layouts.mitra', function ($view) {
            $count = 0;
            $zasha = Auth::guard('zasha')->user();
            if ($zasha) {
                $count = \App\Models\NotifikasiZasha::query()
                    ->where('zasha_id', $zasha->id)
                    ->whereNull('read_at')
                    ->count();
            }
            $view->with('navUnreadNotifZasha', $count);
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
