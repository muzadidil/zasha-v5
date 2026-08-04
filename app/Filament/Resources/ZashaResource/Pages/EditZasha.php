<?php

namespace App\Filament\Resources\ZashaResource\Pages;

use App\Filament\Resources\ZashaResource;
use App\Models\Zasha;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditZasha extends EditRecord
{
    protected static string $resource = ZashaResource::class;

    /**
     * Field `kategoris` BUKAN kolom fisik `zashas` (relasi many-to-many) —
     * dulu diurus otomatis via CheckboxList::relationship(). Sejak field itu
     * diganti ->options() custom (opsi dibatasi per golongan, lihat
     * ZashaResource::form()), sync pivot harus manual di sini. Lihat
     * CreateZasha untuk pola yang sama di form create.
     */
    protected array $pendingKategoriIds = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingKategoriIds = $data['kategoris'] ?? [];
        unset($data['kategoris']);
        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->kategoris()->sync($this->pendingKategoriIds);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),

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

                    $this->refreshFormData(['bonus_aktif']);
                }),

            Actions\DeleteAction::make()->requiresConfirmation(),
            Actions\ForceDeleteAction::make()->requiresConfirmation(),
            Actions\RestoreAction::make(),
        ];
    }
}
