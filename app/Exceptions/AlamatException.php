<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk domain Alamat (PelangganAlamat).
 *
 * Caller (controller web / API) translate ke response yang sesuai medium:
 *  - Web Blade: back()->with('error', $e->getMessage())
 *  - API JSON : response()->json(['message' => $e->getMessage()], 422)
 */
class AlamatException extends RuntimeException
{
    public static function maxTerlampaui(int $max): self
    {
        return new self("Maksimal {$max} alamat tersimpan. Hapus yang tidak terpakai dulu.");
    }
}
