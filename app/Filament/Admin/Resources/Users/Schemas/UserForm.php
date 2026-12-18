<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('Dados de acesso')
                    ->icon(Heroicon::OutlinedUser)
                    ->columnSpan(fn (string $operation): array => $operation === 'create' ? ['lg' => 3] : ['lg' => 2])
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label(fn (string $operation): string => $operation === 'create' ? 'Senha' : 'Nova senha')
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Deixe em branco para manter a senha atual.' : null)
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->rule(Password::default())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                    ]),
                Section::make('Situação')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columnSpan(['lg' => 1])
                    ->visibleOn('edit')
                    ->schema([
                        TextEntry::make('status')
                            ->label('Situação')
                            ->badge(),
                        IconEntry::make('is_platform_admin')
                            ->label('Super administrador')
                            ->boolean(),
                        TextEntry::make('last_login_at')
                            ->label('Último acesso')
                            ->dateTime()
                            ->placeholder('Nunca acessou'),
                    ]),
            ]);
    }
}
