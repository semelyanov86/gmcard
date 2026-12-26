<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Address;
use App\Models\AdvCampaign;
use App\Models\Bonus;
use App\Models\Category;
use App\Models\City;
use App\Models\DiscountFilterOption;
use App\Models\HelpPost;
use App\Models\Menu;
use App\Models\Organisation;
use App\Models\PlanFeature;
use App\Models\PromoActionButton;
use App\Models\PromoType;
use App\Models\PromoUsage;
use App\Models\Subscription;
use App\Models\TariffPlan;
use App\Models\TariffPromoCode;
use App\Models\User;
use App\Policies\AccessControlPolicy;
use App\Policies\AdministrationPolicy;
use App\Policies\DictionaryPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Laravel finds the policies of promos, payments, tariff requests and users by their names. The other models share a policy.
 * The admin panel fails for a model without a policy instead of opening it to everybody.
 */
class AuthorizationServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, list<class-string<Model>>>
     */
    private const array SHARED_POLICIES = [
        AccessControlPolicy::class => [
            Permission::class,
            Role::class,
        ],
        AdministrationPolicy::class => [
            AdvCampaign::class,
            Bonus::class,
            DiscountFilterOption::class,
            PlanFeature::class,
            PromoUsage::class,
            Subscription::class,
            TariffPlan::class,
            TariffPromoCode::class,
        ],
        DictionaryPolicy::class => [
            Address::class,
            Category::class,
            City::class,
            HelpPost::class,
            Menu::class,
            Organisation::class,
            PromoActionButton::class,
            PromoType::class,
        ],
    ];

    public function boot(): void
    {
        foreach (self::SHARED_POLICIES as $policy => $models) {
            foreach ($models as $model) {
                Gate::policy($model, $policy);
            }
        }

        // A super admin has every permission. Policies still decide about records: a promo of another user or a past
        // payment is closed for everybody.
        Gate::before(static fn (User $user, string $ability, array $arguments): ?bool => $arguments === [] && $user->isSuperAdmin() ? true : null);
    }
}
