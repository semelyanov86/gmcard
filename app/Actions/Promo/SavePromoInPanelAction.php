<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use App\Services\Promo\PromoLifecycle;
use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Writes the promo form of the admin panel. Neither the decision of a moderator nor the price is changed there,
 * see App\Services\Promo\PromoLifecycle. An existing promo has to be locked by the caller.
 *
 * @method static Promo run(Promo $promo, array<string, mixed> $form)
 */
final readonly class SavePromoInPanelAction
{
    use AsAction;

    /** What an owner cannot set in the form on the site. Visitors do not read it on the page of the promo. */
    private const array STAFF_FIELDS = [
        'user_id',
        'placement_days',
        'started_at',
        'available_till',
        'show_on_home',
        'raise_on_top_hours',
        'restart_after_finish_days',
        'crmid',
        'adv_campaign_id',
        'organisation_id',
    ];

    public function __construct(private PromoLifecycle $lifecycle) {}

    /**
     * @param  array<string, mixed>  $form  Only the fields to change
     */
    public function handle(Promo $promo, array $form): Promo
    {
        $promo->fill(Arr::except($form, ['img', ...self::STAFF_FIELDS]))
            ->forceFill(Arr::only($form, ['img']));

        if ($promo->exists && $this->changesContent($promo)) {
            $this->lifecycle->requireNewDecision($promo);
        }

        $promo->forceFill(Arr::only($form, self::STAFF_FIELDS));

        if ($promo->exists && $promo->isDirty('available_till')) {
            $promo->forbidRestartAfterManualEnd();
        }

        $promo->save();

        return $promo;
    }

    /**
     * The form also rewrites what nobody touched: an old text gets the common tags, a missing list becomes empty, and
     * the derived columns follow the linked type and the text of the discount.
     */
    private function changesContent(Promo $promo): bool
    {
        $changes = Arr::except($promo->getDirty(), ['type', 'discount_amount', 'discount_currency']);

        return array_any(array_keys($changes), static function (string $field) use ($promo): bool {
            $before = $promo->getOriginal($field);
            $after = $promo->getAttribute($field);

            return (filled($before) || filled($after)) && json_encode($before) !== json_encode($after);
        });
    }
}
