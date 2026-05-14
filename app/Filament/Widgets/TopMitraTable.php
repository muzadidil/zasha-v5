<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ZashaResource;
use App\Models\Zasha;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Dashboard widget: 5 Mitra (Zasha) terbaik berdasarkan rating + total order.
 *
 * Sort: rating_avg DESC, total_order DESC (rating dulu, lalu volume).
 * Filter: cuma status='active' (tidak masuk yang pending/suspended/blacklisted).
 *
 * Tujuan: kasih admin visibility siapa mitra paling diandalkan, plus
 * basis untuk reward program di masa depan.
 */
class TopMitraTable extends BaseWidget
{
    protected static ?string $heading = 'Top 5 Mitra Bulan Ini';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Zasha::query()
                    ->where('status', 'active')
                    ->where('total_order', '>', 0)
                    ->orderByDesc('rating_avg')
                    ->orderByDesc('total_order')
                    ->limit(5)
            )
            ->emptyStateHeading('Belum ada mitra dengan order selesai')
            ->emptyStateDescription('Leaderboard akan muncul setelah ada mitra menyelesaikan minimal 1 order.')
            ->emptyStateIcon('heroicon-o-trophy')
            ->columns([
                Tables\Columns\TextColumn::make('rank')
                    ->label('#')
                    ->state(fn ($rowLoop) => $rowLoop->iteration ?? '?')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        '1'     => '🥇',
                        '2'     => '🥈',
                        '3'     => '🥉',
                        default => "#{$state}",
                    })
                    ->alignCenter()
                    ->width('60px'),

                Tables\Columns\TextColumn::make('nama')
                    ->label('Nama Mitra')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('hp')
                    ->label('Nomor HP')
                    ->copyable(),

                Tables\Columns\TextColumn::make('rating_avg')
                    ->label('Rating')
                    ->formatStateUsing(fn ($state) => '⭐ '.number_format((float) $state, 2))
                    ->color(fn ($state): string => match (true) {
                        (float) $state >= 4.5 => 'success',
                        (float) $state >= 4.0 => 'info',
                        (float) $state >= 3.0 => 'warning',
                        default               => 'danger',
                    })
                    ->badge(),

                Tables\Columns\TextColumn::make('total_order')
                    ->label('Total Order')
                    ->numeric()
                    ->alignRight()
                    ->color('primary')
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('total_komisi_dibayar')
                    ->label('Komisi Disetor')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->color('warning'),
            ])
            ->paginated(false)
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->size('xs')
                    ->color('gray')
                    ->url(fn (Zasha $r) => ZashaResource::getUrl('view', ['record' => $r->id])),
            ]);
    }
}
