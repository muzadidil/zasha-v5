<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk domain Topup.
 */
class TopupException extends RuntimeException
{
    public static function amountTerlaluKecil(float $amount, float $min): self
    {
        $a = number_format($amount, 0, ',', '.');
        $m = number_format($min,    0, ',', '.');
        return new self("Amount Rp {$a} di bawah minimum topup Rp {$m}.");
    }

    public static function saldoAkanMelebihiMax(float $saldoBaru, float $max): self
    {
        $s = number_format($saldoBaru, 0, ',', '.');
        $m = number_format($max,       0, ',', '.');
        return new self("Saldo akhir Rp {$s} akan melebihi batas maksimal Rp {$m}.");
    }

    public static function zashaTidakAktif(string $status): self
    {
        return new self("Zasha berstatus '{$status}', tidak boleh topup.");
    }

    public static function bukanPending(string $status): self
    {
        return new self("Hanya request topup pending yang bisa diproses. Status saat ini: {$status}.");
    }

    public static function sudahExpired(): self
    {
        return new self('Request topup sudah expired.');
    }

    public static function gagalKoneksiGateway(string $detail): self
    {
        return new self("Gagal koneksi ke payment gateway: {$detail}. Coba lagi atau hubungi admin.");
    }

    /**
     * Callback Success tapi nominal yang dibayar lebih kecil dari amount
     * topup — jangan deposit penuh atas pembayaran kurang.
     */
    public static function nominalTidakSesuai(float $dibayar, float $amount): self
    {
        $d = number_format($dibayar, 0, ',', '.');
        $a = number_format($amount,  0, ',', '.');
        return new self("Nominal dibayar Rp {$d} kurang dari amount topup Rp {$a}. Topup ditandai failed — hubungi admin.");
    }

    /**
     * Reject paid topup hanya boleh untuk status `paid`. Status lain
     * (pending/failed/expired/reversed) tidak punya saldo untuk ditarik.
     */
    public static function tidakBisaReverse(string $status): self
    {
        return new self(match ($status) {
            'pending'  => 'Topup belum dibayar (pending). Untuk batalkan request, klik "Reject" (akan ditandai failed).',
            'failed'   => 'Topup ini sudah failed, tidak ada saldo untuk ditarik.',
            'expired'  => 'Topup ini sudah expired, tidak ada saldo untuk ditarik.',
            'reversed' => 'Topup ini sudah pernah di-reverse sebelumnya.',
            default    => "Topup status '{$status}' tidak bisa di-reverse.",
        });
    }
}
