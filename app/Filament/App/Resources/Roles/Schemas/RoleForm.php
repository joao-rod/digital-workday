<?php

namespace App\Filament\App\Resources\Roles\Schemas;

use App\Actions\Authorization\SyncPermissions;
use App\Filament\Actions\RoleFields;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Unique;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Papel')
                    ->icon(Heroicon::OutlinedKey)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule
                                ->where('organization_id', Filament::getTenant()?->getKey())
                                ->where('guard_name', SyncPermissions::GUARD)),
                    ]),
                Section::make('Permissões')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->description('Marque o que este papel pode fazer na organização.')
                    ->schema(RoleFields::permissionSections()),
            ]);
    }
}
