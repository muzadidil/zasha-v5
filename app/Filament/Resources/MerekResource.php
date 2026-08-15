<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\MerekResource\Pages;
use App\Models\Merek;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: Merek (master merek produk — case-3).
 *
 * Panel: muzadidil → grup "Jastip". Reuse permission `manage_jastip`
 * (sama dengan SatuanProdukResource) — lookup kecil, bukan permission
 * baru per resource.
 */
class MerekResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = Merek::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Merek';

    protected static ?string $pluralModelLabel = 'Merek';

    protected static ?int $navigationSort = 64;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Merek')
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->required()
                        ->maxLength(100)
                        ->unique(ignoreRecord: true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('produk_masters_count')
                    ->label('Jumlah Produk Master')
                    ->counts('produkMasters')
                    ->alignRight()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nama')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus merek?')
                    ->modalDescription('Produk master yang masih memakai merek ini akan menjadi tanpa merek (merek_id jadi null) — produk master TIDAK ikut terhapus.'),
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
            'index'  => Pages\ListMereks::route('/'),
            'create' => Pages\CreateMerek::route('/create'),
            'edit'   => Pages\EditMerek::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama'];
    }
}
