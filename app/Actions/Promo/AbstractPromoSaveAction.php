<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Data\CreatePromoData;
use App\Enums\PromoType;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\ValueObjects\MoneyValueObject;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;
use ValueError;

abstract readonly class AbstractPromoSaveAction
{
    use AsAction;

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

    protected function getPromoTypeEnum(int $id): PromoType
    {
        try {
            return PromoType::fromId($id);
        } catch (ValueError) {
            return PromoType::SIMPLE;
        }
    }

    protected function getDiscount(CreatePromoData $dto, PromoType $type): ?string
    {
        if (in_array($type, [PromoType::SIMPLE, PromoType::COUPON, PromoType::GIFT], true) && $dto->discount) {
            return $dto->discount->toString() . ($dto->discount->getCurrency() === 'RUB' ? '₽' : '%');
        }

        if (in_array($type, [PromoType::CASHBACK, PromoType::KONKURS], true) && $dto->cashback) {
            return $dto->cashback->toString() . ($dto->cashback->getCurrency() === 'RUB' ? '₽' : '%');
        }

        return null;
    }

    protected function getAmount(CreatePromoData $dto, PromoType $type): ?MoneyValueObject
    {
        if (in_array($type, [PromoType::SIMPLE, PromoType::COUPON, PromoType::GIFT], true) && $dto->discount) {
            return $dto->discount->getCurrency() === 'RUB' ? $dto->discount : null;
        }

        if (in_array($type, [PromoType::CASHBACK, PromoType::KONKURS], true) && $dto->cashback) {
            return $dto->cashback->getCurrency() === 'RUB' ? $dto->cashback : null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $schedule
     */
    protected function getScheduleTime(?array $schedule, string $key): ?string
    {
        if (! is_array($schedule)) {
            return null;
        }

        $timeRange = $schedule['timeRange'] ?? null;
        if (! is_array($timeRange)) {
            return null;
        }

        $value = $timeRange[$key] ?? null;

        return is_string($value) ? $value : null;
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
