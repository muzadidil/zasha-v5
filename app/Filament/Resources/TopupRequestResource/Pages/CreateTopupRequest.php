<?php

namespace App\Filament\Resources\TopupRequestResource\Pages;

use App\Exceptions\TopupException;
use App\Filament\Resources\TopupRequestResource;
use App\Models\Zasha;
use App\Services\TopupService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

/**
 * CreateTopupRequest — delegasi ke TopupService agar validasi domain konsisten.
 */
class CreateTopupRequest extends CreateRecord
{
    protected static string $resource = TopupRequestResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $zasha = Zasha::findOrFail($data['zasha_id']);

        try {
            return app(TopupService::class)->request($zasha, (float) $data['amount']);
        } catch (TopupException $e) {
            Notification::make()
                ->title('Request topup gagal')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            $this->halt();
        }
    }
}
