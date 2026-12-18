<?php

namespace App\Filament\Admin\Resources\Organizations\Actions;

use App\Enums\OrganizationStatus;
use App\Models\Organization;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class OrganizationStatusActions
{
    /**
     * @return array<Action>
     */
    public static function make(): array
    {
        return [
            self::action('activate', 'Ativar', OrganizationStatus::Active,
                'Os usuários vinculados voltam a acessar o painel da organização.'),
            self::action('suspend', 'Suspender', OrganizationStatus::Suspended,
                'Os usuários vinculados perdem o acesso até a organização ser reativada. Nenhum dado é apagado.'),
            self::action('inactivate', 'Inativar', OrganizationStatus::Inactive,
                'A organização deixa de ser usada. Os dados são mantidos e ela pode ser reativada depois.'),
        ];
    }

    private static function action(string $name, string $label, OrganizationStatus $target, string $description): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($target->getIcon())
            ->color($target->getColor())
            ->visible(fn (Organization $record): bool => $record->status !== $target)
            ->requiresConfirmation()
            ->modalHeading(fn (Organization $record): string => "{$label} {$record->name}?")
            ->modalDescription($description)
            ->action(function (Organization $record) use ($target): void {
                $record->update(['status' => $target]);

                Notification::make()
                    ->title("Organização {$record->name}: {$target->getLabel()}")
                    ->success()
                    ->send();
            });
    }
}
