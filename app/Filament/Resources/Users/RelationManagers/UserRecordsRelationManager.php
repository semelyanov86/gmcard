<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Override;

/**
 * Records of one user below the form. The table, its actions and the rights are those of the section of these records.
 */
abstract class UserRecordsRelationManager extends RelationManager
{
    #[Override]
    final public function table(Table $table): Table
    {
        $table->getColumn('user.name')?->hidden();
        $table->getFilter('user_id')?->hidden();

        return $table->toolbarActions([]);
    }
}
