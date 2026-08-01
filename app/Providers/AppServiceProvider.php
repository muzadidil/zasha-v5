<?php

namespace App\Providers;

use App\Events\NotifikasiBaru;
use App\Events\NotifikasiBaruZasha;
use App\Models\Order;
use App\Models\User;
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
        $this->registerAdminGateBypass();
        $this->registerPublicLayoutComposer();
        $this->registerAuthRouteDirective();

        // Layer Firebase RTDB (Item 1) — bersihkan node lokasi RTDB saat
        // order tutup. Observer sendiri fail-soft (no-op kalau flag mati),
        // jadi aman didaftarkan tanpa syarat.
        Order::observe(\App\Observers\OrderFirebaseObserver::class);

        // Closure listener dengan debug log (class reference tidak ke-trigger di L12 minimal)
        Event::listen(NotifikasiBaru::class, function (NotifikasiBaru $event) {
            \Illuminate\Support\Facades\Log::info('[NotifikasiBaru] listener fired', [
                'pelanggan_id' => $event->pelangganId,
                'title'        => $event->title,
            ]);

            try {
                $notifikasi = \App\Models\Notifikasi::create([
                    'pelanggan_id' => $event->pelangganId,
                    'type'         => $event->type ?? 'order',
                    'title'        => $event->title,
                    'body'         => $event->body,
                    'url'          => $event->url ?? null,
                ]);

                \Illuminate\Support\Facades\Log::info('[NotifikasiBaru] persisted to DB');

                // Item 3 — mirror ke Firebase RTDB (badge realtime). Fail-soft,
                // no-op kalau flag firebase.features.notifikasi mati. mysql_id
                // WAJIB id baris yang barusan dibuat (dulu tidak dikirim sama
                // sekali — markOneRead/delete cascade jadi tidak pernah nemu
                // match apa pun, no-op diam-diam).
                app(\App\Services\Firebase\LiveNotifikasiService::class)->pushForPelanggan(
                    $event->pelangganId,
                    $event->title,
                    $event->body,
                    $event->url ?? null,
                    $event->type ?? 'order',
                    (string) $notifikasi->getKey(),
                );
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
                $notifikasiZasha = \App\Models\NotifikasiZasha::create([
                    'zasha_id' => $event->zashaId,
                    'type'     => $event->type ?? 'order',
                    'title'    => $event->title,
                    'body'     => $event->body,
                    'url'      => $event->url ?? null,
                ]);

                \Illuminate\Support\Facades\Log::info('[NotifikasiBaruZasha] persisted to DB');

                // Item 3 — mirror ke Firebase RTDB (badge realtime). Fail-soft,
                // no-op kalau flag firebase.features.notifikasi mati.
                app(\App\Services\Firebase\LiveNotifikasiService::class)->pushForZasha(
                    $event->zashaId,
                    $event->title,
                    $event->body,
                    $event->url ?? null,
                    $event->type ?? 'order',
                    (string) $notifikasiZasha->getKey(),
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('[NotifikasiBaruZasha] persist failed', [
                    'zasha_id' => $event->zashaId,
                    'error'    => $e->getMessage(),
                ]);
            }
        });

        // Layer 1 (App\Notifications\OrderStatusNotification, dipicu dari
        // BiddingService/JastipKurirController/JastipOrderApiController via
        // Notification::send()) — TIDAK disentuh kode pemanggilnya sama
        // sekali. Listener global ini nempel di event bawaan Laravel yang
        // fire SETELAH channel 'database' selesai nulis, supaya notifikasi
        // yang dikirim dari jalur bidding/jastip JUGA masuk RTDB — sebelum
        // ini jalur itu sama sekali tidak nyampai RTDB, jadi badge Flutter
        // tidak pernah realtime untuk notifikasi order bidding/jastip.
        Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, function ($event) {
            if (! $event->notification instanceof \App\Notifications\OrderStatusNotification) {
                return;
            }
            if ($event->channel !== 'database') {
                return;
            }

            $notifiable = $event->notifiable;
            $mysqlId = $event->response?->id ?? null;
            if ($mysqlId === null) {
                return;
            }

            $data = $event->notification->toDatabase($notifiable);
            $liveNotifikasi = app(\App\Services\Firebase\LiveNotifikasiService::class);

            // OrderStatusNotification::toDatabase() tidak punya field 'url'
            // literal (beda dari NotifikasiBaru/NotifikasiBaruZasha) — cuma
            // 'data.order_uuid' + 'data.status'. Kirim null, bukan order_uuid,
            // supaya field 'url' RTDB tidak salah isi jadi UUID mentah.
            if ($notifiable instanceof \App\Models\Pelanggan) {
                $liveNotifikasi->pushForPelanggan(
                    $notifiable->id,
                    $data['title'],
                    $data['body'],
                    null,
                    $data['data']['type'] ?? 'order',
                    (string) $mysqlId,
                );
            } elseif ($notifiable instanceof \App\Models\Zasha) {
                $liveNotifikasi->pushForZasha(
                    $notifiable->id,
                    $data['title'],
                    $data['body'],
                    null,
                    $data['data']['type'] ?? 'order',
                    (string) $mysqlId,
                );
            }
        });
    }

    protected function registerPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    /**
     * Bypass policy untuk admin Filament.
     *
     * Tabel `users` khusus admin Filament (Pelanggan & Zasha di tabel lain
     * dgn guard berbeda) — semua User otomatis lolos policy. Gate::before
     * return `true` short-circuit pengecekan sebelum policy method dipanggil,
     * mencegah TypeError saat policy yang di-hint Pelanggan dipanggil oleh
     * Filament dgn User admin.
     *
     * Return null = lanjut ke policy method seperti biasa (untuk
     * Pelanggan/Zasha). Authorization-nya di-gate per-resource via
     * GatesAccessByPermission trait + spatie permission.
     */
    protected function registerAdminGateBypass(): void
    {
        Gate::before(function ($user) {
            return $user instanceof User ? true : null;
        });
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
