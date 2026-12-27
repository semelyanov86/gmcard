<?php

declare(strict_types=1);

namespace App\Filament\Resources\Permissions\Pages;

use App\Enums\PermissionType;
use App\Filament\Components\Actions\RecordDeleteAction;
use App\Filament\Resources\Permissions\PermissionResource;
use Filament\Resources\Pages\EditRecord;
use Override;
use Spatie\Permission\Models\Permission;

class EditPermission extends EditRecord
{
    protected static string $resource = PermissionResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            RecordDeleteAction::make()
                ->hidden(static fn (Permission $record): bool => PermissionType::tryFrom($record->name) !== null),
        ];
    }
}
