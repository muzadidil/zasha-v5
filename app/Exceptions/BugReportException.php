<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk domain BugReport (Lapor Pelanggan: abuse + bug).
 *
 * Caller (controller API) translate ke response 422 JSON:
 *   response()->json(['message' => $e->getMessage()], 422)
 */
class BugReportException extends RuntimeException
{
    public static function kategoriTidakValid(string $kategori): self
    {
        return new self("Kategori laporan tidak valid: '{$kategori}'. Harus 'abuse' atau 'bug'.");
    }

    public static function titlePanjangTidakValid(): self
    {
        return new self('Judul laporan harus 3–200 karakter.');
    }

    public static function deskripsiPanjangTidakValid(): self
    {
        return new self('Deskripsi laporan harus 10–5000 karakter.');
    }
}
