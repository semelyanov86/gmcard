<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\PromoAddressData;
use App\Data\PromoAttachmentsData;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\Services\Promo\PromoLifecycle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Writes the promo form of the admin panel. Neither the decision of a moderator nor the price is changed there,
 * see App\Services\Promo\PromoLifecycle. An existing promo has to be locked by the caller.
 *
 * @method static Promo run(Promo $promo, array<string, mixed> $form, PromoAttachmentsData|null $attachments = null)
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
     * @param  PromoAttachmentsData|null  $attachments  Null leaves the categories, cities, addresses and photos as they are
     */
    public function handle(Promo $promo, array $form, ?PromoAttachmentsData $attachments = null): Promo
    {
        $promo->fill(Arr::except($form, self::STAFF_FIELDS));

        if ($promo->exists && ($this->changesContent($promo) || ($attachments !== null && $this->changesAttachments($promo, $attachments)))) {
            $this->lifecycle->requireNewDecision($promo);
        }

        $promo->forceFill(Arr::only($form, self::STAFF_FIELDS));

        if ($promo->exists && $promo->isDirty('available_till')) {
            $promo->forbidRestartAfterManualEnd();
        }

        $promo->save();

        if ($attachments !== null) {
            $promo->categories()->sync($attachments->categoryIds);
            $promo->cities()->sync($attachments->cityIds);
            SyncPromoAddressesAction::run($promo, $attachments->addresses);
            SyncPromoGalleryAction::run($promo, $attachments->photos, $attachments->removedPhotoIds);
        }

        return $promo;
    }

    private function changesAttachments(Promo $promo, PromoAttachmentsData $attachments): bool
    {
        $photoIds = $promo->galleryPhotos()->map(static fn (PromoPhoto $photo): int => $photo->formId())->all();

        return ! $this->hasSameIds($promo->categories()->get(), $attachments->categoryIds)
            || ! $this->hasSameIds($promo->cities()->get(), $attachments->cityIds)
            || $this->changesAddresses($promo, $attachments->addresses)
            || array_values($photoIds) !== $attachments->photos;
    }

    /**
     * @param  Collection<int, covariant Model>  $stored
     * @param  list<int>  $entered
     */
    private function hasSameIds(Collection $stored, array $entered): bool
    {
        return $stored->count() === count(array_unique($entered)) && $stored->only($entered)->count() === $stored->count();
    }

    /**
     * @param  list<PromoAddressData>  $entered
     */
    private function changesAddresses(Promo $promo, array $entered): bool
    {
        $entered = array_values(array_filter($entered, static fn (PromoAddressData $address): bool => ! $address->isBlank()));
        $stored = $promo->addresses()->get()->keyBy('id');

        return $stored->keys()->all() !== array_map(static fn (PromoAddressData $address): ?int => $address->id, $entered)
            || array_any($entered, static fn (PromoAddressData $address): bool => $address->changesFrom($stored->findOrFail((int) $address->id)) !== []);
    }

    /**
     * The form also rewrites what nobody touched: an old text gets the common tags, a missing list becomes empty, and
     * the derived columns follow the linked type and the text of the discount. The selects of the form have already put
     * the owner, the organisation and the campaign into the promo by this time.
     */
    private function changesContent(Promo $promo): bool
    {
        $changes = Arr::except($promo->getDirty(), [...self::STAFF_FIELDS, 'type', 'discount_amount', 'discount_currency']);

        return array_any(array_keys($changes), static function (string $field) use ($promo): bool {
            $before = $promo->getOriginal($field);
            $after = $promo->getAttribute($field);

            return (filled($before) || filled($after)) && json_encode($before) !== json_encode($after);
        });
    }
}
