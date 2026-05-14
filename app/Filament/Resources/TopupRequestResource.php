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
 * Catatan integrasi: Tokopay belum terhubung. Admin manual klik "Mark Paid"
 * sementara — saat callback Tokopay siap, route callback akan panggil
 * TopupService::markPaid() langsung, tidak via Filament.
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
                            TopupRequest::STATUS_PENDING => 'Pending',
                            TopupRequest::STATUS_PAID    => 'Paid',
                            TopupRequest::STATUS_FAILED  => 'Failed',
                            TopupRequest::STATUS_EXPIRED => 'Expired',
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
                    ->colors([
                        'warning' => TopupRequest::STATUS_PENDING,
                        'success' => TopupRequest::STATUS_PAID,
                        'danger'  => TopupRequest::STATUS_FAILED,
                        'gray'    => TopupRequest::STATUS_EXPIRED,
                    ])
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
                        TopupRequest::STATUS_PENDING => 'Pending',
                        TopupRequest::STATUS_PAID    => 'Paid',
                        TopupRequest::STATUS_FAILED  => 'Failed',
                        TopupRequest::STATUS_EXPIRED => 'Expired',
                    ]),
                Tables\Filters\SelectFilter::make('provider')
                    ->options([TopupRequest::PROVIDER_TOKOPAY => 'Tokopay']),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('mark_paid')
                    ->label('Mark Paid')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (TopupRequest $r): bool => $r->isPending())
                    ->form([
                        Forms\Components\TextInput::make('provider_ref')
                            ->label('Provider Transaction ID (opsional)')
                            ->maxLength(255),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Mark sebagai Paid?')
                    ->modalDescription('Saldo zasha akan langsung di-deposit. Aksi ini tidak bisa dibatalkan.')
                    ->action(fn (TopupRequest $r, array $data) => static::actMarkPaid($r, $data['provider_ref'] ?? null)),

                Tables\Actions\Action::make('mark_failed')
                    ->label('Mark Failed')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (TopupRequest $r): bool => $r->isPending())
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Failed')
                            ->required()
                            ->rows(3)
                            ->maxLength(255),
                    ])
                    ->requiresConfirmation()
                    ->action(fn (TopupRequest $r, array $data) => static::actMarkFailed($r, $data['reason'])),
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

    protected static function actMarkPaid(TopupRequest $topup, ?string $providerRef): void
    {
        try {
            app(TopupService::class)->markPaid($topup, $providerRef);
            Notification::make()->title('Topup berhasil di-mark Paid + wallet zasha terisi.')->success()->send();
        } catch (TopupException $e) {
            Notification::make()->title('Gagal mark paid')->body($e->getMessage())->danger()->send();
        }
    }

    protected static function actMarkFailed(TopupRequest $topup, string $reason): void
    {
        try {
            app(TopupService::class)->markFailed($topup, $reason);
            Notification::make()->title('Topup di-mark Failed.')->warning()->send();
        } catch (TopupException $e) {
            Notification::make()->title('Gagal mark failed')->body($e->getMessage())->danger()->send();
        }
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
