<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Seed default settings untuk 5 group: Tokopay, Google Maps, Firebase,
 * Polling, App Version.
 *
 * Value sengaja kosong (null) — admin yang isi via UI, KECUALI row yang
 * punya 'default' eksplisit (mis. app_version.* → "1.0.0") — dipakai
 * hanya saat row belum ada sama sekali (lihat foreach di run()).
 * Idempotent: updateOrCreate, aman dipanggil multiple kali.
 *
 * Urutan: lower urutan = muncul duluan di form (per group).
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // ─── Tokopay (QRIS payment gateway untuk topup mitra) ─────────
            [
                'key' => 'tokopay.merchant_id', 'group' => 'tokopay', 'urutan' => 1,
                'type' => 'text', 'label' => 'Merchant ID',
                'description' => 'ID merchant dari Tokopay dashboard.',
            ],
            [
                'key' => 'tokopay.secret', 'group' => 'tokopay', 'urutan' => 2,
                'type' => 'password', 'is_secret' => true,
                'label' => 'Secret Key',
                'description' => 'Secret key dari Tokopay (dipakai untuk hash signature).',
            ],
            [
                'key' => 'tokopay.mode', 'group' => 'tokopay', 'urutan' => 3,
                'type' => 'text', 'label' => 'Mode',
                'description' => 'sandbox atau production',
            ],

            // ─── Google Maps API ──────────────────────────────────────────
            [
                'key' => 'google_maps.api_key', 'group' => 'google_maps', 'urutan' => 1,
                'type' => 'password', 'is_secret' => true,
                'label' => 'API Key',
                'description' => 'Google Maps JavaScript API key (untuk autocomplete alamat order).',
            ],
            [
                'key' => 'google_maps.default_lat', 'group' => 'google_maps', 'urutan' => 2,
                'type' => 'text', 'label' => 'Default Latitude',
                'description' => 'Koordinat default peta (kalau user tidak share lokasi).',
            ],
            [
                'key' => 'google_maps.default_lng', 'group' => 'google_maps', 'urutan' => 3,
                'type' => 'text', 'label' => 'Default Longitude',
                'description' => 'Koordinat default peta.',
            ],

            // ─── Firebase (push notification + auth) ──────────────────────
            [
                'key' => 'firebase.project_id', 'group' => 'firebase', 'urutan' => 1,
                'type' => 'text', 'label' => 'Project ID',
                'description' => 'Firebase project ID (lihat di Firebase Console → Project Settings).',
            ],
            [
                'key' => 'firebase.api_key', 'group' => 'firebase', 'urutan' => 2,
                'type' => 'password', 'is_secret' => true,
                'label' => 'Web API Key',
                'description' => 'apiKey dari firebaseConfig client SDK.',
            ],
            [
                'key' => 'firebase.auth_domain', 'group' => 'firebase', 'urutan' => 3,
                'type' => 'text', 'label' => 'Auth Domain',
                'description' => 'Format: your-project-id.firebaseapp.com',
            ],
            [
                'key' => 'firebase.storage_bucket', 'group' => 'firebase', 'urutan' => 4,
                'type' => 'text', 'label' => 'Storage Bucket',
                'description' => 'Format: your-project-id.appspot.com',
            ],
            [
                'key' => 'firebase.messaging_sender_id', 'group' => 'firebase', 'urutan' => 5,
                'type' => 'text', 'label' => 'Messaging Sender ID',
                'description' => 'Numeric ID untuk FCM.',
            ],
            [
                'key' => 'firebase.app_id', 'group' => 'firebase', 'urutan' => 6,
                'type' => 'text', 'label' => 'App ID',
                'description' => 'Format: 1:xxx:web:xxx',
            ],
            [
                'key' => 'firebase.measurement_id', 'group' => 'firebase', 'urutan' => 7,
                'type' => 'text', 'label' => 'Measurement ID',
                'description' => 'Format: G-XXXXXXXXXX (untuk Analytics, opsional).',
            ],
            [
                'key' => 'firebase.vapid_key', 'group' => 'firebase', 'urutan' => 8,
                'type' => 'password', 'is_secret' => true,
                'label' => 'VAPID Key',
                'description' => 'Web Push certificates key pair (untuk FCM web notifications).',
            ],
            [
                'key' => 'firebase.service_account_json', 'group' => 'firebase', 'urutan' => 9,
                'type' => 'textarea', 'is_secret' => true,
                'label' => 'Service Account JSON',
                'description' => 'Paste full JSON dari Firebase Console → Project Settings → Service Accounts. Dipakai untuk server SDK (push notifikasi).',
            ],

            // ─── Polling fallback (app Flutter) ────────────────────────────
            // Dibaca app via GET /v1/app-config (public, cached). Tiap
            // layar realtime punya toggle SENDIRI — polling di layar itu
            // adalah jaring pengaman untuk channel Pusher yang disebutkan
            // di description. Row baru (value belum di-set admin) fallback
            // ke default TRUE di AppConfigApiController — polling tetap
            // AKTIF sampai admin sengaja matikan per-layar. Perubahan
            // kebaca app di sesi berikutnya (app fetch sekali saat start).
            [
                'key' => 'polling.radar_enabled', 'group' => 'polling', 'urutan' => 1,
                'type' => 'boolean',
                'label' => '[Pelanggan] Radar Tunggu Tawaran',
                'description' => 'Channel order.{uuid} — event TawaranMasuk, OrderSepakat, OrderStatusChanged, OrderBerjalan, MitraLocationUpdated.',
            ],
            [
                'key' => 'polling.matched_enabled', 'group' => 'polling', 'urutan' => 2,
                'type' => 'boolean',
                'label' => '[Pelanggan] Matched / Tracking',
                'description' => 'Channel order.{uuid} — event OrderSepakat, OrderStatusChanged, OrderBerjalan, MitraLocationUpdated.',
            ],
            [
                'key' => 'polling.chat_pelanggan_enabled', 'group' => 'polling', 'urutan' => 3,
                'type' => 'boolean',
                'label' => '[Pelanggan] Chat',
                'description' => 'Channel chat.order.{id} (Pusher Cloud) — event chat.message.sent, chat.read.',
            ],
            [
                'key' => 'polling.chat_mitra_enabled', 'group' => 'polling', 'urutan' => 4,
                'type' => 'boolean',
                'label' => '[Mitra] Chat',
                'description' => 'Channel chat.order.{id} (Pusher Cloud) — event chat.message.sent, chat.read.',
            ],
            [
                'key' => 'polling.order_detail_mitra_enabled', 'group' => 'polling', 'urutan' => 5,
                'type' => 'boolean',
                'label' => '[Mitra] Detail Order (sebelum sepakat)',
                'description' => 'Channel zasha.{id}.notifications — event OrderSepakat, TawaranDitolak, OrderKadaluarsa, OrderDibatalkan.',
            ],
            [
                'key' => 'polling.tracking_mitra_enabled', 'group' => 'polling', 'urutan' => 6,
                'type' => 'boolean',
                'label' => '[Mitra] Tracking (setelah sepakat)',
                'description' => 'Channel zasha.{id}.notifications — event OrderSepakat, OrderDibatalkan.',
            ],
            [
                'key' => 'polling.pesanan_toko_enabled', 'group' => 'polling', 'urutan' => 7,
                'type' => 'boolean',
                'label' => '[Mitra] Pesanan Toko Jastip',
                'description' => 'Channel zasha.{id}.notifications — event OngkirSepakat, OngkirDitolak, JastipOrderBaru.',
            ],

            // Interval per app (detik) — SATU angka berlaku untuk SEMUA
            // layar polling di app itu (kontrol granular ada di toggle
            // per-layar di atas; ini cuma atur JEDA-nya). Row baru (value
            // belum di-set admin) fallback ke default di
            // AppConfigApiController (pelanggan=5, mitra=10).
            [
                'key' => 'polling.pelanggan_interval_seconds', 'group' => 'polling', 'urutan' => 8,
                'type' => 'number',
                'label' => 'Interval Polling Pelanggan (detik)',
                'description' => 'Jeda polling fallback di app pelanggan (radar tunggu tawaran, tracking, chat). Default 5 detik.',
            ],
            [
                'key' => 'polling.mitra_interval_seconds', 'group' => 'polling', 'urutan' => 9,
                'type' => 'number',
                'label' => 'Interval Polling Mitra (detik)',
                'description' => 'Jeda polling fallback di app mitra (chat, detail/tracking order, pesanan toko jastip). Default 10 detik.',
            ],

            // ─── Versi Aplikasi (force-update gate) ────────────────────────
            // Dibaca app via GET /v1/app-version (public). Beda dengan
            // AppReleaseResource (link download APK/Play Store/App Store) —
            // ini murni nomor versi buat app pelanggan/mitra bandingkan
            // versi terinstall vs versi minimum yang masih boleh dipakai.
            [
                'key' => 'app_version.current_pelanggan', 'group' => 'app_version', 'urutan' => 1,
                'type' => 'text', 'label' => 'Versi Terbaru — Pelanggan',
                'description' => 'Nomor versi rilis terbaru app pelanggan, mis. 1.0.0.',
                'default' => '1.0.0',
            ],
            [
                'key' => 'app_version.min_pelanggan', 'group' => 'app_version', 'urutan' => 2,
                'type' => 'text', 'label' => 'Versi Minimum — Pelanggan',
                'description' => 'Versi terendah yang masih boleh dipakai. App < versi ini dipaksa update.',
                'default' => '1.0.0',
            ],
            [
                'key' => 'app_version.current_mitra', 'group' => 'app_version', 'urutan' => 3,
                'type' => 'text', 'label' => 'Versi Terbaru — Mitra',
                'description' => 'Nomor versi rilis terbaru app mitra, mis. 1.0.0.',
                'default' => '1.0.0',
            ],
            [
                'key' => 'app_version.min_mitra', 'group' => 'app_version', 'urutan' => 4,
                'type' => 'text', 'label' => 'Versi Minimum — Mitra',
                'description' => 'Versi terendah yang masih boleh dipakai. App < versi ini dipaksa update.',
                'default' => '1.0.0',
            ],
        ];

        foreach ($settings as $s) {
            // 'default' (kalau ada) dipakai HANYA saat row belum ada sama
            // sekali — value existing (termasuk yang sengaja dikosongkan
            // admin) tidak pernah ditimpa oleh re-run seeder ini.
            $default = $s['default'] ?? null;
            unset($s['default']);
            $existing = Setting::query()->where('key', $s['key'])->value('value');

            Setting::updateOrCreate(
                ['key' => $s['key']],
                array_merge($s, ['value' => $existing ?? $default]),
            );
        }

        $this->command->info('✓ Seeded ' . count($settings) . ' default settings (Tokopay + Google Maps + Firebase + App Version).');
        $this->command->line('  Akses panel: /muzadidil/pengaturan');
    }
}
