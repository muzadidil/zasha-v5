<?php

namespace App\Listeners;

use App\Events\NotifikasiBaru;
use App\Models\Notifikasi;
use Illuminate\Support\Facades\Log;

class PersistNotifikasiToDatabase
{
    public function handle(NotifikasiBaru $event): void
    {
        try {
            Notifikasi::create([
                'pelanggan_id' => $event->pelangganId,
                'type'         => $event->type ?? 'order',
                'title'        => $event->title,
                'body'         => $event->body,
                'url'          => $event->url ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('[PersistNotifikasi] failed', [
                'pelanggan_id' => $event->pelangganId,
                'error'        => $e->getMessage(),
            ]);
        }
    }
}
