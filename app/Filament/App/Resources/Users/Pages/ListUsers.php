<?php

namespace App\Filament\App\Resources\Users\Pages;

use App\Filament\Actions\InviteUserAction;
use App\Filament\App\Resources\Users\UserResource;
use App\Models\Organization;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            InviteUserAction::make(function (): Organization {
                /** @var Organization */
                return Filament::getTenant();
            }),
        ];
    }
}
