<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyValueObjectCast;
use App\Casts\PromoTypeLabelCast;
use App\ValueObjects\MoneyValueObject;
use App\ValueObjects\PromoScheduleValueObject;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Actions\Promo\DeleteUnusedPromoPhotosAction;
use App\Enums\PromoType as PromoTypeEnum;
use App\Enums\Promo\PromoModerationStatus;
use Override;

/**
 * @property int $id
 * @property MoneyValueObject|null $sales_order_from
 * @property MoneyValueObject|null $free_delivery_from
 * @property array<string, string> $smm_links
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $available_till
 * @property array<int, string>|null $days_availability
 * @property CarbonImmutable|null $availabe_from Calendar date, not a part of the schedule
 * @property CarbonImmutable|null $available_to End of the hours written by the previous release, read it through schedule()
 * @property string|null $daily_start_time
 * @property string|null $daily_end_time
 * @property PromoTypeEnum|null $type Name of the type for the previous release, read the type through systemType()
 * @property int|null $promo_type_id
 * @property string|null $discount
 * @property PromoModerationStatus $moderation_status
 * @property CarbonImmutable|null $rejected_at
 * @property int|null $rejected_by
 * @property string|null $rejection_reason
 * @property string|null $rejection_message
 * @property int|null $approved_by
 * @property string|null $img
 * @property string|null $discount_amount
 * @property string|null $discount_currency
 * @property-read PromoActionButton|null $simpleActionButton
 * @property-read PromoType|null $promoType
 */
class Promo extends Model
{
    /** @use HasFactory<\Database\Factories\PromoFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'promo_type_id',
        'code',
        'img',
        'description',
        'extra_conditions',
        'video_link',
        'smm_links',
        'days_availability',
        'availabe_from',
        'available_to',
        'daily_start_time',
        'daily_end_time',
        'started_at',
        'available_till',
        'show_on_home',
        'raise_on_top_hours',
        'restart_after_finish_days',
        'sales_order_from',
        'free_delivery_from',
        'free_delivery',
        'approved_at',
        'approving_notes',
        'moderation_status',
        'rejected_at',
        'rejected_by',
        'rejection_reason',
        'rejection_message',
        'approved_by',
        'crmid',
        'adv_campaign_id',
        'organisation_id',
        'discount',
        'user_id',
        'daily_cost',
        'payment_required',
        'discount_amount',
        'discount_currency',
        'simple_action_button_id',
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    /**
     * The rows of the photos are deleted by the foreign key, their files are not.
     */
    #[Override]
    protected static function booted(): void
    {
        static::deleting(static function (Promo $promo): void {
            $promo->load('photos');
        });

        static::deleted(static function (Promo $promo): void {
            $paths = $promo->galleryPhotos()->map(static fn (PromoPhoto $photo): string => $photo->path)->all();

            DB::afterCommit(static fn () => DeleteUnusedPromoPhotosAction::run($paths));
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PromoType, $this>
     */
    public function promoType(): BelongsTo
    {
        return $this->belongsTo(PromoType::class);
    }

    /**
     * @return BelongsTo<AdvCampaign, $this>
     */
    public function advCampaign(): BelongsTo
    {
        return $this->belongsTo(AdvCampaign::class);
    }

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * @return BelongsToMany<Category, $this, \Illuminate\Database\Eloquent\Relations\Pivot, 'pivot'>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_promo');
    }

    /**
     * @return BelongsToMany<City, $this, \Illuminate\Database\Eloquent\Relations\Pivot, 'pivot'>
     */
    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class, 'city_promo');
    }

    /**
     * @return BelongsToMany<Address, $this, \Illuminate\Database\Eloquent\Relations\Pivot, 'pivot'>
     */
    public function addresses(): BelongsToMany
    {
        return $this->belongsToMany(Address::class, 'address_promo')->orderByPivot('id');
    }

    /**
     * @return HasMany<PromoUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(PromoUsage::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    /**
     * @return HasMany<PromoPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(PromoPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Photos in the order of display, the first one is the cover.
     *
     * Old promos and the admin panel keep the cover in "img" only. Such a cover
     * comes first as a photo that is not saved yet.
     *
     * @return Collection<int, PromoPhoto>
     */
    public function galleryPhotos(): Collection
    {
        $photos = $this->photos->toBase();

        if (blank($this->img) || $photos->contains('path', $this->img)) {
            return $photos;
        }

        return collect([$this->photos()->make(['path' => $this->img]), ...$photos]);
    }

    /**
     * @return BelongsTo<PromoActionButton, $this>
     */
    public function simpleActionButton(): BelongsTo
    {
        return $this->belongsTo(PromoActionButton::class, 'simple_action_button_id');
    }

    /**
     * Days and hours when the promo is available.
     *
     * A deploy replaces the code before it migrates the database, so the new columns
     * may be missing for some minutes and strict attribute access would fail.
     */
    public function schedule(): PromoScheduleValueObject
    {
        $attributes = $this->getAttributes();

        return PromoScheduleValueObject::fromStored(
            $this->days_availability,
            $attributes['daily_start_time'] ?? null,
            $attributes['daily_end_time'] ?? null,
            $this->available_to?->format('H:i'),
        );
    }

    /**
     * The linked type decides. The "type" column counts only for a promo without a link.
     */
    public function systemType(): ?PromoTypeEnum
    {
        return $this->promoType === null ? $this->type : $this->promoType->systemType();
    }

    public function typeName(): ?string
    {
        return $this->promoType === null ? $this->type?->label() : $this->promoType->name;
    }

    /**
     * Promos of a type, including those that have no link and only name the type.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, int $promoTypeId): void
    {
        $label = PromoType::query()->find($promoTypeId)?->systemType()?->label();

        $query->where(static fn (Builder $query): Builder => $query
            ->where('promo_type_id', $promoTypeId)
            ->when($label !== null, static fn (Builder $query): Builder => $query->orWhere(
                static fn (Builder $query): Builder => $query->whereNull('promo_type_id')->where('type', $label),
            )));
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'smm_links' => 'array',
            'days_availability' => 'array',
            'availabe_from' => 'immutable_date',
            'available_to' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'available_till' => 'immutable_datetime',
            'show_on_home' => 'boolean',
            'free_delivery' => 'boolean',
            'approved_at' => 'immutable_datetime',
            'rejected_at' => 'immutable_datetime',
            'moderation_status' => PromoModerationStatus::class,
            'amount' => MoneyValueObjectCast::class,
            'sales_order_from' => MoneyValueObjectCast::class,
            'free_delivery_from' => MoneyValueObjectCast::class,
            'daily_cost' => MoneyValueObjectCast::class,
            'payment_required' => 'boolean',
            'raise_on_top_hours' => 'integer',
            'restart_after_finish_days' => 'integer',
            'crmid' => 'string',
            'type' => PromoTypeLabelCast::class,
            'discount_amount' => 'decimal:2',
            'discount_currency' => 'string',
        ];
    }
}
