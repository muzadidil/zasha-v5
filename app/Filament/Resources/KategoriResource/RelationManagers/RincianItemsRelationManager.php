<?php

namespace App\Filament\Resources\KategoriResource\RelationManagers;

use App\Models\KategoriRincianVarian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * RelationManager: item template rincian kategori + harga minimum.
 *
 * Item dengan varian → hanya tampil di form order saat varian itu dipilih.
 * Item tanpa varian → selalu tampil (kategori tanpa dropdown: kuli, desain).
 * Harga di sini = HARGA MINIMUM per satuan; pelanggan boleh menaikkan.
 */
class RincianItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianItems';

    protected static ?string $title = 'Item Rincian & Harga Minimum';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('varian_id')
                ->label('Varian')
                ->options(fn (): array => KategoriRincianVarian::query()
                    ->where('kategori_id', $this->getOwnerRecord()->getKey())
                    ->ordered()
                    ->pluck('nama', 'id')
                    ->all())
                ->placeholder('Tanpa varian (selalu tampil)')
                ->helperText('Kosongkan kalau kategori tidak pakai dropdown varian.'),

            Forms\Components\TextInput::make('nama')
                ->required()
                ->maxLength(100)
                ->placeholder('Sopir'),

            Forms\Components\TextInput::make('harga_minimum')
                ->label('Harga Minimum')
                ->numeric()
                ->prefix('Rp')
                ->required()
                ->minValue(0)
                ->maxValue(10_000_000),

            Forms\Components\TextInput::make('satuan')
                ->required()
                ->maxLength(30)
                ->default('unit')
                ->placeholder('hari')
                ->helperText('Label stepper di app: "Jumlah hari: [-] 2 [+]". Contoh: hari, jam, unit, kali.'),

            Forms\Components\TextInput::make('urutan')
                ->numeric()
                ->default(100)
                ->minValue(0)
                ->maxValue(9999),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->columns([
                Tables\Columns\TextColumn::make('urutan')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('varian.nama')
                    ->label('Varian')
                    ->placeholder('— semua —')
                    ->sortable(),

                Tables\Columns\TextColumn::make('nama')
                    ->searchable(),

                Tables\Columns\TextColumn::make('harga_minimum')
                    ->label('Harga Min')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('satuan'),
            ])
            ->defaultSort('urutan')
            ->filters([
                Tables\Filters\SelectFilter::make('varian_id')
                    ->label('Varian')
                    ->options(fn (): array => KategoriRincianVarian::query()
                        ->where('kategori_id', $this->getOwnerRecord()->getKey())
                        ->ordered()
                        ->pluck('nama', 'id')
                        ->all()),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Item'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ]);
    }
}
