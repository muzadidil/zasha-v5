<?php

namespace App\Filament\Resources;

use App\Exceptions\BiddingException;
use App\Exceptions\OrderException;
use App\Exports\OrderExport;
use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Zasha;
use App\Services\BiddingService;
use App\Services\OrderService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Filament Resource: Order.
 *
 * Panel: muzadidil → grup "Marketplace"
 *
 * Logika bisnis (potong komisi, validasi tag eksklusif, dll) dipegang
 * OrderService — Resource hanya boleh memanggil method service.
 */
class OrderResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_orders';

    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Marketplace';

    protected static ?string $modelLabel = 'Order';

    protected static ?string $pluralModelLabel = 'Order';

    protected static ?int $navigationSort = 30;

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        // Opsi metode bayar diambil dari single-source-of-truth (FormRequest)
        $metodeBayarOptions = collect(StoreOrderRequest::METODE_BAYAR)
            ->mapWithKeys(fn (string $v): array => [$v => str_replace('_', ' ', strtoupper($v))])
            ->toArray();

        return $form->schema([
            /* Section 1: Pelanggan & Kategori ---------------------------------*/
            Forms\Components\Section::make('Pelanggan & Kategori')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('pelanggan_id')
                        ->label('Pelanggan')
                        ->relationship('pelanggan', 'nama')
                        ->searchable(['nama', 'email', 'hp'])
                        ->preload()
                        ->required(),

                    Forms\Components\Select::make('kategori_id')
                        ->label('Kategori')
                        ->relationship(
                            name: 'kategoriRef',
                            titleAttribute: 'nama',
                            modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('urutan')->orderBy('nama'),
                        )
                        ->searchable(['nama', 'slug'])
                        ->preload()
                        ->required()
                        ->helperText('Pilih dari master. Kategori sensitif = masuk admin review.'),
                ]),

            /* Section 2: Detail Order -----------------------------------------*/
            Forms\Components\Section::make('Detail Order')
                ->columns(2)
                ->schema([
                    Forms\Components\Textarea::make('deskripsi')
                        ->required()
                        ->minLength(10)
                        ->maxLength(1000)
                        ->rows(3)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('budget')
                        ->required()
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(1000)
                        ->maxValue(50000000)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Set $set, $state) {
                            // Preview komisi (5%) saat budget diubah di form
                            if (is_numeric($state)) {
                                $set('komisi_preview', round(((float) $state) * Order::KOMISI_PERCENT / 100, 2));
                            }
                        }),

                    Forms\Components\TextInput::make('komisi_preview')
                        ->label('Komisi (5%) — preview')
                        ->prefix('Rp')
                        ->disabled()
                        ->dehydrated(false)
                        ->helperText('Otomatis dihitung saat order disimpan.'),

                    Forms\Components\Textarea::make('alamat')
                        ->required()
                        ->minLength(10)
                        ->rows(2)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('lokasi_lat')
                        ->label('Latitude')
                        ->numeric()
                        ->step('0.00000001')
                        ->minValue(-90)
                        ->maxValue(90),

                    Forms\Components\TextInput::make('lokasi_lng')
                        ->label('Longitude')
                        ->numeric()
                        ->step('0.00000001')
                        ->minValue(-180)
                        ->maxValue(180),
                ]),

            /* Section 3: Pembayaran & Timeout ---------------------------------*/
            Forms\Components\Section::make('Pembayaran & Timeout')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('metode_bayar')
                        ->options($metodeBayarOptions)
                        ->required()
                        ->searchable(),

                    Forms\Components\KeyValue::make('metode_bayar_detail')
                        ->label('Detail Metode Bayar (opsional)')
                        ->keyLabel('Field')
                        ->valueLabel('Nilai')
                        ->reorderable(false),

                    Forms\Components\Select::make('timeout_type')
                        ->options([
                            'singkat' => 'Singkat (30 detik – 1 jam)',
                            'panjang' => 'Panjang (1 jam – 30 hari)',
                        ])
                        ->required()
                        ->default('singkat'),

                    Forms\Components\DateTimePicker::make('timeout_at')
                        ->required()
                        ->seconds(false)
                        ->minDate(now())
                        ->default(now()->addMinutes(30)),
                ]),

            /* Section 4: Admin Status & Moderation ----------------------------*/
            Forms\Components\Section::make('Status & Moderasi (Admin)')
                ->columns(2)
                ->collapsible()
                ->collapsed(fn (string $operation): bool => $operation === 'create')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            // Bidding (Tahap A)
                            'mencari'   => 'Mencari — Cari mitra (bidding)',
                            'nego'      => 'Nego — Ada offer masuk',
                            // Jastip TIDAK pakai PIN lagi (dihapus 4 Agustus 2026) —
                            // label generik biar akurat untuk kedua jalur (bidding
                            // biasa masih pakai PIN, jastip cukup tap konfirmasi).
                            'sepakat'   => 'Sepakat — Mitra dipilih, tunggu konfirmasi mulai',
                            'berjalan'  => 'Berjalan — Sedang dikerjakan/diantar',
                            'selesai'   => 'Selesai',
                            'batal'     => 'Batal',
                            // FCFS legacy
                            'pending'   => 'Pending (FCFS legacy)',
                            'diambil'   => 'Diambil (FCFS legacy)',
                            'expired'   => 'Expired',
                            'cancelled' => 'Cancelled (FCFS legacy)',
                        ])
                        ->default('mencari')
                        ->disabled(fn (string $operation): bool => $operation === 'create'),

                    Forms\Components\Select::make('moderation_status')
                        ->options([
                            'clean'   => 'Clean',
                            'review'  => 'Review',
                            'blocked' => 'Blocked',
                        ])
                        ->default('clean'),

                    Forms\Components\Textarea::make('flagged_reason')
                        ->label('Alasan Flag')
                        ->rows(2)
                        ->columnSpanFull(),

                    Forms\Components\Select::make('zasha_id')
                        ->label('Zasha (Yang Ambil / Menang Bidding)')
                        ->relationship('zasha', 'nama')
                        ->searchable(['nama', 'email'])
                        ->preload()
                        ->disabled(fn (string $operation): bool => $operation === 'create'),
                ]),

            /* Section 5: Bidding Detail (read-only) ----------------------------*/
            Forms\Components\Section::make('Detail 3-Titik & Audit Ongkir (Ojek/Jastip/Kurir)')
                ->columns(2)
                ->collapsible()
                ->collapsed(fn (string $operation): bool => $operation === 'create')
                ->visible(fn (?Order $record): bool => $record !== null && (
                    $record->ojekDetail !== null || $record->jastipDetail !== null || $record->kurirDetail !== null
                ))
                ->schema([
                    Forms\Components\Placeholder::make('titik_jemput')
                        ->label('Titik Jemput')
                        ->content(function (?Order $record): string {
                            $detail = $record?->ojekDetail ?? $record?->jastipDetail ?? $record?->kurirDetail;
                            if ($detail === null) {
                                return '-';
                            }
                            return "{$detail->jemput_alamat} ({$detail->jemput_lat}, {$detail->jemput_lng})";
                        }),

                    Forms\Components\Placeholder::make('titik_kedua')
                        ->label(fn (?Order $record): string => $record?->ojekDetail !== null ? 'Titik Tujuan' : 'Titik Antar')
                        ->content(function (?Order $record): string {
                            $detail = $record?->ojekDetail ?? $record?->jastipDetail ?? $record?->kurirDetail;
                            if ($detail === null) {
                                return '-';
                            }
                            $alamat = $detail->tujuan_alamat ?? $detail->antar_alamat;
                            $lat    = $detail->tujuan_lat ?? $detail->antar_lat;
                            $lng    = $detail->tujuan_lng ?? $detail->antar_lng;
                            return "{$alamat} ({$lat}, {$lng})";
                        }),

                    Forms\Components\Placeholder::make('audit_harga_ajuan')
                        ->label('Harga Ajuan (Ongkir Terhitung)')
                        ->content(fn (?Order $record): string => $record?->harga_ajuan !== null ? 'Rp ' . number_format((float) $record->harga_ajuan, 0, ',', '.') : '-')
                        ->helperText('Dihitung otomatis dari jarak titik jemput→titik kedua × tarif_per_km kategori. Mitra bisa lihat rincian yang sama via endpoint audit harga di app.'),
                ]),

            Forms\Components\Section::make('Bidding Detail (Tahap A)')
                ->columns(2)
                ->collapsible()
                ->collapsed(fn (string $operation): bool => $operation === 'create')
                ->schema([
                    Forms\Components\TextInput::make('harga_ajuan')
                        ->label('Harga Ajuan')
                        ->numeric()
                        ->prefix('Rp')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\TextInput::make('harga_sepakat')
                        ->label('Harga Sepakat')
                        ->numeric()
                        ->prefix('Rp')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\TextInput::make('pin')
                        ->label('PIN Konfirmasi')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\DateTimePicker::make('pin_confirmed_at')
                        ->label('PIN Confirmed At')
                        ->seconds(false)
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\DateTimePicker::make('batal_at')
                        ->seconds(false)
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\TextInput::make('batal_reason')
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
                Tables\Columns\TextColumn::make('uuid')
                    ->label('UUID')
                    ->copyable()
                    ->limit(8)
                    ->tooltip(fn (Order $r) => $r->uuid)
                    ->searchable(),

                Tables\Columns\TextColumn::make('pelanggan.nama')
                    ->label('Pelanggan')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('kategori')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                Tables\Columns\TextColumn::make('deskripsi')
                    ->limit(40)
                    ->tooltip(fn (Order $r) => $r->deskripsi)
                    ->searchable(),

                Tables\Columns\TextColumn::make('budget')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('harga_sepakat')
                    ->label('Sepakat')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('komisi')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->color('warning')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (Order $r): string => $r->getStatusColor())
                    ->sortable(),

                Tables\Columns\TextColumn::make('moderation_status')
                    ->badge()
                    ->colors([
                        'success' => 'clean',
                        'warning' => 'review',
                        'danger'  => 'blocked',
                    ])
                    ->toggleable(),

                Tables\Columns\TextColumn::make('zasha.nama')
                    ->label('Zasha')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('timeout_at')
                    ->label('Timeout')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->multiple()
                    ->options([
                        'mencari'   => 'Mencari (bidding)',
                        'nego'      => 'Nego (bidding)',
                        'sepakat'   => 'Sepakat (bidding)',
                        'berjalan'  => 'Berjalan (bidding)',
                        'selesai'   => 'Selesai',
                        'batal'     => 'Batal (bidding)',
                        'pending'   => 'Pending (FCFS legacy)',
                        'diambil'   => 'Diambil (FCFS legacy)',
                        'expired'   => 'Expired',
                        'cancelled' => 'Cancelled (FCFS legacy)',
                    ]),

                Tables\Filters\SelectFilter::make('moderation_status')
                    ->options([
                        'clean'   => 'Clean',
                        'review'  => 'Review',
                        'blocked' => 'Blocked',
                    ]),

                Tables\Filters\SelectFilter::make('kategori_id')
                    ->label('Kategori')
                    ->relationship('kategoriRef', 'nama', fn ($query) => $query->orderBy('urutan'))
                    ->searchable()
                    ->preload(),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_all')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(fn () => static::actExportFiltered()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('expire')
                    ->label('Expire')
                    ->icon('heroicon-o-clock')
                    ->color('gray')
                    ->visible(fn (Order $r): bool => $r->isPending())
                    ->requiresConfirmation()
                    ->modalHeading('Expire order ini?')
                    ->action(fn (Order $r) => static::actExpire($r)),

                Tables\Actions\Action::make('force_complete')
                    ->label('Force Complete')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Order $r): bool => $r->isDiambil())
                    ->requiresConfirmation()
                    ->modalHeading('Force complete order?')
                    ->modalDescription('Override admin: tandai order sebagai selesai.')
                    ->action(fn (Order $r) => static::actComplete($r)),

                Tables\Actions\Action::make('flag')
                    ->label('Flag')
                    ->icon('heroicon-o-flag')
                    ->color('danger')
                    ->visible(fn (Order $r): bool => $r->moderation_status !== 'blocked')
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Flag')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->action(fn (Order $r, array $data) => static::actFlag($r, $data['reason'])),

                Tables\Actions\Action::make('batal')
                    ->label('Batalkan Pesanan')
                    ->icon('heroicon-o-x-circle')
                    ->color('warning')
                    ->visible(fn (Order $r): bool => ! in_array($r->status, [
                        Order::STATUS_SELESAI,
                        Order::STATUS_BATAL,
                        Order::STATUS_EXPIRED,
                    ], true))
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Batal')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan order ini?')
                    ->modalDescription('Status order akan diubah jadi "batal". Data tetap ada (bisa diaudit), tidak dihapus. Kalau order sudah berjalan, saldo komisi mitra TIDAK di-refund otomatis — lakukan manual lewat halaman wallet mitra kalau perlu.')
                    ->action(fn (Order $r, array $data) => static::actBatal($r, $data['reason'])),

                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('export_selected')
                        ->label('Export Excel')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(fn (Collection $records) => static::actExportRecords($records)),

                    Tables\Actions\DeleteBulkAction::make()->requiresConfirmation(),
                    Tables\Actions\ForceDeleteBulkAction::make()->requiresConfirmation(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    /* =========================================================================
     | Action handlers (delegasi ke OrderService)
     | =======================================================================*/

    protected static function actExpire(Order $order): void
    {
        try {
            app(OrderService::class)->expireOrder($order);
            Notification::make()->title('Order di-expire.')->success()->send();
        } catch (OrderException $e) {
            Notification::make()->title('Gagal expire')->body($e->getMessage())->danger()->send();
        }
    }

    protected static function actComplete(Order $order): void
    {
        try {
            app(OrderService::class)->completeOrder($order);
            Notification::make()->title('Order selesai (force complete).')->success()->send();
        } catch (OrderException $e) {
            Notification::make()->title('Gagal complete')->body($e->getMessage())->danger()->send();
        }
    }

    protected static function actFlag(Order $order, string $reason): void
    {
        $order->forceFill([
            'moderation_status' => 'blocked',
            'flagged_reason'    => $reason,
            'flagged_at'        => now(),
        ])->save();

        Notification::make()->title('Order di-flag & blocked.')->warning()->send();
    }

    protected static function actBatal(Order $order, string $reason): void
    {
        try {
            app(BiddingService::class)->batal($order, $reason, null, null, isAdminOverride: true);
            Notification::make()->title('Order dibatalkan.')->warning()->send();
        } catch (BiddingException $e) {
            Notification::make()->title('Gagal membatalkan')->body($e->getMessage())->danger()->send();
        }
    }

    /**
     * Export semua order (current filter applied) ke Excel.
     *
     * Catatan: header action context tidak punya akses langsung ke filtered
     * query Filament. Untuk MVP cukup pakai full query Order — admin yang
     * mau slice tertentu bisa pakai bulk action setelah pilih row.
     */
    protected static function actExportFiltered(): mixed
    {
        $filename = 'orders-' . now()->format('Y-m-d-His') . '.xlsx';

        Notification::make()
            ->title('Export dimulai')
            ->body('File akan otomatis ter-download.')
            ->success()
            ->send();

        return Excel::download(new OrderExport(), $filename);
    }

    /**
     * Export hanya record yang dipilih via bulk select.
     */
    protected static function actExportRecords(Collection $records): mixed
    {
        if ($records->isEmpty()) {
            Notification::make()->title('Pilih minimal 1 order dulu.')->warning()->send();
            return null;
        }

        $ids = $records->pluck('id')->all();
        $query = Order::query()->whereIn('id', $ids);
        $filename = 'orders-selected-' . now()->format('Y-m-d-His') . '.xlsx';

        Notification::make()
            ->title('Export ' . count($ids) . ' order')
            ->body('File akan otomatis ter-download.')
            ->success()
            ->send();

        return Excel::download(new OrderExport($query), $filename);
    }

    /* =========================================================================
     | Eloquent / Pages
     | =======================================================================*/

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['pelanggan:id,nama', 'zasha:id,nama', 'kategoriRef:id,nama,slug,is_sensitif']);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\OffersRelationManager::class,
            RelationManagers\JastipPickupsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view'   => Pages\ViewOrder::route('/{record}'),
            'edit'   => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['uuid', 'deskripsi', 'pelanggan.nama', 'zasha.nama'];
    }
}
