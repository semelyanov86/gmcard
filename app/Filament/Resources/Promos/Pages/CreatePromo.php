<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Pages;

use App\Filament\Resources\Promos\PromoResource;
use App\Models\Promo;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Override;

class CreatePromo extends CreateRecord
{
    protected static string $resource = PromoResource::class;

    /**
     * @param  array{daily_start_time: string|null, daily_end_time: string|null, ...}  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            ...Arr::except($data, ['daily_start_time', 'daily_end_time']),
            ...(new Promo())->schedule()->hourChanges($data['daily_start_time'], $data['daily_end_time']),
        ];
    }
}
