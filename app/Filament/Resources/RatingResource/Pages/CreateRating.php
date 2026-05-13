<?php

namespace App\Filament\Resources\RatingResource\Pages;

use App\Exceptions\RatingException;
use App\Filament\Resources\RatingResource;
use App\Models\Order;
use App\Services\RatingService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

/**
 * CreateRating — delegasi ke RatingService agar validasi domain konsisten.
 */
class CreateRating extends CreateRecord
{
    protected static string $resource = RatingResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $order = Order::findOrFail($data['order_id']);

        try {
            return app(RatingService::class)->createRating(
                order: $order,
                fromType: $data['from_type'],
                fromId: (int) $data['from_id'],
                toType: $data['to_type'],
                toId: (int) $data['to_id'],
                bintang: (int) $data['bintang'],
                komentar: $data['komentar'] ?? null,
            );
        } catch (RatingException $e) {
            Notification::make()
                ->title('Rating tidak bisa dibuat')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            $this->halt();
        }
    }
}
