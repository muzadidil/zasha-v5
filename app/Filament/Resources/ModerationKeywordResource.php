<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\ModerationKeywordResource\Pages;
use App\Models\ModerationKeyword;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Filament Resource: ModerationKeyword.
 *
 * Panel: muzadidil → grup "Moderasi"
 *
 * Catatan: model hook saved/deleted otomatis flush cache, jadi admin tidak
 * perlu `php artisan cache:clear` setelah CRUD.
 */
class ModerationKeywordResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_moderation_keywords';

    protected static ?string $model = ModerationKeyword::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'Moderasi';

    protected static ?string $modelLabel = 'Keyword Moderasi';

    protected static ?string $pluralModelLabel = 'Keyword Moderasi';

    protected static ?int $navigationSort = 65;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Keyword')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('keyword')
                        ->required()
                        ->maxLength(100)
                        ->unique(ignoreRecord: true)
                        ->helperText('Case-insensitive, substring match (cth: "narkoba" akan match juga "menarkoba").'),

                    Forms\Components\Select::make('jenis')
                        ->options([
                            ModerationKeyword::JENIS_BLACKLIST => 'Blacklist (BLOCK order)',
                            ModerationKeyword::JENIS_SENSITIF  => 'Sensitif (tag review)',
                        ])
                        ->required()
                        ->default(ModerationKeyword::JENIS_BLACKLIST),

                    Forms\Components\Textarea::make('catatan')
                        ->maxLength(255)
                        ->rows(2)
                        ->columnSpanFull()
                        ->helperText('Alasan keyword ini ditambahkan (untuk audit).'),

                    Forms\Components\TextInput::make('urutan')
                        ->numeric()
                        ->default(100)
                        ->minValue(0)
                        ->maxValue(9999),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Nonaktifkan tanpa hapus untuk audit trail.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('keyword')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('jenis')
                    ->badge()
                    ->colors([
                        'danger'  => ModerationKeyword::JENIS_BLACKLIST,
                        'warning' => ModerationKeyword::JENIS_SENSITIF,
                    ])
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                Tables\Columns\TextColumn::make('urutan')
                    ->label('#')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('catatan')
                    ->limit(50)
                    ->tooltip(fn (ModerationKeyword $r) => $r->catatan)
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('urutan')
            ->filters([
                Tables\Filters\SelectFilter::make('jenis')
                    ->options([
                        ModerationKeyword::JENIS_BLACKLIST => 'Blacklist',
                        ModerationKeyword::JENIS_SENSITIF  => 'Sensitif',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListModerationKeywords::route('/'),
            'create' => Pages\CreateModerationKeyword::route('/create'),
            'edit'   => Pages\EditModerationKeyword::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['keyword', 'catatan'];
    }
}
