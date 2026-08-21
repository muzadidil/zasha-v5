<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk domain Bidding (Tahap A).
 *
 * Caller (Controller / Filament action) menangkap exception ini untuk
 * memberi feedback yang user-friendly ke pelanggan/zasha/admin.
 */
class BiddingException extends RuntimeException
{
    /* =========================================================================
     | createOrder
     | =======================================================================*/

    public static function hargaAjuanDibawahMinimum(int $hargaAjuan, int $hargaMinimum): self
    {
        $a = number_format($hargaAjuan, 0, ',', '.');
        $m = number_format($hargaMinimum, 0, ',', '.');

        return new self("Harga ajuan Rp {$a} di bawah minimum kategori Rp {$m}.");
    }

    /* =========================================================================
     | submitOffer
     | =======================================================================*/

    public static function orderTidakBiddable(string $status): self
    {
        return new self(match ($status) {
            'sepakat', 'berjalan' => 'Order ini sudah punya mitra yang sepakat.',
            'selesai'             => 'Order ini sudah selesai.',
            'expired'             => 'Order ini sudah expired.',
            'batal', 'cancelled'  => 'Order ini sudah dibatalkan.',
            default               => "Order status '{$status}' tidak menerima tawaran baru.",
        });
    }

    public static function mitraSudahPunyaOrderAktif(): self
    {
        return new self('Selesaikan order aktif kamu dulu (input PIN atau batal) sebelum ambil order baru.');
    }

    public static function mitraSudahOffer(): self
    {
        return new self('Kamu sudah pernah kasih tawaran untuk order ini. Satu mitra satu tawaran per order.');
    }

    public static function hargaTawarDibawahAjuan(int $hargaTawar, int $hargaAjuan): self
    {
        $t = number_format($hargaTawar, 0, ',', '.');
        $a = number_format($hargaAjuan, 0, ',', '.');

        return new self("Harga tawar Rp {$t} tidak boleh di bawah harga ajuan pelanggan Rp {$a}.");
    }

    /* =========================================================================
     | acceptOffer
     | =======================================================================*/

    public static function offerTidakPending(string $status): self
    {
        return new self(match ($status) {
            'accepted' => 'Tawaran ini sudah pernah diterima sebelumnya.',
            'rejected' => 'Tawaran ini sudah ditolak / kalah dari mitra lain.',
            default    => "Tawaran status '{$status}' tidak bisa diterima.",
        });
    }

    public static function bukanPemilikOrder(): self
    {
        return new self('Order ini bukan milik kamu.');
    }

    /* =========================================================================
     | confirmPin
     | =======================================================================*/

    public static function bukanMitraTerpilih(): self
    {
        return new self('Kamu bukan mitra yang dipilih untuk order ini.');
    }

    public static function statusBukanSepakat(string $status): self
    {
        return new self("PIN hanya bisa diinput saat order status 'sepakat'. Status saat ini: '{$status}'.");
    }

    public static function pinSalah(): self
    {
        return new self('PIN salah. Tanya pelanggan untuk PIN yang benar.');
    }

    public static function saldoKurangUntukKomisi(float $komisi, float $saldo): self
    {
        $k = number_format($komisi, 0, ',', '.');
        $s = number_format($saldo,  0, ',', '.');

        return new self("Saldo Zasha tidak cukup untuk komisi Rp {$k} (saldo saat ini Rp {$s}). Topup dulu sebelum PIN.");
    }

    /* =========================================================================
     | confirmPinVerbal — Jastip/Ojek/Kurir, PIN pertama 4-digit verbal-only
     | (case 14, diperluas ke kurir di case 21)
     | =======================================================================*/

    /**
     * Kategori order bukan jastip/ojek/kurir — endpoint verbal cuma untuk 3
     * kategori itu, kategori Umum WAJIB tetap lewat confirmPin() tervalidasi.
     * Guard anti-bypass komisi.
     */
    public static function kategoriBukanVerbal(?string $tipeLokasi): self
    {
        $t = $tipeLokasi ?? 'umum';

        return new self("PIN verbal cuma untuk kategori Jastip/Ojek/Kurir. Kategori order ini: '{$t}'. Gunakan konfirmasi PIN 6-digit.");
    }

    /* =========================================================================
     | confirmPin — JASTIP (status 'berjalan', BUKAN 'sepakat' seperti bidding biasa)
     | =======================================================================*/

    public static function statusBukanBerjalanUntukPin(string $status): self
    {
        return new self("PIN hanya bisa diinput saat order jastip status 'berjalan' (mitra sudah tap Proses Belanja). Status saat ini: '{$status}'.");
    }

    /**
     * Case 26: masih ada item dengan ajuan harga 'pending' (belum
     * direspons pelanggan) — order TIDAK BOLEH diselesaikan dulu.
     */
    public static function masihAdaAjuanPending(int $jumlah): self
    {
        return new self("Masih ada {$jumlah} item menunggu konfirmasi pelanggan. Tunggu pelanggan merespons atau sampai 60 detik habis (otomatis terkunci).");
    }

    /* =========================================================================
     | selesai / batal
     | =======================================================================*/

    public static function statusBukanBerjalan(string $status): self
    {
        return new self("Order hanya bisa diselesaikan saat status 'berjalan'. Status saat ini: '{$status}'.");
    }

    public static function tidakBisaDibatalkan(string $status): self
    {
        return new self(match ($status) {
            'berjalan' => 'Order sudah berjalan (PIN dikonfirmasi). Hanya bisa diselesaikan, tidak bisa dibatalkan.',
            'selesai'  => 'Order sudah selesai.',
            'batal'    => 'Order sudah dibatalkan sebelumnya.',
            'expired'  => 'Order sudah expired.',
            default    => "Order status '{$status}' tidak bisa dibatalkan.",
        });
    }

    /* =========================================================================
     | raiseHarga (pelanggan naikkan harga saat bidding)
     | =======================================================================*/

    public static function hargaHanyaBolehNaik(int $hargaBaru, int $hargaLama): self
    {
        $b = number_format($hargaBaru, 0, ',', '.');
        $l = number_format($hargaLama, 0, ',', '.');

        return new self("Harga baru Rp {$b} harus lebih besar dari harga saat ini Rp {$l}. Harga cuma boleh naik untuk menarik mitra.");
    }

    public static function hargaTidakBisaDinaikkan(string $status): self
    {
        return new self(match ($status) {
            'sepakat', 'berjalan' => 'Harga tidak bisa diubah — order sudah ada mitra yang sepakat.',
            'selesai'             => 'Harga tidak bisa diubah — order sudah selesai.',
            'expired'             => 'Harga tidak bisa diubah — order sudah expired.',
            'batal', 'cancelled'  => 'Harga tidak bisa diubah — order sudah dibatalkan.',
            default               => "Harga tidak bisa diubah saat status '{$status}'.",
        });
    }
}
