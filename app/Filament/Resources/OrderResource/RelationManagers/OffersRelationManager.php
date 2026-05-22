<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\OrderOffer;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * RelationManager: tawaran mitra untuk order bidding (read-only audit).
 *
 * Admin lihat semua offer + harga + status + waktu accept/reject.
 * Tidak ada tombol edit/create karena offer hanya boleh dibuat lewat
 * BiddingService (atomic guarantee, race-condition-safe).
 */
class OffersRelationManager extends RelationManager
{
    protected static string $relationship = 'offers';

    protected static ?string $title = 'Tawaran Mitra (Bidding)';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('zasha.nama')
                    ->label('Mitra')
                    ->searchable()
                    ->description(fn (OrderOffer $r): ?string => $r->zasha?->hp),

                Tables\Columns\TextColumn::make('harga_tawar')
                    ->label('Harga Tawar')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        OrderOffer::STATUS_PENDING  => 'warning',
                        OrderOffer::STATUS_ACCEPTED => 'success',
                        OrderOffer::STATUS_REJECTED => 'danger',
                        default                     => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('accepted_at')
                    ->label('Accepted')
                    ->dateTime('d M H:i')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('rejected_at')
                    ->label('Rejected')
                    ->dateTime('d M H:i')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Submitted')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        OrderOffer::STATUS_PENDING  => 'Pending',
                        OrderOffer::STATUS_ACCEPTED => 'Accepted',
                        OrderOffer::STATUS_REJECTED => 'Rejected',
                    ]),
            ])
            // Read-only: no create/edit/delete actions (offer via service only)
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
