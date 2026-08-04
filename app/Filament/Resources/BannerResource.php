<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: Banner Carousel Beranda.
 *
 * Panel: muzadidil → grup "Konten"
 *
 * Menggantikan _JastipBanner yang sebelumnya hardcode teks/warna di
 * Flutter (keputusan Muzadidil 4 Agustus 2026). Tiap banner = 1 gambar
 * UTUH (ilustrasi + teks + badge sudah jadi satu file, didesain admin di
 * luar app mis. pakai GPT/Canva) — admin upload di sini, app pelanggan
 * baca lewat GET /v1/banners (public, BannerApiController), tampil
 * sebagai carousel auto-slide di beranda.
 */
class BannerResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_banners';

    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Konten';

    protected static ?string $modelLabel = 'Banner';

    protected static ?string $pluralModelLabel = 'Banner Beranda';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Banner')
                ->schema([
                    Forms\Components\FileUpload::make('gambar')
                        ->label('Gambar Banner')
                        ->image()
                        ->disk('public')
                        ->directory('banners')
                        ->visibility('public')
                        ->imageEditor()
                        ->maxSize(4096)
                        ->required()
                        ->helperText('Gambar UTUH — ilustrasi, judul, subjudul, badge fitur sudah jadi satu file. Rasio disarankan sama seperti banner "Jastip Makanan dan Barang" existing (lebar : tinggi ≈ 16:6).')
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('target_route')
                        ->label('Tujuan Saat Diketuk')
                        ->maxLength(200)
                        ->placeholder('/jastip')
                        ->helperText('Path di app Flutter, mis. "/jastip" atau "/category-picker". Kosongkan kalau banner cuma informasi (tidak bisa diketuk).'),

                    Forms\Components\TextInput::make('urutan')
                        ->label('Urutan')
                        ->numeric()
                        ->default(0)
                        ->required()
                        ->helperText('Angka kecil tampil lebih dulu di carousel.'),

                    Forms\Components\Toggle::make('is_aktif')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Nonaktifkan untuk sembunyikan dari beranda tanpa menghapus datanya.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('gambar')
                    ->label('Preview')
                    ->disk('public')
                    ->height(60),

                Tables\Columns\TextColumn::make('target_route')
                    ->label('Tujuan')
                    ->placeholder('— (info saja)')
                    ->limit(40),

                Tables\Columns\TextColumn::make('urutan')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_aktif')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('urutan')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_aktif')
                    ->label('Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
            'edit'   => Pages\EditBanner::route('/{record}/edit'),
        ];
    }
}
