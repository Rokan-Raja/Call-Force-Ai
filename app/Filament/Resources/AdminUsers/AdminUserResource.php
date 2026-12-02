<?php

namespace App\Filament\Resources\AdminUsers;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AdminUserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'admin-users';

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Admin user';

    protected static ?string $pluralModelLabel = 'Admin users';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Admin account')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('role')
                            ->options(self::adminRoleOptions())
                            ->required()
                            ->default(UserRole::Support->value)
                            ->disabled(fn (?User $record): bool => $record !== null && $record->id === Filament::auth()->id()),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->maxLength(64)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Leave blank to keep the current password when editing.'),
                        Forms\Components\TextInput::make('password_confirmation')
                            ->label('Confirm password')
                            ->password()
                            ->revealable()
                            ->maxLength(64)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->same('password')
                            ->dehydrated(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => ucfirst(str_replace('_', ' ', $state->value)))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (User $record): bool => $record->id !== Filament::auth()->id()),
            ])
            ->defaultSort('name')
            ->persistFiltersInSession();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAdminUsers::route('/'),
            'create' => Pages\CreateAdminUser::route('/create'),
            'edit' => Pages\EditAdminUser::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function adminRoleOptions(): array
    {
        $options = [];

        foreach (UserRole::staff() as $role) {
            $options[$role->value] = ucfirst(str_replace('_', ' ', $role->value));
        }

        return $options;
    }

    public static function getEloquentQuery(): Builder
    {
        $adminRoles = array_map(
            static fn (UserRole $role): string => $role->value,
            UserRole::staff(),
        );

        return parent::getEloquentQuery()
            ->whereIn('role', $adminRoles);
    }

    public static function canViewAny(): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return (Filament::auth()->user()?->isSuperAdmin() ?? false)
            && $record->id !== Filament::auth()->id();
    }
}
