<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\SatuanProdukResource\Pages;
use App\Models\SatuanProduk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: SatuanProduk (master satuan produk jastip).
 *
 * Panel: muzadidil → grup "Jastip". Reuse permission `manage_jastip`
 * (sudah terdaftar di RoleSeeder, sama dengan JastipToko/JastipProdukResource)
 * — bukan bikin permission baru per resource lookup kecil.
 */
class SatuanProdukResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = SatuanProduk::class;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Satuan Produk';

    protected static ?string $pluralModelLabel = 'Satuan Produk';

    protected static ?int $navigationSort = 62;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Satuan')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),

                    Forms\Components\TextInput::make('urutan')
                        ->numeric()
                        ->default(100)
                        ->minValue(0)
                        ->maxValue(9999)
                        ->helperText('Urutan tampil dropdown. Kecil = lebih atas.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('urutan')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('produks_count')
                    ->label('Jumlah Produk')
                    ->counts('produks')
                    ->alignRight()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('urutan')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus satuan produk?')
                    ->modalDescription('Produk yang masih memakai satuan ini akan menjadi tanpa satuan (satuan_produk_id jadi null) — produk TIDAK ikut terhapus.'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSatuanProduks::route('/'),
            'create' => Pages\CreateSatuanProduk::route('/create'),
            'edit'   => Pages\EditSatuanProduk::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama'];
    }
}
