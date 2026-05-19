<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * AvatarService — proses upload foto profil:
 *  1. Crop center square
 *  2. Resize 256x256
 *  3. Convert ke WebP quality 80 (~10-30 KB output)
 *  4. Simpan ke disk 'public' di path `avatars/{uuid}.webp`
 *  5. Hapus file lama (kalau ada) supaya tidak orphan
 *
 * Dipakai oleh Pelanggan & Mitra controller — sengaja generic (terima
 * UploadedFile + path lama, return path baru).
 *
 * Storage symlink wajib: `php artisan storage:link` di production.
 */
class AvatarService
{
    /** Ukuran output square (px). */
    private const SIZE = 256;

    /** Quality WebP 0-100. 80 = sweet spot quality vs size. */
    private const QUALITY = 80;

    /** Path prefix relatif disk 'public'. */
    private const PATH_PREFIX = 'avatars';

    /**
     * Simpan foto baru + hapus yang lama. Return path relatif.
     *
     * @throws \RuntimeException kalau image processing gagal
     */
    public function store(UploadedFile $file, ?string $oldPath = null): string
    {
        $manager = new ImageManager(new Driver());
        $image = $manager->read($file->getRealPath());

        // cover() = resize + crop center (maintain aspect ratio, fill 256x256)
        $image->cover(self::SIZE, self::SIZE);

        // Encode WebP — return EncodedImage object
        $encoded = $image->toWebp(self::QUALITY);

        // Generate unique filename (UUID supaya predictable + no collision)
        $filename = self::PATH_PREFIX . '/' . Str::uuid()->toString() . '.webp';

        // Tulis ke disk public — gagal kalau permission/quota issue
        $ok = Storage::disk('public')->put($filename, (string) $encoded);
        if (! $ok) {
            throw new \RuntimeException("Gagal menyimpan avatar ke disk public.");
        }

        // Hapus file lama hanya kalau file baru sukses save (avoid orphan
        // state: file baru gagal + file lama sudah hilang)
        if ($oldPath !== null && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $filename;
    }

    /**
     * Hapus file avatar dari disk. Idempotent: aman kalau file sudah tidak ada.
     */
    public function delete(?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }
        if (! Storage::disk('public')->exists($path)) {
            return false;
        }

        return Storage::disk('public')->delete($path);
    }
}
