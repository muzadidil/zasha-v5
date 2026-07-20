<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

/**
 * Filament custom Page: Pengaturan Sistem.
 *
 * Page (bukan Resource) karena cuma 1 "record" (settings global). Pakai
 * Tabs untuk pisahkan 3 group: Tokopay / Google Maps / Firebase.
 *
 * Storage: key-value di tabel `settings`. Form load semua key dari DB,
 * submit save back via batched DB::transaction.
 *
 * Cache auto-flush via Setting::booted() — pemakai (TokopayService dll)
 * langsung lihat perubahan tanpa perlu config:cache.
 *
 * Hanya admin yang login Filament yang bisa akses (lihat
 * MuzadidilPanelProvider middleware).
 */
class Pengaturan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Pengaturan';

    protected static ?string $title = 'Pengaturan Sistem';

    protected static ?int $navigationSort = 99;     // paling bawah di sidebar

    protected static string $view = 'filament.pages.pengaturan';

    /** Akses Pengaturan: hanya super_admin (kelola API keys & secret). */
    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && $user->can('manage_settings');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    /** Bind data form state. */
    public ?array $data = [];

    public function mount(): void
    {
        // Load semua setting jadi flat array key→value
        $values = Setting::query()->pluck('value', 'key')->toArray();
        $this->form->fill($values);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Settings')
                    ->tabs([
                        Tabs\Tab::make('Tokopay')
                            ->icon('heroicon-o-credit-card')
                            ->badge('Payment')
                            ->schema($this->buildGroupFields('tokopay')),

                        Tabs\Tab::make('Google Maps')
                            ->icon('heroicon-o-map')
                            ->badge('Maps API')
                            ->schema($this->buildGroupFields('google_maps')),

                        Tabs\Tab::make('Firebase')
                            ->icon('heroicon-o-fire')
                            ->badge('Notification')
                            ->schema($this->buildGroupFields('firebase')),

                        Tabs\Tab::make('Polling')
                            ->icon('heroicon-o-arrow-path')
                            ->badge('Realtime Fallback')
                            ->schema($this->buildGroupFields('polling')),

                        Tabs\Tab::make('App Version')
                            ->icon('heroicon-o-device-phone-mobile')
                            ->badge('Force Update')
                            ->schema($this->buildGroupFields('app_version')),
                    ])
                    ->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    /**
     * Bangun array Filament Form fields berdasarkan setting di DB
     * untuk satu group tertentu. Setiap setting jadi 1 input (text/
     * password/textarea) sesuai kolom `type`.
     *
     * @return array<\Filament\Forms\Components\Field>
     */
    protected function buildGroupFields(string $group): array
    {
        $settings = Setting::query()
            ->where('group', $group)
            ->orderBy('urutan')
            ->get();

        if ($settings->isEmpty()) {
            return [
                Forms\Components\Placeholder::make('empty_'.$group)
                    ->label('')
                    ->content('Belum ada setting untuk group ini. Jalankan: php artisan db:seed --class=SettingSeeder'),
            ];
        }

        return $settings->map(function (Setting $s) {
            $field = match ($s->type) {
                'password' => Forms\Components\TextInput::make($s->key)
                    ->password()
                    ->revealable(),
                'textarea' => Forms\Components\Textarea::make($s->key)->rows(6),
                'boolean'  => Forms\Components\Toggle::make($s->key),
                'number'   => Forms\Components\TextInput::make($s->key)
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(300),
                default    => Forms\Components\TextInput::make($s->key),
            };

            return $field
                ->label($s->label)
                ->helperText($s->description)
                ->columnSpanFull();
        })->all();
    }

    /**
     * Save handler — di-call dari tombol "Simpan".
     */
    public function save(): void
    {
        $values = $this->form->getState();

        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                // Toggle field kirim PHP bool asli. PDO bind bool → string
                // implisit ('' untuk false, BUKAN '0') — Setting::get()
                // treat string kosong sebagai "belum di-set" dan jatuh ke
                // default. Tanpa cast eksplisit ini, mematikan toggle malah
                // tidak pernah tersimpan sebagai "mati". Cast eksplisit ke
                // '1'/'0' supaya representasi selalu jelas.
                $stored = is_bool($value) ? ($value ? '1' : '0') : $value;

                Setting::query()
                    ->where('key', $key)
                    ->update(['value' => $stored]);
            }
        });

        // Force flush cache supaya semua user langsung lihat update
        Setting::flushCache();

        Notification::make()
            ->title('Pengaturan disimpan.')
            ->body('Cache otomatis di-refresh. Tidak perlu restart server.')
            ->success()
            ->send();
    }

    /**
     * Action di header — tombol Simpan.
     */
    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('Simpan')
                ->icon('heroicon-o-check')
                ->color('success')
                ->action('save'),
        ];
    }
}
