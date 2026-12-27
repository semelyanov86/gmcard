<?php

declare(strict_types=1);

namespace App\Http\Requests\Promo;

use App\Data\PremiumOptionsAccessData;
use App\Data\PremiumOptionsData;
use App\Enums\PromoTypeField;
use App\Enums\Weekday;
use App\Models\Promo;
use App\Models\PromoActionButton;
use App\Models\PromoType;
use App\Services\Content\RichText;
use App\ValueObjects\PhoneNumberValueObject;
use App\ValueObjects\PromoDiscountValueObject;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\NestedRules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ExcludeUnless;
use Override;

class CreatePromoRequest extends FormRequest
{
    /**
     * What the price depends on. The form asks for the price and submits the promo by the same rules.
     *
     * @return array<string, array<int, string>>
     */
    public static function placementRules(int $maxDays): array
    {
        return [
            'duration_days' => ['required', 'integer', 'min:1', "max:{$maxDays}"],
            'show_in_banner' => ['boolean'],
            'use_bonus_balance' => ['boolean'],
        ];
    }

    /**
     * Only plain digits: "1e3" is a number too, but not an amount of money.
     *
     * @return list<string>
     */
    private static function discountAmountRules(): array
    {
        return ['nullable', 'numeric', 'min:0', 'max:' . PromoDiscountValueObject::MAX_AMOUNT, 'regex:/^\d+(\.\d+)?$/'];
    }

