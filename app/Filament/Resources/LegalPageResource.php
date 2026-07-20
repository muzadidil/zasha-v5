<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\LegalPageResource\Pages;
use App\Models\LegalPage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament Resource: Halaman Legal.
 *
 * Panel: muzadidil → grup "Konten"
 *
 * Konten markdown (TOS, Privacy Policy, FAQ, Tentang, Hubungi Kami) untuk
 * app pelanggan & mitra — dibaca lewat GET /v1/legal/{slug} (public,
 * LegalPageApiController). Admin edit di sini, app langsung dapat konten
 * baru tanpa rebuild APK.
 *
 * Slug baku (di-seed LegalPageSeeder): tos-pelanggan, tos-mitra,
 * privacy-pelanggan, privacy-mitra, faq-pelanggan, faq-mitra, tentang,
 * hubungi-kami-pelanggan, hubungi-kami-mitra. Slug boleh ditambah bebas
 * lewat tombol "New" kalau perlu halaman baru nanti.
 */
class LegalPageResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_legal_pages';

    protected static ?string $model = LegalPage::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Konten';

    protected static ?string $modelLabel = 'Halaman Legal';

    protected static ?string $pluralModelLabel = 'Halaman Legal';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Halaman')
                ->schema([
                    Forms\Components\TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(60)
                        ->unique(ignoreRecord: true)
                        ->regex('/^[a-z0-9-]+$/')
                        ->helperText(
                            'Dibaca app via GET /v1/legal/{slug} — TIDAK BOLEH diubah setelah '
                            . 'dibuat (app hardcode slug ini). Slug baku: tos-pelanggan, tos-mitra, '
                            . 'privacy-pelanggan, privacy-mitra, faq-pelanggan, faq-mitra, tentang, '
                            . 'hubungi-kami-pelanggan, hubungi-kami-mitra.'
                        )
                        ->disabled(fn (?LegalPage $record): bool => $record !== null)
                        ->dehydrated(),

                    Forms\Components\TextInput::make('judul')
                        ->label('Judul')
                        ->required()
                        ->maxLength(200),

                    Forms\Components\MarkdownEditor::make('konten')
                        ->label('Konten (Markdown)')
                        ->required()
                        ->columnSpanFull()
                        ->fileAttachmentsDisk('public')
                        ->fileAttachmentsDirectory('legal-pages')
                        ->helperText('Ditulis dalam format Markdown — app parse & render apa adanya.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('judul')
                    ->label('Judul')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Terakhir Update')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('slug')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLegalPages::route('/'),
            'create' => Pages\CreateLegalPage::route('/create'),
            'edit'   => Pages\EditLegalPage::route('/{record}/edit'),
        ];
    }
}
