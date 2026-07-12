<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Seed default settings untuk 3 group: Tokopay, Google Maps, Firebase.
 *
 * Value sengaja kosong (null) — admin yang isi via UI.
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
            // Dibaca app via GET /v1/app-config (public, cached). Kill-switch
            // untuk polling fallback (chat, radar tawaran, tracking, dll)
            // yang jalan di samping Pusher/Reverb. Row baru (value belum
            // di-set admin) fallback ke default TRUE di AppConfigApiController
            // — jadi polling tetap AKTIF sampai admin sengaja matikan.
            // Perubahan kebaca app di sesi berikutnya (app fetch sekali saat
            // start, bukan live).
            [
                'key' => 'polling.enabled', 'group' => 'polling', 'urutan' => 1,
                'type' => 'boolean',
                'label' => 'Polling Fallback Aktif',
                'description' => 'Kalau mati, app Flutter (pelanggan & mitra) HANYA mengandalkan Pusher/Reverb — tanpa jaring pengaman polling. Matikan hanya kalau realtime sudah stabil.',
            ],
            // Interval per app (detik) — SATU angka berlaku untuk SEMUA
            // layar polling di app itu (pelanggan: radar/matched/chat;
            // mitra: chat/detail/tracking/pesanan toko). Row baru (value
            // belum di-set admin) fallback ke default di
            // AppConfigApiController (pelanggan=5, mitra=10).
            [
                'key' => 'polling.pelanggan_interval_seconds', 'group' => 'polling', 'urutan' => 2,
                'type' => 'number',
                'label' => 'Interval Polling Pelanggan (detik)',
                'description' => 'Jeda polling fallback di app pelanggan (radar tunggu tawaran, tracking, chat). Default 5 detik.',
            ],
            [
                'key' => 'polling.mitra_interval_seconds', 'group' => 'polling', 'urutan' => 3,
                'type' => 'number',
                'label' => 'Interval Polling Mitra (detik)',
                'description' => 'Jeda polling fallback di app mitra (chat, detail/tracking order, pesanan toko jastip). Default 10 detik.',
            ],
        ];

        foreach ($settings as $s) {
            Setting::updateOrCreate(
                ['key' => $s['key']],
                array_merge($s, ['value' => Setting::query()->where('key', $s['key'])->value('value')]),
            );
        }

        $this->command->info('✓ Seeded ' . count($settings) . ' default settings (Tokopay + Google Maps + Firebase).');
        $this->command->line('  Akses panel: /muzadidil/pengaturan');
    }
}
