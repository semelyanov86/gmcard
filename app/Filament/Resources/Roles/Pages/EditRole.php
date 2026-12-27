<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Enums\RoleType;
use App\Filament\Components\Actions\RecordDeleteAction;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\EditRecord;
use Override;
use Spatie\Permission\Models\Role;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            RecordDeleteAction::make()
                ->hidden(static fn (Role $record): bool => RoleType::tryFrom($record->name) !== null),
        ];
    }
}
