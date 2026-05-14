<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (Actions\DeleteAction $action) {
                    $record = $this->getRecord();

                    if ($record->hasRole(User::ROLE_SUPER_ADMIN)) {
                        $superCount = User::role(User::ROLE_SUPER_ADMIN)->count();
                        if ($superCount <= 1) {
                            $action->cancel();
                            Notification::make()
                                ->title('Tidak bisa hapus super_admin terakhir.')
                                ->body('Harus ada minimal 1 super_admin di sistem.')
                                ->danger()
                                ->send();
                        }
                    }

                    if ($record->id === auth()->id()) {
                        $action->cancel();
                        Notification::make()
                            ->title('Tidak bisa hapus akun sendiri.')
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
