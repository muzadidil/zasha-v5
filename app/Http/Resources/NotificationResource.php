<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/**
 * Normalisasi shape DatabaseNotification untuk konsumsi Flutter pelanggan.
 *
 * Sumber: Notifiable trait → DatabaseNotification (Laravel notifications
 * table). Type asli berupa FQCN class notifikasi (cth.
 * `App\Notifications\OrderDiterima`) — Flutter hanya butuh segmen terakhir
 * dlm snake_case (cth. `order_diterima`) untuk routing UI.
 *
 * Field title/body/icon di-flatten dari `data` JSON ke top-level supaya
 * UI Flutter tidak perlu `data['title']` tiap render. Full `data` tetap
 * di-include untuk payload custom (order_uuid, deeplink, dll).
 *
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->resource->data ?? [];

        return [
            'id'         => $this->resource->id,
            'type'       => $this->shortenType($this->resource->type),
            'title'      => $data['title'] ?? null,
            'body'       => $data['body'] ?? null,
            'icon'       => $data['icon'] ?? null,
            'data'       => $data,
            'read'       => $this->resource->read_at !== null,
            'read_at'    => $this->resource->read_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }

    /**
     * `App\Notifications\OrderDiterima` → `order_diterima`.
     */
    private function shortenType(string $type): string
    {
        return Str::snake(Str::afterLast($type, '\\'));
    }
}
