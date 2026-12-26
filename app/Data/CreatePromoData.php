<?php

declare(strict_types=1);

namespace App\Data;

use App\Casts\MoneyValueObjectDataCast;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
final class CreatePromoData extends Data
{
    /**
     * @param  array<int, string|int>  $categoryIds
     * @param  array<int, int>  $cityIds
     * @param  array<string, string>|null  $socialLinks
     * @param  array<string, mixed>|null  $schedule  Null when the request has no schedule, so the stored one stays
     * @param  array<int, PromoAddressData>|null  $addresses  Null when the request has no addresses, so the stored ones stay
     * @param  array<int, UploadedFile|string|null>|null  $photos  Photos of a new promo
     * @param  array<int, PromoGalleryItemData>|null  $gallery  Changes of a stored gallery, null when the request has none
     * @param  PremiumOptionsData|null  $premiumOptions  Null when the request has no options, so the stored ones stay
     * @param  int|null  $expectedMoney  The price that the form showed, in kopecks
     * @param  int|null  $expectedBonuses  The bonuses that the form showed as a part of the price
     * @param  string|null  $submissionKey  The same for every repetition of one request
     */
    public function __construct(
        public int $userId,
        public string $title,
        public int $promoTypeId,
        public string $description,
        public ?string $conditions,
        public int $durationDays,
        public array $categoryIds,
        public array $cityIds,
        #[WithCast(MoneyValueObjectDataCast::class)]
        public ?MoneyValueObject $discount = null,
        #[WithCast(MoneyValueObjectDataCast::class)]
        public ?MoneyValueObject $cashback = null,
        #[WithCast(MoneyValueObjectDataCast::class)]
        public ?MoneyValueObject $minimumOrderAmount = null,
        public ?string $promoCode = null,
        public ?bool $freeDelivery = false,
        #[WithCast(MoneyValueObjectDataCast::class)]
        public ?MoneyValueObject $freeDeliveryFrom = null,
        public ?bool $showInBanner = false,
        public ?bool $useBonusBalance = false,
        public ?string $youtubeUrl = null,
        public ?array $socialLinks = null,
        public ?array $schedule = null,
        #[DataCollectionOf(PromoAddressData::class)]
        public ?array $addresses = null,
        public ?array $photos = null,
        #[DataCollectionOf(PromoGalleryItemData::class)]
        public ?array $gallery = null,
        public bool $isDraft = false,
        public ?int $id = null,
        public ?int $simpleActionButtonId = null,
        public ?PremiumOptionsData $premiumOptions = null,
        public ?int $expectedMoney = null,
        public ?int $expectedBonuses = null,
        public ?string $submissionKey = null,
    ) {}
}
