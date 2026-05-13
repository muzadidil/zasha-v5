<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ZashaResource;
use App\Models\Zasha;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Dashboard widget: Zasha pending verifikasi — antrian utama admin.
 */
class PendingZashaTable extends BaseWidget
{
    protected static ?string $heading = 'Zasha Menunggu Verifikasi';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Zasha::query()->where('status', 'pending')->latest()->limit(10))
            ->emptyStateHeading('Tidak ada antrian verifikasi')
            ->emptyStateDescription('Semua Zasha sudah diverifikasi atau belum ada pendaftar baru.')
            ->emptyStateIcon('heroicon-o-check-badge')
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->searchable(),

                Tables\Columns\TextColumn::make('hp')
                    ->label('Nomor HP')
                    ->copyable(),

                Tables\Columns\TextColumn::make('ktp_nik')
                    ->label('NIK')
                    ->copyable()
                    ->limit(6)
                    ->tooltip(fn (Zasha $r) => $r->ktp_nik),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Daftar')
                    ->since()
                    ->dateTimeTooltip(),
            ])
            ->paginated(false)
            ->actions([
                Tables\Actions\Action::make('review')
                    ->label('Review')
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('warning')
                    ->size('xs')
                    ->button()
                    ->url(fn (Zasha $r) => ZashaResource::getUrl('view', ['record' => $r->id])),
            ]);
    }
}
