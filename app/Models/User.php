<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use App\Enums\GenderType;
use App\Enums\JobStatusType;
use App\Enums\PermissionType;
use App\Enums\ProfileTab;
use App\Enums\RoleType;
use App\Enums\Promo\PromoModerationStatus;
use Jeffgreco13\FilamentBreezy\Traits\TwoFactorAuthenticatable as BreezyTwoFactor;
use Laravel\Fortify\TwoFactorAuthenticatable as FortifyTwoFactor;
use App\Casts\MoneyValueObjectCast;
use App\ValueObjects\MoneyValueObject;
use App\Notifications\ResetPasswordNotification as CustomResetPasswordNotification;
use App\Notifications\VerifyEmailNotification as CustomVerifyEmailNotification;
use Illuminate\Support\Carbon;
use LogicException;
use Override;

/**
 * @property MoneyValueObject|null $balance All money of the user, see availableBalance() for what can be spent
 * @property int|null $bonus_balance All bonuses of the user, see availableBonuses() for what can be spent
 * @property int|null $reserved_balance Kopecks, null until a new user is read from the database
 * @property int|null $reserved_bonuses Null until a new user is read from the database
 * @property Carbon|null $birth_date
 */
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use BreezyTwoFactor;
    use FortifyTwoFactor;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;

    /**
     * What a person tells about themselves. The password, the confirmation of the email, the tariff, the links to other
     * systems and all balances are written only by the actions made for them.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'last_name',
        'age',
        'email',
        'job',
        'job_status',
        'city',
        'country',
        'birth_date',
        'gender',
        'code',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'google_id',
        'yandex_id',
        'crmid',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->can(PermissionType::ACCESS_ADMIN->value)
            || $this->isAdministrator()
            || $this->hasRole(RoleType::MODERATOR->value);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleType::SUPER_ADMIN->value);
    }

    /**
     * An admin or a super admin. The difference between them is decided by the policies.
     */
    public function isAdministrator(): bool
    {
        return $this->hasRole([RoleType::SUPER_ADMIN->value, RoleType::ADMIN->value]);
    }

    /**
     * The permission counts and not the role: it can be given to a user directly.
     */
    public function canModeratePromos(): bool
    {
        return $this->can(PermissionType::MODERATE_PROMOS->value);
    }

    /**
     * The column has the short name "city", so the relation cannot be called so.
     *
     * @return BelongsTo<City, $this>
     */
    public function homeCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city');
    }

    /**
     * @return BelongsTo<TariffPlan, $this>
     */
    public function tariffPlan(): BelongsTo
    {
        return $this->belongsTo(TariffPlan::class);
    }

    /**
     * The plan whose terms apply to the user. Nobody gets a plan at the registration, and until an administrator
     * sets one, the terms of the plan "free" are used. Null when the site has no such plan.
     */
    public function effectiveTariffPlan(): ?TariffPlan
    {
        return $this->tariffPlan ?? TariffPlan::query()->where('slug', TariffPlan::FREE_SLUG)->first();
    }

    /**
     * The part of the balance that waits for the approval of placements.
     */
    public function reservedBalance(): MoneyValueObject
    {
        return MoneyValueObject::fromCents($this->reserved_balance ?? 0);
    }

    public function reservedBonuses(): int
    {
        return $this->reserved_bonuses ?? 0;
    }

    /**
     * @param  PromoPlacement|null  $ownReserve  The placement that is paid for, so its own reserve may be spent
     */
    public function availableBalance(?PromoPlacement $ownReserve = null): MoneyValueObject
    {
        $available = ($this->balance?->toCents() ?? 0) - ($this->reserved_balance ?? 0) + ($ownReserve->money_amount ?? 0);

        return MoneyValueObject::fromCents(max(0, $available));
    }

    /**
     * @param  PromoPlacement|null  $ownReserve  The placement that is paid for, so its own reserve may be spent
     */
    public function availableBonuses(?PromoPlacement $ownReserve = null): int
    {
        return max(0, ($this->bonus_balance ?? 0) - $this->reservedBonuses() + ($ownReserve->bonus_amount ?? 0));
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Payments of other users that this administrator made by hand.
     *
     * @return HasMany<Payment, $this>
     */
    public function authoredPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'author_id');
    }

    /**
     * @return HasMany<Promo, $this>
     */
    public function promos(): HasMany
    {
        return $this->hasMany(Promo::class);
    }

    /**
     * @return HasMany<Organisation, $this>
     */
    public function organisations(): HasMany
    {
        return $this->hasMany(Organisation::class);
    }

    /**
     * @return HasMany<Bonus, $this>
     */
    public function bonusesSent(): HasMany
    {
        return $this->hasMany(Bonus::class, 'source_id');
    }

    /**
     * @return HasMany<Bonus, $this>
     */
    public function bonusesReceived(): HasMany
    {
        return $this->hasMany(Bonus::class, 'target_id');
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<TariffRequest, $this>
     */
    public function tariffRequests(): HasMany
    {
        return $this->hasMany(TariffRequest::class);
    }

    /**
     * Absent for the users registered before the syncs were recorded.
     *
     * @return HasOne<CrmSync, $this>
     */
    public function crmSync(): HasOne
    {
        return $this->hasOne(CrmSync::class);
    }

    /**
     * @return HasMany<PromoUsage, $this>
     */
    public function promoUsages(): HasMany
    {
        return $this->hasMany(PromoUsage::class);
    }

    /**
     * @return HasMany<VirtualBalance, $this>
     */
    public function virtualBalances(): HasMany
    {
        return $this->hasMany(VirtualBalance::class);
    }

    /**
     * Promos shown now and those that start later.
     *
     * @return HasMany<Promo, $this>
     */
    public function placedPromos(): HasMany
    {
        return $this->promos()->placed();
    }

    /**
     * @return HasMany<Promo, $this>
     */
    public function completedPromos(): HasMany
    {
        return $this->promos()->completed();
    }

    /**
     * @return HasMany<Promo, $this>
     */
    public function draftPromos(): HasMany
    {
        return $this->promos()
            ->where('moderation_status', PromoModerationStatus::DRAFT->value);
    }

    /**
     * @return HasMany<Promo, $this>
     */
    public function pendingPromos(): HasMany
    {
        return $this->promos()->pending();
    }

    /**
     * @return HasMany<Promo, $this>
     */
    public function rejectedPromos(): HasMany
    {
        return $this->promos()
            ->where('moderation_status', PromoModerationStatus::REJECTED->value);
    }

    /**
     * @param  ProfileTab  $tab  One of ProfileTab::OWN_PROMOS
     * @return HasMany<Promo, $this>
     */
    public function promosOfTab(ProfileTab $tab): HasMany
    {
        return match ($tab) {
            ProfileTab::ACTIVE => $this->placedPromos(),
            ProfileTab::COMPLETED => $this->completedPromos(),
            ProfileTab::PENDING => $this->pendingPromos(),
            ProfileTab::REJECTED => $this->rejectedPromos(),
            ProfileTab::DRAFTS => $this->draftPromos(),
            ProfileTab::PROFILE, ProfileTab::MODERATION => throw new LogicException("The tab {$tab->value} does not list the promos of its user."),
        };
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     */
    #[Override]
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomResetPasswordNotification($token));
    }

    /**
     * Send the email verification notification.
     */
    #[Override]
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new CustomVerifyEmailNotification());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'immutable_datetime',
            'password' => 'hashed',
            'balance' => MoneyValueObjectCast::class,
            'bonus_balance' => 'integer',
            'reserved_balance' => 'integer',
            'reserved_bonuses' => 'integer',
            'virtual_balance' => 'integer',
            'birth_date' => 'date',
            'job_status' => JobStatusType::class,
            'gender' => GenderType::class,
        ];
    }
}
