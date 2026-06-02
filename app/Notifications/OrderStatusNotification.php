<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app notification ke pelanggan untuk perubahan status order.
 *
 * Dipanggil via Notification::send($pelanggan, new OrderStatusNotification(...))
 * dari BiddingService.
 *
 * Hanya channel 'database' — tidak ada email/SMS/push di sini (FCM sudah
 * di-handle terpisah via FcmService di BiddingService::sendFcm*).
 *
 * Tabel target: `notifications` (Laravel standard — Pelanggan punya Notifiable).
 *
 * Tipe yang didukung:
 *  - tawaran_masuk    : ada mitra yang tawar order pelanggan
 *  - order_sepakat    : pelanggan accept offer, mitra terpilih
 *  - order_selesai    : order selesai (PIN confirmed), minta rating
 *  - order_batal      : order dibatalkan
 *  - order_expired    : order expired habis waktu
 */
class OrderStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Order  $order,
        public readonly string $type,
        public readonly string $title,
        public readonly string $body,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title'     => $this->title,
            'body'      => $this->body,
            'icon'      => null,
            'data'      => [
                'type'       => $this->type,
                'order_uuid' => $this->order->uuid,
                'status'     => $this->order->status,
            ],
        ];
    }

    /** Shorthand untuk tawaran masuk. */
    public static function tawaranMasuk(Order $order, int $jumlahOffer): self
    {
        return new self(
            order: $order,
            type:  'tawaran_masuk',
            title: 'Ada tawaran masuk!',
            body:  "Order kamu mendapat {$jumlahOffer} tawaran. Cek sekarang.",
        );
    }

    /** Shorthand untuk order sepakat (offer diterima). */
    public static function orderSepakat(Order $order, string $namaMitra): self
    {
        return new self(
            order: $order,
            type:  'order_sepakat',
            title: 'Mitra ditemukan!',
            body:  "{$namaMitra} siap mengerjakan ordermu. Tunjukkan PIN ke mitra.",
        );
    }

    /** Shorthand untuk order selesai (siap rating). */
    public static function orderSelesai(Order $order): self
    {
        $kategori = $order->kategori ?? 'Order';

        return new self(
            order: $order,
            type:  'order_selesai',
            title: "{$kategori} selesai!",
            body:  'Bagaimana pelayanan mitramu? Kasih rating sekarang.',
        );
    }

    /** Shorthand untuk order dibatalkan. */
    public static function orderBatal(Order $order, string $reason = ''): self
    {
        return new self(
            order: $order,
            type:  'order_batal',
            title: 'Order dibatalkan',
            body:  $reason !== '' ? "Alasan: {$reason}" : 'Ordermu telah dibatalkan.',
        );
    }
}
