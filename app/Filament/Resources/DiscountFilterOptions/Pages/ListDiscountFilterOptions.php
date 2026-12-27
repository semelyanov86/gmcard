<?php

declare(strict_types=1);

namespace App\Filament\Resources\DiscountFilterOptions\Pages;

use Illuminate\Support\Facades\DB;
use Filament\Support\Components\Attributes\Exposed;
use App\Filament\Resources\DiscountFilterOptions\DiscountFilterOptionResource;
use App\Filament\Components\Actions\LastPlaceCreateAction;
use App\Models\DiscountFilterOption;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListDiscountFilterOptions extends ListRecords
{
    protected static string $resource = DiscountFilterOptionResource::class;

    /**
     * No two thresholds may share a place even for a moment, so all of them first leave the places that are given out.
     *
     * @param  array<int|string>  $order
     */
    #[Exposed]
    #[Override]
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        if (! $this->getTable()->isReorderable()) {
            return;
        }

        DB::transaction(static function () use ($order): void {
            $options = DiscountFilterOption::query()->orderBy('sort_order')->lockForUpdate()->get();
            $ids = array_map(static fn (DiscountFilterOption $option): int => $option->id, $options->all());
            $dragged = array_values(array_unique(array_intersect(array_map(intval(...), $order), $ids)));
            $places = array_map(static fn (DiscountFilterOption $option): int => $option->sort_order, $options->all());
            $remaining = $dragged;
            DiscountFilterOption::query()->increment('sort_order', max([$options->count(), ...$places]));

            foreach ($ids as $index => $id) {
                // The dragged ones change places with each other, the rest stay.
                $newId = in_array($id, $dragged, true) ? array_shift($remaining) : $id;
                DiscountFilterOption::query()->whereKey($newId)->update(['sort_order' => $index + 1]);
            }
        });

        $this->flushCachedTableRecords();
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            LastPlaceCreateAction::make(DiscountFilterOption::class),
        ];
    }
}
