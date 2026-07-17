<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * KtpImageService — kompresi foto KTP & selfie pegang KTP saat registrasi
 * mitra. Beda dari AvatarService/ProdukImageService: field ini masuk Spatie
 * Media Library (`InteractsWithMedia` di model Zasha), bukan Storage::disk
 * manual — jadi service ini cuma balikin bytes WebP terenkode, caller yang
 * simpan lewat `addMediaFromString()`.
 *
 * Quality DI BAWAH standar foto produk (70) atas permintaan eksplisit
 * Muzadidil (17 Juli 2026) — prioritas hemat storage. Kalau nanti admin
 * lapor NIK/wajah susah dibaca saat verifikasi manual (§5 MASTER SPEC),
 * naikkan QUALITY dulu sebelum MAX_DIMENSION.
 */
class KtpImageService
{
    /** Sisi terpanjang maksimal (px). */
    private const MAX_DIMENSION = 600;

    /** Quality WebP 0-100. Sengaja di bawah standar produk (70). */
    private const QUALITY = 60;

    /**
     * Kompresi UploadedFile ke WebP. Return isi file terenkode (string
     * binary) — caller yang simpan (Spatie addMediaFromString / disk lain).
     */
    public function compress(UploadedFile $file): string
    {
        $manager = new ImageManager(new Driver());
        $image   = $manager->read($file->getRealPath());

        $image->scaleDown(self::MAX_DIMENSION, self::MAX_DIMENSION);

        return (string) $image->toWebp(self::QUALITY);
    }
}
