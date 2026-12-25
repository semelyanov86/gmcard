<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Enums\PromoTypeField;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\Models\PromoType;
use App\Services\Promo\PromoLifecycle;
use App\ValueObjects\PromoScheduleValueObject;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

abstract readonly class AbstractPromoSaveAction
{
    use AsAction;

    public function __construct(protected PromoLifecycle $lifecycle) {}

    /**
     * Stores the new photos and saves the promo in a transaction. The files are written
     * before the transaction, so no database lock waits for them, and are deleted again
     * when the promo cannot be saved.
     *
     * @template TResult
     *
     * @param  array<int, UploadedFile|string|null>  $photos
     * @param  Closure(array<int, string>): TResult  $save  Receives the paths under the keys of the photos
     * @return TResult
     *
     * @throws Throwable
     */
    protected function saveWithPhotos(array $photos, Closure $save): mixed
    {
        $storedPaths = [];

        try {
            foreach ($photos as $index => $photo) {
                if ($photo instanceof UploadedFile) {
                    $storedPaths[$index] = $this->storePhoto($photo);
                }
            }

            $paths = $storedPaths + array_filter($photos, is_string(...));
            ksort($paths);

            return DB::transaction(static fn (): mixed => $save($paths));
        } catch (Throwable $e) {
            DeleteUnusedPromoPhotosAction::run($storedPaths);

            throw $e;
        }
    }

    /**
     * Saves the filled promo and sends it to moderation, unless the owner wants to keep it as a draft.
     *
     * @throws ValidationException
     */
    protected function savePromo(Promo $promo, CreatePromoData $dto): void
    {
        if ($dto->isDraft) {
            $this->lifecycle->saveAsDraft($promo, $dto->durationDays);
        } else {
            $this->lifecycle->submit($promo, $dto->durationDays);
        }
    }

    /**
     * The type with everything that depends on it. The form also sends the values of hidden
     * fields, so the discount or the cashback is taken only when the type has it.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function getTypeChanges(CreatePromoData $dto): array
    {
        $type = PromoType::query()->find($dto->promoTypeId)
            ?? throw ValidationException::withMessages(['promo_type_id' => __('promo.unknown_type')]);

        $discount = match (true) {
            $type->hasField(PromoTypeField::DISCOUNT) => $dto->discount,
            $type->hasField(PromoTypeField::CASHBACK) => $dto->cashback,
            default => null,
        };
        $isInRubles = $discount?->getCurrency() === 'RUB';

        return [
            'promo_type_id' => $type->id,
            'type' => $type->systemType(),
            'discount' => $discount === null ? null : $discount->toString() . ($isInRubles ? '₽' : '%'),
            'amount' => $isInRubles ? $discount : null,
            'discount_amount' => $discount?->toFloat(),
            'discount_currency' => $discount === null ? null : ($isInRubles ? 'RUB' : 'PCT'),
        ];
    }

    /**
     * A request without a schedule does not change the stored one.
     *
     * @return array<string, mixed>
     */
    protected function getScheduleChanges(Promo $promo, CreatePromoData $dto): array
    {
        return $dto->schedule === null
            ? []
            : PromoScheduleValueObject::fromForm($dto->schedule)->changesFrom($promo->schedule());
    }

    protected function syncRelations(Promo $promo, CreatePromoData $dto): void
    {
        $promo->categories()->sync($dto->categoryIds);
        $promo->cities()->sync($dto->cityIds);

        if ($dto->addresses !== null) {
            SyncPromoAddressesAction::run($promo, $dto->addresses);
        }
    }

    private function storePhoto(UploadedFile $photo): string
    {
        $path = $photo->store(PromoPhoto::DIRECTORY, 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['photos' => __('promo.photo_not_saved')]);
        }

        return $path;
    }
}
