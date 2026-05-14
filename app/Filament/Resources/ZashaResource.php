<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ZashaResource\Pages;
use App\Models\Zasha;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Filament Resource: Zasha (penyedia jasa).
 *
 * Panel: muzadidil → grup "Pengguna"
 *
 * Catatan keuangan:
 * - Welcome bonus Rp 25.000 di-deposit ke wallet HANYA via custom action
 *   "Approve Verifikasi" (jangan diatur manual di form).
 * - Saldo di-kolom-tabel di-read langsung dari trait HasWalletFloat.
 */
class ZashaResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_zashas';

    protected static ?string $model = Zasha::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Pengguna';

    protected static ?string $modelLabel = 'Zasha';

    protected static ?string $pluralModelLabel = 'Zasha';

    protected static ?int $navigationSort = 20;

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            /* Section 1: Identitas Dasar -------------------------------------*/
            Forms\Components\Section::make('Identitas Dasar')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->required()
                        ->maxLength(100),

                    Forms\Components\TextInput::make('email')
                        ->email()
                        ->required()
                        ->maxLength(160)
                        ->unique(ignoreRecord: true),

                    Forms\Components\TextInput::make('hp')
                        ->label('Nomor HP')
                        ->tel()
                        ->required()
                        ->prefix('+62')
                        ->minLength(10)
                        ->maxLength(15)
                        ->rule('regex:/^[0-9]+$/')
                        ->unique(ignoreRecord: true),

                    Forms\Components\TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->minLength(8)
                        ->maxLength(60)
                        ->required(fn (string $operation): bool => $operation === 'create')
                        // Saat edit dengan field kosong → jangan overwrite password lama
                        ->dehydrated(fn (?string $state): bool => filled($state)),
                ]),

            /* Section 2: Verifikasi KTP --------------------------------------*/
            Forms\Components\Section::make('Verifikasi KTP')
                ->description('KTP + selfie WAJIB untuk semua Zasha (anti-fraud 3 layer).')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('ktp_nik')
                        ->label('NIK KTP')
                        ->required()
                        ->minLength(16)
                        ->maxLength(16)
                        ->rule('regex:/^[0-9]{16}$/')
                        ->unique(ignoreRecord: true)
                        ->helperText('Tepat 16 digit angka, unik nasional.'),

                    Forms\Components\TextInput::make('device_fingerprint')
                        ->label('Device Fingerprint')
                        ->readOnly()
                        ->placeholder('Diisi otomatis oleh client (FingerprintJS)')
                        ->maxLength(255),

                    SpatieMediaLibraryFileUpload::make('ktp_foto')
                        ->label('Foto KTP')
                        ->collection('ktp')
                        ->image()
                        ->imageEditor()
                        ->maxSize(4096)
                        ->required(fn (string $operation): bool => $operation === 'create'),

                    SpatieMediaLibraryFileUpload::make('selfie_foto')
                        ->label('Selfie Pegang KTP')
                        ->collection('selfie')
                        ->image()
                        ->imageEditor()
                        ->maxSize(4096)
                        ->required(fn (string $operation): bool => $operation === 'create'),
                ]),

            /* Section 3: Status & Bonus --------------------------------------*/
            Forms\Components\Section::make('Status & Bonus')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            'pending'     => 'Pending — Menunggu verifikasi',
                            'active'      => 'Active — Sudah diverifikasi',
                            'suspended'   => 'Suspended — Dibekukan sementara',
                            'blacklisted' => 'Blacklisted — Ditolak permanen',
                        ])
                        ->default('pending')
                        ->required()
                        ->live(),

                    Forms\Components\Toggle::make('bonus_aktif')
                        ->label('Bonus Aktif')
                        ->helperText('Diatur otomatis oleh action "Approve Verifikasi".')
                        ->live(),

                    Forms\Components\DateTimePicker::make('bonus_expired_at')
                        ->label('Bonus Expired At')
                        ->seconds(false)
                        ->visible(fn (Forms\Get $get): bool => (bool) $get('bonus_aktif')),

                    Forms\Components\Textarea::make('suspended_reason')
                        ->label('Alasan Suspend')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull()
                        ->visible(fn (Forms\Get $get): bool => $get('status') === 'suspended'),

                    Forms\Components\DateTimePicker::make('verified_at')
                        ->label('Verified At')
                        ->seconds(false)
                        ->disabled()
                        ->dehydrated(false),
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

                Tables\Columns\TextColumn::make('ktp_nik')
                    ->label('NIK')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                // Saldo dari wallet (HasWalletFloat) — diformat Rupiah
                Tables\Columns\TextColumn::make('balanceFloat')
                    ->label('Saldo')
                    ->money('IDR', divideBy: 1)
                    ->state(fn (Zasha $record): float => (float) $record->balanceFloat)
                    ->alignRight(),

                Tables\Columns\TextColumn::make('rating_avg')
                    ->label('Rating')
                    ->badge()
                    ->color(fn (Zasha $record): string => $record->getRatingBadgeColor())
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2).' ★')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'gray'    => 'pending',
                        'success' => 'active',
                        'warning' => 'suspended',
                        'danger'  => 'blacklisted',
                    ])
                    ->sortable(),

                Tables\Columns\IconColumn::make('bonus_aktif')
                    ->label('Bonus')
                    ->boolean()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending'     => 'Pending',
                        'active'      => 'Active',
                        'suspended'   => 'Suspended',
                        'blacklisted' => 'Blacklisted',
                    ]),

                Tables\Filters\TernaryFilter::make('bonus_aktif')
                    ->label('Bonus Aktif'),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                /* --- Custom action: Approve Verifikasi ----------------------*/
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Zasha $record): bool => $record->isPending())
                    ->requiresConfirmation()
                    ->modalHeading('Approve Verifikasi Zasha?')
                    ->modalDescription('Akan mengaktifkan akun + deposit welcome bonus Rp 25.000 (expired 30 hari).')
                    ->action(fn (Zasha $record) => static::approveZasha($record)),

                /* --- Custom action: Reject ----------------------------------*/
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Zasha $record): bool => $record->isPending())
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Tolak & Blacklist Zasha?')
                    ->modalDescription('NIK akan di-blacklist permanen (tidak bisa daftar ulang).')
                    ->action(fn (Zasha $record, array $data) => static::rejectZasha($record, $data['reason'])),

                /* --- Custom action: Suspend ---------------------------------*/
                Tables\Actions\Action::make('suspend')
                    ->label('Suspend')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->visible(fn (Zasha $record): bool => $record->isActive())
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Suspend')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Suspend Zasha?')
                    ->action(fn (Zasha $record, array $data) => static::suspendZasha($record, $data['reason'])),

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

    /* =========================================================================
     | Custom Action Handlers
     | =======================================================================*/

    /**
     * Approve verifikasi Zasha:
     *  1) status → active, verified_at + verified_by terisi
     *  2) deposit welcome bonus Rp 25.000 ke wallet
     *  3) bonus_aktif = true, bonus_expired_at = +30 hari
     */
    protected static function approveZasha(Zasha $record): void
    {
        $record->forceFill([
            'status'           => 'active',
            'verified_at'      => now(),
            'verified_by'      => Auth::id(),
            'bonus_aktif'      => true,
            'bonus_expired_at' => now()->addDays(Zasha::WELCOME_BONUS_TTL_DAYS),
        ])->save();

        // Deposit welcome bonus (Rupiah natural via HasWalletFloat)
        $record->depositFloat(Zasha::WELCOME_BONUS_AMOUNT, [
            'type'        => 'welcome_bonus',
            'description' => 'Welcome bonus Rp '.number_format(Zasha::WELCOME_BONUS_AMOUNT, 0, ',', '.'),
            'verified_by' => Auth::id(),
        ]);

        Notification::make()
            ->title('Zasha disetujui')
            ->body('Welcome bonus Rp 25.000 telah di-deposit ke wallet.')
            ->success()
            ->send();
    }

    /**
     * Tolak Zasha — set status blacklisted + simpan alasan.
     * NIK otomatis "blacklisted" karena unique constraint di DB.
     */
    protected static function rejectZasha(Zasha $record, string $reason): void
    {
        $record->forceFill([
            'status'           => 'blacklisted',
            'suspended_reason' => $reason,
            'suspended_at'     => now(),
        ])->save();

        Notification::make()
            ->title('Zasha ditolak & di-blacklist')
            ->warning()
            ->send();
    }

    /**
     * Suspend Zasha aktif (sementara, bisa di-unsuspend lewat edit).
     */
    protected static function suspendZasha(Zasha $record, string $reason): void
    {
        $record->forceFill([
            'status'           => 'suspended',
            'suspended_reason' => $reason,
            'suspended_at'     => now(),
        ])->save();

        Notification::make()
            ->title('Zasha disuspend')
            ->warning()
            ->send();
    }

    /* =========================================================================
     | Eloquent / Pages
     | =======================================================================*/

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListZashas::route('/'),
            'create' => Pages\CreateZasha::route('/create'),
            'view'   => Pages\ViewZasha::route('/{record}'),
            'edit'   => Pages\EditZasha::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama', 'email', 'hp', 'ktp_nik'];
    }
}
