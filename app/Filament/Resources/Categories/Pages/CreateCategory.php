<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Pages;

use Override;
use App\Filament\Components\CategoryPictureInput;
use App\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\Url;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    /** The category from which a new subcategory is added, see App\Filament\Components\Actions\CategoryCreateChildAction. */
    #[Url(as: 'parent')]
    public ?int $parentId = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CategoryPictureInput::getColumns($data);
    }
}
