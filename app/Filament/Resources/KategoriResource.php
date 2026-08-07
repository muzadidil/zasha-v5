<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\KategoriResource\Pages;
use App\Models\Kategori;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

/**
 * Filament Resource: Kategori (master).
 *
 * Panel: muzadidil → grup "Master Data"
 *
 * Admin bisa toggle is_active untuk soft-disable kategori tanpa hapus,
 * agar histori order yang sudah pakai kategori itu tetap rapi.
 */
class KategoriResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_kategoris';

    protected static ?string $model = Kategori::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Kategori';

    protected static ?string $pluralModelLabel = 'Kategori';

    protected static ?int $navigationSort = 50;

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
                        ->helperText('Huruf kecil, angka, underscore. Auto-fill dari nama.'),

                    Forms\Components\Textarea::make('deskripsi')
                        ->maxLength(255)
                        ->rows(2)
                        ->columnSpanFull(),

                    SpatieMediaLibraryFileUpload::make('icon_image')
                        ->label('Icon Gambar')
                        ->collection('icon')
                        ->image()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1'])
                        ->maxSize(2048)
                        ->helperText('Opsional. Kalau diupload, gambar ini dipakai di board & dashboard (otomatis dikonversi ke WebP 128×128). Kosong = fallback ke Heroicon/emoji di bawah.')
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('icon')
                        ->maxLength(80)
                        ->placeholder('heroicon-o-shopping-bag')
                        ->helperText('Fallback kalau tidak ada gambar. Heroicons name (e.g. heroicon-o-bolt) atau emoji (e.g. ⚡). Kosong = fallback cube.'),

                    Forms\Components\TextInput::make('urutan')
                        ->numeric()
                        ->default(100)
                        ->minValue(0)
                        ->maxValue(9999)
                        ->helperText('Urutan tampil dropdown. Kecil = lebih atas.'),

                    Forms\Components\TextInput::make('harga_minimum')
                        ->label('Harga Minimum (Bidding)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(10000)
                        ->minValue(fn (Get $get): int => in_array($get('tipe_lokasi'), [Kategori::TIPE_LOKASI_JASTIP, Kategori::TIPE_LOKASI_KURIR], true) ? 0 : 10000)
                        ->maxValue(10_000_000)
                        ->required()
                        ->helperText(fn (Get $get): string => in_array($get('tipe_lokasi'), [Kategori::TIPE_LOKASI_JASTIP, Kategori::TIPE_LOKASI_KURIR], true)
                            ? 'Jastip/Kurir tidak punya minimum (model inDrive — pasar yang menentukan). Boleh Rp 0.'
                            : 'Harga ajuan pelanggan minimum untuk kategori ini (Bidding Tahap A). Default Rp 10.000.'),
                ]),

            Forms\Components\Section::make('Flag')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('radius_notifikasi_km')
                        ->label('Radius Notifikasi')
                        ->options([
                            1  => '1 km',
                            3  => '3 km',
                            10 => '10 km',
                        ])
                        ->placeholder('Tanpa batas (WFH)')
                        ->helperText('NULL = notifikasi ke semua mitra aktif kategori ini tanpa batas jarak'),

                    Forms\Components\Select::make('timeout_menit')
                        ->label('Timeout Order')
                        ->options([
                            60   => '1 Jam',
                            240  => '4 Jam',
                            480  => '8 Jam',
                            1380 => '23 Jam',
                        ])
                        ->placeholder('1 Menit (Default)')
                        ->helperText('NULL = pakai default 1 menit. Timeout dihitung dari created_at order.'),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Nonaktifkan tanpa hapus agar histori order tetap rapi.'),

                    Forms\Components\Toggle::make('is_sensitif')
                        ->label('Kategori Sensitif')
                        ->default(false)
                        ->helperText('Order kategori ini masuk admin review (moderation_status=review).'),
                ]),

            Forms\Components\Section::make('Tipe Lokasi 3-Titik (Ojek/Jastip/Kurir)')
                ->description('Kategori BARU pakai ini (bukan "Butuh Alamat Pickup" legacy di bawah). Tiap tipe punya tabel detail sendiri di database — lihat docs/rencana/refactor-3-titik-jastip-ojek.md.')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('tipe_lokasi')
                        ->label('Tipe Lokasi')
                        ->options(\App\Models\Kategori::TIPE_LOKASI_OPTIONS)
                        ->native(false)
                        ->placeholder('Kategori biasa (1 titik / legacy)')
                        ->live()
                        ->helperText('Ojek: jemput penumpang + tujuan. Jastip: jemput barang (toko) + antar pelanggan. Kurir: jemput barang (pengirim) + antar (penerima). Semua 3 tipe = driver live tracking otomatis.'),
                ]),

            Forms\Components\Section::make('Pengiriman & Estimasi (Legacy 2-Titik)')
                ->description('HANYA untuk kategori lama yang belum dimigrasi ke Tipe Lokasi di atas. Kategori baru: JANGAN pakai toggle ini, pakai Tipe Lokasi.')
                ->columns(2)
                ->schema([
                    Forms\Components\Toggle::make('butuh_alamat_pickup')
                        ->label('Butuh Alamat Pickup (Legacy)')
                        ->default(false)
                        ->live()
                        ->helperText('Order kategori ini wajib isi 2 titik lokasi: alamat_pickup (jemput/beli) + alamat utama (tujuan/antar). Dipakai jastip, kurir, DAN ojek — untuk ojek: alamat_pickup = titik jemput penumpang, alamat utama = tujuan.'),

                    Forms\Components\TextInput::make('label_alamat_pickup')
                        ->label('Label Titik A (Pickup)')
                        ->maxLength(50)
                        ->placeholder('Alamat Pickup')
                        ->helperText('Contoh ojek: "Jemput Saya Di". Kosongkan = pakai default jastip.')
                        ->visible(fn (Get $get): bool => (bool) $get('butuh_alamat_pickup')),

                    Forms\Components\TextInput::make('label_alamat_tujuan')
                        ->label('Label Titik B (Tujuan)')
                        ->maxLength(50)
                        ->placeholder('Alamat Tujuan')
                        ->helperText('Contoh ojek: "Antar Ke". Kosongkan = pakai default jastip.')
                        ->visible(fn (Get $get): bool => (bool) $get('butuh_alamat_pickup')),

                    Forms\Components\Toggle::make('estimasi_harga_aktif')
                        ->label('Aktifkan Estimasi Harga per KM')
                        ->default(false)
                        ->live()
                        ->helperText('Hitung estimasi harga otomatis dari jarak × tarif per km.'),

                    Forms\Components\TextInput::make('tarif_per_km')
                        ->label('Tarif per KM')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0)
                        ->minValue(0)
                        ->maxValue(100_000)
                        ->helperText('Tarif dalam rupiah per km. Dipakai saat estimasi aktif.')
                        ->visible(fn (Get $get): bool => (bool) $get('estimasi_harga_aktif')),
                ]),

            Forms\Components\Section::make('Template Rincian Harga')
                ->description('Isi varian & item rincian di tab bawah (setelah kategori disimpan). Kategori tanpa template → form order manual seperti biasa.')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('label_varian')
                        ->label('Label Dropdown Varian')
                        ->maxLength(50)
                        ->placeholder('Jenis Mobil')
                        ->helperText('Judul dropdown di form order. Kosongkan kalau kategori tidak pakai varian.'),

                    Forms\Components\Toggle::make('butuh_jadwal')
                        ->label('Butuh Jadwal Acara')
                        ->default(false)
                        ->helperText('Form order menampilkan field tanggal & jam pelaksanaan (travel/charter).'),

                    Forms\Components\Toggle::make('boleh_tawar_bawah')
                        ->label('Boleh Tawar di Bawah Harga Template')
                        ->default(false)
                        ->helperText('ON: tombol minus aktif, pelanggan boleh turun di bawah harga item (harga template = patokan pasaran, mis. charter). OFF: harga item terkunci sebagai minimum, hanya bisa naik (anti tawar ngawur, mis. kuli).'),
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
                        // Heroicon: coba render SVG, fallback kalau nama tidak valid.
                        if (str_starts_with($state, 'heroicon-')) {
                            try {
                                return (string) svg($state, 'w-5 h-5 inline');
                            } catch (\Throwable) {
                                return '📦';
                            }
                        }
                        // Emoji / teks biasa → tampil apa adanya (escaped).
                        return e($state);
                    })
                    ->html()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->copyable()
                    ->color('gray')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_sensitif')
                    ->label('Sensitif')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('warning'),

                Tables\Columns\TextColumn::make('harga_minimum')
                    ->label('Harga Min')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Total Order')
                    ->counts('orders')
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
                Tables\Filters\TernaryFilter::make('is_sensitif'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus kategori?')
                    ->modalDescription('Order yang pakai kategori ini akan kehilangan FK (kategori_id jadi null). String snapshot nama tetap aman.'),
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
        return [
            KategoriResource\RelationManagers\RincianVariansRelationManager::class,
            KategoriResource\RelationManagers\RincianItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListKategoris::route('/'),
            'create' => Pages\CreateKategori::route('/create'),
            'edit'   => Pages\EditKategori::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama', 'slug'];
    }
}
