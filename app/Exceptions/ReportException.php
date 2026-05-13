<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk domain Report.
 */
class ReportException extends RuntimeException
{
    public static function targetTidakValid(string $type): self
    {
        return new self("Target laporan tidak valid: '{$type}'.");
    }

    public static function reporterTidakValid(string $type): self
    {
        return new self("Tipe pelapor tidak valid: '{$type}'.");
    }

    public static function kategoriTidakValid(string $kategori): self
    {
        return new self("Kategori laporan tidak valid: '{$kategori}'.");
    }

    public static function targetTidakDitemukan(string $type, int $id): self
    {
        return new self("Target {$type} #{$id} tidak ditemukan.");
    }

    public static function reporterAdalahTarget(): self
    {
        return new self('Tidak bisa melaporkan diri sendiri.');
    }

    public static function sudahPernahLapor(): self
    {
        return new self('Anda sudah pernah melaporkan target ini.');
    }

    public static function bukanPending(string $status): self
    {
        return new self("Hanya report status pending yang bisa diproses. Status saat ini: {$status}.");
    }
}
