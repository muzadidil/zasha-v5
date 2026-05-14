<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\BugReportResource\Pages;
use App\Models\BugReport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

/**
 * Filament Resource: BugReport — laporan bug teknis.
 *
 * Panel: muzadidil → grup "Moderasi"
 * Beda dengan Report (moderasi konten antar user) — fokus issue aplikasi.
 */
class BugReportResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_bug_reports';

    protected static ?string $model = BugReport::class;

    protected static ?string $navigationIcon = 'heroicon-o-bug-ant';

    protected static ?string $navigationGroup = 'Moderasi';

    protected static ?string $modelLabel = 'Bug Report';

    protected static ?string $pluralModelLabel = 'Bug Reports';

    protected static ?int $navigationSort = 67;

    protected static ?string $navigationBadgeColor = 'warning';

    public static function getNavigationBadge(): ?string
    {
        return (string) BugReport::open()->count() ?: null;
    }

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Detail Bug')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->label('Judul')
                        ->required()
                        ->maxLength(200)
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('deskripsi')
                        ->required()
                        ->rows(4)
                        ->minLength(10)
                        ->columnSpanFull()
                        ->helperText('Sebutkan langkah reproduce, expected vs actual, dan dampaknya.'),

                    Forms\Components\Select::make('severity')
                        ->options([
                            BugReport::SEVERITY_LOW      => 'Low',
                            BugReport::SEVERITY_MEDIUM   => 'Medium',
                            BugReport::SEVERITY_HIGH     => 'High',
                            BugReport::SEVERITY_CRITICAL => 'Critical',
                        ])
                        ->default(BugReport::SEVERITY_LOW)
                        ->required(),

                    Forms\Components\Select::make('kategori')
                        ->options([
                            BugReport::KATEGORI_UI             => 'UI/Tampilan',
                            BugReport::KATEGORI_FUNGSIONALITAS => 'Fungsionalitas',
                            BugReport::KATEGORI_PERFORMA       => 'Performa',
                            BugReport::KATEGORI_KEAMANAN       => 'Keamanan',
                            BugReport::KATEGORI_LAINNYA        => 'Lainnya',
                        ])
                        ->default(BugReport::KATEGORI_LAINNYA)
                        ->required(),
                ]),

            Forms\Components\Section::make('Pelapor')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('reporter_type')
                        ->label('Tipe Pelapor')
                        ->options([
                            BugReport::REPORTER_PELANGGAN => 'Pelanggan',
                            BugReport::REPORTER_ZASHA     => 'Mitra (Zasha)',
                            BugReport::REPORTER_ADMIN     => 'Admin',
                            BugReport::REPORTER_ANONIM    => 'Anonim',
                        ])
                        ->default(BugReport::REPORTER_ANONIM),

                    Forms\Components\TextInput::make('reporter_id')
                        ->label('Reporter ID')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('ID user (pelanggans/zashas/users)'),

                    Forms\Components\TextInput::make('reporter_name')
                        ->label('Nama')
                        ->maxLength(100),

                    Forms\Components\TextInput::make('reporter_contact')
                        ->label('Kontak (HP/Email)')
                        ->maxLength(100),
                ]),

            Forms\Components\Section::make('Context Teknis')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('url')
                        ->label('URL Kejadian')
                        ->maxLength(500)
                        ->columnSpanFull()
                        ->placeholder('https://zasha.online/order/saya'),

                    Forms\Components\TextInput::make('browser')
                        ->label('Browser / Device')
                        ->maxLength(200)
                        ->columnSpanFull()
                        ->placeholder('Chrome 130 Windows 10 / Safari iOS 17 iPhone 14'),

                    Forms\Components\FileUpload::make('screenshot_path')
                        ->label('Screenshot')
                        ->image()
                        ->disk('local')
                        ->directory('bug-screenshots')
                        ->visibility('private')
                        ->maxSize(5120)
                        ->columnSpanFull()
                        ->helperText('Max 5 MB. Opsional tapi sangat membantu.'),
                ])
                ->collapsed(fn (?BugReport $record) => $record !== null && ! $record->url),

            Forms\Components\Section::make('Resolusi')
                ->visible(fn (?BugReport $record): bool => $record !== null)
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('status')
                        ->options([
                            BugReport::STATUS_OPEN        => 'Open',
                            BugReport::STATUS_IN_PROGRESS => 'In Progress',
                            BugReport::STATUS_RESOLVED    => 'Resolved',
                            BugReport::STATUS_WONTFIX     => 'Wontfix',
                        ])
                        ->required(),

                    Forms\Components\DateTimePicker::make('handled_at')
                        ->seconds(false)
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\Textarea::make('catatan_admin')
                        ->columnSpanFull()
                        ->rows(3)
                        ->maxLength(2000)
                        ->placeholder('Detail tindakan / commit yang fix / alasan wontfix...'),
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

                Tables\Columns\TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn (BugReport $r) => $r->title)
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('severity')
                    ->badge()
                    ->color(fn (BugReport $r): string => $r->getSeverityColor())
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('kategori')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                Tables\Columns\TextColumn::make('reporter_type')
                    ->label('Pelapor')
                    ->badge()
                    ->colors([
                        'info'    => BugReport::REPORTER_PELANGGAN,
                        'warning' => BugReport::REPORTER_ZASHA,
                        'success' => BugReport::REPORTER_ADMIN,
                        'gray'    => BugReport::REPORTER_ANONIM,
                    ])
                    ->formatStateUsing(fn ($state): string => ucfirst($state ?? '-'))
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (BugReport $r): string => $r->getStatusColor())
                    ->formatStateUsing(fn (string $state): string => str_replace('_', ' ', ucfirst($state)))
                    ->sortable(),

                Tables\Columns\TextColumn::make('handler.name')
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
                        BugReport::STATUS_OPEN        => 'Open',
                        BugReport::STATUS_IN_PROGRESS => 'In Progress',
                        BugReport::STATUS_RESOLVED    => 'Resolved',
                        BugReport::STATUS_WONTFIX     => 'Wontfix',
                    ]),

                Tables\Filters\SelectFilter::make('severity')
                    ->options([
                        BugReport::SEVERITY_LOW      => 'Low',
                        BugReport::SEVERITY_MEDIUM   => 'Medium',
                        BugReport::SEVERITY_HIGH     => 'High',
                        BugReport::SEVERITY_CRITICAL => 'Critical',
                    ]),

                Tables\Filters\SelectFilter::make('kategori')
                    ->options([
                        BugReport::KATEGORI_UI             => 'UI/Tampilan',
                        BugReport::KATEGORI_FUNGSIONALITAS => 'Fungsionalitas',
                        BugReport::KATEGORI_PERFORMA       => 'Performa',
                        BugReport::KATEGORI_KEAMANAN       => 'Keamanan',
                        BugReport::KATEGORI_LAINNYA        => 'Lainnya',
                    ]),

                Tables\Filters\SelectFilter::make('reporter_type')
                    ->label('Pelapor')
                    ->options([
                        BugReport::REPORTER_PELANGGAN => 'Pelanggan',
                        BugReport::REPORTER_ZASHA     => 'Mitra',
                        BugReport::REPORTER_ADMIN     => 'Admin',
                        BugReport::REPORTER_ANONIM    => 'Anonim',
                    ]),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('mark_in_progress')
                    ->label('Take')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->visible(fn (BugReport $r): bool => $r->isOpen())
                    ->action(fn (BugReport $r) => static::actMarkInProgress($r))
                    ->requiresConfirmation(),

                Tables\Actions\Action::make('mark_resolved')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (BugReport $r): bool => $r->isOpen() || $r->isInProgress())
                    ->form([
                        Forms\Components\Textarea::make('catatan_admin')
                            ->label('Catatan resolusi')
                            ->required()
                            ->rows(3)
                            ->maxLength(2000),
                    ])
                    ->action(fn (BugReport $r, array $data) => static::actMarkResolved($r, $data['catatan_admin']))
                    ->requiresConfirmation(),

                Tables\Actions\Action::make('mark_wontfix')
                    ->label('Wontfix')
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->visible(fn (BugReport $r): bool => $r->isOpen() || $r->isInProgress())
                    ->form([
                        Forms\Components\Textarea::make('catatan_admin')
                            ->label('Alasan wontfix')
                            ->required()
                            ->rows(3)
                            ->maxLength(2000),
                    ])
                    ->action(fn (BugReport $r, array $data) => static::actMarkWontfix($r, $data['catatan_admin']))
                    ->requiresConfirmation(),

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
     | Action handlers
     | =======================================================================*/

    protected static function actMarkInProgress(BugReport $bug): void
    {
        $bug->forceFill([
            'status'     => BugReport::STATUS_IN_PROGRESS,
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ])->save();

        Notification::make()->title('Bug di-take.')->info()->send();
    }

    protected static function actMarkResolved(BugReport $bug, string $catatan): void
    {
        $bug->forceFill([
            'status'        => BugReport::STATUS_RESOLVED,
            'catatan_admin' => $catatan,
            'handled_by'    => $bug->handled_by ?? Auth::id(),
            'handled_at'    => $bug->handled_at ?? now(),
        ])->save();

        Notification::make()->title('Bug resolved.')->success()->send();
    }

    protected static function actMarkWontfix(BugReport $bug, string $catatan): void
    {
        $bug->forceFill([
            'status'        => BugReport::STATUS_WONTFIX,
            'catatan_admin' => $catatan,
            'handled_by'    => $bug->handled_by ?? Auth::id(),
            'handled_at'    => $bug->handled_at ?? now(),
        ])->save();

        Notification::make()->title('Bug ditandai wontfix.')->warning()->send();
    }

    /* =========================================================================
     | Eloquent / Pages
     | =======================================================================*/

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with('handler:id,name');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListBugReports::route('/'),
            'create' => Pages\CreateBugReport::route('/create'),
            'view'   => Pages\ViewBugReport::route('/{record}'),
            'edit'   => Pages\EditBugReport::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'deskripsi', 'catatan_admin'];
    }
}
