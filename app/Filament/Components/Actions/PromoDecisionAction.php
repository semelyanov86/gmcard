<?php

declare(strict_types=1);

namespace App\Filament\Components\Actions;

use App\Enums\Promo\PromoState;
use App\Exceptions\PromoTransitionException;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\Promos\Schemas\PromoContent;
use App\Filament\Resources\Users\RelationManagers\PromosRelationManager;
use App\Models\Promo;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

/**
 * The common part of the approval and the rejection: the moderator reads the promo and decides about that version.
 */
final class PromoDecisionAction
{
    /**
     * @param  list<Field>  $fields  What the moderator enters
     * @param  Closure(Promo, int|null, int, array<string, mixed>): string  $decide  Receives the shown version and the id of the moderator, returns the message about the result
     */
    public static function make(string $name, array $fields, Closure $decide): Action
    {
        return Action::make($name)
            ->authorize('moderate')
            // An open window stays available after somebody else's decision, otherwise it would close without a word.
            ->visible(static fn (Promo $record, ListPromos|EditPromo|PromosRelationManager $livewire): bool => $record->state() === PromoState::MODERATION
                || $livewire->isPromoShown($record))
            ->slideOver()
            ->modalWidth(Width::ThreeExtraLarge)
            // The focus would scroll to the fields, below everything that has to be read first.
            ->modalAutofocus(false)
            ->mountUsing(static function (Schema $schema, Promo $record, ListPromos|EditPromo|PromosRelationManager $livewire): void {
                $livewire->rememberShownPromo($record);
                $schema->fill();
            })
            ->schema([...PromoContent::components(), ...$fields])
            ->failureNotificationTitle('Решение не принято')
            // The form of the page shows the dates that the approval has just set.
            ->successRedirectUrl(static fn (Promo $record, mixed $livewire): ?string => $livewire instanceof EditPromo
                ? PromoResource::getUrl('edit', ['record' => $record])
                : null)
            ->action(static function (Action $action, Promo $record, ListPromos|EditPromo|PromosRelationManager $livewire, array $data) use ($decide): void {
                try {
                    $message = $decide($record, $livewire->shownRevision, (int) auth()->id(), $data);
                } catch (PromoTransitionException $e) {
                    $action->failureNotificationBody($e->getMessage())->failure();

                    return;
                }

                $action->successNotificationTitle($message)->success();
            });
    }
}
