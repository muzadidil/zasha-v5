<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\VoucherResource\Pages;
use App\Models\Voucher;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: Voucher gratis ongkir per toko.
 *
 * Panel: muzadidil → grup "Jastip". Reuse permission `manage_jastip`.
 * Order yang pakai voucher ini SELALU terkunci ke pemilik toko — lihat
 * JastipKurirService::alasanTidakBolehDilempar(). Kampanye akuisisi
 * pelanggan (keputusan Muzadidil, 7 Agustus 2026).
 */
class VoucherResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = Voucher::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Voucher';

    protected static ?string $pluralModelLabel = 'Voucher';

    protected static ?int $navigationSort = 63;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Voucher Gratis Ongkir')
                ->description('Order yang pakai voucher ini otomatis terkunci ke pemilik toko — kurir lain tidak bisa mengambilnya (subsidi ongkir ditanggung toko sendiri).')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('kode')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->helperText('Kode yang diinput pelanggan saat checkout, mis. "GRATISONGKIR100".'),

                    Forms\Components\Select::make('jastip_toko_id')
                        ->label('Toko')
                        ->relationship('jastipToko', 'nama_toko')
                        ->required()
                        ->searchable()
                        ->preload(),

                    Forms\Components\TextInput::make('kuota_total')
                        ->label('Kuota')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->helperText('Jumlah maksimal pemakaian voucher ini.'),

                    Forms\Components\TextInput::make('kuota_terpakai')
                        ->label('Kuota Terpakai')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->disabled()
                        ->dehydrated()
                        ->helperText('Otomatis bertambah tiap kali dipakai pelanggan.'),

                    Forms\Components\DateTimePicker::make('berlaku_sampai')
                        ->label('Berlaku Sampai')
                        ->nullable()
                        ->helperText('Kosongkan untuk tanpa batas tanggal (tetap dibatasi kuota).'),

                    Forms\Components\Toggle::make('aktif')
                        ->default(true)
                        ->helperText('Matikan untuk menghentikan voucher tanpa menghapusnya.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('jastipToko.nama_toko')
                    ->label('Toko')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('kuota_terpakai')
                    ->label('Terpakai')
                    ->formatStateUsing(fn (Voucher $record): string => "{$record->kuota_terpakai} / {$record->kuota_total}")
                    ->alignCenter(),

                Tables\Columns\IconColumn::make('aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('berlaku_sampai')
                    ->label('Berlaku Sampai')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Tanpa batas')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus voucher?')
                    ->modalDescription('Order yang sudah memakai voucher ini tidak ikut terhapus (voucher_id jadi null).'),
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
            'index'  => Pages\ListVouchers::route('/'),
            'create' => Pages\CreateVoucher::route('/create'),
            'edit'   => Pages\EditVoucher::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['kode'];
    }
}
