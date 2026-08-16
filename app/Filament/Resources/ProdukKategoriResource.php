<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ProdukKategoriResource\Pages;
use App\Models\ProdukKategori;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

/**
 * Filament Resource: ProdukKategori (master kategori PRODUK jastip).
 *
 * Panel: muzadidil → grup "Jastip" (BUKAN "Master Data" — supaya tidak
 * tertukar dengan KategoriResource yang sudah ada untuk kategori order/jasa).
 *
 * Admin bisa toggle is_active untuk soft-disable kategori tanpa hapus,
 * agar histori produk yang sudah pakai kategori itu tetap rapi.
 */
class ProdukKategoriResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_produk_kategori';

    protected static ?string $model = ProdukKategori::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Kategori Produk';

    protected static ?string $pluralModelLabel = 'Kategori Produk';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->required()
                        ->maxLength(100)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, ?string $state, string $operation) {
                            // Auto-fill slug saat create, tidak overwrite saat edit
                            if ($operation === 'create' && empty($get('slug')) && filled($state)) {
                                $set('slug', Str::slug($state, '_'));
                            }
                        }),

                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->maxLength(80)
                        ->unique(ignoreRecord: true)
                        ->rule('regex:/^[a-z0-9_]+$/')
                        ->helperText('Huruf kecil, angka, underscore. Auto-fill dari nama, bisa diedit manual.'),

                    Forms\Components\Select::make('parent_id')
                        ->label('Kategori Induk')
                        ->relationship(
                            'parent',
                            'nama',
                            fn (Builder $query, ?ProdukKategori $record) => $record
                                ? $query->whereKeyNot($record->id)
                                : $query,
                        )
                        ->getOptionLabelFromRecordUsing(fn (ProdukKategori $record) => $record->breadcrumbLabel())
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->helperText('Kosongkan kalau ini kategori level teratas.')
                        // Filter relasi di atas cuma cegah kategori jadi induk
                        // DIRINYA SENDIRI langsung — siklus tidak langsung
                        // (A -> B -> A) dicegah lewat rule ini (jalan ke atas
                        // dari kandidat induk, tolak kalau ketemu record ini).
                        ->rule(function (Get $get, ?ProdukKategori $record) {
                            return function (string $attribute, $value, \Closure $fail) use ($record) {
                                if (! $value || ! $record) {
                                    return;
                                }

                                $node  = ProdukKategori::find($value);
                                $depth = 0;
                                while ($node && $depth < 20) {
                                    if ($node->id === $record->id) {
                                        $fail('Kategori induk tidak boleh membentuk siklus (kategori ini jadi induk dari dirinya sendiri secara tidak langsung).');
                                        return;
                                    }
                                    $node = $node->parent;
                                    $depth++;
                                }
                            };
                        }),

                    SpatieMediaLibraryFileUpload::make('icon_image')
                        ->label('Icon Gambar')
                        ->collection('icon')
                        ->image()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1'])
                        ->maxSize(2048)
                        ->helperText('Opsional. Kalau diupload, gambar ini dipakai (otomatis dikonversi ke WebP 128×128). Kosong = fallback ke Heroicon/emoji di bawah.')
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('icon')
                        ->maxLength(80)
                        ->placeholder('heroicon-o-shopping-bag')
                        ->helperText('Fallback kalau tidak ada gambar. Heroicons name (e.g. heroicon-o-shopping-bag) atau emoji. Kosong = fallback default.'),

                    Forms\Components\TextInput::make('urutan')
                        ->numeric()
                        ->default(100)
                        ->minValue(0)
                        ->maxValue(9999)
                        ->helperText('Urutan tampil dropdown. Kecil = lebih atas.'),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Nonaktifkan tanpa hapus agar histori produk tetap rapi.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('urutan')
                    ->label('#')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\SpatieMediaLibraryImageColumn::make('icon_image')
                    ->collection('icon')
                    ->conversion('icon')
                    ->label('Icon')
                    ->circular()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('icon')
                    ->label('Fallback')
                    ->formatStateUsing(function (?string $state): string {
                        if (empty($state)) {
                            return '📦';
                        }
                        if (str_starts_with($state, 'heroicon-')) {
                            try {
                                return (string) svg($state, 'w-5 h-5 inline');
                            } catch (\Throwable) {
                                return '📦';
                            }
                        }
                        return e($state);
                    })
                    ->html()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('parent.nama')
                    ->label('Induk')
                    ->placeholder('— (kategori utama) —')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('slug')
                    ->copyable()
                    ->color('gray')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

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
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus kategori produk?')
                    ->modalDescription('Produk yang masih memakai kategori ini akan menjadi tanpa kategori (produk_kategori_id jadi null) — produk TIDAK ikut terhapus.'),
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
            'index'  => Pages\ListProdukKategoris::route('/'),
            'create' => Pages\CreateProdukKategori::route('/create'),
            'edit'   => Pages\EditProdukKategori::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama', 'slug'];
    }
}
