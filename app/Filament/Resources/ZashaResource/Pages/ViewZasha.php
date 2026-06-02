<?php

namespace App\Filament\Resources\ZashaResource\Pages;

use App\Filament\Resources\ZashaResource;
use App\Models\Zasha;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman view read-only untuk Zasha.
 *
 * Berguna saat admin sedang review verifikasi dan tidak ingin
 * mengubah data secara tidak sengaja. Tombol Approve/Reject/Suspend
 * tetap muncul lewat header actions ketika status memungkinkan.
 */
class ViewZasha extends ViewRecord
{
    protected static string $resource = ZashaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            Action::make('berikan_bonus')
                ->label(fn () => $this->record->bonus_aktif ? 'Bonus Sudah Diberikan' : 'Berikan Bonus')
                ->icon('heroicon-o-gift')
                ->color('warning')
                ->disabled(fn () => (bool) $this->record->bonus_aktif)
                ->requiresConfirmation()
                ->modalHeading('Berikan Bonus Rp 25.000')
                ->modalDescription(fn () => "Berikan bonus Rp 25.000 ke mitra {$this->record->nama}? Saldo komisi akan bertambah dan kolom bonus akan ditandai aktif.")
                ->modalSubmitActionLabel('Ya, Berikan Bonus')
                ->action(function () {
                    /** @var Zasha $record */
                    $record = $this->record;

                    $record->forceFill(['bonus_aktif' => true])->save();
                    $record->walletKomisi()->depositFloat(Zasha::WELCOME_BONUS_AMOUNT, [
                        'type'        => 'welcome_bonus',
                        'description' => 'Bonus manual Rp ' . number_format(Zasha::WELCOME_BONUS_AMOUNT, 0, ',', '.'),
                        'given_by'    => Auth::id(),
                    ]);

                    Notification::make()
                        ->title('Bonus diberikan')
                        ->body('Rp 25.000 telah ditambahkan ke saldo komisi mitra.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
