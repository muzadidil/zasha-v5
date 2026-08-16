<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ZashaResource\Pages;
use App\Filament\Resources\ZashaResource\RelationManagers\DownlinesRelationManager;
use App\Events\NotifikasiBaruZasha;
use App\Models\Zasha;
use App\Services\AdminWalletService;
use App\Services\FcmService;
use Filament\Forms;
use Filament\Forms\Components\CheckboxList;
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
 * - Saldo di-kolom-tabel di-read dari walletKomisi()/walletUtama() (multi-wallet).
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

            /* Section 3: Kategori yang Dikuasai ---------------------------------*/
            Forms\Components\Section::make('Kategori yang Dikuasai')
                ->schema([
                    Forms\Components\Select::make('golongan')
                        ->label('Golongan Mitra')
                        ->options(Zasha::GOLONGAN_OPTIONS)
                        ->default(Zasha::GOLONGAN_UMUM)
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Forms\Set $set) {
                            // Ganti golongan → checklist kategori direset. Opsi
                            // untuk golongan lama (mis. kategori jastip saat
                            // baru pindah ke umum) tidak lagi muncul di bawah,
                            // jadi centangannya WAJIB dikosongkan — kalau
                            // dibiarkan, pivot kategori_zasha tetap simpan ID
                            // kategori yang sudah tidak sesuai golongan
                            // (checklist-nya sendiri tidak menampilkannya lagi,
                            // tapi data lama tetap nyangkut kalau tidak direset).
                            $set('kategoris', []);
                        })
                        ->helperText('Menentukan nav/papan di app mitra DAN kategori mana yang boleh dipilih di bawah — Umum (kategori 1-titik seperti Tukang Bangunan) atau Jastip (Ojek/Travel/Charter/Toko, kategori 2-titik). 1 mitra = 1 golongan, tidak bisa campur.'),

                    CheckboxList::make('kategoris')
                        ->label('Kategori yang Dikuasai')
                        // BUKAN ->relationship() lagi — opsi HARUS terbatas
                        // sesuai golongan (butuh_alamat_pickup = penanda
                        // kategori jastip/2-titik, disepakati sebelumnya
                        // sebagai satu-satunya sumber kebenaran). relationship()
                        // bawaan Filament selalu tampilkan SEMUA kategori tanpa
                        // filter, itu penyebab celah "mitra jastip masih bisa
                        // dicentang kategori umum" yang mau ditutup di sini.
                        ->options(function (Forms\Get $get) {
                            $isJastip = $get('golongan') === Zasha::GOLONGAN_JASTIP;
                            return \App\Models\Kategori::query()
                                ->where('butuh_alamat_pickup', $isJastip)
                                ->orderBy('nama')
                                ->pluck('nama', 'id');
                        })
                        ->columns(2)
                        ->helperText('Cuma menampilkan kategori yang sesuai Golongan Mitra di atas — ganti golongan dulu kalau kategori yang dicari tidak muncul.')
                        ->searchable()
                        ->dehydrated()
                        // afterStateHydrated: saat form dibuka (edit record),
                        // Filament isi state awal dari relasi kategoris() —
                        // WAJIB manual karena field ini bukan ->relationship()
                        // lagi (yang biasanya auto-load sendiri). Save (sync
                        // pivot) juga manual — lihat CreateZasha/EditZasha
                        // afterCreate()/afterSave().
                        ->afterStateHydrated(function (Forms\Components\CheckboxList $component, $record) {
                            if ($record === null) return;
                            $component->state($record->kategoris()->pluck('kategoris.id')->all());
                        }),
                ]),

            /* Section 4: Status & Bonus --------------------------------------*/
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
                        ->label('Pernah Dapat Bonus')
                        ->helperText('Info: di-set otomatis oleh action "Approve Verifikasi". Bonus tidak ada expiry (Batch 4).'),

                    Forms\Components\Textarea::make('suspended_reason')
                        ->label('Alasan Suspend/Blacklist')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull()
                        ->visible(fn (Forms\Get $get): bool => in_array($get('status'), ['suspended', 'blacklisted'], true)),

                    Forms\Components\Textarea::make('rejection_reason')
                        ->label('Alasan Reject Terakhir')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull()
                        ->disabled()
                        ->helperText('Diisi otomatis oleh action "Reject". Kosong lagi otomatis saat di-Approve.')
                        ->visible(fn (Forms\Get $get): bool => $get('status') === 'pending'),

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

                // Saldo per wallet — multi-wallet (komisi + utama).
                // walletKomisi: welcome bonus + referral inflow
                // walletUtama:  topup Tokopay
                Tables\Columns\TextColumn::make('saldo_komisi')
                    ->label('Komisi')
                    ->money('IDR', divideBy: 1)
                    ->state(fn (Zasha $record): float => (float) $record->walletKomisi()->balanceFloat)
                    ->alignRight()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('saldo_utama')
                    ->label('Utama')
                    ->money('IDR', divideBy: 1)
                    ->state(fn (Zasha $record): float => (float) $record->walletUtama()->balanceFloat)
                    ->alignRight()
                    ->toggleable(),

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

                Tables\Columns\TextColumn::make('referral_code')
                    ->label('Kode Referral')
                    ->searchable()
                    ->copyable()
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('upline.nama')
                    ->label('Upline')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('downlines_count')
                    ->label('Downline')
                    ->counts('downlines')
                    ->numeric()
                    ->sortable()
                    ->alignRight()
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

                Tables\Columns\TextColumn::make('golongan')
                    ->label('Golongan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Zasha::GOLONGAN_OPTIONS[$state] ?? $state)
                    ->colors([
                        'gray' => 'umum',
                        'info' => 'jastip',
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

                Tables\Filters\SelectFilter::make('golongan')
                    ->options(Zasha::GOLONGAN_OPTIONS),

                Tables\Filters\TernaryFilter::make('bonus_aktif')
                    ->label('Bonus Aktif'),

                Tables\Filters\TernaryFilter::make('punya_upline')
                    ->label('Punya Upline')
                    ->queries(
                        true:  fn (Builder $query) => $query->whereNotNull('upline_id'),
                        false: fn (Builder $query) => $query->whereNull('upline_id'),
                    ),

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
                    ->modalDescription('Akan mengaktifkan akun + deposit welcome bonus Rp 25.000 (tanpa expiry).')
                    ->action(fn (Zasha $record) => static::approveZasha($record)),

                /* --- Custom action: Reject (§5.3 — reason + boleh upload ulang) ---*/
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
                    ->modalHeading('Tolak Verifikasi Zasha?')
                    ->modalDescription('Status tetap pending + alasan tersimpan — mitra bisa upload ulang KTP/selfie.')
                    ->action(fn (Zasha $record, array $data) => static::rejectZasha($record, $data['reason'])),

                /* --- Custom action: Blacklist (khusus fraud, permanen) -----*/
                Tables\Actions\Action::make('blacklist')
                    ->label('Blacklist')
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->visible(fn (Zasha $record): bool => $record->isPending() || $record->isSuspended())
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Blacklist')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Blacklist Permanen Zasha?')
                    ->modalDescription('NIK di-blacklist permanen — tidak bisa daftar ulang. Beda dengan Reject (yang masih bisa upload ulang).')
                    ->action(fn (Zasha $record, array $data) => static::blacklistZasha($record, $data['reason'])),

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

                /* --- Custom action: Top-up Saldo Utama ---------------------*/
                Tables\Actions\Action::make('topup_utama')
                    ->label('Tambah Saldo Utama')
                    ->icon('heroicon-o-banknotes')
                    ->color('primary')
                    ->visible(fn (Zasha $record): bool => $record->isActive())
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label('Jumlah')
                            ->prefix('Rp')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan / Catatan')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Tercatat di audit log transaksi.'),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Tambah Saldo Utama Mitra?')
                    ->modalDescription(fn (Zasha $record, array $data): string => sprintf(
                        'Tambah Rp %s ke SALDO UTAMA milik %s?',
                        number_format((float) ($data['amount'] ?? 0), 0, ',', '.'),
                        $record->nama,
                    ))
                    ->action(fn (Zasha $record, array $data) => static::topupUtama($record, (float) $data['amount'], (string) $data['reason'])),

                /* --- Custom action: Top-up Saldo Bonus (komisi) ------------*/
                Tables\Actions\Action::make('topup_bonus')
                    ->label('Tambah Saldo Bonus')
                    ->icon('heroicon-o-gift')
                    ->color('success')
                    ->visible(fn (Zasha $record): bool => $record->isActive())
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label('Jumlah')
                            ->prefix('Rp')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan / Catatan')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Tercatat di audit log transaksi.'),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Tambah Saldo Bonus Mitra?')
                    ->modalDescription(fn (Zasha $record, array $data): string => sprintf(
                        'Tambah Rp %s ke SALDO BONUS milik %s? (bonus gak bisa ditarik)',
                        number_format((float) ($data['amount'] ?? 0), 0, ',', '.'),
                        $record->nama,
                    ))
                    ->action(fn (Zasha $record, array $data) => static::topupBonus($record, (float) $data['amount'], (string) $data['reason'])),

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
     *  2) deposit welcome bonus Rp 25.000 ke wallet (no expiry — Batch 4)
     *  3) bonus_aktif = true (info only — "pernah dapat bonus")
     */
    protected static function approveZasha(Zasha $record): void
    {
        $record->forceFill([
            'status'           => 'active',
            'verified_at'      => now(),
            'verified_by'      => Auth::id(),
            'bonus_aktif'      => true,
            'rejection_reason' => null,
        ])->save();

        // Deposit welcome bonus ke walletKomisi (BUKAN walletUtama).
        // Welcome bonus + referral payout sama-sama masuk komisi.
        $record->walletKomisi()->depositFloat(Zasha::WELCOME_BONUS_AMOUNT, [
            'type'        => 'welcome_bonus',
            'description' => 'Welcome bonus Rp '.number_format(Zasha::WELCOME_BONUS_AMOUNT, 0, ',', '.'),
            'verified_by' => Auth::id(),
        ]);

        static::notifyZasha(
            $record,
            'Verifikasi disetujui',
            'Akun kamu sudah aktif + welcome bonus Rp 25.000 sudah masuk. Yuk mulai ambil order!',
        );

        Notification::make()
            ->title('Zasha disetujui')
            ->body('Welcome bonus Rp 25.000 telah di-deposit ke wallet.')
            ->success()
            ->send();
    }

    /**
     * Tolak verifikasi (§5.3) — status TETAP pending + simpan alasan,
     * mitra bisa upload ulang KTP/selfie (beda dengan Blacklist yang permanen).
     */
    protected static function rejectZasha(Zasha $record, string $reason): void
    {
        $record->forceFill([
            'status'           => 'pending',
            'rejection_reason' => $reason,
        ])->save();

        static::notifyZasha(
            $record,
            'Verifikasi ditolak',
            'Alasan: '.$reason.'. Silakan upload ulang foto KTP & selfie.',
        );

        Notification::make()
            ->title('Zasha ditolak — bisa upload ulang')
            ->body('Alasan tersimpan, mitra bisa upload ulang KTP/selfie.')
            ->warning()
            ->send();
    }

    /**
     * Blacklist permanen (fraud) — NIK tidak bisa daftar ulang.
     * Terpisah dari Reject supaya penolakan dokumen kurang jelas TIDAK
     * otomatis mengunci NIK selamanya.
     */
    protected static function blacklistZasha(Zasha $record, string $reason): void
    {
        $record->forceFill([
            'status'           => 'blacklisted',
            'suspended_reason' => $reason,
            'suspended_at'     => now(),
        ])->save();

        static::notifyZasha(
            $record,
            'Akun diblokir',
            'Alasan: '.$reason,
        );

        Notification::make()
            ->title('Zasha di-blacklist permanen')
            ->warning()
            ->send();
    }

    /**
     * Kirim notifikasi ke mitra (push FCM + in-app bell) hasil review
     * verifikasi. Reuse pola sendFcmKoreksiHarga() di MitraOrderApiController —
     * gagal kirim TIDAK boleh gagalkan action admin (best-effort).
     */
    protected static function notifyZasha(Zasha $record, string $title, string $body): void
    {
        try {
            if (filled($record->fcm_token)) {
                FcmService::send($record->fcm_token, $title, $body, [], 'zasha_notif');
            }

            event(new NotifikasiBaruZasha($record->id, $title, $body, null, 'verifikasi'));
        } catch (\Throwable $e) {
            report($e);
        }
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

    /**
     * Tambah saldo UTAMA mitra (admin manual). Delegasi ke AdminWalletService —
     * tidak duplikasi logika uang di sini (atomic + meta record di service).
     */
    protected static function topupUtama(Zasha $record, float $amount, string $reason): void
    {
        $result = app(AdminWalletService::class)->adminDeposit(
            zasha:      $record,
            walletSlug: Zasha::WALLET_UTAMA,
            amount:     $amount,
            reason:     $reason,
            adminId:    (int) Auth::id(),
        );

        Notification::make()
            ->title('Saldo Utama +Rp ' . number_format($result['amount'], 0, ',', '.') . ' untuk ' . $record->nama)
            ->body('Saldo Utama sekarang Rp ' . number_format($result['saldo_baru'], 0, ',', '.') . '.')
            ->success()
            ->send();
    }

    /**
     * Tambah saldo BONUS (komisi wallet) mitra (admin manual). Sama service
     * dengan topupUtama, beda cuma walletSlug — uang logic tunggal di service.
     */
    protected static function topupBonus(Zasha $record, float $amount, string $reason): void
    {
        $result = app(AdminWalletService::class)->adminDeposit(
            zasha:      $record,
            walletSlug: Zasha::WALLET_KOMISI,
            amount:     $amount,
            reason:     $reason,
            adminId:    (int) Auth::id(),
        );

        Notification::make()
            ->title('Saldo Bonus +Rp ' . number_format($result['amount'], 0, ',', '.') . ' untuk ' . $record->nama)
            ->body('Saldo Bonus sekarang Rp ' . number_format($result['saldo_baru'], 0, ',', '.') . '.')
            ->success()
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

    public static function getRelations(): array
    {
        return [
            DownlinesRelationManager::class,
        ];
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
