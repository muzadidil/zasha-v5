<?php

namespace App\Filament\Resources\ProdukKategoriResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * RelationManager: field spesifikasi produk per kategori (mis. kategori
 * "Hape" → RAM, Storage, Warna, Kondisi, Garansi), diisi admin lewat sini
 * — TANPA deploy kode. Lihat
 * solution_and_problem/case-11-spesifikasi-produk-per-kategori.md.
 */
class SpesifikasiFieldsRelationManager extends RelationManager
{
    protected static string $relationship = 'spesifikasiFields';

    protected static ?string $title = 'Spesifikasi Field';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('label')
                ->required()
                ->maxLength(50)
                ->placeholder('RAM, Kapasitas Penyimpanan, Warna, Kondisi, Garansi'),

            Forms\Components\Select::make('tipe')
                ->options([
                    'text'   => 'Teks bebas',
                    'select' => 'Pilihan (dropdown)',
                ])
                ->default('text')
                ->required()
                ->live(),

            Forms\Components\Repeater::make('opsi')
                ->label('Daftar Pilihan')
                ->simple(
                    Forms\Components\TextInput::make('opsi')->required()->maxLength(100)
                )
                ->visible(fn (Get $get): bool => $get('tipe') === 'select')
                ->required(fn (Get $get): bool => $get('tipe') === 'select')
                ->minItems(1)
                ->addActionLabel('Tambah Pilihan')
                ->helperText('Contoh untuk field "Kondisi": Baru, Bekas - Seperti Baru, Bekas - Layak Pakai.'),

            Forms\Components\Toggle::make('wajib')
                ->label('Wajib diisi')
                ->default(false),

            Forms\Components\TextInput::make('urutan')
                ->numeric()
                ->default(0)
                ->minValue(0)
                ->maxValue(9999),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                Tables\Columns\TextColumn::make('urutan')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('label')
                    ->searchable(),

                Tables\Columns\TextColumn::make('tipe')
                    ->badge(),

                Tables\Columns\TextColumn::make('opsi')
                    ->label('Pilihan')
                    ->formatStateUsing(fn (?array $state): string => $state ? implode(', ', $state) : '—')
                    ->limit(50)
                    ->toggleable(),

                Tables\Columns\IconColumn::make('wajib')
                    ->boolean(),
            ])
            ->defaultSort('urutan')
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Field'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ]);
    }
}
