<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PlanFeatureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property-read Pivot $pivot Link to the plan, only on features loaded through TariffPlan::features()
 */
class PlanFeature extends Model
{
    /** @use HasFactory<PlanFeatureFactory> */
    use HasFactory;

    /**
     * Rows of the comparison table that show a column of the plan, in the order of the page. Only their titles and
     * descriptions are used, a link to a plan means nothing for them.
     */
    public const array PLAN_COLUMN_ROWS = [
        'free_promos_limit',
        'extra_ad_price',
        'banner_price',
        'banner_slots_total',
        'own_banner_slots_total',
        'cashback_bonus',
        'auto_schedule_enabled',
        'auto_restart_enabled',
        'auto_bump_enabled',
    ];

    protected $fillable = [
        'system_name',
        'display_name',
        'description',
        'category',
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    /**
     * @return BelongsToMany<TariffPlan, $this>
     */
    public function tariffPlans(): BelongsToMany
    {
        return $this->belongsToMany(TariffPlan::class)
            ->withPivot(['is_included'])
            ->withTimestamps();
    }
}
