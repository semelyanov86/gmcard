<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Pages;

use App\Models\Category;
use App\Filament\Components\CategoryPictureInput;
use App\Filament\Components\Actions\RecordDeleteAction;
use App\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            RecordDeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $category = $this->getRecord();
        assert($category instanceof Category);

        return CategoryPictureInput::getColumns($data, $category);
    }
}
