<?php

namespace App\Filament\Resources;

use App\Exceptions\ReportException;
use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ReportResource\Pages;
use App\Models\Report;
use App\Services\ReportService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Filament Resource: Report — antrian admin moderasi.
 *
 * Panel: muzadidil → grup "Moderasi"
 */
class ReportResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_reports';

    protected static ?string $model = Report::class;

    protected static ?string $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationGroup = 'Moderasi';

    protected static ?string $modelLabel = 'Report';

    protected static ?string $pluralModelLabel = 'Report';

    protected static ?int $navigationSort = 60;

    protected static ?string $navigationBadgeColor = 'danger';

    public static function getNavigationBadge(): ?string
    {
        return (string) Report::pending()->count() ?: null;
    }

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Pelapor')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('reporter_type')
                        ->options([
                            Report::REPORTER_PELANGGAN => 'Pelanggan',
                            Report::REPORTER_ZASHA     => 'Zasha',
                        ])
                        ->required(),

                    Forms\Components\TextInput::make('reporter_id')
                        ->label('Reporter ID')
                        ->numeric()
                        ->required()
                        ->minValue(1),
                ]),

            Forms\Components\Section::make('Target')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('target_type')
                        ->options([
                            Report::TARGET_ORDER     => 'Order',
                            Report::TARGET_RATING    => 'Rating',
                            Report::TARGET_PELANGGAN => 'Pelanggan',
                            Report::TARGET_ZASHA     => 'Zasha',
                        ])
                        ->required(),

                    Forms\Components\TextInput::make('target_id')
                        ->label('Target ID')
                        ->numeric()
                        ->required()
                        ->minValue(1),
                ]),

            Forms\Components\Section::make('Konten Laporan')
                ->schema([
                    Forms\Components\Select::make('kategori')
                        ->options(array_combine(
                            Report::KATEGORI_VALID,
                            array_map(fn ($k) => str_replace('_', ' ', ucfirst($k)), Report::KATEGORI_VALID),
                        ))
                        ->required(),

                    Forms\Components\Textarea::make('deskripsi')
                        ->required()
                        ->minLength(10)
                        ->maxLength(1000)
                        ->rows(3),
                ]),

            Forms\Components\Section::make('Resolusi (Admin)')
                ->visible(fn (?Report $record): bool => $record !== null && ! $record->isPending())
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            Report::STATUS_PENDING   => 'Pending',
                            Report::STATUS_RESOLVED  => 'Resolved',
                            Report::STATUS_DISMISSED => 'Dismissed',
                        ])
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\DateTimePicker::make('resolved_at')
                        ->seconds(false)
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\Textarea::make('resolusi')
                        ->columnSpanFull()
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
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('reporter_type')
                    ->label('Pelapor')
                    ->badge()
                    ->colors([
                        'info'    => Report::REPORTER_PELANGGAN,
                        'warning' => Report::REPORTER_ZASHA,
                    ])
                    ->formatStateUsing(fn (Report $r): string => ucfirst($r->reporter_type).' #'.$r->reporter_id),

                Tables\Columns\TextColumn::make('target_type')
                    ->label('Target')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (Report $r): string => ucfirst($r->target_type).' #'.$r->target_id),

                Tables\Columns\TextColumn::make('kategori')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'penipuan', 'konten_terlarang' => 'danger',
                        'pelecehan', 'rating_palsu'    => 'warning',
                        default                        => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucfirst($state)))
                    ->searchable(),

                Tables\Columns\TextColumn::make('deskripsi')
                    ->limit(50)
                    ->tooltip(fn (Report $r) => $r->deskripsi)
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => Report::STATUS_PENDING,
                        'success' => Report::STATUS_RESOLVED,
                        'gray'    => Report::STATUS_DISMISSED,
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('resolver.name')
                    ->label('Admin')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dilaporkan')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Report::STATUS_PENDING   => 'Pending',
                        Report::STATUS_RESOLVED  => 'Resolved',
                        Report::STATUS_DISMISSED => 'Dismissed',
                    ]),

                Tables\Filters\SelectFilter::make('kategori')
                    ->options(array_combine(
                        Report::KATEGORI_VALID,
                        array_map(fn ($k) => str_replace('_', ' ', ucfirst($k)), Report::KATEGORI_VALID),
                    )),

                Tables\Filters\SelectFilter::make('target_type')
                    ->options([
                        Report::TARGET_ORDER     => 'Order',
                        Report::TARGET_RATING    => 'Rating',
                        Report::TARGET_PELANGGAN => 'Pelanggan',
                        Report::TARGET_ZASHA     => 'Zasha',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('resolve')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Report $r): bool => $r->isPending())
                    ->form([
                        Forms\Components\Textarea::make('resolusi')
                            ->label('Tindakan yang diambil')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->action(fn (Report $r, array $data) => static::actResolve($r, $data['resolusi'])),

                Tables\Actions\Action::make('dismiss')
                    ->label('Dismiss')
                    ->icon('heroicon-o-x-circle')
                    ->color('gray')
                    ->visible(fn (Report $r): bool => $r->isPending())
                    ->form([
                        Forms\Components\Textarea::make('alasan')
                            ->label('Alasan dismiss')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->requiresConfirmation()
                    ->action(fn (Report $r, array $data) => static::actDismiss($r, $data['alasan'])),

                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }

    /* =========================================================================
     | Action handlers (delegasi ke ReportService)
     | =======================================================================*/

    protected static function actResolve(Report $report, string $resolusi): void
    {
        try {
            app(ReportService::class)->resolveReport($report, Auth::id(), $resolusi);
            Notification::make()->title('Report di-resolve.')->success()->send();
        } catch (ReportException $e) {
            Notification::make()->title('Gagal resolve')->body($e->getMessage())->danger()->send();
        }
    }

    protected static function actDismiss(Report $report, string $alasan): void
    {
        try {
            app(ReportService::class)->dismissReport($report, Auth::id(), $alasan);
            Notification::make()->title('Report di-dismiss.')->warning()->send();
        } catch (ReportException $e) {
            Notification::make()->title('Gagal dismiss')->body($e->getMessage())->danger()->send();
        }
    }

    /* =========================================================================
     | Pages
     | =======================================================================*/

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('resolver:id,name');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListReports::route('/'),
            'create' => Pages\CreateReport::route('/create'),
            'view'   => Pages\ViewReport::route('/{record}'),
            'edit'   => Pages\EditReport::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['deskripsi', 'resolusi'];
    }
}
