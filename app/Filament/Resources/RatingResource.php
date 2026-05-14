<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\RatingResource\Pages;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Zasha;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filament Resource: Rating.
 *
 * Panel: muzadidil → grup "Marketplace"
 *
 * Catatan: Form admin di sini bisa membuat rating manual (untuk koreksi).
 * Validasi domain (order selesai, peserta, dll) tetap di RatingService —
 * Resource HANYA delegasi.
 */
class RatingResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_ratings';

    protected static ?string $model = Rating::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'Marketplace';

    protected static ?string $modelLabel = 'Rating';

    protected static ?string $pluralModelLabel = 'Rating';

    protected static ?int $navigationSort = 40;

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Order')
                ->schema([
                    Forms\Components\Select::make('order_id')
                        ->label('Order')
                        ->relationship('order', 'uuid')
                        ->searchable(['uuid'])
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Forms\Set $set, $state) {
                            // Saat order dipilih, reset peserta agar tidak salah pilih
                            $set('from_type', null);
                            $set('from_id', null);
                            $set('to_type', null);
                            $set('to_id', null);
                        }),
                ]),

            Forms\Components\Section::make('Pengirim & Penerima')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('from_type')
                        ->label('Dari (jenis)')
                        ->options([
                            Rating::FROM_PELANGGAN => 'Pelanggan',
                            Rating::FROM_ZASHA     => 'Zasha',
                        ])
                        ->required()
                        ->live(),

                    Forms\Components\Select::make('from_id')
                        ->label('Dari (siapa)')
                        ->options(fn (Forms\Get $get): array => static::pesertaOptions($get('order_id'), $get('from_type')))
                        ->required()
                        ->searchable(),

                    Forms\Components\Select::make('to_type')
                        ->label('Ke (jenis)')
                        ->options([
                            Rating::TO_PELANGGAN => 'Pelanggan',
                            Rating::TO_ZASHA     => 'Zasha',
                        ])
                        ->required()
                        ->live()
                        ->rules(['different:from_type']),

                    Forms\Components\Select::make('to_id')
                        ->label('Ke (siapa)')
                        ->options(fn (Forms\Get $get): array => static::pesertaOptions($get('order_id'), $get('to_type')))
                        ->required()
                        ->searchable(),
                ]),

            Forms\Components\Section::make('Penilaian')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('bintang')
                        ->options([
                            5 => '★★★★★ (5)',
                            4 => '★★★★☆ (4)',
                            3 => '★★★☆☆ (3)',
                            2 => '★★☆☆☆ (2)',
                            1 => '★☆☆☆☆ (1)',
                        ])
                        ->required(),

                    Forms\Components\Textarea::make('komentar')
                        ->maxLength(500)
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * Ambil opsi nama peserta order (pelanggan atau zasha) berdasarkan tipe.
     */
    protected static function pesertaOptions(?int $orderId, ?string $type): array
    {
        if ($orderId === null || $type === null) {
            return [];
        }

        $order = Order::find($orderId);
        if ($order === null) {
            return [];
        }

        if ($type === Rating::FROM_PELANGGAN || $type === Rating::TO_PELANGGAN) {
            $p = Pelanggan::find($order->pelanggan_id);
            return $p ? [$p->id => $p->nama.' (#'.$p->id.')'] : [];
        }

        if ($type === Rating::FROM_ZASHA || $type === Rating::TO_ZASHA) {
            if ($order->zasha_id === null) {
                return [];
            }
            $z = Zasha::find($order->zasha_id);
            return $z ? [$z->id => $z->nama.' (#'.$z->id.')'] : [];
        }

        return [];
    }

    /* =========================================================================
     | Table
     | =======================================================================*/

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order.uuid')
                    ->label('Order UUID')
                    ->copyable()
                    ->limit(8)
                    ->tooltip(fn (Rating $r) => $r->order?->uuid)
                    ->url(fn (Rating $r) => $r->order_id
                        ? OrderResource::getUrl('view', ['record' => $r->order_id])
                        : null)
                    ->searchable(query: function (Builder $q, string $search) {
                        $q->whereHas('order', fn ($oq) => $oq->where('uuid', 'like', "%{$search}%"));
                    }),

                Tables\Columns\TextColumn::make('from_type')
                    ->label('Dari')
                    ->badge()
                    ->colors([
                        'info'    => Rating::FROM_PELANGGAN,
                        'warning' => Rating::FROM_ZASHA,
                    ])
                    ->formatStateUsing(fn (Rating $r): string => ucfirst($r->from_type).' #'.$r->from_id),

                Tables\Columns\TextColumn::make('to_type')
                    ->label('Ke')
                    ->badge()
                    ->colors([
                        'info'    => Rating::TO_PELANGGAN,
                        'warning' => Rating::TO_ZASHA,
                    ])
                    ->formatStateUsing(fn (Rating $r): string => ucfirst($r->to_type).' #'.$r->to_id),

                Tables\Columns\TextColumn::make('bintang')
                    ->label('Rating')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state))
                    ->color(fn (int $state): string => match (true) {
                        $state >= 4 => 'success',
                        $state >= 3 => 'warning',
                        default     => 'danger',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('komentar')
                    ->limit(50)
                    ->tooltip(fn (Rating $r) => $r->komentar)
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('from_type')
                    ->options([
                        Rating::FROM_PELANGGAN => 'Pelanggan',
                        Rating::FROM_ZASHA     => 'Zasha',
                    ]),

                Tables\Filters\SelectFilter::make('to_type')
                    ->options([
                        Rating::TO_PELANGGAN => 'Pelanggan',
                        Rating::TO_ZASHA     => 'Zasha',
                    ]),

                Tables\Filters\SelectFilter::make('bintang')
                    ->multiple()
                    ->options([
                        5 => '5 ★', 4 => '4 ★', 3 => '3 ★', 2 => '2 ★', 1 => '1 ★',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('flag')
                    ->label('Flag')
                    ->icon('heroicon-o-flag')
                    ->color('danger')
                    // Placeholder: implementasi penuh saat tabel reports dibuat.
                    ->action(function (Rating $r) {
                        Notification::make()
                            ->title('Rating ditandai untuk review')
                            ->body("Rating #{$r->id} masuk antrian admin review (placeholder).")
                            ->warning()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Flag rating ini?'),

                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus rating?')
                    ->modalDescription('Hanya untuk kasus rating fitnah/abuse.'),
            ]);
    }

    /* =========================================================================
     | Pages
     | =======================================================================*/

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('order:id,uuid');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListRatings::route('/'),
            'create' => Pages\CreateRating::route('/create'),
            'view'   => Pages\ViewRating::route('/{record}'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['order.uuid', 'komentar'];
    }
}
