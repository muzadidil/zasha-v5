<?php

namespace App\Filament\Resources;

use App\Exceptions\TopupException;
use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\TopupRequestResource\Pages;
use App\Models\TopupRequest;
use App\Services\TopupService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filament Resource: TopupRequest.
 *
 * Panel: muzadidil → grup "Keuangan"
 *
 * Topup auto-masuk saldo via webhook Tokopay (TopupService::markPaid).
 * Tombol admin di sini cuma untuk kasus exception:
 *  - **Approve**: backup manual kalau webhook gagal/late untuk pending topup
 *  - **Reject**: smart-route by status:
 *      • Pending → markFailed (no saldo dipotong, cuma flip status)
 *      • Paid    → reversePaid (TARIK saldo kembali, antisipasi nakal/chargeback)
 *  - **Preview**: lihat detail + provider payload (audit)
 */
class TopupRequestResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_topup_requests';

    protected static ?string $model = TopupRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'Keuangan';

    protected static ?string $modelLabel = 'Topup Request';

    protected static ?string $pluralModelLabel = 'Topup Requests';

    protected static ?int $navigationSort = 70;

    public static function getNavigationBadge(): ?string
    {
        return (string) TopupRequest::pending()->count() ?: null;
    }

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Request')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('zasha_id')
                        ->label('Zasha')
                        ->relationship('zasha', 'nama', fn (\Illuminate\Database\Eloquent\Builder $query) => $query->where('status', 'active'))
                        ->searchable(['nama', 'email', 'hp'])
                        ->preload()
                        ->required(),

                    Forms\Components\TextInput::make('amount')
                        ->label('Jumlah Topup')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(TopupRequest::MIN_AMOUNT)
                        ->maxValue(TopupRequest::MAX_SALDO)
                        ->required(),

                    Forms\Components\TextInput::make('reference_id')
                        ->label('Reference ID (UUID)')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\Select::make('provider')
                        ->options([TopupRequest::PROVIDER_TOKOPAY => 'Tokopay'])
                        ->default(TopupRequest::PROVIDER_TOKOPAY)
                        ->disabled()
                        ->dehydrated(false),
                ]),

            Forms\Components\Section::make('Provider Info')
                ->columns(2)
                ->collapsed(fn (string $operation): bool => $operation === 'create')
                ->schema([
                    Forms\Components\TextInput::make('provider_ref')
                        ->label('Provider Transaction ID')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\TextInput::make('payment_url')
                        ->label('Payment URL')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\KeyValue::make('provider_payload')
                        ->label('Provider Payload (audit)')
                        ->disabled()
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ]),

            Forms\Components\Section::make('Status')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            TopupRequest::STATUS_PENDING  => 'Pending',
                            TopupRequest::STATUS_PAID     => 'Paid',
                            TopupRequest::STATUS_FAILED   => 'Failed',
                            TopupRequest::STATUS_EXPIRED  => 'Expired',
                            TopupRequest::STATUS_REVERSED => 'Reversed (rejected setelah paid)',
                        ])
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\DateTimePicker::make('expired_at')
                        ->seconds(false)
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\DateTimePicker::make('paid_at')
                        ->seconds(false)
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\TextInput::make('failed_reason')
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
                Tables\Columns\TextColumn::make('reference_id')
                    ->label('Ref')
                    ->copyable()
                    ->limit(8)
                    ->tooltip(fn (TopupRequest $r) => $r->reference_id),

                Tables\Columns\TextColumn::make('zasha.nama')
                    ->label('Zasha')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('amount')
                    ->money('IDR', divideBy: 1)
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('provider')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (TopupRequest $r): string => match ($r->status) {
                        TopupRequest::STATUS_PENDING  => 'warning',
                        TopupRequest::STATUS_PAID     => 'success',
                        TopupRequest::STATUS_FAILED   => 'danger',
                        TopupRequest::STATUS_EXPIRED  => 'gray',
                        TopupRequest::STATUS_REVERSED => 'danger',
                        default                       => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Paid')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('expired_at')
                    ->label('Expires')
                    ->since()
                    ->dateTimeTooltip()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        TopupRequest::STATUS_PENDING  => 'Pending',
                        TopupRequest::STATUS_PAID     => 'Paid',
                        TopupRequest::STATUS_FAILED   => 'Failed',
                        TopupRequest::STATUS_EXPIRED  => 'Expired',
                        TopupRequest::STATUS_REVERSED => 'Reversed',
                    ]),
                Tables\Filters\SelectFilter::make('provider')
                    ->options([TopupRequest::PROVIDER_TOKOPAY => 'Tokopay']),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Preview'),

                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (TopupRequest $r): bool => $r->isPending())
                    ->form([
                        Forms\Components\TextInput::make('provider_ref')
                            ->label('Provider Transaction ID (opsional)')
                            ->maxLength(255)
                            ->helperText('Backup manual: kalau webhook Tokopay gagal/late. Saldo zasha akan langsung di-deposit.'),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Approve Topup (backup manual)?')
                    ->modalDescription('Webhook Tokopay biasanya auto-deposit. Gunakan tombol ini hanya kalau webhook gagal/terlambat. Saldo zasha akan langsung bertambah.')
                    ->action(fn (TopupRequest $r, array $data) => static::actApprove($r, $data['provider_ref'] ?? null)),

                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (TopupRequest $r): bool => $r->isPending() || $r->isPaid())
                    ->form([
                        Forms\Components\Placeholder::make('impact_info')
                            ->label('Dampak Reject')
                            ->content(fn (TopupRequest $r): string => static::buildRejectImpactInfo($r))
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Reject (wajib, masuk audit log)')
                            ->required()
                            ->rows(3)
                            ->maxLength(255),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading(fn (TopupRequest $r): string => $r->isPaid()
                        ? 'Reject Topup PAID — TARIK SALDO?'
                        : 'Reject Topup Pending?')
                    ->modalDescription(fn (TopupRequest $r): string => $r->isPaid()
                        ? '⚠ Topup ini sudah deposit ke saldo zasha. Reject akan menarik kembali (full atau partial sesuai saldo tersedia).'
                        : 'Topup belum dibayar. Reject = tandai failed (no saldo dipotong).')
                    ->action(fn (TopupRequest $r, array $data) => static::actReject($r, $data['reason'])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }

    /* =========================================================================
     | Action handlers (delegasi ke TopupService)
     | =======================================================================*/

    /**
     * Approve = backup manual untuk topup pending kalau webhook gagal/late.
     * Saldo zasha langsung di-deposit via markPaid (atomic + lockForUpdate).
     */
    protected static function actApprove(TopupRequest $topup, ?string $providerRef): void
    {
        try {
            app(TopupService::class)->markPaid($topup, $providerRef);
            Notification::make()
                ->title('Topup di-approve manual.')
                ->body('Saldo zasha sudah bertambah.')
                ->success()
                ->send();
        } catch (TopupException $e) {
            Notification::make()->title('Gagal approve')->body($e->getMessage())->danger()->send();
        }
    }

    /**
     * Reject smart-route by status:
     *  - Pending → markFailed (cuma flip status, no saldo dipotong)
     *  - Paid    → reversePaid (TARIK saldo + audit, partial-safe)
     */
    protected static function actReject(TopupRequest $topup, string $reason): void
    {
        try {
            if ($topup->isPaid()) {
                $reversed = app(TopupService::class)->reversePaid($topup, $reason);
                Notification::make()
                    ->title('Topup di-reject (status: reversed).')
                    ->body('Saldo zasha sudah ditarik. Cek detail di audit log topup.')
                    ->warning()
                    ->send();
                return;
            }

            // Default: pending → markFailed
            app(TopupService::class)->markFailed($topup, $reason);
            Notification::make()
                ->title('Topup di-reject (status: failed).')
                ->body('Tidak ada saldo yang dipotong (belum sempat paid).')
                ->warning()
                ->send();
        } catch (TopupException $e) {
            Notification::make()->title('Gagal reject')->body($e->getMessage())->danger()->send();
        }
    }

    /**
     * Build text impact info untuk modal Reject — bantu admin lihat
     * apakah bakal full reverse atau partial sebelum confirm.
     */
    protected static function buildRejectImpactInfo(TopupRequest $topup): string
    {
        if ($topup->isPending()) {
            return '• Status sekarang: PENDING (belum dibayar)'
                . PHP_EOL . '• Aksi: flip status → failed. Saldo zasha TIDAK berubah.';
        }

        if ($topup->isPaid()) {
            $zasha     = $topup->zasha;
            // Cek `bakal di-tarik` pakai saldo walletUtama saja (sumber topup).
            // Reverse tidak nyentuh walletKomisi (lihat TopupService::reversePaid).
            $saldo     = $zasha ? (float) $zasha->walletUtama()->balanceFloat : 0.0;
            $amount    = (float) $topup->amount;
            $bakalTarik = max(0.0, min($amount, $saldo));
            $partial   = $bakalTarik < $amount;

            return sprintf(
                '• Status sekarang: PAID (saldo sudah masuk)' . PHP_EOL .
                '• Amount topup: Rp %s' . PHP_EOL .
                '• Saldo zasha sekarang: Rp %s' . PHP_EOL .
                '• Akan ditarik: Rp %s %s',
                number_format($amount, 0, ',', '.'),
                number_format($saldo, 0, ',', '.'),
                number_format($bakalTarik, 0, ',', '.'),
                $partial
                    ? '(PARTIAL — sisa Rp ' . number_format($amount - $bakalTarik, 0, ',', '.') . ' sudah terpakai komisi)'
                    : '(FULL)',
            );
        }

        return '• Status: ' . $topup->status . ' (tidak bisa di-reject).';
    }

    /* =========================================================================
     | Pages
     | =======================================================================*/

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('zasha:id,nama,status');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListTopupRequests::route('/'),
            'create' => Pages\CreateTopupRequest::route('/create'),
            'view'   => Pages\ViewTopupRequest::route('/{record}'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['reference_id', 'provider_ref', 'zasha.nama'];
    }
}
