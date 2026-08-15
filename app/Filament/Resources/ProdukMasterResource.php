<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ProdukMasterResource\Pages;
use App\Models\ProdukMaster;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Filament Resource: ProdukMaster (case-3 "Produk Master").
 *
 * Dikurasi ADMIN saja (keputusan user 16 Agustus 2026) — seller TIDAK
 * bikin/edit master, cuma memilih & memakai lewat app zasha_seller
 * (endpoint API terpisah, belum dikerjakan). Lihat
 * docs/solution_and_problem/case-3-detail-produk.md.
 *
 * Panel: muzadidil → grup "Jastip". Reuse permission `manage_jastip`.
 */
class ProdukMasterResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = ProdukMaster::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Produk Master';

    protected static ?string $pluralModelLabel = 'Produk Master';

    protected static ?int $navigationSort = 65;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas Master')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->label('Nama Produk')
                        ->required()
                        ->maxLength(200),

                    Forms\Components\TextInput::make('barcode')
                        ->label('Barcode')
                        ->maxLength(64)
                        ->unique(ignoreRecord: true)
                        ->nullable()
                        ->helperText('EAN-13/UPC di kemasan. Kosongkan kalau produk tidak punya barcode (mis. produk curah/rumahan). Unique — beda master tidak boleh pakai barcode sama.'),

                    Forms\Components\Select::make('merek_id')
                        ->label('Merek')
                        ->relationship('merek', 'nama')
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            Forms\Components\TextInput::make('nama')->required()->maxLength(100),
                        ])
                        ->nullable(),

                    Forms\Components\Select::make('produk_kategori_id')
                        ->label('Kategori Produk')
                        ->relationship('produkKategori', 'nama')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                ]),

            Forms\Components\Section::make('Satuan & Berat')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('satuan_produk_id')
                        ->label('Satuan Dasar')
                        ->relationship('satuanProduk', 'nama')
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    Forms\Components\TextInput::make('isi_per_satuan')
                        ->label('Isi per Satuan Grosir')
                        ->numeric()
                        ->minValue(1)
                        ->nullable()
                        ->helperText('Mis. 1 dus = 24 pcs → isi 24. Kosongkan kalau tidak dijual grosiran.'),

                    Forms\Components\TextInput::make('berat')
                        ->label('Berat')
                        ->numeric()
                        ->minValue(0)
                        ->nullable()
                        ->suffix('gram'),
                ]),

            Forms\Components\Section::make('Detail')
                ->schema([
                    Forms\Components\Textarea::make('deskripsi')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),

                    SpatieMediaLibraryFileUpload::make('foto_media')
                        ->label('Foto')
                        ->collection('foto')
                        ->image()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1'])
                        ->maxSize(10240)
                        ->helperText('Foto ini dipakai BERSAMA oleh semua seller yang memilih master ini — seller tidak perlu upload foto sendiri.')
                        ->columnSpanFull(),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Nonaktifkan supaya tidak muncul di pencarian master seller, tanpa menghapus data (produk seller yang sudah tertaut tetap aman).'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('foto_media')
                    ->collection('foto')
                    ->conversion('thumb')
                    ->label('Foto')
                    ->square()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('barcode')
                    ->searchable()
                    ->copyable()
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('merek.nama')
                    ->label('Merek')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('produkKategori.nama')
                    ->label('Kategori')
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('satuanProduk.nama')
                    ->label('Satuan')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('produks_count')
                    ->label('Dipakai Seller')
                    ->counts('produks')
                    ->alignRight()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nama')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktif'),
                Tables\Filters\SelectFilter::make('merek_id')
                    ->label('Merek')
                    ->relationship('merek', 'nama')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('produk_kategori_id')
                    ->label('Kategori')
                    ->relationship('produkKategori', 'nama')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus produk master?')
                    ->modalDescription('Produk seller yang masih menautkan master ini akan menjadi berdiri sendiri (produk_master_id jadi null) — produk seller TIDAK ikut terhapus.'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->requiresConfirmation(),
                    Tables\Actions\ForceDeleteBulkAction::make()->requiresConfirmation(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProdukMasters::route('/'),
            'create' => Pages\CreateProdukMaster::route('/create'),
            'edit'   => Pages\EditProdukMaster::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama', 'barcode'];
    }
}
