<?php

namespace App\Services;

use App\Models\ProdukPpob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * DigiflazzService — adapter ke Digiflazz Price List API (produk prabayar).
 *
 * Endpoint: POST {base_url}/price-list
 * Body: cmd = "prepaid", username, sign = md5(username + api_key + "pricelist")
 *
 * Sync HANYA update harga_modal + stok_tersedia + metadata katalog. Kolom
 * `markup` dan `aktif` SENGAJA tidak masuk array update (updateOrCreate) —
 * itu keputusan admin manual, sync tidak boleh menimpanya.
 */
class DigiflazzService
{
    protected string $username;
    protected string $apiKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->username = (string) config('services.digiflazz.username', '');
        $this->apiKey   = (string) config('services.digiflazz.api_key', '');
        $this->baseUrl  = rtrim((string) config('services.digiflazz.base_url', 'https://api.digiflazz.com/v1'), '/');
    }

    /**
     * Tarik price list prabayar dari Digiflazz, filter kategori Pulsa/Data/
     * PLN/Games, lalu updateOrCreate ke tabel produk_ppobs by kode_produk.
     *
     * markup & aktif TIDAK di-overwrite — hanya diisi sekali oleh admin.
     *
     * Return jumlah produk yang berhasil disync (0 kalau gagal total).
     */
    public function syncPriceList(): int
    {
        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->post("{$this->baseUrl}/price-list", [
                    'cmd'      => 'prepaid',
                    'username' => $this->username,
                    'sign'     => md5($this->username.$this->apiKey.'pricelist'),
                ]);
        } catch (\Throwable $e) {
            Log::error('[Digiflazz] syncPriceList connection failed', ['error' => $e->getMessage()]);
            return 0;
        }

        if ($response->failed()) {
            Log::error('[Digiflazz] syncPriceList HTTP error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return 0;
        }

        $items = (array) ($response->json('data') ?? []);

        $synced = 0;
        $now    = now();

        foreach ($items as $item) {
            $kategori = (string) ($item['category'] ?? '');

            if (! array_key_exists($kategori, ProdukPpob::KATEGORI_OPTIONS)) {
                continue;
            }

            $kodeProduk = (string) ($item['buyer_sku_code'] ?? '');

            if ($kodeProduk === '') {
                continue;
            }

            try {
                ProdukPpob::updateOrCreate(
                    ['kode_produk' => $kodeProduk],
                    [
                        'nama_produk'   => (string) ($item['product_name'] ?? ''),
                        'kategori'      => $kategori,
                        'brand'         => (string) ($item['brand'] ?? ''),
                        'tipe'          => $item['type'] ?? null,
                        'harga_modal'   => (int) ($item['price'] ?? 0),
                        'stok_tersedia' => $this->isStokTersedia($item),
                        'deskripsi'     => $item['desc'] ?? null,
                        'synced_at'     => $now,
                        // markup & aktif TIDAK disertakan — jangan timpa isian admin.
                    ]
                );

                $synced++;
            } catch (\Throwable $e) {
                Log::error('[Digiflazz] syncPriceList gagal simpan produk', [
                    'kode_produk' => $kodeProduk,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        Log::info('[Digiflazz] syncPriceList selesai', ['synced' => $synced, 'total_diterima' => count($items)]);

        return $synced;
    }

    /**
     * Produk dianggap tersedia kalau aktif di sisi buyer & seller, dan
     * (stok unlimited ATAU stok > 0).
     */
    protected function isStokTersedia(array $item): bool
    {
        $buyerActive  = (bool) ($item['buyer_product_status'] ?? false);
        $sellerActive = (bool) ($item['seller_product_status'] ?? false);

        if (! $buyerActive || ! $sellerActive) {
            return false;
        }

        if ($item['unlimited_stock'] ?? false) {
            return true;
        }

        return (int) ($item['stock'] ?? 0) > 0;
    }
}
