<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * OrderPolicy — authorization untuk aksi pelanggan terhadap order.
 *
 * Auth domain rules:
 *  - view:   pelanggan harus pemilik order
 *  - cancel: pelanggan harus pemilik + order masih pending (MASTER SPEC § 7.5)
 *  - rate:   pelanggan harus pemilik + order selesai + belum pernah rating
 *
 * Service layer juga re-validate (defense in depth), tapi policy ini
 * paling awal gate-nya supaya 403 vs 422 jelas dibedakan.
 *
 * Catatan tipe argumen:
 *  Method authorize() dipanggil Filament dgn User admin sebagai $user, dan
 *  juga dari controller pelanggan dgn Pelanggan. Type-hint Authenticatable
 *  (bukan Pelanggan strict) supaya tidak TypeError saat dipanggil dgn User.
 *  Admin di-bypass lebih awal via Gate::before di AppServiceProvider — jadi
 *  policy ini efektif hanya untuk Pelanggan. Defensive check instanceof
 *  Pelanggan di body return false untuk siapa pun yg lolos sampai sini
 *  bukan Pelanggan.
 */
class OrderPolicy
{
    /** Pelanggan boleh lihat detail order kalau dia pemiliknya. */
    public function view(Authenticatable $user, Order $order): bool
    {
        if (! $user instanceof Pelanggan) {
            return false;
        }
        return $order->pelanggan_id === $user->id;
    }

    /** Pelanggan boleh cancel kalau pemilik + status pending. */
    public function cancel(Authenticatable $user, Order $order): bool
    {
        if (! $user instanceof Pelanggan) {
            return false;
        }
        return $order->pelanggan_id === $user->id
            && $order->isPending();
    }

    /**
     * Pelanggan boleh rating kalau pemilik + status selesai + belum pernah
     * kasih rating ke zasha untuk order ini.
     */
    public function rate(Authenticatable $user, Order $order): bool
    {
        if (! $user instanceof Pelanggan) {
            return false;
        }
        if ($order->pelanggan_id !== $user->id) {
            return false;
        }
        if (! $order->isSelesai()) {
            return false;
        }

        return ! $order->ratings()
            ->where('from_type', Rating::FROM_PELANGGAN)
            ->where('from_id', $user->id)
            ->exists();
    }
}
