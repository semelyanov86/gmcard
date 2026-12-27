<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Pages;

use App\Enums\Promo\PromoState;
use App\Filament\Resources\Promos\Concerns\RemembersShownPromo;
use App\Filament\Resources\Promos\PromoResource;
use App\Models\Promo;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ListPromos extends ListRecords
{
    use RemembersShownPromo;

    protected static string $resource = PromoResource::class;

    /**
     * @param  Builder<Promo>  $query
     * @return Builder<Promo>
     */
    private static function keepState(Builder $query, PromoState $state): Builder
    {
        return $query->inState($state);
    }

    #[Override]
    public function getTabs(): array
    {
        $states = [
            PromoState::MODERATION,
            PromoState::ACTIVE,
            PromoState::SCHEDULED,
            PromoState::COMPLETED,
            PromoState::REJECTED,
            PromoState::DRAFT,
        ];
        $tabs = ['all' => Tab::make('Все')->badge(Promo::query()->count())->badgeColor('gray')];

        foreach ($states as $state) {
            $count = Promo::query()->inState($state)->count();
            $tabs[$state->value] = Tab::make($state->pluralLabel())
                ->badge($count)
                ->badgeColor($count === 0 ? 'gray' : $state->color())
                ->modifyQueryUsing(static fn (Builder $query): Builder => self::keepState($query, $state))
                // A promo that leaves the tab while its window is open has to be found, so that the answer is shown.
                ->excludeQueryWhenResolvingRecord();
        }

        return $tabs;
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
