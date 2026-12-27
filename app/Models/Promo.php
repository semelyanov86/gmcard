<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyValueObjectCast;
use App\Casts\PromoTypeLabelCast;
use App\Casts\RichTextCast;
use App\ValueObjects\MoneyValueObject;
use App\ValueObjects\PromoScheduleValueObject;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Actions\Promo\DeleteUnusedPromoPhotosAction;
use App\Enums\PromoType as PromoTypeEnum;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoRestartSkipReason;
use App\Enums\Promo\PromoState;
use App\Http\Requests\Promo\PromoFilterRequest;
use Override;

/**
 * @property int $id
 * @property string $description HTML within the rules of App\Services\Content\RichText
 * @property string|null $extra_conditions HTML within the same rules
 * @property MoneyValueObject|null $sales_order_from
 * @property MoneyValueObject|null $free_delivery_from
 * @property array<array-key, mixed>|null $smm_links Read them through socialLinks()
 * @property CarbonImmutable|null $started_at Start of the placement, empty until the first approval
 * @property CarbonImmutable|null $available_till End of the placement, means nothing without a start
 * @property int|null $placement_days Ordered number of days, read it through placementDays()
 * @property int|null $placement_id Current placement, empty for drafts and for placements of the previous release
 * @property array<int, string>|null $days_availability
 * @property CarbonImmutable|null $availabe_from Calendar date, not a part of the schedule
 * @property CarbonImmutable|null $available_to End of the hours written by the previous release, read it through schedule()
 * @property string|null $daily_start_time
 * @property string|null $daily_end_time
 * @property PromoTypeEnum|null $type Name of the type for the previous release, read the type through systemType()
 * @property int|null $promo_type_id
 * @property int $raise_on_top_hours Zero when the promo is not raised
 * @property CarbonImmutable|null $raised_at The last moment when the schedule put the promo to the top
 * @property int $restart_after_finish_days Zero when the promo is not restarted
 * @property PromoRestartSkipReason|null $restart_skip_reason Use restartSkipReason() and setRestartSkipReason()
 * @property string|null $discount
 * @property PromoModerationStatus $moderation_status Changed only by App\Services\Promo\PromoLifecycle
 * @property int $moderation_revision Number of the version sent to moderation last, read it through moderationRevision()
 * @property CarbonImmutable|null $approved_at
 * @property string|null $approving_notes
 * @property MoneyValueObject|null $daily_cost Price of a day in the current placement
 * @property bool $payment_required The current placement is not free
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
 * @property-read PromoPlacement|null $placement
 *
 * @phpstan-import-type PromoFilters from PromoFilterRequest
 */
class Promo extends Model
{
    /** @use HasFactory<\Database\Factories\PromoFactory> */
    use HasFactory;

    public const int MAX_PLACEMENT_DAYS = 30;

    /** A week. */
    public const int MAX_RAISE_HOURS = 168;

    /** The automatic restart is not made up for later: a promo that finished long ago must not appear by surprise. */
    private const int RESTART_WINDOW_DAYS = 3;

    /** The previous release counted the end some moments before the row was saved. */
    private const int SAVING_SECONDS = 10;

