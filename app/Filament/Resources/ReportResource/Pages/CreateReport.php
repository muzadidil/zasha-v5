<?php

namespace App\Filament\Resources\ReportResource\Pages;

use App\Exceptions\ReportException;
use App\Filament\Resources\ReportResource;
use App\Services\ReportService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

/**
 * CreateReport — delegasi ke ReportService agar validasi domain konsisten.
 */
class CreateReport extends CreateRecord
{
    protected static string $resource = ReportResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        try {
            return app(ReportService::class)->createReport(
                reporterType: $data['reporter_type'],
                reporterId: (int) $data['reporter_id'],
                targetType: $data['target_type'],
                targetId: (int) $data['target_id'],
                kategori: $data['kategori'],
                deskripsi: $data['deskripsi'],
            );
        } catch (ReportException $e) {
            Notification::make()
                ->title('Report tidak bisa dibuat')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            $this->halt();
        }
    }
}
