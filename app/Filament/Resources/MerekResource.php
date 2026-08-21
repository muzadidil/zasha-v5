<?php

namespace App\Filament\Resources;

use App\Exports\MerekTemplateExport;
use App\Filament\Concerns\GatesAccessByPermission;
use App\Filament\Resources\MerekResource\Pages;
use App\Imports\MerekImport;
use App\Models\Merek;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Filament Resource: Merek (master merek produk — case-3).
 *
 * Panel: muzadidil → grup "Jastip". Reuse permission `manage_jastip`
 * (sama dengan SatuanProdukResource) — lookup kecil, bukan permission
 * baru per resource.
 */
class MerekResource extends Resource
{
    use GatesAccessByPermission;

    public const PERMISSION = 'manage_jastip';

    protected static ?string $model = Merek::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Jastip';

    protected static ?string $modelLabel = 'Merek';

    protected static ?string $pluralModelLabel = 'Merek';

    protected static ?int $navigationSort = 64;

    protected static ?string $navigationBadgeColor = 'warning';

    /**
     * Antrian usul merek dari seller (sub-tugas 3.4) — badge kuning di
     * navigasi supaya admin lihat ada yang perlu direview, pola sama
     * dengan ReportResource::getNavigationBadge().
     */
    public static function getNavigationBadge(): ?string
    {
        return (string) Merek::where('status', Merek::STATUS_PENDING)->count() ?: null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Merek')
                ->schema([
                    SpatieMediaLibraryFileUpload::make('logo_media')
                        ->label('Logo')
                        ->collection('logo')
                        ->image()
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1'])
                        ->maxSize(10240)
                        ->helperText('Opsional. Diupload admin saja — seller yang usul merek baru tidak bisa upload logo.'),

                    Forms\Components\TextInput::make('nama')
                        ->required()
                        ->maxLength(100)
                        ->unique(ignoreRecord: true),

                    Forms\Components\Select::make('kategoris')
                        ->label('Kategori Terkait')
                        ->relationship('kategoris', 'nama')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->helperText('Merek ini akan muncul di dropdown saat admin pilih kategori ini di form Produk Master.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('logo_media')
                    ->collection('logo')
                    ->conversion('thumb')
                    ->label('Logo')
                    ->square()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('produk_masters_count')
                    ->label('Jumlah Produk Master')
                    ->counts('produkMasters')
                    ->alignRight()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        Merek::STATUS_APPROVED => 'success',
                        Merek::STATUS_PENDING  => 'warning',
                        Merek::STATUS_REJECTED => 'danger',
                        default                => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('submittedBy.nama')
                    ->label('Diusulkan oleh')
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nama')
            ->headerActions([
                Tables\Actions\Action::make('downloadTemplate')
                    ->label('Download Template')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(fn () => Excel::download(new MerekTemplateExport, 'template-merek.xlsx')),

                Tables\Actions\Action::make('importExcel')
                    ->label('Import Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        Forms\Components\FileUpload::make('file')
                            ->label('File Excel')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                            ])
                            ->disk('local')
                            ->directory('imports/mereks')
                            ->visibility('private')
                            ->required()
                            ->helperText('Kolom wajib: nama. Kolom opsional: kategori (nama kategori produk, boleh lebih dari satu dipisah koma). Download template dulu kalau belum punya.'),
                    ])
                    ->action(function (array $data) {
                        $import = new MerekImport;
                        Excel::import($import, $data['file'], 'local');
                        Storage::disk('local')->delete($data['file']);

                        $body = "{$import->jumlahBerhasil} merek berhasil diimpor.";
                        if (! empty($import->errors)) {
                            $detail = collect($import->errors)
                                ->map(fn ($pesan, $baris) => "Baris {$baris}: {$pesan}")
                                ->implode("\n");
                            $body .= ' ' . count($import->errors) . ' baris dilewati:' . "\n" . $detail;
                        }
                        // Sub-tugas 3.12 — baris "mirip data existing" TERPISAH
                        // dari sukses/gagal di atas: baris ini SUDAH tersimpan
                        // (bukan ditolak), cuma perlu dicek manual admin.
                        if (! empty($import->warnings)) {
                            $detailMirip = collect($import->warnings)
                                ->map(fn ($pesan, $baris) => "Baris {$baris}: {$pesan}")
                                ->implode("\n");
                            $body .= "\n\n" . count($import->warnings) . ' baris mirip data existing (tetap disimpan, cek manual):' . "\n" . $detailMirip;
                        }

                        Notification::make()
                            ->title('Import Merek selesai')
                            ->body($body)
                            ->color(empty($import->errors) ? 'success' : ($import->jumlahBerhasil > 0 ? 'warning' : 'danger'))
                            ->persistent()
                            ->send();
                    }),

                Tables\Actions\Action::make('bulkLogo')
                    ->label('Upload Logo Massal')
                    ->icon('heroicon-o-photo')
                    ->color('gray')
                    ->form([
                        Forms\Components\FileUpload::make('logos')
                            ->label('File Logo')
                            ->multiple()
                            ->image()
                            ->maxSize(10240)
                            ->maxFiles(50)
                            ->disk('local')
                            ->directory('imports/merek-logos')
                            ->visibility('private')
                            ->preserveFilenames()
                            ->required()
                            ->helperText('Nama file (tanpa ekstensi) HARUS PERSIS sama dengan nama merek (case-insensitive). Maks 50 file, tiap file maks 10 MB, format JPG/PNG/WebP.'),
                    ])
                    ->action(function (array $data) {
                        $merekByNama = Merek::query()->get()
                            ->keyBy(fn (Merek $m) => mb_strtolower(trim($m->nama)));

                        $berhasil = 0;
                        $gagal = [];

                        foreach ($data['logos'] as $filePath) {
                            $namaAsli = basename($filePath);
                            $namaFile = mb_strtolower(trim(pathinfo(Storage::disk('local')->path($filePath), PATHINFO_FILENAME)));
                            $merek = $merekByNama->get($namaFile);

                            if ($merek === null) {
                                $gagal[$namaAsli] = 'Tidak ada merek dengan nama persis "'.pathinfo($namaAsli, PATHINFO_FILENAME).'".';
                                Storage::disk('local')->delete($filePath);

                                continue;
                            }

                            $merek->addMedia(Storage::disk('local')->path($filePath))
                                ->preservingOriginal()
                                ->toMediaCollection('logo');
                            Storage::disk('local')->delete($filePath);
                            $berhasil++;
                        }

                        $body = "{$berhasil} logo berhasil dipasang.";
                        if (! empty($gagal)) {
                            $detail = collect($gagal)
                                ->map(fn ($pesan, $nama) => "{$nama}: {$pesan}")
                                ->implode("\n");
                            $body .= ' '.count($gagal).' file dilewati:'."\n".$detail;
                        }

                        Notification::make()
                            ->title('Upload Logo Massal selesai')
                            ->body($body)
                            ->color(empty($gagal) ? 'success' : ($berhasil > 0 ? 'warning' : 'danger'))
                            ->persistent()
                            ->send();
                    }),

                // Case 21 — ikut filter/pencarian tabel yang sedang aktif.
                Tables\Actions\Action::make('downloadNamaTanpaLogo')
                    ->label('Download Nama (Belum Ada Logo)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->action(function (Tables\Table $table) {
                        $nama = $table->getLivewire()->getFilteredTableQuery()
                            ->whereDoesntHave('media', fn ($q) => $q->where('collection_name', 'logo'))
                            ->orderBy('nama')
                            ->pluck('nama')
                            ->implode("\n");

                        return response()->streamDownload(
                            fn () => print($nama),
                            'merek-belum-ada-logo.txt',
                        );
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Merek::STATUS_APPROVED => 'Approved',
                        Merek::STATUS_PENDING  => 'Pending',
                        Merek::STATUS_REJECTED => 'Rejected',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Merek $record) => $record->status === Merek::STATUS_PENDING)
                    ->action(fn (Merek $record) => $record->update(['status' => Merek::STATUS_APPROVED])),

                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (Merek $record) => $record->status === Merek::STATUS_PENDING)
                    ->form([
                        Forms\Components\Textarea::make('rejected_reason')
                            ->label('Alasan penolakan')
                            ->required(),
                    ])
                    ->action(fn (Merek $record, array $data) => $record->update([
                        'status'          => Merek::STATUS_REJECTED,
                        'rejected_reason' => $data['rejected_reason'],
                    ])),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Hapus merek?')
                    ->modalDescription('Produk master yang masih memakai merek ini akan menjadi tanpa merek (merek_id jadi null) — produk master TIDAK ikut terhapus.'),
            ])
            ->bulkActions([
                // Case 21 — versi bulk (lihat catatan di JastipProdukResource).
                Tables\Actions\BulkAction::make('downloadNamaTanpaLogoTerpilih')
                    ->label('Download Nama Terpilih (Belum Ada Logo)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                        $nama = $records
                            ->loadMissing('media')
                            ->filter(fn ($merek) => $merek->getMedia('logo')->isEmpty())
                            ->sortBy('nama')
                            ->pluck('nama')
                            ->implode("\n");

                        return response()->streamDownload(
                            fn () => print($nama),
                            'merek-belum-ada-logo.txt',
                        );
                    }),

                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListMereks::route('/'),
            'create' => Pages\CreateMerek::route('/create'),
            'edit'   => Pages\EditMerek::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama'];
    }
}
