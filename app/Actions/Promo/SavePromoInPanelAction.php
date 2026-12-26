<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Models\Promo;
use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Writes the promo form of the admin panel. Neither the moderation nor the price is changed there,
 * see App\Services\Promo\PromoLifecycle.
 *
 * @method static Promo run(Promo $promo, array<string, mixed> $form)
 */
final readonly class SavePromoInPanelAction
{
    use AsAction;

    /** What an owner cannot set in the form on the site. */
    private const array STAFF_FIELDS = [
        'user_id',
        'img',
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

    /**
     * @param  array<string, mixed>  $form  Only the fields to change
     */
    public function handle(Promo $promo, array $form): Promo
    {
        $promo->fill(Arr::except($form, self::STAFF_FIELDS))
            ->forceFill(Arr::only($form, self::STAFF_FIELDS));

        if ($promo->exists && $promo->isDirty('available_till')) {
            $promo->forbidRestartAfterManualEnd();
        }

        $promo->save();

        return $promo;
    }
}
