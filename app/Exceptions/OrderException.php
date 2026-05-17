<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk error domain Order (moderasi, take, complete, dll).
 *
 * Caller (Controller / Filament action) menangkap exception ini untuk
 * memberi feedback yang user-friendly ke pelanggan/zasha/admin.
 */
class OrderException extends RuntimeException
{
    public static function moderationBlocked(string $keyword): self
    {
        return new self("Order ditolak: deskripsi mengandung kata terlarang ('{$keyword}').");
    }

    public static function notTakeable(string $reason): self
    {
        return new self("Order tidak bisa diambil: {$reason}");
    }

    public static function saldoTidakCukup(float $komisi, float $saldo): self
    {
        $k = number_format($komisi, 0, ',', '.');
        $s = number_format($saldo,  0, ',', '.');

        return new self("Saldo Zasha tidak cukup untuk komisi Rp {$k} (saldo saat ini Rp {$s}). Silakan topup.");
    }

    public static function tagEksklusif(string $zashaTagged): self
    {
        return new self("Order ini di-tag eksklusif untuk {$zashaTagged} selama 5 menit.");
    }

    public static function invalidTransition(string $from, string $to): self
    {
        return new self("Transisi status tidak valid: {$from} → {$to}.");
    }

    public static function bukanPemilik(): self
    {
        return new self('Order ini bukan milik kamu.');
    }

    public static function tidakBisaDicancel(string $status): self
    {
        return new self(match ($status) {
            'diambil'   => 'Order yang sudah diambil zasha tidak bisa dibatalkan (MASTER SPEC § 7.5).',
            'selesai'   => 'Order yang sudah selesai tidak bisa dibatalkan.',
            'expired'   => 'Order sudah kadaluarsa, tidak perlu dibatalkan.',
            'cancelled' => 'Order sudah dibatalkan sebelumnya.',
            default     => "Order dengan status '{$status}' tidak bisa dibatalkan.",
        });
    }
}
