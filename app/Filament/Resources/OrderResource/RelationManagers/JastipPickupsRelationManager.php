<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\OrderJastipPickup;
use App\Models\OrderJastipPickupItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * RelationManager: titik-titik pickup Jastip Custom (read-only audit).
 *
 * Lifecycle titik pickup + rincian item dikelola oleh app (form pelanggan
 * + koreksi mitra), bukan admin — tidak ada create/edit/delete di sini.
 * Rincian item per titik (nested 2 level: order → pickup → item) tidak
 * dibuatkan RelationManager terpisah karena Filament 3 tidak mendukung
 * nested RelationManager dengan baik — dipakai kolom ringkasan + modal
 * (Blade view) saat "Lihat Item" diklik.
 */
class JastipPickupsRelationManager extends RelationManager
{
    protected static string $relationship = 'jastipPickups';

    protected static ?string $title = 'Titik Pickup Jastip Multi-Lokasi';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->jastipPickups()->count() > 0;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('alamat')
            ->columns([
                Tables\Columns\TextColumn::make('urutan')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('alamat')
                    ->label('Alamat')
                    ->wrap()
                    ->searchable(),

                Tables\Columns\TextColumn::make('lat')
                    ->label('Lat')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('lng')
                    ->label('Lng')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('visited_at')
                    ->label('Check-in Mitra')
                    ->dateTime('d M H:i')
                    ->placeholder('Belum check-in')
                    ->sortable(),

                Tables\Columns\TextColumn::make('items_summary')
                    ->label('Rincian Item')
                    ->state(function (OrderJastipPickup $record): string {
                        $items = $record->items;

                        if ($items->isEmpty()) {
                            return '-';
                        }

                        // subtotal() sudah return 0 untuk item `ditolak` (case-32,
                        // lihat OrderJastipPickupItem::subtotal()) — total di sini
                        // otomatis konsisten. Hitung count terpisah cuma untuk
                        // catatan "(N ditolak)" di ringkasan (transparansi admin
                        // — detail lengkap tetap ada di modal "Lihat Item").
                        $ditolakCount = $items->filter(
                            fn (OrderJastipPickupItem $i): bool => $i->statusEfektif() === OrderJastipPickupItem::STATUS_DITOLAK
                        )->count();
                        $total = $items->sum(fn (OrderJastipPickupItem $i): int => $i->subtotal());

                        $summary = $items->count() . ' item, total Rp ' . number_format($total, 0, ',', '.');
                        if ($ditolakCount > 0) {
                            $summary .= ' (' . $ditolakCount . ' ditolak)';
                        }

                        return $summary;
                    }),
            ])
            ->defaultSort('urutan')
            ->filters([])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('lihat_item')
                    ->label('Lihat Item')
                    ->icon('heroicon-o-list-bullet')
                    ->color('gray')
                    ->visible(fn (OrderJastipPickup $record): bool => $record->items->isNotEmpty())
                    ->modalContent(fn (OrderJastipPickup $record) => view(
                        'filament.resources.order-resource.relation-managers.jastip-pickup-items-modal',
                        ['items' => $record->items],
                    ))
                    ->modalHeading(fn (OrderJastipPickup $record): string => 'Rincian Item — ' . $record->alamat)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->bulkActions([]);
    }
}
