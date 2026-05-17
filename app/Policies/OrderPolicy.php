<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;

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
 */
class OrderPolicy
{
    /** Pelanggan boleh lihat detail order kalau dia pemiliknya. */
    public function view(Pelanggan $pelanggan, Order $order): bool
    {
        return $order->pelanggan_id === $pelanggan->id;
    }

    /** Pelanggan boleh cancel kalau pemilik + status pending. */
    public function cancel(Pelanggan $pelanggan, Order $order): bool
    {
        return $order->pelanggan_id === $pelanggan->id
            && $order->isPending();
    }

    /**
     * Pelanggan boleh rating kalau pemilik + status selesai + belum pernah
     * kasih rating ke zasha untuk order ini.
     */
    public function rate(Pelanggan $pelanggan, Order $order): bool
    {
        if ($order->pelanggan_id !== $pelanggan->id) {
            return false;
        }
        if (! $order->isSelesai()) {
            return false;
        }

        return ! $order->ratings()
            ->where('from_type', Rating::FROM_PELANGGAN)
            ->where('from_id', $pelanggan->id)
            ->exists();
    }
}
