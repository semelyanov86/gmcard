<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use Filament\Actions\CreateAction;
use Illuminate\Database\Eloquent\Model;

/**
 * Puts a new record after the others in a list whose order people change by dragging the rows.
 */
final class LastPlaceCreateAction
{
    /**
     * @param  class-string<Model>  $model
     */
    public static function make(string $model, string $column = 'sort_order'): CreateAction
    {
        return CreateAction::make()
            ->mutateDataUsing(static function (array $data) use ($model, $column): array {
                $last = $model::query()->max($column);

                return [...$data, $column => is_numeric($last) ? (int) $last + 1 : 1];
            });
    }
}
