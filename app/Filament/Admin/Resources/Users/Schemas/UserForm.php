<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $operation) => $operation === 'create')
                    ->helperText('Leave blank to keep the existing password on edit.'),
                Select::make('roles')
                    ->relationship('roles', 'name')
                    ->options(Role::pluck('name', 'id'))
                    ->multiple()
                    ->preload(),
                Checkbox::make('is_active')
                    ->label('Active account')
                    ->default(true),
            ]);
    }
}
