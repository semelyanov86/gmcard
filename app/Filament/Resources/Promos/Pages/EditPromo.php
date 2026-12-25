<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Pages;

use App\Filament\Resources\Promos\PromoResource;
use App\Models\Promo;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Override;

class EditPromo extends EditRecord
{
    protected static string $resource = PromoResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $schedule = $this->getPromo()->schedule();

        return [...$data, 'daily_start_time' => $schedule->start, 'daily_end_time' => $schedule->end];
    }

    /**
     * @param  array{daily_start_time: string|null, daily_end_time: string|null, ...}  $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [
            ...Arr::except($data, ['daily_start_time', 'daily_end_time']),
            ...$this->getPromo()->schedule()->hourChanges($data['daily_start_time'], $data['daily_end_time']),
        ];
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    private function getPromo(): Promo
    {
        $promo = $this->getRecord();
        assert($promo instanceof Promo);

        return $promo;
    }
}
