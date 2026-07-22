<?php

namespace App\Filament\Resources\KategoriResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * RelationManager: varian template rincian kategori (dropdown di form order).
 *
 * Contoh kategori "Charter Mobil": varian "Avanza/Xenia", "Elf".
 * Kategori tanpa varian → biarkan kosong, item rincian langsung tampil.
 * Set label dropdown-nya di field "Label Varian" pada form kategori.
 */
class RincianVariansRelationManager extends RelationManager
{
    protected static string $relationship = 'rincianVarians';

    protected static ?string $title = 'Varian Rincian (Dropdown)';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('nama')
                ->required()
                ->maxLength(100)
                ->placeholder('Avanza/Xenia'),

            Forms\Components\TextInput::make('urutan')
                ->numeric()
                ->default(100)
                ->minValue(0)
                ->maxValue(9999)
                ->helperText('Kecil = lebih atas di dropdown.'),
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

                Tables\Columns\TextColumn::make('nama')
                    ->searchable(),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Jumlah Item')
                    ->counts('items'),
            ])
            ->defaultSort('urutan')
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Varian'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('Item rincian milik varian ini ikut terhapus.'),
            ]);
    }
}
