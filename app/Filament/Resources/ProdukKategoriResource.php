<?php

namespace App\Filament\Resources;

use App\Exports\KategoriTemplateExport;
use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ProdukKategoriResource\Pages;
use App\Imports\KategoriImport;
use App\Models\ProdukKategori;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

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
                        // Sub-tugas 3.15 (case-3-detail-produk.md):
                        // exclude row TRASHED dari cek unique — kalau
                        // tidak, slug kategori yang pernah dihapus tidak
                        // akan pernah lolos validasi (false positive
                        // "sudah ada"), padahal CreateProdukKategori::
                        // handleRecordCreation() yang menentukan
                        // nasibnya (restore kalau match trashed).
                        ->unique(
                            ignoreRecord: true,
                            modifyRuleUsing: fn (\Illuminate\Validation\Rules\Unique $rule) => $rule->whereNull('deleted_at'),
                        )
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

                    Forms\Components\Toggle::make('tampilkan_dimensi')
                        ->label('Tampilkan Dimensi (P×L×T)')
                        ->default(false)
                        ->helperText('Nyalakan untuk kategori yang butuh ukuran fisik (mis. Elektronik besar, Furnitur). Sub-tugas 3.16.'),

                    Forms\Components\Toggle::make('tampilkan_sifat_barang')
                        ->label('Tampilkan Sifat Barang (Mudah Pecah / Makhluk Hidup)')
                        ->default(false)
                        ->helperText('Nyalakan untuk kategori seperti Tanaman, Kaca, Hewan. Sub-tugas 3.16.'),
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
            ->headerActions([
                Tables\Actions\Action::make('downloadTemplate')
                    ->label('Download Template')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(fn () => Excel::download(new KategoriTemplateExport, 'template-kategori-produk.xlsx')),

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
                            ->directory('imports/kategoris')
                            ->visibility('private')
                            ->required()
                            ->helperText('Kolom: nama (wajib), parent, slug, icon, urutan. PENTING: urutan baris harus INDUK DULU, BARU ANAK — baris anak yang induknya belum ada di baris sebelumnya akan dilewati. Download template dulu kalau belum punya.'),
                    ])
                    ->action(function (array $data) {
                        $import = new KategoriImport;
                        Excel::import($import, $data['file'], 'local');
                        Storage::disk('local')->delete($data['file']);

                        $body = "{$import->jumlahBerhasil} kategori berhasil diimpor.";
                        if (! empty($import->errors)) {
                            $detail = collect($import->errors)
                                ->map(fn ($pesan, $baris) => "Baris {$baris}: {$pesan}")
                                ->implode("\n");
                            $body .= ' ' . count($import->errors) . ' baris dilewati:' . "\n" . $detail;
                        }

                        Notification::make()
                            ->title('Import Kategori Produk selesai')
                            ->body($body)
                            ->color(empty($import->errors) ? 'success' : ($import->jumlahBerhasil > 0 ? 'warning' : 'danger'))
                            ->persistent()
                            ->send();
                    }),

                Tables\Actions\Action::make('bulkIcon')
                    ->label('Upload Icon Massal')
                    ->icon('heroicon-o-photo')
                    ->color('gray')
                    ->form([
                        Forms\Components\FileUpload::make('icons')
                            ->label('File Icon')
                            ->multiple()
                            ->image()
                            ->maxSize(2048)
                            ->maxFiles(50)
                            ->disk('local')
                            ->directory('imports/kategori-icons')
                            ->visibility('private')
                            ->preserveFilenames()
                            ->required()
                            ->helperText('Nama file (tanpa ekstensi) HARUS PERSIS sama dengan nama kategori (case-insensitive). Maks 50 file, tiap file maks 2 MB, format JPG/PNG/WebP.'),
                    ])
                    ->action(function (array $data) {
                        $kategoriByNama = ProdukKategori::query()->get()
                            ->keyBy(fn (ProdukKategori $k) => mb_strtolower(trim($k->nama)));

                        $berhasil = 0;
                        $gagal = [];

                        foreach ($data['icons'] as $filePath) {
                            $namaAsli = basename($filePath);
                            $namaFile = mb_strtolower(trim(pathinfo(Storage::disk('local')->path($filePath), PATHINFO_FILENAME)));
                            $kategori = $kategoriByNama->get($namaFile);

                            if ($kategori === null) {
                                $gagal[$namaAsli] = 'Tidak ada kategori dengan nama persis "'.pathinfo($namaAsli, PATHINFO_FILENAME).'".';
                                Storage::disk('local')->delete($filePath);

                                continue;
                            }

                            $kategori->addMedia(Storage::disk('local')->path($filePath))
                                ->preservingOriginal()
                                ->toMediaCollection('icon');
                            Storage::disk('local')->delete($filePath);
                            $berhasil++;
                        }

                        $body = "{$berhasil} icon berhasil dipasang.";
                        if (! empty($gagal)) {
                            $detail = collect($gagal)
                                ->map(fn ($pesan, $nama) => "{$nama}: {$pesan}")
                                ->implode("\n");
                            $body .= ' '.count($gagal).' file dilewati:'."\n".$detail;
                        }

                        Notification::make()
                            ->title('Upload Icon Massal selesai')
                            ->body($body)
                            ->color(empty($gagal) ? 'success' : ($berhasil > 0 ? 'warning' : 'danger'))
                            ->persistent()
                            ->send();
                    }),

                // Case 21 — ikut filter/pencarian tabel yang sedang aktif.
                Tables\Actions\Action::make('downloadNamaTanpaIcon')
                    ->label('Download Nama (Belum Ada Icon)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->action(function (Tables\Table $table) {
                        $nama = $table->getLivewire()->getFilteredTableQuery()
                            ->whereDoesntHave('media', fn ($q) => $q->where('collection_name', 'icon'))
                            ->orderBy('nama')
                            ->pluck('nama')
                            ->implode("\n");

                        return response()->streamDownload(
                            fn () => print($nama),
                            'kategori-produk-belum-ada-icon.txt',
                        );
                    }),
            ])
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
                // Case 21 — versi bulk (lihat catatan di JastipProdukResource).
                // `loadMissing('media')` = SATU query untuk semua record terpilih,
                // supaya getMedia() di bawah tidak jadi N+1.
                Tables\Actions\BulkAction::make('downloadNamaTanpaIconTerpilih')
                    ->label('Download Nama Terpilih (Belum Ada Icon)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                        $nama = $records
                            ->loadMissing('media')
                            ->filter(fn ($kategori) => $kategori->getMedia('icon')->isEmpty())
                            ->sortBy('nama')
                            ->pluck('nama')
                            ->implode("\n");

                        return response()->streamDownload(
                            fn () => print($nama),
                            'kategori-produk-belum-ada-icon.txt',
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
        return [
            ProdukKategoriResource\RelationManagers\SpesifikasiFieldsRelationManager::class,
        ];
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
