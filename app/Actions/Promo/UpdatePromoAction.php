<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Data\PromoGalleryItemData;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\ValueObjects\MoneyValueObject;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * @method static Promo run(CreatePromoData $dto)
 */
final readonly class UpdatePromoAction extends AbstractPromoSaveAction
{
    public function handle(CreatePromoData $dto): Promo
    {
        if ($dto->id === null) {
            throw ValidationException::withMessages([
                'id' => 'Promo ID is required for update',
            ]);
        }

        $newPhotos = $dto->gallery === null
            ? $dto->photos ?? []
            : array_map(static fn (PromoGalleryItemData $item): ?UploadedFile => $item->file, $dto->gallery);

        return $this->saveWithPhotos($newPhotos, fn (array $photoPaths): Promo => $this->updatePromo($dto, $photoPaths));
    }

    /**
     * @param  array<int, string>  $photoPaths
     */
    private function updatePromo(CreatePromoData $dto, array $photoPaths): Promo
    {
        // The lock keeps two changes of one gallery, or a change and a copy, from mixing.
        $promo = Promo::query()->lockForUpdate()->findOrFail($dto->id);

        $promo->fill($this->buildUpdateData($promo, $dto))->save();

        if ($dto->gallery === null) {
            $this->replacePhotoSlots($promo, $photoPaths);
        } else {
            $this->syncGallery($promo, $dto->gallery, $photoPaths);
        }

        $this->syncRelations($promo, $dto);

        $fresh = $promo->fresh();
        assert($fresh !== null);

        return $fresh;
    }

    /**
     * @param  array<int, PromoGalleryItemData>  $items
     * @param  array<int, string>  $photoPaths
     */
    private function syncGallery(Promo $promo, array $items, array $photoPaths): void
    {
        $photos = [];
        $removedIds = [];

        // Laravel puts uploaded files after the other fields, the keys hold the order of the form.
        ksort($items);

        foreach ($items as $index => $item) {
            if (isset($photoPaths[$index])) {
                $photos[] = $photoPaths[$index];
            } elseif ($item->id !== null && $item->remove) {
                $removedIds[] = $item->id;
            } elseif ($item->id !== null) {
                $photos[] = $item->id;
            }
        }

        SyncPromoGalleryAction::run($promo, $photos, $removedIds);
    }

    /**
     * Forms opened before the gallery was introduced send only new files under the numbers
     * of their slots. Remove this when such forms are no longer open.
     *
     * @param  array<int, string>  $photoPaths
     */
    private function replacePhotoSlots(Promo $promo, array $photoPaths): void
    {
        $photos = $promo->galleryPhotos()->map(static fn (PromoPhoto $photo): int => $photo->formId())->values()->all();
        $removedIds = [];

        foreach ($photoPaths as $slot => $path) {
            if (isset($photos[$slot]) && is_int($photos[$slot])) {
                $removedIds[] = $photos[$slot];
                $photos[$slot] = $path;
            } else {
                $photos[] = $path;
            }
        }

        SyncPromoGalleryAction::run($promo, $photos, $removedIds);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildUpdateData(Promo $promo, CreatePromoData $dto): array
    {
        $promoType = $this->getPromoTypeEnum($dto->promoTypeId);
        $discount = $this->getDiscount($dto, $promoType);
        $amount = $this->getAmount($dto, $promoType);

        $discountAmount = null;
        $discountCurrency = null;

        if ($dto->discount !== null) {
            $discountAmount = $dto->discount->toFloat();
            $discountCurrency = $dto->discount->getCurrency() === 'RUB' ? 'RUB' : 'PCT';
        } elseif ($dto->cashback !== null) {
            $discountAmount = $dto->cashback->toFloat();
            $discountCurrency = $dto->cashback->getCurrency() === 'RUB' ? 'RUB' : 'PCT';
        }

        $availableTill = $promo->started_at !== null
            ? $promo->started_at->addDays($dto->durationDays)
            : CarbonImmutable::now()->addDays($dto->durationDays);

        $updateData = [
            'promo_type_id' => $dto->promoTypeId,
            'name' => $dto->title,
            'type' => $promoType,
            'description' => $dto->description,
            'extra_conditions' => $dto->conditions,
            'free_delivery' => $dto->freeDelivery ?? false,
            'show_on_home' => $dto->showInBanner ?? false,
            'available_till' => $availableTill,
            'discount' => $discount,
            'amount' => $amount,
            'sales_order_from' => $dto->minimumOrderAmount,
            'code' => $dto->promoCode,
            'video_link' => $dto->youtubeUrl,
            'smm_links' => $dto->socialLinks,
            'days_availability' => is_array($dto->schedule) ? ($dto->schedule['days'] ?? null) : null,
            'availabe_from' => $this->getScheduleTime($dto->schedule, 'start'),
            'available_to' => $this->getScheduleTime($dto->schedule, 'end'),
            'free_delivery_from' => $dto->freeDeliveryFrom ?? MoneyValueObject::fromCents(0),
            'discount_amount' => $discountAmount,
            'discount_currency' => $discountCurrency,
            'simple_action_button_id' => $dto->simpleActionButtonId,
        ];

        if ($dto->isDraft) {
            $updateData['started_at'] = null;
            $updateData['moderation_status'] = PromoModerationStatus::DRAFT;
        } else {
            if ($promo->moderation_status === PromoModerationStatus::REJECTED) {
                $updateData['moderation_status'] = PromoModerationStatus::PENDING;
                $updateData['rejected_at'] = null;
                $updateData['rejected_by'] = null;
                $updateData['rejection_reason'] = null;
            } elseif ($promo->moderation_status === PromoModerationStatus::DRAFT) {
                $updateData['moderation_status'] = PromoModerationStatus::PENDING;
            } elseif ($promo->moderation_status === PromoModerationStatus::APPROVED) {
                $updateData['moderation_status'] = PromoModerationStatus::PENDING;
                $updateData['approved_at'] = null;
                $updateData['approved_by'] = null;
                $updateData['approving_notes'] = null;
            }
        }

        return $updateData;
    }
}
