<?php

namespace App\Filament\Resources;

use App\Exports\ProdukMasterTemplateExport;
use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ProdukMasterResource\Pages;
use App\Imports\ProdukMasterImport;
use App\Models\ProdukMaster;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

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

    protected static ?string $navigationBadgeColor = 'warning';

    /**
     * Antrian usul produk master dari seller (sub-tugas 3.4).
     */
    public static function getNavigationBadge(): ?string
    {
        return (string) ProdukMaster::where('status', ProdukMaster::STATUS_PENDING)->count() ?: null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas Master')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->label('Nama Produk')
                        ->required()
                        ->maxLength(200)
                        ->live(onBlur: true)
                        // Peringatan LUNAK (bukan blokir) — nama mirip BOLEH
                        // disimpan (kadang memang beda barang, mis. "Sabun
                        // Giv 100gr" vs "250gr"). Beda dengan barcode yang
                        // hard-block (lihat Repeater barcodes di bawah).
                        ->afterStateUpdated(function (Set $set, ?string $state, ?ProdukMaster $record) {
                            $set('_nama_mirip_warning', self::cariNamaMirip($state, $record?->id));
                        })
                        ->columnSpanFull(),

                    Forms\Components\Placeholder::make('_nama_mirip_warning')
                        ->label('')
                        ->dehydrated(false)
                        ->content(fn (Get $get) => $get('_nama_mirip_warning'))
                        ->visible(fn (Get $get) => filled($get('_nama_mirip_warning')))
                        ->columnSpanFull(),

                    Forms\Components\Repeater::make('barcodes')
                        ->relationship('barcodes')
                        ->label('Barcode')
                        ->schema([
                            Forms\Components\TextInput::make('barcode')
                                ->label('Barcode')
                                ->required()
                                ->maxLength(64)
                                // Hard-block: barcode WAJIB unik global lintas
                                // master (beda dari nama yang cuma peringatan).
                                ->unique(table: 'produk_master_barcodes', column: 'barcode', ignoreRecord: true)
                                ->validationMessages([
                                    'unique' => 'Barcode ini sudah dipakai master lain.',
                                ]),
                        ])
                        ->addActionLabel('Tambah Barcode')
                        ->helperText('EAN-13/UPC di kemasan. Boleh lebih dari 1 (mis. pabrik ganti kemasan, barang sama). Kosongkan semua kalau produk tidak punya barcode (produk curah/rumahan).')
                        ->columns(1)
                        ->defaultItems(0)
                        ->columnSpanFull(),

                    Forms\Components\Select::make('produk_kategori_id')
                        ->label('Kategori Produk')
                        ->relationship('produkKategori', 'nama')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->nullable(),

                    // Dropdown mengerucut sesuai kategori (sub-tugas 3.9) —
                    // kalau kategori kosong ATAU belum ada merek yang
                    // di-assign ke kategori itu, fallback ke SEMUA merek
                    // approved supaya admin tidak buntu.
                    Forms\Components\Select::make('merek_id')
                        ->label('Merek')
                        ->options(function (Get $get) {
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
                        // Karena Select ini sekarang pakai ->options() dinamis
                        // (bukan ->relationship()), Filament tidak tahu model
                        // mana yang harus dibuat lewat createOptionForm — WAJIB
                        // dijelaskan manual lewat createOptionUsing.
                        ->createOptionUsing(fn (array $data) => \App\Models\Merek::create([
                            ...$data,
                            'status' => \App\Models\Merek::STATUS_APPROVED,
                        ])->getKey())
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

                    Forms\Components\TextInput::make('harga_referensi')
                        ->label('Harga Referensi')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('Rp')
                        ->nullable()
                        ->helperText('Bantu warung lain kasih estimasi harga wajar — bukan harga jual yang dipaksa.'),

                    Forms\Components\TextInput::make('berat')
                        ->label('Berat')
                        ->numeric()
                        ->minValue(0)
                        ->nullable()
                        ->suffix('gram'),
                ]),

            // Kategori-driven (sub-tugas 3.16) — hanya tampil kalau kategori
            // yang dipilih menyalakan tampilkan_dimensi/tampilkan_sifat_barang.
            // Murni info operasional untuk driver, BUKAN kalkulasi ongkir.
            Forms\Components\Section::make('Dimensi & Sifat Barang')
                ->columns(3)
                ->visible(fn (Get $get) => self::kategoriPunyaDimensi($get('produk_kategori_id'))
                    || self::kategoriPunyaSifatBarang($get('produk_kategori_id')))
                ->schema([
                    Forms\Components\TextInput::make('panjang')
                        ->label('Panjang')
                        ->numeric()
                        ->minValue(0)
                        ->nullable()
                        ->suffix('cm')
                        ->visible(fn (Get $get) => self::kategoriPunyaDimensi($get('produk_kategori_id'))),

                    Forms\Components\TextInput::make('lebar')
                        ->label('Lebar')
                        ->numeric()
                        ->minValue(0)
                        ->nullable()
                        ->suffix('cm')
                        ->visible(fn (Get $get) => self::kategoriPunyaDimensi($get('produk_kategori_id'))),

                    Forms\Components\TextInput::make('tinggi')
                        ->label('Tinggi')
                        ->numeric()
                        ->minValue(0)
                        ->nullable()
                        ->suffix('cm')
                        ->visible(fn (Get $get) => self::kategoriPunyaDimensi($get('produk_kategori_id'))),

                    Forms\Components\Toggle::make('mudah_pecah')
                        ->label('Mudah Pecah')
                        ->default(false)
                        ->visible(fn (Get $get) => self::kategoriPunyaSifatBarang($get('produk_kategori_id'))),

                    Forms\Components\Toggle::make('makhluk_hidup')
                        ->label('Makhluk Hidup (Hewan/Tumbuhan)')
                        ->default(false)
                        ->visible(fn (Get $get) => self::kategoriPunyaSifatBarang($get('produk_kategori_id'))),
                ]),

            // Kategori-driven (case-11) — field spek (RAM/Storage/Warna/dll)
            // diambil dari field yang didefinisikan admin per kategori lewat
            // ProdukKategoriResource > Spesifikasi Field. Section hanya
            // muncul kalau kategori terpilih punya field spek terdaftar.
            Forms\Components\Section::make('Spesifikasi Produk')
                ->visible(fn (Get $get) => self::kategoriPunyaSpesifikasiFields($get('produk_kategori_id')))
                ->schema([
                    Forms\Components\Repeater::make('spesifikasis')
                        ->relationship('spesifikasis')
                        ->label('')
                        ->schema([
                            Forms\Components\Select::make('produk_kategori_spesifikasi_field_id')
                                ->label('Field')
                                ->options(fn (Get $get) => \App\Models\ProdukKategoriSpesifikasiField::query()
                                    ->where('produk_kategori_id', $get('../../produk_kategori_id'))
                                    ->ordered()
                                    ->pluck('label', 'id'))
                                ->required()
                                ->live()
                                ->distinct()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),

                            Forms\Components\Select::make('nilai')
                                ->label('Nilai')
                                ->options(function (Get $get) {
                                    $field = \App\Models\ProdukKategoriSpesifikasiField::find($get('produk_kategori_spesifikasi_field_id'));
                                    if (! $field || $field->tipe !== 'select') {
                                        return [];
                                    }
                                    return collect($field->opsi ?? [])->mapWithKeys(fn ($opsi) => [$opsi => $opsi]);
                                })
                                ->visible(fn (Get $get) => optional(\App\Models\ProdukKategoriSpesifikasiField::find($get('produk_kategori_spesifikasi_field_id')))->tipe === 'select')
                                ->dehydrated(fn (Get $get) => optional(\App\Models\ProdukKategoriSpesifikasiField::find($get('produk_kategori_spesifikasi_field_id')))->tipe === 'select')
                                ->required(fn (Get $get) => filled($get('produk_kategori_spesifikasi_field_id')))
                                ->live(),

                            Forms\Components\TextInput::make('nilai')
                                ->label('Nilai')
                                ->maxLength(191)
                                ->visible(fn (Get $get) => optional(\App\Models\ProdukKategoriSpesifikasiField::find($get('produk_kategori_spesifikasi_field_id')))->tipe !== 'select')
                                ->dehydrated(fn (Get $get) => optional(\App\Models\ProdukKategoriSpesifikasiField::find($get('produk_kategori_spesifikasi_field_id')))->tipe !== 'select')
                                ->required(fn (Get $get) => filled($get('produk_kategori_spesifikasi_field_id'))),
                        ])
                        ->columns(2)
                        ->addActionLabel('Tambah Spesifikasi')
                        ->defaultItems(0)
                        ->columnSpanFull(),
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

                Tables\Columns\TextColumn::make('barcodes.barcode')
                    ->label('Barcode')
                    ->listWithLineBreaks()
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

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        ProdukMaster::STATUS_APPROVED => 'success',
                        ProdukMaster::STATUS_PENDING  => 'warning',
                        ProdukMaster::STATUS_REJECTED => 'danger',
                        default                        => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('submittedBy.nama')
                    ->label('Diusulkan oleh')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nama')
            ->headerActions([
                Tables\Actions\Action::make('downloadTemplate')
                    ->label('Download Template')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(fn () => Excel::download(new ProdukMasterTemplateExport, 'template-produk-master.xlsx')),

                Tables\Actions\Action::make('importExcel')
                    ->label('Import Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        Forms\Components\FileUpload::make('file')
                            ->label('File Excel')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                            ])
                            ->disk('local')
                            ->directory('imports/produk-masters')
                            ->visibility('private')
                            ->required()
                            ->helperText('Kolom: nama (wajib), barcode, merek, kategori, satuan, berat, isi_per_satuan, deskripsi. Pastikan Merek sudah ada dulu — import lewat menu Merek kalau belum. Foto TIDAK ikut import Excel ini — pakai tombol "Upload Foto Massal" terpisah setelah nama produk master sudah ada.'),
                    ])
                    ->action(function (array $data) {
                        $import = new ProdukMasterImport;
                        Excel::import($import, $data['file'], 'local');
                        Storage::disk('local')->delete($data['file']);

                        $body = "{$import->jumlahBerhasil} produk master berhasil diimpor.";
                        if (! empty($import->errors)) {
                            $detail = collect($import->errors)
                                ->map(fn ($pesan, $baris) => "Baris {$baris}: {$pesan}")
                                ->implode("\n");
                            $body .= ' ' . count($import->errors) . ' baris dilewati:' . "\n" . $detail;
                        }
                        // Sub-tugas 3.12 — baris "mirip data existing" TERPISAH
                        // dari sukses/gagal di atas: baris ini SUDAH tersimpan
                        // (bukan ditolak), cuma perlu dicek manual admin.
                        if (! empty($import->warnings)) {
                            $detailMirip = collect($import->warnings)
                                ->map(fn ($pesan, $baris) => "Baris {$baris}: {$pesan}")
                                ->implode("\n");
                            $body .= "\n\n" . count($import->warnings) . ' baris mirip data existing (tetap disimpan, cek manual):' . "\n" . $detailMirip;
                        }

                        Notification::make()
                            ->title('Import Produk Master selesai')
                            ->body($body)
                            ->color(empty($import->errors) ? 'success' : ($import->jumlahBerhasil > 0 ? 'warning' : 'danger'))
                            ->persistent()
                            ->send();
                    }),

                Tables\Actions\Action::make('bulkFoto')
                    ->label('Upload Foto Massal')
                    ->icon('heroicon-o-photo')
                    ->color('gray')
                    ->form([
                        Forms\Components\FileUpload::make('fotos')
                            ->label('File Foto')
                            ->multiple()
                            ->image()
                            ->maxSize(10240)
                            ->maxFiles(50)
                            ->disk('local')
                            ->directory('imports/produk-master-fotos')
                            ->visibility('private')
                            ->preserveFilenames()
                            ->required()
                            ->helperText('Nama file (tanpa ekstensi) HARUS PERSIS sama dengan nama produk master (case-insensitive). Maks 50 file, tiap file maks 10 MB, format JPG/PNG/WebP. Foto lama (kalau ada) ditimpa.'),
                    ])
                    ->action(function (array $data) {
                        $masterByNama = ProdukMaster::query()->get()
                            ->keyBy(fn (ProdukMaster $m) => mb_strtolower(trim($m->nama)));

                        $berhasil = 0;
                        $gagal = [];

                        foreach ($data['fotos'] as $filePath) {
                            $namaAsli = basename($filePath);
                            $namaFile = mb_strtolower(trim(pathinfo($namaAsli, PATHINFO_FILENAME)));
                            $master = $masterByNama->get($namaFile);

                            if ($master === null) {
                                $gagal[$namaAsli] = 'Tidak ada produk master dengan nama persis "'.pathinfo($namaAsli, PATHINFO_FILENAME).'".';
                                Storage::disk('local')->delete($filePath);

                                continue;
                            }

                            $master->addMedia(Storage::disk('local')->path($filePath))
                                ->preservingOriginal()
                                ->toMediaCollection('foto');
                            Storage::disk('local')->delete($filePath);
                            $berhasil++;
                        }

                        $body = "{$berhasil} foto berhasil dipasang.";
                        if (! empty($gagal)) {
                            $detail = collect($gagal)
                                ->map(fn ($pesan, $nama) => "{$nama}: {$pesan}")
                                ->implode("\n");
                            $body .= ' '.count($gagal).' file dilewati:'."\n".$detail;
                        }

                        Notification::make()
                            ->title('Upload Foto Massal selesai')
                            ->body($body)
                            ->color(empty($gagal) ? 'success' : ($berhasil > 0 ? 'warning' : 'danger'))
                            ->persistent()
                            ->send();
                    }),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Aktif'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        ProdukMaster::STATUS_APPROVED => 'Approved',
                        ProdukMaster::STATUS_PENDING  => 'Pending',
                        ProdukMaster::STATUS_REJECTED => 'Rejected',
                    ]),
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
                Tables\Filters\TernaryFilter::make('kategori_kosong')
                    ->label('Kategori Kosong')
                    ->queries(
                        true: fn ($query) => $query->whereNull('produk_kategori_id'),
                        false: fn ($query) => $query->whereNotNull('produk_kategori_id'),
                        blank: fn ($query) => $query,
                    ),
                Tables\Filters\TernaryFilter::make('merek_kosong')
                    ->label('Merek Kosong')
                    ->queries(
                        true: fn ($query) => $query->whereNull('merek_id'),
                        false: fn ($query) => $query->whereNotNull('merek_id'),
                        blank: fn ($query) => $query,
                    ),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ProdukMaster $record) => $record->status === ProdukMaster::STATUS_PENDING)
                    ->action(fn (ProdukMaster $record) => $record->update(['status' => ProdukMaster::STATUS_APPROVED])),

                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (ProdukMaster $record) => $record->status === ProdukMaster::STATUS_PENDING)
                    ->form([
                        Forms\Components\Textarea::make('rejected_reason')
                            ->label('Alasan penolakan')
                            ->required(),
                    ])
                    ->action(fn (ProdukMaster $record, array $data) => $record->update([
                        'status'          => ProdukMaster::STATUS_REJECTED,
                        'rejected_reason' => $data['rejected_reason'],
                    ])),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus produk master?')
                    ->modalDescription('Produk seller yang masih menautkan master ini akan menjadi berdiri sendiri (produk_master_id jadi null) — produk seller TIDAK ikut terhapus.'),
            ])
            ->bulkActions([
                // Case 21 — tandai baris dulu, lalu download namanya. Menggantikan
                // tombol header lama yang selalu menarik SEMUA produk master tanpa
                // peduli filter tabel. Filter kategori dulu lalu centang checkbox
                // header = pilih semua hasil filter, jadi bisa dicicil per kategori.
                // `foto` di sini Spatie Media Library (beda dari JastipProduk yang
                // kolom string) — loadMissing('media') supaya tidak N+1.
                Tables\Actions\BulkAction::make('downloadNamaTanpaFotoTerpilih')
                    ->label('Download Nama Terpilih (Belum Ada Foto)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records) {
                        $nama = $records
                            ->loadMissing('media')
                            ->filter(fn ($produk) => $produk->getMedia('foto')->isEmpty())
                            ->sortBy('nama')
                            ->pluck('nama')
                            ->implode("\n");

                        return response()->streamDownload(
                            fn () => print($nama),
                            'produk-master-belum-ada-foto.txt',
                        );
                    }),

                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('ubahKategori')
                        ->label('Ubah Kategori')
                        ->icon('heroicon-o-tag')
                        ->form([
                            Forms\Components\Select::make('produk_kategori_id')
                                ->label('Kategori')
                                ->relationship('produkKategori', 'nama')
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $records->each->update(['produk_kategori_id' => $data['produk_kategori_id']]);
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('ubahMerek')
                        ->label('Ubah Merek')
                        ->icon('heroicon-o-tag')
                        ->form([
                            Forms\Components\Select::make('merek_id')
                                ->label('Merek')
                                ->relationship('merek', 'nama')
                                ->searchable()
                                ->preload()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $records->each->update(['merek_id' => $data['merek_id']]);
                        })
                        ->deselectRecordsAfterCompletion(),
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
        return ['nama', 'barcodes.barcode'];
    }

    /**
     * Cari master lain dengan nama mirip (soft-warning, BUKAN blokir).
     * "Mirip" = potongan kata dari nama yang diketik cocok LIKE, jadi
     * "sabun giv" ketemu "Sabun GIV 100 gr" walau kapitalisasi/spasi beda.
     */
    private static function cariNamaMirip(?string $nama, ?int $ignoreId): ?string
    {
        $nama = trim((string) $nama);
        if (mb_strlen($nama) < 3) {
            return null;
        }

        $mirip = ProdukMaster::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('nama', 'like', '%' . $nama . '%')
            ->limit(5)
            ->pluck('nama');

        if ($mirip->isEmpty()) {
            return null;
        }

        return '⚠️ Sudah ada yang mirip: ' . $mirip->implode(', ') . '. Yakin ini barang berbeda?';
    }

    /**
     * Kategori-driven visibility (sub-tugas 3.16) — lihat
     * ProdukKategori::$fillable tampilkan_dimensi/tampilkan_sifat_barang.
     */
    private static function kategoriPunyaDimensi(mixed $kategoriId): bool
    {
        if (! $kategoriId) {
            return false;
        }

        return (bool) \App\Models\ProdukKategori::find($kategoriId)?->tampilkan_dimensi;
    }

    private static function kategoriPunyaSifatBarang(mixed $kategoriId): bool
    {
        if (! $kategoriId) {
            return false;
        }

        return (bool) \App\Models\ProdukKategori::find($kategoriId)?->tampilkan_sifat_barang;
    }

    /**
     * Kategori-driven visibility (case-11) — section Spesifikasi Produk
     * hanya muncul kalau kategori terpilih punya field spek terdaftar.
     */
    private static function kategoriPunyaSpesifikasiFields(mixed $kategoriId): bool
    {
        if (! $kategoriId) {
            return false;
        }

        return \App\Models\ProdukKategoriSpesifikasiField::where('produk_kategori_id', $kategoriId)->exists();
    }
}
