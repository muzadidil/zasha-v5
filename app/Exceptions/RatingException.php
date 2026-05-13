<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk domain Rating.
 */
class RatingException extends RuntimeException
{
    public static function orderBelumSelesai(string $status): self
    {
        return new self("Rating hanya bisa dibuat untuk order selesai. Status saat ini: {$status}.");
    }

    public static function arahInvalid(string $fromType, string $toType): self
    {
        return new self("Arah rating tidak valid: {$fromType} → {$toType}. from_type harus berbeda dengan to_type.");
    }

    public static function pihakBukanPesertaOrder(string $pihak): self
    {
        return new self("{$pihak} bukan peserta order ini, tidak boleh memberi rating.");
    }

    public static function sudahPernahRating(): self
    {
        return new self('Anda sudah memberi rating untuk order ini.');
    }

    public static function bintangInvalid(int $bintang): self
    {
        return new self("Bintang harus 1–5. Nilai diberikan: {$bintang}.");
    }
}
