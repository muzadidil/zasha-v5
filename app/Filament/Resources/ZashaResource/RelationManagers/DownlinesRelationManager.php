<?php

namespace App\Filament\Resources\ZashaResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Read-only monitoring downline mitra (1 level referral).
 * Tidak ada create/edit/delete — murni audit trail siapa rekrut siapa.
 */
class DownlinesRelationManager extends RelationManager
{
    protected static string $relationship = 'downlines';

    protected static ?string $title = 'Downline (Jaringan Referral)';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('hp')
                    ->label('Nomor HP')
                    ->searchable(),

                Tables\Columns\TextColumn::make('referral_code')
                    ->label('Kode Referral')
                    ->copyable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'gray'    => 'pending',
                        'success' => 'active',
                        'warning' => 'suspended',
                        'danger'  => 'blacklisted',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable()
                    ->alignRight(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Bergabung')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->headerActions([])  // no create
            ->actions([])        // no edit/delete — read-only
            ->bulkActions([]);   // no bulk delete
    }
}
