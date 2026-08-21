<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\JastipProdukResource\Pages;
use App\Models\JastipProduk;
use App\Services\ProdukImageService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Filament Resource: JastipProduk (Fase 1 — CRUD admin).
 *
 * Panel: muzadidil → grup "Jastip"
 */
class JastipProdukResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = JastipProduk::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Produk Jastip';

    protected static ?string $pluralModelLabel = 'Produk Jastip';

    protected static ?int $navigationSort = 61;

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Toko & Status')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('toko_id')
                        ->label('Toko')
                        ->relationship('toko', 'nama_toko')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\Select::make('produk_kategori_id')
                        ->label('Kategori Produk')
                        ->relationship('produkKategori', 'nama')
                        ->preload()
                        ->searchable()
                        ->placeholder('Pilih kategori...')
                        ->nullable()
                        // Snapshot string lama tetap diisi agar app pelanggan versi
                        // lama (baca kolom `kategori`) tidak menerima data kosong.
                        ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                            $nama = $state !== null
                                ? \App\Models\ProdukKategori::find($state)?->nama
                                : null;
                            $set('kategori', $nama);
                        })
                        ->live(),

                    // Dropdown mengerucut sesuai kategori — pola sama persis
                    // ProdukMasterResource, fallback ke SEMUA merek approved
                    // kalau kategori kosong/tidak ada merek terkait.
                    Forms\Components\Select::make('merek_id')
                        ->label('Merek')
                        ->options(function (Forms\Get $get) {
                            $kategoriId = $get('produk_kategori_id');

                            $query = \App\Models\Merek::query()->approved()->ordered();

                            if ($kategoriId) {
                                $adaMerekTerkait = \App\Models\Merek::approved()
                                    ->whereHas('kategoris', fn ($q) => $q->where('produk_kategoris.id', $kategoriId))
                                    ->exists();

                                if ($adaMerekTerkait) {
                                    $query->whereHas('kategoris', fn ($q) => $q->where('produk_kategoris.id', $kategoriId));
                                }
                            }

                            return $query->pluck('nama', 'id');
                        })
                        ->searchable()
                        ->live()
                        ->createOptionForm([
                            Forms\Components\TextInput::make('nama')->required()->maxLength(100),
                        ])
                        ->createOptionUsing(fn (array $data) => \App\Models\Merek::create([
                            ...$data,
                            'status' => \App\Models\Merek::STATUS_APPROVED,
                        ])->getKey())
                        ->nullable(),

                    Forms\Components\Toggle::make('is_tersedia')
                        ->label('Tersedia')
                        ->default(true)
                        ->helperText('Produk tidak tersedia tidak tampil di app.'),

                    Forms\Components\Toggle::make('is_promo')
                        ->label('Sedang Promo')
                        ->default(false)
                        ->helperText('Tampil di halaman Promo app pelanggan.'),
                ]),

            Forms\Components\Section::make('Detail Produk')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->label('Nama Produk')
                        ->required()
                        ->maxLength(200),

                    Forms\Components\TextInput::make('harga')
                        ->label('Harga Normal')
                        ->numeric()
                        ->prefix('Rp')
                        ->required()
                        ->minValue(0)
                        ->step(500)
                        ->live(onBlur: true)
                        ->helperText('Harga TETAP (bukan bidding).'),

                    Forms\Components\TextInput::make('harga_promo')
                        ->label('Harga Promo')
                        ->numeric()
                        ->prefix('Rp')
                        ->nullable()
                        ->minValue(0)
                        ->step(500)
                        ->helperText('Kosongkan kalau tidak ada harga promo.')
                        ->rules([
                            fn (Forms\Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                if ($value === null || $value === '') return;
                                $harga = (float) ($get('harga') ?? 0);
                                if ((float) $value >= $harga) {
                                    $fail('Harga promo harus lebih kecil dari harga normal.');
                                }
                            },
                        ]),

                    Forms\Components\TextInput::make('stok')
                        ->label('Stok')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->helperText('0 = tidak terbatas / tidak tracking stok.'),

                    Forms\Components\TextInput::make('berat')
                        ->label('Berat')
                        ->numeric()
                        ->nullable()
                        ->minValue(0)
                        ->helperText('Opsional, murni info tampilan (tidak dipakai kalkulasi ongkir).'),

                    Forms\Components\Select::make('satuan_berat')
                        ->label('Satuan Berat')
                        ->options(JastipProduk::SATUAN_BERAT_OPTIONS)
                        ->nullable(),

                    Forms\Components\TextInput::make('isi_per_satuan')
                        ->label('Isi per Satuan Grosir')
                        ->numeric()
                        ->nullable()
                        ->minValue(0),

                    Forms\Components\TextInput::make('barcode')
                        ->label('Barcode')
                        ->maxLength(64)
                        ->nullable()
                        ->helperText('Biasanya terisi otomatis dari scan di app seller. Boleh diisi/ubah manual di sini.'),

                    Forms\Components\TextInput::make('biaya_admin')
                        ->label('Biaya Admin')
                        ->numeric()
                        ->prefix('Rp')
                        ->nullable()
                        ->minValue(0)
                        ->step(500)
                        ->helperText('Fee per produk untuk admin. Kosongkan kalau tidak ada.'),

                    Forms\Components\Textarea::make('deskripsi')
                        ->label('Deskripsi')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),

                    Forms\Components\FileUpload::make('foto')
                        ->label('Foto Produk')
                        ->image()
                        ->imageResizeMode('cover')
                        ->imageCropAspectRatio('1:1')
                        ->maxSize(10240)
                        // Kompresi server-side lewat ProdukImageService (600px,
                        // WebP q70) — service yang SAMA dipakai upload produk
                        // via app mitra (ProdukApiController), supaya field
                        // jastip_produk.foto konsisten dari 2 jalur upload.
                        // Path final ditentukan closure ini (bukan directory()).
                        ->saveUploadedFileUsing(
                            fn (TemporaryUploadedFile $file): string => app(ProdukImageService::class)->store($file)
                        )
                        ->helperText('Max 10 MB. Rasio 1:1 (square) disarankan. Otomatis dikompres ke WebP 600px.')
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('urutan')
                        ->label('Urutan Tampil')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->maxValue(9999)
                        ->helperText('Angka kecil tampil lebih atas dalam toko.'),
                ]),

            Forms\Components\Section::make('Ongkir')
                ->description('Pilih salah satu — tidak bisa gabung. Kalau keranjang pelanggan campur produk mode beda-beda, sistem otomatis fallback ke ongkir normal. Detail: docs/fitur/ongkir-per-produk.md')
                ->schema([
                    Forms\Components\Radio::make('ongkir_mode')
                        ->label('Tarif Ongkir Produk Ini')
                        ->options(JastipProduk::ONGKIR_MODE_OPTIONS)
                        ->default(JastipProduk::ONGKIR_NORMAL)
                        ->required()
                        ->live()
                        ->helperText('Gratis/Potongan cuma berlaku kalau SEMUA produk di keranjang pelanggan sama-sama pakai mode itu (persentase harus identik untuk Potongan).'),

                    Forms\Components\TextInput::make('ongkir_potongan_persen')
                        ->label('Potongan (%)')
                        ->numeric()
                        ->suffix('%')
                        ->minValue(1)
                        ->maxValue(99)
                        ->required()
                        ->visible(fn (Forms\Get $get): bool => $get('ongkir_mode') === JastipProduk::ONGKIR_POTONGAN)
                        ->helperText('1–99. Dipotong dari estimasi ongkir normal (jarak × tarif/km toko).'),
                ]),

            Forms\Components\Section::make('Kurir Lain')
                ->description('Mengatur siapa yang boleh mengantar order produk ini kalau pemilik toko sedang sibuk. Lihat JastipKurirService::bolehDilempar().')
                ->schema([
                    Forms\Components\Toggle::make('boleh_kurir_lain')
                        ->label('Boleh diantar kurir lain')
                        ->default(false)
                        ->helperText('Mati (default) = order produk ini terkunci ke pemilik toko sendiri, kurir lain tidak boleh ambil sama sekali walau toko sibuk. Nyala = kurir lain boleh ambil (tetap lewat aturan jarak/radius biasa). Kalau order berisi campuran produk dan SATU SAJA produknya mati, seluruh order ikut terkunci ke pemilik toko.'),
                ]),
        ]);
    }

    /* =========================================================================
     | Table
     | =======================================================================*/

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('foto')
                    ->label('Foto')
                    ->square()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('nama')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('toko.nama_toko')
                    ->label('Toko')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('harga')
                    ->label('Harga')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('stok')
                    ->label('Stok')
                    ->alignRight()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state == 0 ? '∞' : $state),

                Tables\Columns\TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->sortable(),

                Tables\Columns\TextColumn::make('barcode')
                    ->label('Barcode')
                    ->copyable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('produk_master_id')
                    ->label('Master')
                    ->boolean()
                    ->trueIcon('heroicon-o-link')
                    ->falseIcon('heroicon-o-x-mark')
                    ->getStateUsing(fn (JastipProduk $record): bool => $record->produk_master_id !== null)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('ongkir_mode')
                    ->label('Ongkir')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        JastipProduk::ONGKIR_GRATIS   => 'success',
                        JastipProduk::ONGKIR_POTONGAN => 'warning',
                        default                        => 'gray',
                    })
                    ->formatStateUsing(fn (JastipProduk $record): string => match ($record->ongkir_mode) {
                        JastipProduk::ONGKIR_GRATIS   => 'Gratis',
                        JastipProduk::ONGKIR_POTONGAN => 'Potongan ' . $record->ongkir_potongan_persen . '%',
                        default                        => 'Normal',
                    })
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_tersedia')
                    ->label('Tersedia')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_promo')
                    ->label('Promo')
                    ->boolean()
                    ->trueIcon('heroicon-o-fire')
                    ->trueColor('warning'),

                Tables\Columns\TextColumn::make('urutan')
                    ->label('#')
                    ->alignRight()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('toko_id')
            ->headerActions([
                // Sub-tugas 3.21 — bantu admin rename file foto sebelum bulk
                // upload (pola fotoBulkStore() mitra, cocokkan by nama file).
                // `foto` kolom STRING biasa (bukan Spatie Media Library
                // seperti Kategori/Merek) — cek NULL maupun string kosong
                // legacy, keduanya dianggap "belum ada foto". Lintas SEMUA
                // toko (resource ini tidak di-scope per-toko) — kalau ada 2
                // toko dengan nama produk sama persis, daftar nama ini TIDAK
                // bisa membedakan keduanya.
                // Case 21 — ikut filter/pencarian tabel yang sedang aktif
                // (kategori, toko, search dst). Ambil query tabel yang SUDAH
                // terfilter via getFilteredTableQuery(), baru tempel kondisi
                // "belum ada foto" di atasnya. Tanpa filter aktif, hasilnya
                // sama seperti sebelumnya (semua produk lintas toko/kategori).
                Tables\Actions\Action::make('downloadNamaTanpaFoto')
                    ->label('Download Nama (Belum Ada Foto)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->action(function (Tables\Table $table) {
                        $nama = $table->getLivewire()->getFilteredTableQuery()
                            ->where(fn (Builder $q) => $q->whereNull('foto')->orWhere('foto', ''))
                            ->orderBy('nama')
                            ->pluck('nama')
                            ->implode("\n");

                        return response()->streamDownload(
                            fn () => print($nama),
                            'produk-belum-ada-foto.txt',
                        );
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('toko_id')
                    ->label('Toko')
                    ->relationship('toko', 'nama_toko')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TernaryFilter::make('is_tersedia')
                    ->label('Tersedia'),
                Tables\Filters\TernaryFilter::make('is_promo')
                    ->label('Promo'),
                Tables\Filters\SelectFilter::make('produk_kategori_id')
                    ->label('Kategori')
                    ->relationship('produkKategori', 'nama'),
                // Antrean kerja admin (case-3 § C): produk seller yang punya
                // barcode hasil scan tapi belum tertaut ProdukMaster — admin
                // bisa angkat jadi master baru atau tempelkan ke master yang
                // sudah ada (lewat ProdukMasterBarcode).
                Tables\Filters\Filter::make('barcode_tanpa_master')
                    ->label('Barcode tanpa master')
                    ->query(fn (Builder $q) => $q->whereNotNull('barcode')->whereNull('produk_master_id'))
                    ->toggle(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                // Case 21 — versi bulk: admin tandai sendiri baris mana yang mau
                // diambil namanya, jadi TIDAK bergantung pada state filter tabel
                // (`getFilteredTableQuery()` berkali-kali gagal ikut filter).
                // Centang checkbox header saat filter aktif = pilih semua hasil
                // filter, jadi kebutuhan "cicil per kategori" tetap terpenuhi.
                // `foto` kolom string biasa & sudah ikut ter-load di $records,
                // jadi cukup disaring di PHP — tanpa query tambahan.
                Tables\Actions\BulkAction::make('downloadNamaTanpaFotoTerpilih')
                    ->label('Download Nama Terpilih (Belum Ada Foto)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                        $nama = $records
                            ->filter(fn ($produk) => blank($produk->foto))
                            ->sortBy('nama')
                            ->pluck('nama')
                            ->implode("\n");

                        return response()->streamDownload(
                            fn () => print($nama),
                            'produk-belum-ada-foto.txt',
                        );
                    }),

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

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListJastipProduks::route('/'),
            'create' => Pages\CreateJastipProduk::route('/create'),
            'edit'   => Pages\EditJastipProduk::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama'];
    }
}
