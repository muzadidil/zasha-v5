<?php

namespace App\Filament\Concerns;

/**
 * Gate akses Filament Resource by spatie/laravel-permission.
 *
 * Resource yang pakai trait ini wajib define const PERMISSION dengan
 * nama permission yang diperlukan untuk akses. Contoh:
 *
 *   use GatesAccessByPermission;
 *   public const PERMISSION = 'manage_orders';
 *
 * Pengaturan ini bekerja di level Resource (semua page-nya: list, create,
 * edit, view) — admin yang tidak punya permission akan dapat 403 dan
 * menu sidebar otomatis ke-hide.
 */
trait GatesAccessByPermission
{
    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && static::PERMISSION && $user->can(static::PERMISSION);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }
}
