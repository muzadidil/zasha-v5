<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Pelanggan;
use App\Services\OrderService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

/**
 * CreateOrder — Admin posting order atas nama pelanggan.
 *
 * Menggunakan OrderService::createOrder agar logika moderasi & tier
 * tetap konsisten dengan path API publik (Service Pattern STRICT).
 */
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * Override default Filament create — pakai service.
     */
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $pelanggan = Pelanggan::findOrFail($data['pelanggan_id']);

        try {
            return app(OrderService::class)->createOrder($data, $pelanggan);
        } catch (\App\Exceptions\OrderException $e) {
            Notification::make()
                ->title('Order tidak bisa dibuat')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            // Re-throw agar Filament tetap menampilkan error dan tidak redirect.
            $this->halt();
        }
    }
}
