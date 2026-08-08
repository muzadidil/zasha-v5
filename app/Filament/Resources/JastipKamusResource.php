<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\JastipKamusResource\Pages;
use App\Models\JastipItemKamus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: JastipItemKamus (case 13) — kamus autocomplete nama
 * item + harga referensi Jastip multi-lokasi. Tumbuh otomatis dari
 * ketikan pelanggan (JastipKamusService), admin cuma perlu edit/hapus
 * entry yang salah/sampah lewat sini — tidak ada logic khusus selain
 * CRUD standar.
 *
 * Panel: muzadidil → grup "Jastip". Reuse permission `manage_jastip`
 * (sama dengan SatuanProdukResource — lookup kecil, bukan permission baru).
 *
 * Tidak soft-delete: order lama simpan nama_item/harga_satuan sendiri di
 * order_jastip_pickup_items, TIDAK bergantung ke kamus setelah order
 * dibuat — hapus entry kamus aman, tidak merusak riwayat order.
 */
class JastipKamusResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = JastipItemKamus::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Kamus Item Jastip';

    protected static ?string $pluralModelLabel = 'Kamus Item Jastip';

    protected static ?int $navigationSort = 63;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Item')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama_item')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->helperText('Disimpan lowercase otomatis (match case-insensitive saat autocomplete).')
                        ->dehydrateStateUsing(fn (?string $state): string => mb_strtolower(trim((string) $state))),

                    Forms\Components\TextInput::make('harga_satuan_terakhir')
                        ->label('Harga Referensi')
                        ->required()
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_item')
                    ->label('Nama Item')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('harga_satuan_terakhir')
                    ->label('Harga Referensi')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('jumlah_dipakai')
                    ->label('Dipakai')
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Terakhir Update')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('jumlah_dipakai', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus entry kamus ini?')
                    ->modalDescription('Order lama TIDAK terpengaruh (nama_item/harga_satuan order lama disimpan sendiri, tidak bergantung ke kamus). Entry ini cuma berhenti muncul di autocomplete.'),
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
            'index'  => Pages\ListJastipKamus::route('/'),
            'create' => Pages\CreateJastipKamus::route('/create'),
            'edit'   => Pages\EditJastipKamus::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama_item'];
    }
}
