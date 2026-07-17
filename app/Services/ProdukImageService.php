<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * ProdukImageService — kompresi foto produk jastip saat upload:
 *  1. scaleDown ke max 600px sisi terpanjang (foto produk tidak butuh
 *     resolusi kamera penuh — 600px tajam di grid & modal detail)
 *  2. Convert ke WebP quality 70 (output lebih kecil dari aslinya
 *     yang bisa 1-2 MB — inilah penyebab homepage lambat sebelumnya)
 *  3. Simpan ke disk 'public' di `jastip/produk/{uuid}.webp`
 *
 * Mirror pola AvatarService (yang sudah terbukti di production untuk foto
 * profil). Dipakai oleh Mitra\ProdukController; foto lama yang sudah
 * terlanjur besar dikompres via command `produk:compress-foto`.
 */
class ProdukImageService
{
    /** Sisi terpanjang maksimal (px). */
    private const MAX_DIMENSION = 600;

    /** Quality WebP 0-100. */
    private const QUALITY = 70;

    /** Path prefix relatif disk 'public'. */
    private const PATH_PREFIX = 'jastip/produk';

    /**
     * Kompres + simpan foto baru, hapus foto lama. Return path relatif.
     *
     * `$pathPrefix` opsional — default foto produk (`jastip/produk`), tapi
     * bisa dipakai reuse untuk foto lain yang butuh kompresi sama (mis.
     * foto toko jastip di `jastip/toko`) tanpa duplikasi logic resize/WebP.
     *
     * @throws \RuntimeException kalau gagal simpan ke disk
     */
    public function store(UploadedFile $file, ?string $oldPath = null, ?string $pathPrefix = null): string
    {
        $manager = new ImageManager(new Driver());
        $image   = $manager->read($file->getRealPath());

        // scaleDown: kecilkan hanya kalau lebih besar dari MAX (jangan
        // upscale foto kecil), aspect ratio dipertahankan.
        $image->scaleDown(self::MAX_DIMENSION, self::MAX_DIMENSION);

        $encoded  = $image->toWebp(self::QUALITY);
        $filename = ($pathPrefix ?? self::PATH_PREFIX) . '/' . Str::uuid()->toString() . '.webp';

        $ok = Storage::disk('public')->put($filename, (string) $encoded);
        if (! $ok) {
            throw new \RuntimeException('Gagal menyimpan foto produk ke disk public.');
        }

        // Hapus lama hanya setelah baru sukses (hindari orphan state).
        if ($oldPath !== null && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $filename;
    }

    /**
     * Kompres ulang file yang SUDAH ada di disk public (untuk batch command
     * foto lama). Return path baru, atau null kalau file sumber tidak ada.
     */
    public function compressExisting(string $path): ?string
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        $manager = new ImageManager(new Driver());
        $image   = $manager->read($disk->get($path));
        $image->scaleDown(self::MAX_DIMENSION, self::MAX_DIMENSION);

        $encoded  = $image->toWebp(self::QUALITY);
        $filename = self::PATH_PREFIX . '/' . Str::uuid()->toString() . '.webp';

        if (! $disk->put($filename, (string) $encoded)) {
            throw new \RuntimeException("Gagal menyimpan hasil kompres untuk {$path}.");
        }

        $disk->delete($path);

        return $filename;
    }
}
