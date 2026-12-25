<?php

declare(strict_types=1);

namespace App\Data;

use App\Actions\Promo\BuildPromoFormDataAction;
use App\Models\Promo;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
final class PromoFormData extends Data
{
    /**
     * @param  array<string, float|string>|null  $discount
     * @param  array<string, float|string>|null  $cashback
     * @param  array<int, string>  $categoryIds
     * @param  array<int, int>  $cityIds
     * @param  array<int, array<string, mixed>>  $addresses
     * @param  array<string, mixed>  $schedule
     * @param  array<string, list<string>>|null  $socialLinks
     * @param  bool  $placementIsFixed  Neither the days nor the banner can be changed
     * @param  array<int, array{id: int, path: string}>  $gallery  Photos in the order of display
     */
    public function __construct(
        public int $id,
        public ?int $promoTypeId,
        public string $title,
        public string $description,
        public ?string $conditions,
        public ?array $discount,
        public ?array $cashback,
        public array $categoryIds,
        public array $cityIds,
        public array $addresses,
        public array $schedule,
        public ?array $socialLinks,
        public ?string $promoCode = null,
        public ?int $minimumOrderAmount = null,
        public bool $freeDelivery = false,
        public ?int $freeDeliveryFrom = null,
        public int $durationDays = 1,
        public bool $placementIsFixed = false,
        public ?string $placementHint = null,
        public bool $showInBanner = false,
        public ?string $youtubeUrl = null,
        public array $gallery = [],
        public bool $useBonusBalance = false,
        public bool $isDraft = false,
        public bool $agreeToTerms = true,
        public string $filterCity = '',
        public ?int $simpleActionButtonId = null,
    ) {}

    public static function fromPromo(Promo $promo): self
    {
        return BuildPromoFormDataAction::run($promo);
    }
}
