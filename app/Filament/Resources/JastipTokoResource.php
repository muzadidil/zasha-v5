<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\JastipTokoResource\Pages;
use App\Models\JastipProduk;
use App\Models\JastipToko;
use App\Models\Zasha;
use App\Services\ProdukImageService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Filament Resource: JastipToko (Fase 1 — CRUD admin).
 *
 * Panel: muzadidil → grup "Jastip"
 */
class JastipTokoResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = JastipToko::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Toko Jastip';

    protected static ?string $pluralModelLabel = 'Toko Jastip';

    protected static ?int $navigationSort = 60;

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Mitra & Status')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('zasha_id')
                        ->label('Mitra (Zasha)')
                        ->relationship('zasha', 'nama')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->helperText('Fase 1: 1 mitra = 1 toko. Mitra yang sudah punya toko tidak bisa dipilih lagi.'),

                    Forms\Components\Toggle::make('is_aktif')
                        ->label('Toko Aktif')
                        ->default(true)
                        ->helperText('Toko nonaktif tidak tampil di app pelanggan.'),

                    Forms\Components\Toggle::make('boleh_kelola_produk')
                        ->label('Boleh kelola produk sendiri')
                        ->default(true)
                        ->helperText('Kalau aktif, pemilik toko bisa login web & upload produk sendiri. Default aktif sejak sub-tugas 2.2 (mitra jastip auto-provisioning), konsisten dengan perilaku otomatis — toko dibuat manual lewat sini tetap boleh dimatikan case-by-case.'),
                ]),

            Forms\Components\Section::make('Profil Toko')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama_toko')
                        ->label('Nama Toko')
                        ->required()
                        ->maxLength(150),

                    Forms\Components\Textarea::make('deskripsi')
                        ->label('Deskripsi')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),

                    Forms\Components\FileUpload::make('foto')
                        ->label('Foto Toko')
                        ->image()
                        ->imageResizeMode('cover')
                        ->imageCropAspectRatio('16:9')
                        ->maxSize(10240)
                        // Kompresi server-side lewat ProdukImageService (600px,
                        // WebP q70) — sama seperti upload foto produk via app
                        // mitra, supaya path Filament admin tidak beda hasil.
                        // Path final ditentukan closure ini (bukan directory()).
                        ->saveUploadedFileUsing(
                            fn (TemporaryUploadedFile $file): string => app(ProdukImageService::class)
                                ->store($file, pathPrefix: 'jastip/toko')
                        )
                        ->helperText('Max 10 MB. Rasio 16:9 disarankan. Otomatis dikompres ke WebP.')
                        ->columnSpanFull(),

                    Forms\Components\FileUpload::make('foto_cover')
                        ->label('Foto Cover/Background Toko')
                        ->image()
                        ->imageResizeMode('cover')
                        ->imageCropAspectRatio('16:9')
                        ->maxSize(10240)
                        ->saveUploadedFileUsing(
                            fn (TemporaryUploadedFile $file): string => app(ProdukImageService::class)
                                ->store($file, pathPrefix: 'jastip/toko')
                        )
                        ->helperText('Max 10 MB. Rasio 16:9 disarankan. Otomatis dikompres ke WebP. Mitra juga bisa ganti sendiri dari app.')
                        ->columnSpanFull(),
                ]),

            Forms\Components\Section::make('Tarif & Ongkir')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('tarif_per_km')
                        ->label('Tarif per KM')
                        ->numeric()
                        ->prefix('Rp')
                        ->nullable()
                        ->minValue(0)
                        ->step(500)
                        ->helperText('Kosongkan kalau ongkir diurus di luar app / flat rate.'),
                ]),

            Forms\Components\Section::make('Jam Operasional')
                ->columns(2)
                ->schema([
                    Forms\Components\TimePicker::make('jam_buka')
                        ->label('Jam Buka')
                        ->seconds(false)
                        ->nullable(),

                    Forms\Components\TimePicker::make('jam_tutup')
                        ->label('Jam Tutup')
                        ->seconds(false)
                        ->nullable()
                        ->helperText('Kosongkan salah satu/keduanya kalau toko buka 24 jam atau belum ada jadwal tetap. Berlaku sama setiap hari.'),
                ]),

            Forms\Components\Section::make('Lokasi')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('alamat')
                        ->label('Alamat')
                        ->maxLength(255)
                        ->columnSpanFull()
                        // Guard riwayat bug: field ini pernah kejadian kesimpan
                        // string koordinat mentah ("-8.16, 113.46") — sekali
                        // masuk, tampil apa adanya ke pelanggan (Detail Toko
                        // render `toko.alamat` tanpa proses). Tolak pola itu
                        // di sini supaya tidak terulang lewat isi manual admin.
                        ->rule('not_regex:/^-?\d{1,3}\.\d+,\s*-?\d{1,3}\.\d+$/')
                        ->validationMessages([
                            'not_regex' => 'Alamat tidak boleh berupa koordinat mentah (mis. "-8.16, 113.46") — isi alamat readable.',
                        ]),

                    Forms\Components\TextInput::make('lat')
                        ->label('Latitude')
                        ->numeric()
                        ->step(0.0000001)
                        ->minValue(-90)
                        ->maxValue(90),

                    Forms\Components\TextInput::make('lng')
                        ->label('Longitude')
                        ->numeric()
                        ->step(0.0000001)
                        ->minValue(-180)
                        ->maxValue(180),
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
                    ->defaultImageUrl(fn () => null)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('nama_toko')
                    ->label('Nama Toko')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('zasha.nama')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('produks_count')
                    ->label('Produk')
                    ->counts('produks')
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_aktif')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_aktif')
                    ->label('Status Aktif'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                Action::make('salin_lokasi_mitra')
                    ->label('Ambil lokasi dari mitra')
                    ->icon('heroicon-o-map-pin')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Ambil lokasi dari mitra?')
                    ->modalDescription('Hanya mengisi lat/lng/alamat yang masih KOSONG. Field yang sudah terisi tidak akan ditimpa.')
                    ->visible(fn (JastipToko $record): bool =>
                        $record->lat === null || $record->lng === null
                    )
                    ->action(function (JastipToko $toko): void {
                        // Sumber lokasi: zasha_alamats via alamatDefault (bukan zashas.lokasi_lat/lng)
                        $zasha = $toko->zasha()->select('id')->with(
                            'alamatDefault:id,zasha_id,lokasi_lat,lokasi_lng,alamat'
                        )->first();

                        if (! $zasha) {
                            Notification::make()
                                ->title('Mitra tidak ditemukan.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $alamatDefault = $zasha->alamatDefault;

                        if (! $alamatDefault) {
                            Notification::make()
                                ->title('Mitra belum punya alamat default — tidak ada lokasi yang bisa disalin.')
                                ->warning()
                                ->send();
                            return;
                        }

                        $update = [];
                        if ($toko->lat === null && $alamatDefault->lokasi_lat !== null) {
                            $update['lat'] = (float) $alamatDefault->lokasi_lat;
                        }
                        if ($toko->lng === null && $alamatDefault->lokasi_lng !== null) {
                            $update['lng'] = (float) $alamatDefault->lokasi_lng;
                        }
                        if (empty($toko->alamat) && ! empty($alamatDefault->alamat)) {
                            $update['alamat'] = $alamatDefault->alamat;
                        }

                        if (empty($update)) {
                            Notification::make()
                                ->title('Tidak ada yang perlu diisi — toko sudah punya lokasi.')
                                ->warning()
                                ->send();
                            return;
                        }

                        $toko->update($update);

                        Notification::make()
                            ->title('Lokasi mitra berhasil disalin ke toko.')
                            ->success()
                            ->send();
                    }),

                Action::make('salin_produk')
                    ->label('Salin Produk ke Toko Lain')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->visible(fn (JastipToko $record): bool => $record->produks()->exists())
                    ->form([
                        Forms\Components\Select::make('target_toko_id')
                            ->label('Toko Tujuan')
                            ->options(fn (JastipToko $record) => JastipToko::query()
                                ->where('id', '!=', $record->id)
                                ->with('zasha:id,nama')
                                ->get()
                                ->mapWithKeys(fn (JastipToko $t) => [
                                    $t->id => $t->nama_toko . ' (' . ($t->zasha->nama ?? 'mitra tidak diketahui') . ')',
                                ]))
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('default_stok')
                            ->label('Stok produk hasil salinan')
                            ->helperText('Stok ASLI tidak ikut disalin (fisik barangnya beda toko) — semua produk hasil salinan mulai dari angka ini.')
                            ->numeric()
                            ->minValue(0)
                            ->default(10)
                            ->required(),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Salin semua produk ke toko lain?')
                    ->modalDescription('Semua produk toko ini (harga, deskripsi, foto, varian) disalin jadi produk BARU di toko tujuan. Stok di-reset ke nilai default, bukan ikut stok asli. Foto disalin sebagai file baru (tidak berbagi file dengan toko asal) — hapus/ganti foto di satu toko tidak akan memengaruhi toko lain. Tag "warung fisik" (pickup point) TIDAK ikut disalin karena warung itu belum tentu terhubung ke toko tujuan — atur manual kalau perlu.')
                    ->action(function (JastipToko $record, array $data): void {
                        $target = JastipToko::find($data['target_toko_id']);
                        if ($target === null) {
                            Notification::make()->title('Toko tujuan tidak ditemukan.')->danger()->send();

                            return;
                        }

                        $disk = Storage::disk('public');
                        $copyFile = function (?string $path) use ($disk): ?string {
                            if ($path === null || $path === '' || ! $disk->exists($path)) {
                                return null;
                            }
                            $ext = pathinfo($path, PATHINFO_EXTENSION);
                            $newPath = pathinfo($path, PATHINFO_DIRNAME) . '/' . Str::uuid()->toString() . ($ext ? '.' . $ext : '');
                            $disk->copy($path, $newPath);

                            return $newPath;
                        };

                        $sumberProduks = $record->produks()->with('varianGroups.varians', 'fotos')->get();
                        $disalin = 0;

                        DB::transaction(function () use ($sumberProduks, $target, $data, $copyFile, &$disalin) {
                            foreach ($sumberProduks as $sumber) {
                                $baru = $sumber->replicate();
                                $baru->toko_id = $target->id;
                                $baru->warung_id = null; // pickup point beda toko, jangan diwariskan
                                $baru->stok = (int) $data['default_stok'];
                                $baru->terjual = 0;
                                $baru->foto = $copyFile($sumber->foto);
                                $baru->save();

                                foreach ($sumber->fotos as $fotoLama) {
                                    $baru->fotos()->create([
                                        'path'   => $copyFile($fotoLama->path),
                                        'urutan' => $fotoLama->urutan,
                                    ]);
                                }

                                foreach ($sumber->varianGroups as $groupLama) {
                                    $groupBaru = $baru->varianGroups()->create([
                                        'nama'       => $groupLama->nama,
                                        'wajib'      => $groupLama->wajib,
                                        'maks_pilih' => $groupLama->maks_pilih,
                                        'tipe_harga' => $groupLama->tipe_harga,
                                        'urutan'     => $groupLama->urutan,
                                    ]);

                                    foreach ($groupLama->varians as $varianLama) {
                                        $groupBaru->varians()->create([
                                            'nama'         => $varianLama->nama,
                                            'harga'        => $varianLama->harga,
                                            'tambah_harga' => $varianLama->tambah_harga,
                                            'foto'         => $copyFile($varianLama->foto),
                                            'subopsi'      => $varianLama->subopsi,
                                            'urutan'       => $varianLama->urutan,
                                        ]);
                                    }
                                }

                                $disalin++;
                            }
                        });

                        Notification::make()
                            ->title("{$disalin} produk berhasil disalin ke {$target->nama_toko}.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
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

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListJastipTokos::route('/'),
            'create' => Pages\CreateJastipToko::route('/create'),
            'edit'   => Pages\EditJastipToko::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama_toko'];
    }
}
