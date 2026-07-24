<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ProdukPpobResource\Pages;
use App\Models\ProdukPpob;
use App\Services\DigiflazzService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Filament Resource: ProdukPpob (katalog produk PPOB prabayar dari Digiflazz).
 *
 * Panel: muzadidil → grup "PPOB" (grup baru — produk ini terpisah dari
 * Jastip/Marketplace, bukan konsep aggregator jasa).
 *
 * TIDAK ada halaman create/edit — produk hanya masuk lewat sync Digiflazz.
 * markup & toggle aktif diedit langsung inline di tabel (lihat table()).
 */
class ProdukPpobResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_produk_ppob';

    protected static ?string $model = ProdukPpob::class;

    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationGroup = 'PPOB';

    protected static ?string $modelLabel = 'Produk PPOB';

    protected static ?string $pluralModelLabel = 'Produk PPOB';

    /* =========================================================================
     | Table
     | =======================================================================*/

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode_produk')
                    ->label('Kode Produk')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('nama_produk')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('brand')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('kategori')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('harga_modal')
                    ->label('Harga Modal')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextInputColumn::make('markup')
                    ->label('Markup')
                    ->type('number')
                    ->rules(['required', 'integer', 'min:0'])
                    ->alignRight(),

                Tables\Columns\TextColumn::make('harga_jual')
                    ->label('Harga Jual')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->weight('bold'),

                Tables\Columns\ToggleColumn::make('aktif')
                    ->label('Aktif'),

                Tables\Columns\IconColumn::make('stok_tersedia')
                    ->label('Stok')
                    ->boolean(),

                Tables\Columns\TextColumn::make('tipe')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('synced_at')
                    ->label('Sync Terakhir')
                    ->since()
                    ->dateTimeTooltip()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nama_produk')
            ->filters([
                Tables\Filters\SelectFilter::make('kategori')
                    ->options(ProdukPpob::KATEGORI_OPTIONS),

                Tables\Filters\SelectFilter::make('brand')
                    ->options(fn (): array => ProdukPpob::query()
                        ->distinct()
                        ->orderBy('brand')
                        ->pluck('brand', 'brand')
                        ->all()),

                Tables\Filters\TernaryFilter::make('aktif'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('set_markup')
                        ->label('Set Markup')
                        ->icon('heroicon-o-currency-dollar')
                        ->color('primary')
                        ->form([
                            Forms\Components\TextInput::make('markup')
                                ->label('Markup Baru (Rp)')
                                ->numeric()
                                ->required()
                                ->minValue(0),
                        ])
                        ->requiresConfirmation()
                        ->modalHeading('Set Markup untuk Produk Terpilih?')
                        ->action(function (Collection $records, array $data): void {
                            $records->each(fn (ProdukPpob $r) => $r->update(['markup' => (int) $data['markup']]));

                            Notification::make()
                                ->title('Markup diperbarui')
                                ->body($records->count().' produk di-update.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('aktifkan')
                        ->label('Aktifkan')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (ProdukPpob $r) => $r->update(['aktif' => true]));

                            Notification::make()
                                ->title('Produk diaktifkan')
                                ->body($records->count().' produk di-update.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('nonaktifkan')
                        ->label('Nonaktifkan')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (ProdukPpob $r) => $r->update(['aktif' => false]));

                            Notification::make()
                                ->title('Produk dinonaktifkan')
                                ->body($records->count().' produk di-update.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    /* =========================================================================
     | Sync action (dipanggil dari header action List page)
     | =======================================================================*/

    public static function runSync(): void
    {
        $synced = app(DigiflazzService::class)->syncPriceList();

        if ($synced > 0) {
            Notification::make()
                ->title('Sync selesai')
                ->body("{$synced} produk berhasil disync dari Digiflazz.")
                ->success()
                ->send();
            return;
        }

        Notification::make()
            ->title('Sync gagal / tidak ada produk tersinkron')
            ->body('Cek log aplikasi untuk detail error.')
            ->danger()
            ->send();
    }

    /* =========================================================================
     | Pages
     | =======================================================================*/

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProdukPpobs::route('/'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama_produk', 'kode_produk', 'brand'];
    }
}
