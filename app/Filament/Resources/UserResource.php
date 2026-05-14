<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Filament Resource: User (admin panel users).
 *
 * Hanya super_admin yang bisa akses — dipakai untuk CRUD admin lain
 * (assign role super_admin / admin biasa, reset password, dll).
 *
 * Panel: muzadidil → grup "Pengguna"
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Pengguna';

    protected static ?string $modelLabel = 'Admin';

    protected static ?string $pluralModelLabel = 'Admins';

    protected static ?int $navigationSort = 1;

    /** Hanya super_admin yang punya akses (lewat permission manage_admins). */
    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage_admins') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    /* =========================================================================
     | Form
     | =======================================================================*/

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Data Admin')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nama')
                        ->required()
                        ->maxLength(100),

                    Forms\Components\TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(150),

                    // Password — required saat create, optional saat edit
                    Forms\Components\TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->dehydrated(fn ($state) => filled($state))
                        ->required(fn (string $context): bool => $context === 'create')
                        ->minLength(8)
                        ->helperText('Min 8 karakter. Kosongkan saat edit kalau tidak mau ubah.')
                        ->dehydrateStateUsing(fn ($state) => Hash::make($state)),

                    Forms\Components\Select::make('roles')
                        ->label('Role')
                        ->relationship('roles', 'name')
                        ->options(Role::query()->where('guard_name', 'web')->pluck('name', 'name'))
                        ->required()
                        ->preload()
                        ->helperText('super_admin = akses penuh. admin = operasional saja (tanpa Pengaturan).'),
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
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        User::ROLE_SUPER_ADMIN => 'danger',
                        User::ROLE_ADMIN       => 'info',
                        default                => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->label('Filter Role'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (User $record, Tables\Actions\DeleteAction $action) {
                        // Jangan biarkan super_admin terakhir di-hapus
                        if ($record->hasRole(User::ROLE_SUPER_ADMIN)) {
                            $superCount = User::role(User::ROLE_SUPER_ADMIN)->count();
                            if ($superCount <= 1) {
                                $action->cancel();
                                \Filament\Notifications\Notification::make()
                                    ->title('Tidak bisa hapus super_admin terakhir.')
                                    ->body('Harus ada minimal 1 super_admin di sistem.')
                                    ->danger()
                                    ->send();
                            }
                        }
                        // Jangan biarkan user hapus dirinya sendiri
                        if ($record->id === auth()->id()) {
                            $action->cancel();
                            \Filament\Notifications\Notification::make()
                                ->title('Tidak bisa hapus akun sendiri.')
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit'   => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
