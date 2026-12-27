<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class CategoryCreateChildAction
{
    public static function make(string $name = 'createChild'): Action
    {
        return Action::make($name)
            ->label('Добавить подкатегорию')
            ->icon(Heroicon::Plus)
            ->visible(static fn (): bool => CategoryResource::canCreate())
            ->url(static fn (Category $record): string => CategoryResource::getUrl('create', ['parent' => $record->id]));
    }
}
