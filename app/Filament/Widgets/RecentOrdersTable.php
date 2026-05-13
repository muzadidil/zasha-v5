<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Dashboard widget: 10 order terbaru — quick scan tanpa pindah menu.
 */
class RecentOrdersTable extends BaseWidget
{
    protected static ?string $heading = 'Order Terbaru';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->with(['pelanggan:id,nama', 'zasha:id,nama'])->latest()->limit(10))
            ->columns([
                Tables\Columns\TextColumn::make('uuid')
                    ->label('UUID')
                    ->copyable()
                    ->limit(8)
                    ->tooltip(fn (Order $r) => $r->uuid),

                Tables\Columns\TextColumn::make('pelanggan.nama')
                    ->label('Pelanggan')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('kategori')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('budget')
                    ->money('IDR', divideBy: 1)
                    ->alignRight(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (Order $r): string => $r->getStatusColor()),

                Tables\Columns\TextColumn::make('zasha.nama')
                    ->label('Zasha')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('created_at')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->paginated(false)
            ->actions([
                Tables\Actions\Action::make('view')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Order $r) => OrderResource::getUrl('view', ['record' => $r->id]))
                    ->iconButton(),
            ]);
    }
}
