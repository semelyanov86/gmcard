<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Enums\RoleType;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Override;
use Spatie\Permission\Models\Role;

/**
 * Only a super admin gives any role. The query limits both the options and what the form accepts.
 */
class RolesSelect extends Select
{
    #[Override]
    public static function make(?string $name = 'roles'): static
    {
        return parent::make($name)
            ->label('Роли')
            ->multiple()
            ->relationship('roles', 'name', static fn (Builder $query): Builder => auth()->user()?->isSuperAdmin()
                ? $query
                : $query->whereIn('name', RoleType::adminAssignable()))
            ->getOptionLabelFromRecordUsing(static fn (Role $record): string => RoleType::labelOf($record->name))
            ->preload();
    }
}
