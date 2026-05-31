<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\AppReleaseResource\Pages;
use App\Models\AppRelease;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: Rilis Aplikasi.
 *
 * Panel: muzadidil → grup "Master Data"
 *
 * 6 baris fix: (pelanggan|mitra) × (web|playstore|ios).
 * Create & Delete dimatikan — admin hanya EDIT version + url.
 * updated_at otomatis terupdate setiap save (Laravel default).
 */
class AppReleaseResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_app_releases';

    protected static ?string $model = AppRelease::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Rilis Aplikasi';

    protected static ?string $pluralModelLabel = 'Rilis Aplikasi';

    protected static ?int $navigationSort = 60;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Info Rilis')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('app_type')
                        ->label('Aplikasi')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\TextInput::make('platform')
                        ->label('Platform')
                        ->disabled()
                        ->dehydrated(false),

                    Forms\Components\TextInput::make('version')
                        ->label('Versi')
                        ->maxLength(30)
                        ->placeholder('1.2.0')
                        ->helperText('Nomor versi terbaru (mis. 1.2.0). Kosongkan jika belum ada rilis.'),

                    Forms\Components\TextInput::make('url')
                        ->label('URL Download / Store')
                        ->maxLength(500)
                        ->url()
                        ->placeholder('https://...')
                        ->helperText('Link APK (web) atau link Play Store / App Store.')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('app_type')
                    ->label('Aplikasi')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pelanggan' => 'Pelanggan',
                        'mitra'     => 'Mitra',
                        default     => ucfirst($state),
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('platform')
                    ->label('Platform')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'web'       => 'Web',
                        'playstore' => 'Play Store',
                        'ios'       => 'App Store (iOS)',
                        default     => ucfirst($state),
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('version')
                    ->label('Versi')
                    ->placeholder('—')
                    ->copyable(),

                Tables\Columns\TextColumn::make('url')
                    ->label('URL')
                    ->placeholder('—')
                    ->limit(50)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Terakhir Update')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('app_type')
            ->paginated(false)   // 6 baris fix, tidak perlu paginasi
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);   // tidak ada bulk action
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppReleases::route('/'),
            'edit'  => Pages\EditAppRelease::route('/{record}/edit'),
            // Create & Delete sengaja tidak didaftarkan
        ];
    }
}
