<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\AnnouncementResource\Pages;
use App\Models\Announcement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: Pengumuman (Info Popup Broadcast).
 *
 * Panel: muzadidil → grup "Konten"
 *
 * Admin posting judul+deskripsi+target → setelah SIMPAN, langsung
 * broadcast FCM push ke pelanggan/mitra/keduanya (lihat
 * `Pages\CreateAnnouncement::afterCreate()`). App yang terima notif dengan
 * `data.type == announcement` tampilkan sebagai popup dialog (bukan
 * navigasi), lihat `FcmService` di zasha-mobile & zasha-mitra.
 *
 * Cuma Create + List — TIDAK ada Edit (pengumuman sudah terkirim, ubah
 * konten sesudahnya tidak masuk akal) dan TIDAK ada Delete dari sini
 * (riwayat kirim tetap kepakai buat referensi kapan & ke siapa).
 */
class AnnouncementResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_announcements';

    protected static ?string $model = Announcement::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Konten';

    protected static ?string $modelLabel = 'Pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Pengumuman')
                ->schema([
                    Forms\Components\TextInput::make('judul')
                        ->label('Judul')
                        ->required()
                        ->maxLength(200)
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('deskripsi')
                        ->label('Deskripsi')
                        ->required()
                        ->rows(5)
                        ->maxLength(2000)
                        ->columnSpanFull(),

                    Forms\Components\Select::make('target')
                        ->label('Kirim ke')
                        ->required()
                        ->options([
                            'pelanggan' => 'Pelanggan',
                            'mitra'     => 'Mitra',
                            'semua'     => 'Semua (Pelanggan + Mitra)',
                        ])
                        ->default('semua')
                        ->native(false)
                        ->helperText('Push notification terkirim OTOMATIS begitu disimpan — tidak bisa dibatalkan.')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('judul')
                    ->label('Judul')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('target')
                    ->label('Target')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pelanggan' => 'Pelanggan',
                        'mitra'     => 'Mitra',
                        'semua'     => 'Semua',
                        default     => ucfirst($state),
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pelanggan' => 'info',
                        'mitra'     => 'warning',
                        'semua'     => 'success',
                        default     => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'view'   => Pages\ViewAnnouncement::route('/{record}'),
        ];
    }
}