    /**
     * The content of the promo. The owner, the cover, the placement and the moderation are written only by the actions
     * and the services made for them.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'promo_type_id',
        'code',
        'description',
        'extra_conditions',
        'video_link',
        'smm_links',
        'days_availability',
        'availabe_from',
        'available_to',
        'daily_start_time',
        'daily_end_time',
        'sales_order_from',
        'free_delivery_from',
        'free_delivery',
        'discount',
        'amount',
        'discount_amount',
        'discount_currency',
        'simple_action_button_id',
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
     * @return BelongsTo<PromoPlacement, $this>
     */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(PromoPlacement::class, 'placement_id');
    }

    /**
     * @return HasMany<PromoModerationDecision, $this>
     */
    public function moderationDecisions(): HasMany
    {
        return $this->hasMany(PromoModerationDecision::class);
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
     * The photo of a card. Old promos may have photos and no cover, then it is the first photo.
     */
    public function coverPath(): ?string
    {
        return blank($this->img) ? $this->photos->first()?->path : $this->img;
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
     * The same rules as in the scopes active(), placed() and completed().
     *
     * Only an administrator of the previous release could leave an approved promo without a start. It waits
     * until the start is set: no scope returns it, and it is not shown on the site.
     */
    public function state(): PromoState
    {
        return match ($this->moderation_status) {
            PromoModerationStatus::DRAFT => PromoState::DRAFT,
            PromoModerationStatus::PENDING => PromoState::MODERATION,
            PromoModerationStatus::REJECTED => PromoState::REJECTED,
            PromoModerationStatus::APPROVED => match (true) {
                $this->isPlacementOver() => PromoState::COMPLETED,
                $this->started_at === null || $this->started_at->isFuture() => PromoState::SCHEDULED,
                default => PromoState::ACTIVE,
            },
        };
    }

    /**
     * The end does not belong to the placement: a promo until 12:00 is not shown at 12:00.
     */
    public function isPlacementOver(): bool
    {
        return $this->started_at !== null && $this->available_till !== null && ! $this->available_till->isFuture();
    }

    /**
     * The last moment up to now when the promo had to go to the top, null while its interval is not over.
     *
     * The moments are counted from the start of the placement and not from the run of the schedule, so a late or a
     * repeated run gives the same one.
     */
    public function dueRaise(): ?CarbonImmutable
    {
        if ($this->raise_on_top_hours <= 0 || $this->state() !== PromoState::ACTIVE || $this->started_at === null) {
            return null;
        }

        $last = $this->raised_at?->isAfter($this->started_at) ? $this->raised_at : $this->started_at;
        $interval = $this->raise_on_top_hours * CarbonInterface::MINUTES_PER_HOUR * CarbonInterface::SECONDS_PER_MINUTE;
        $passed = intdiv(CarbonImmutable::now()->getTimestamp() - $last->getTimestamp(), $interval);

        return $passed === 0 ? null : $last->addSeconds($passed * $interval);
    }

    /**
     * The same rules as in the scope awaitingRestart().
     */
    public function isAwaitingRestart(): bool
    {
        return $this->state() === PromoState::COMPLETED
            && $this->restart_after_finish_days > 0
            && $this->restart_skip_reason === null
            && $this->available_till?->isAfter(CarbonImmutable::now()->subDays(self::RESTART_WINDOW_DAYS));
    }

    /**
     * Why the promo that is over has not started again, null when nobody expects it to.
     *
     * A deploy replaces the code before it migrates the database, so the column may be missing for some minutes.
     */
    public function restartSkipReason(): ?PromoRestartSkipReason
    {
        $isExpected = $this->restart_after_finish_days > 0 && $this->state() === PromoState::COMPLETED;

        return $isExpected && isset($this->getAttributes()['restart_skip_reason']) ? $this->restart_skip_reason : null;
    }

    /**
     * Null lets the promo start again. A new promo has no reason, so there is nothing to clear.
     */
    public function setRestartSkipReason(?PromoRestartSkipReason $reason): void
    {
        if (array_key_exists('restart_skip_reason', $this->getAttributes())) {
            $this->restart_skip_reason = $reason;
        }
    }

    /**
     * Whoever has set the end of the term by hand does not expect the promo to come back. It counts also when
     * the option is still off or a moderator has not decided yet: both may change later.
     */
    public function forbidRestartAfterManualEnd(): void
    {
        $this->setRestartSkipReason($this->isPlacementOver() ? PromoRestartSkipReason::COMPLETED_BY_HAND : null);
    }

    /**
     * The days and the banner make the price, so they do not change after the first publication. The previous
     * release charged a promo when it was sent to moderation, such a promo keeps what was paid for.
     */
    public function hasFixedPlacement(): bool
    {
        return ! $this->isPlacementOver()
            && ($this->started_at !== null || ($this->payment_required && ! $this->hasPlacement()));
    }

    /**
     * The placement that waits for the moderation, with its money and bonuses reserved.
     */
    public function reservedPlacement(): ?PromoPlacement
    {
        return $this->hasPlacement() && $this->placement?->isReserved() ? $this->placement : null;
    }

    /**
     * Ordered number of days, null when it is not known for sure.
     *
     * The previous release did not store it, but it saved the end as an exact number of days after the
     * start or, before the publication, after the moment of saving. Other dates are not guessed.
     */
    public function placementDays(): ?int
    {
        $stored = $this->getAttributes()['placement_days'] ?? null;

        if (is_numeric($stored)) {
            return (int) $stored;
        }

        if ($this->started_at !== null) {
            return $this->exactDaysSince($this->started_at);
        }

        // The previous release removed the start of a published promo that became a draft, but not its approval.
        return $this->approved_at === null
            ? $this->exactDaysSince($this->created_at) ?? $this->exactDaysSince($this->updated_at)
            : null;
    }

    /**
     * Number of days for a form. A new placement cannot be longer than the forms allow.
     */
    public function placementDaysForForm(): int
    {
        $days = $this->placementDays()
            ?? (int) ceil($this->started_at?->diffInDays($this->available_till) ?? 1);

        return $this->hasFixedPlacement() ? max(1, $days) : min(max(1, $days), self::MAX_PLACEMENT_DAYS);
    }

    /**
     * The form returns fixed days as they are, and an administrator can set them above the limit.
     */
    public function maxPlacementDaysForForm(): int
    {
        return max(self::MAX_PLACEMENT_DAYS, $this->placementDaysForForm());
    }

    /**
     * Links by the ids of config/promo.php. Old promos keep one link of a network as a text, newer ones keep a list.
     *
     * @return array<string, list<string>>
     */
    public function socialLinks(): array
    {
        $normalized = [];

        foreach (Arr::wrap($this->smm_links) as $network => $links) {
            if (is_string($network) && (is_string($links) || is_array($links))) {
                $trimmed = array_map(mb_trim(...), array_filter(Arr::wrap($links), is_string(...)));
                $normalized[$network] = array_values(array_filter($trimmed, static fn (string $link): bool => $link !== ''));
            }
        }

        return $normalized;
    }

    /**
     * Where the buttons of the promo page lead. Only the link that the owner entered as the site of the promo counts,
     * not the social networks and not the sites of the addresses.
     */
    public function siteUrl(): ?string
    {
        return array_find($this->socialLinks()['web'] ?? [], static fn (string $link): bool => Str::isUrl($link, ['http', 'https']));
    }

    public function moderationRevision(): int
    {
        $revision = $this->getAttributes()['moderation_revision'] ?? 0;

        return is_numeric($revision) ? (int) $revision : 0;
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

    /**
     * Shown on the site now.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->placed()->where('started_at', '<=', now());
    }

    /**
     * Is shown now or starts later.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function placed(Builder $query): void
    {
        $query
            ->where('moderation_status', PromoModerationStatus::APPROVED)
            ->whereNotNull('started_at')
            ->where('available_till', '>', now());
    }

    /**
     * Takes a place of the tariff plan, from the submission until the end of the term.
     *
     * A draft holds no place. But a published promo that its owner took back or a moderator rejected keeps the
     * place, because its term goes on and it returns to the site without a new price.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function holdingPlace(Builder $query): void
    {
        $query->where(static fn (Builder $query): Builder => $query
            ->where(static fn (Builder $query): Builder => $query
                ->whereNull('started_at')
                ->where('moderation_status', PromoModerationStatus::PENDING))
            ->orWhere(static fn (Builder $query): Builder => $query
                ->whereNotNull('started_at')
                ->where('available_till', '>', now())
                ->where(static fn (Builder $query): Builder => $query
                    ->whereIn('moderation_status', [PromoModerationStatus::APPROVED, PromoModerationStatus::PENDING])
                    ->orWhereNotNull('placement_id'))));
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function completed(Builder $query): void
    {
        $query
            ->where('moderation_status', PromoModerationStatus::APPROVED)
            ->whereNotNull('started_at')
            ->where('available_till', '<=', now());
    }

    /**
     * Finished recently and has to start again. Whether the plan of the owner allows it, is decided on the restart.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function awaitingRestart(Builder $query): void
    {
        $query
            ->completed()
            ->where('available_till', '>', now()->subDays(self::RESTART_WINDOW_DAYS))
            ->where('restart_after_finish_days', '>', 0)
            ->whereNull('restart_skip_reason');
    }

    /**
     * Waits for a moderator.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('moderation_status', PromoModerationStatus::PENDING);
    }

    /**
     * Promos for which state() gives this state, so a list by state never argues with the state in its rows.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function inState(Builder $query, PromoState $state): void
    {
        match ($state) {
            PromoState::DRAFT => $query->where('moderation_status', PromoModerationStatus::DRAFT),
            PromoState::MODERATION => $query->pending(),
            PromoState::REJECTED => $query->where('moderation_status', PromoModerationStatus::REJECTED),
            PromoState::SCHEDULED => $query
                ->where('moderation_status', PromoModerationStatus::APPROVED)
                ->where(static fn (Builder $query): Builder => $query
                    ->whereNull('started_at')
                    ->orWhere(static fn (Builder $query): Builder => $query
                        ->where('started_at', '>', now())
                        ->where('available_till', '>', now()))),
            PromoState::ACTIVE => $query->active(),
            PromoState::COMPLETED => $query->completed(),
        };
    }

    /**
     * The filters of the public lists, an empty one is not applied.
     *
     * @param  Builder<$this>  $query
     * @param  PromoFilters  $filters
     */
    #[Scope]
    protected function matching(Builder $query, array $filters): void
    {
        $query
            ->when($filters['promo_type'] ?? null, static fn (Builder $query, int $typeId): Builder => $query->ofType($typeId))
            ->when($filters['city'] ?? null, static fn (Builder $query, int $cityId): Builder => $query
                ->whereHas('cities', static fn (Builder $query): Builder => $query->where('cities.id', $cityId)))
            ->when($filters['search'] ?? null, static fn (Builder $query, string $search): Builder => $query
                ->where('name', 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->when($filters['min_discount'] ?? null, static fn (Builder $query, int $discount): Builder => $query
                ->where('discount_currency', 'PCT')
                ->where('discount_amount', '>=', $discount));
    }

    /**
     * New and raised promos go first.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function inCatalogOrder(Builder $query): void
    {
        $this->orderByMoment($query, 'COALESCE(raised_at, created_at)');
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $this->orderByMoment($query, 'created_at');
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
            'moderation_revision' => 'integer',
            'placement_days' => 'integer',
            'amount' => MoneyValueObjectCast::class,
            'sales_order_from' => MoneyValueObjectCast::class,
            'free_delivery_from' => MoneyValueObjectCast::class,
            'daily_cost' => MoneyValueObjectCast::class,
            'payment_required' => 'boolean',
            'raise_on_top_hours' => 'integer',
            'raised_at' => 'immutable_datetime',
            'restart_after_finish_days' => 'integer',
            'restart_skip_reason' => PromoRestartSkipReason::class,
            'crmid' => 'string',
            'type' => PromoTypeLabelCast::class,
            'description' => RichTextCast::class,
            'extra_conditions' => RichTextCast::class,
            'discount_amount' => 'decimal:2',
            'discount_currency' => 'string',
        ];
    }

    /**
     * Promos of the same moment go by their ids, so the order never changes between requests. A cursor continues the
     * list from the selected "listed_at" and the id, see HasPromoCursor::cursorRules().
     *
     * @param  Builder<$this>  $query
     * @param  literal-string  $moment
     */
    private function orderByMoment(Builder $query, string $moment): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('promos.*');
        }

        $query->selectRaw("{$moment} AS listed_at")->latest('listed_at')->orderByDesc('id');
    }

    /**
     * A deploy replaces the code before it migrates the database, so the column may be missing for some
     * minutes and strict attribute access would fail.
     */
    private function hasPlacement(): bool
    {
        return isset($this->getAttributes()['placement_id']);
    }

    private function exactDaysSince(?CarbonInterface $moment): ?int
    {
        if ($moment === null || $this->available_till === null) {
            return null;
        }

        $seconds = (int) $moment->diffInSeconds($this->available_till);
        $days = (int) round($seconds / 86400);
        $isExact = abs($seconds - $days * 86400) <= self::SAVING_SECONDS;

        return $isExact && $days >= 1 && $days <= self::MAX_PLACEMENT_DAYS ? $days : null;
    }
}
