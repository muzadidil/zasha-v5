<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\PelangganResource\Pages;
use App\Http\Requests\Pelanggan\StorePelangganRequest;
use App\Http\Requests\Pelanggan\UpdatePelangganRequest;
use App\Models\Pelanggan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;

/**
 * Filament Resource untuk entitas Pelanggan.
 *
 * Panel: muzadidil
 * Lokasi menu: grup "Pengguna"
 *
 * Catatan: Filament tidak meng-instansiasi FormRequest pada panel admin,
 * jadi aturan validasi diterjemahkan ke level field. Class FormRequest
 * (Store/Update) tetap dipakai sebagai single-source-of-truth dan dapat
 * dipanggil dari API/non-admin controller di fase berikutnya.
 */
class PelangganResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_pelanggans';

    protected static ?string $model = Pelanggan::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Pengguna';

    protected static ?string $modelLabel = 'Pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static ?int $navigationSort = 10;

    /**
     * Form create/edit Pelanggan.
     *
     * Aturan validasi inline disinkronkan dengan StorePelangganRequest /
     * UpdatePelangganRequest agar konsisten dengan rule API publik.
     */
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas Pelanggan')
                ->description('Data dasar pelanggan untuk autentikasi & kontak.')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->required()
                        ->maxLength(120),

                    Forms\Components\TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->maxLength(160)
                        ->unique(ignoreRecord: true),

                    Forms\Components\TextInput::make('hp')
                        ->label('Nomor HP')
                        ->tel()
                        ->required()
                        ->maxLength(20)
                        ->rule('regex:/^[0-9+\-\s]{8,20}$/')
                        ->unique(ignoreRecord: true),

                    Forms\Components\TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->minLength(8)
                        ->maxLength(60)
                        // Wajib hanya saat create. Saat edit, kosong = tidak diubah.
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state)),
                ]),

            Forms\Components\Section::make('Tier & Status')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('tier')
                        ->options([
                            1 => 'Tier 1 — Standar (tanpa KTP)',
                            2 => 'Tier 2 — Wajib KTP+SIM+SKCK+Foto Rumah',
                        ])
                        ->default(1)
                        ->required()
                        ->live(),

                    Forms\Components\Select::make('status')
                        ->options([
                            'active'    => 'Aktif',
                            'suspended' => 'Disuspend',
                        ])
                        ->default('active')
                        ->required(),
                ]),

            Forms\Components\Section::make('Verifikasi KTP (Tier 2)')
                ->description('Diperlukan saat tier = 2.')
                ->columns(2)
                // Hanya tampil bila tier 2 dipilih
                ->visible(fn (Forms\Get $get): bool => (int) $get('tier') === 2)
                ->schema([
                    Forms\Components\TextInput::make('ktp_nik')
                        ->label('NIK KTP')
                        ->required(fn (Forms\Get $get): bool => (int) $get('tier') === 2)
                        ->rule('digits:16')
                        ->unique(ignoreRecord: true)
                        ->maxLength(16),

                    Forms\Components\FileUpload::make('ktp_foto')
                        ->label('Foto KTP')
                        ->image()
                        ->maxSize(4096)
                        ->directory('pelanggan/ktp'),

                    Forms\Components\FileUpload::make('sim_foto')
                        ->label('Foto SIM')
                        ->image()
                        ->maxSize(4096)
                        ->directory('pelanggan/sim'),

                    Forms\Components\FileUpload::make('skck_foto')
                        ->label('Foto SKCK')
                        ->image()
                        ->maxSize(4096)
                        ->directory('pelanggan/skck'),

                    Forms\Components\FileUpload::make('foto_rumah')
                        ->label('Foto Rumah')
                        ->image()
                        ->maxSize(4096)
                        ->directory('pelanggan/rumah')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * Daftar (list) Pelanggan dengan kolom, filter, dan search.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('hp')
                    ->label('Nomor HP')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\BadgeColumn::make('tier')
                    ->label('Tier')
                    ->colors([
                        'gray'    => 1,
                        'success' => 2,
                    ])
                    ->formatStateUsing(fn (int $state): string => 'Tier '.$state)
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'danger'  => 'suspended',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('tier')
                    ->options([
                        1 => 'Tier 1 — Standar',
                        2 => 'Tier 2 — Verifikasi Penuh',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active'    => 'Aktif',
                        'suspended' => 'Disuspend',
                    ]),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                // Hapus harus dikonfirmasi (default Filament: modal confirm)
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Pelanggan?')
                    ->modalDescription('Data akan masuk ke arsip (soft delete) dan dapat dipulihkan.')
                    ->modalSubmitActionLabel('Ya, hapus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->requiresConfirmation(),
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->requiresConfirmation(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Sertakan record yang sudah di-soft-delete dalam query default
     * (kombinasikan dengan TrashedFilter agar admin bisa pilih state).
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPelanggans::route('/'),
            'create' => Pages\CreatePelanggan::route('/create'),
            'edit'   => Pages\EditPelanggan::route('/{record}/edit'),
        ];
    }
}