    /**
     * A mailbox is entered as an address. Before that only a link was accepted, so the promos may keep links there.
     *
     * @return list<string>
     */
    private static function socialLinkRules(mixed $link, string $attribute): array
    {
        $isMailbox = str_starts_with($attribute, 'social_links.email.') && ! Str::isUrl($link);

        return ['nullable', 'string', $isMailbox ? 'email' : 'url', 'max:2083'];
    }

    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, array<int, mixed>|NestedRules>
     */
    public function rules(): array
    {
        // Values under a switched off flag are ignored, whatever the form sends in them.
        $scheduleIsOn = $this->boolean('schedule.enabled');
        $hoursAreOn = $scheduleIsOn && $this->boolean('schedule.timeRange.enabled');

        // The form keeps what was entered before the type was changed. Nobody sees those fields, so they are neither
        // checked nor saved.
        $type = PromoType::query()->find($this->integer('promo_type_id'));
        $onlyWith = static fn (PromoTypeField $field): ExcludeUnless => Rule::excludeUnless($type?->hasField($field) ?? false);

        return [
            'promo_type_id' => [
                'required',
                'integer',
                Rule::in(PromoType::query()->available($this->currentPromoTypeId())->pluck('id')),
            ],
            'discount' => [$onlyWith(PromoTypeField::DISCOUNT), 'required', 'array'],
            'discount.amount' => self::discountAmountRules(),
            'discount.currency' => ['nullable', 'string', Rule::in(['%', '₽'])],
            'cashback' => [$onlyWith(PromoTypeField::CASHBACK), 'required', 'array'],
            'cashback.amount' => self::discountAmountRules(),
            'cashback.currency' => ['nullable', 'string', Rule::in(['%', '₽'])],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', $this->fitsTextColumn()],
            'conditions' => ['nullable', 'string', $this->fitsTextColumn()],
            'minimum_order_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'promo_code' => [$onlyWith(PromoTypeField::PROMO_CODE), 'nullable', 'string', 'max:255'],
            'free_delivery' => [$onlyWith(PromoTypeField::FREE_DELIVERY), 'boolean'],
            'free_delivery_from' => [$onlyWith(PromoTypeField::FREE_DELIVERY), 'nullable', 'integer', 'min:0', 'max:1000000000'],
            ...self::placementRules(Promo::MAX_PLACEMENT_DAYS),
            'expected_money' => ['nullable', 'integer', 'min:0'],
            'expected_bonuses' => ['nullable', 'integer', 'min:0'],
            'submission_key' => ['nullable', 'string', 'max:100'],
            'addresses' => ['nullable', 'array', 'max:4'],
            'addresses.*.address' => ['nullable', 'string', 'max:255'],
            'addresses.*.schedule' => ['nullable', 'string', 'max:255'],
            'addresses.*.phone' => ['nullable', 'string', 'max:20', $this->completePhoneNumber()],
            'addresses.*.phone2' => ['nullable', 'string', 'max:20', $this->completePhoneNumber()],
            'schedule' => ['nullable', 'array'],
            'schedule.enabled' => ['nullable', 'boolean'],
            'schedule.days' => [Rule::excludeUnless($scheduleIsOn), 'nullable', 'array'],
            'schedule.days.*' => ['string', Rule::in(Weekday::values())],
            'schedule.timeRange' => ['nullable', 'array'],
            'schedule.timeRange.enabled' => ['nullable', 'boolean'],
            'schedule.timeRange.start' => [
                Rule::excludeUnless($hoursAreOn),
                $this->keepsUnknownStart() ? 'nullable' : 'required',
                'string',
                'date_format:H:i',
            ],
            'schedule.timeRange.end' => [
                Rule::excludeUnless($hoursAreOn),
                'required',
                'string',
                'date_format:H:i',
                'different:schedule.timeRange.start',
            ],
            'city_ids' => ['required', 'array', 'min:1'],
            'city_ids.*' => ['required', 'integer', 'exists:cities,id'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'array'],
            'social_links.*.*' => Rule::forEach(self::socialLinkRules(...)),
            'premium_options' => ['nullable', 'array'],
            'premium_options.raise_every_hours' => [
                'nullable', 'integer', 'min:1', 'max:' . Promo::MAX_RAISE_HOURS,
                $this->isInTariffPlan(static fn (PremiumOptionsAccessData $access): bool => $access->canRaise, $this->storedPremiumOptions()?->raiseEveryHours),
            ],
            'premium_options.restart_for_days' => [
                'nullable', 'integer', 'min:1', 'max:' . Promo::MAX_PLACEMENT_DAYS,
                $this->isInTariffPlan(static fn (PremiumOptionsAccessData $access): bool => $access->canRestart, $this->storedPremiumOptions()?->restartForDays),
            ],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['nullable', 'file', 'image', 'max:10240'],
            // A draft is not sent anywhere, so its owner does not have to agree yet.
            'agree_to_terms' => [Rule::excludeIf($this->boolean('is_draft')), 'accepted'],
            'is_draft' => ['nullable', 'boolean'],
            'simple_action_button_id' => [
                $onlyWith(PromoTypeField::ACTION_BUTTON),
                'required',
                'integer',
                Rule::in(PromoActionButton::query()->available($this->currentActionButtonId())->pluck('id')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return trans('promo.validation');
    }

    /**
     * Type of the edited promo, which may be kept even when it is switched off.
     */
    protected function currentPromoTypeId(): ?int
    {
        return null;
    }

    /**
     * Button text of the edited promo, which may be kept even when it is switched off.
     */
    protected function currentActionButtonId(): ?int
    {
        return null;
    }

    /**
     * Phone numbers of the edited promo as its form shows them.
     *
     * @return array<int, string>
     */
    protected function storedPhones(): array
    {
        return [];
    }

    /**
     * Automatic options of the edited promo.
     */
    protected function storedPremiumOptions(): ?PremiumOptionsData
    {
        return null;
    }

    /**
     * Whether the hours are still those of the previous release, which lost their start.
     */
    protected function keepsUnknownStart(): bool
    {
        return false;
    }

    /**
     * A plan may lose an option that is already set. Such an option does nothing, but it does not stop other changes.
     *
     * @param  Closure(PremiumOptionsAccessData): bool  $isAllowed
     */
    private function isInTariffPlan(Closure $isAllowed, ?int $stored): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($isAllowed, $stored): void {
            $user = $this->user();
            $isKept = $stored !== null && is_numeric($value) && (int) $value === $stored;

            if ($user === null || (! $isKept && ! $isAllowed(PremiumOptionsAccessData::fromUser($user)))) {
                $fail(__('promo.premium_options.not_in_plan'));
            }
        };
    }

    private function fitsTextColumn(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && resolve(RichText::class)->isTooLong($value)) {
                $fail(__('promo.text_too_long'));
            }
        };
    }

    /**
     * A number that cannot be parsed would be stored but never shown again.
     * Incomplete numbers saved before this check do not block other changes.
     */
    private function completePhoneNumber(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $phone = is_string($value) ? PhoneNumberValueObject::from($value) : null;

            if ($phone?->isPossible() || in_array($value, $this->storedPhones(), true)) {
                return;
            }

            $fail(__('promo.incomplete_phone'));
        };
    }
}
