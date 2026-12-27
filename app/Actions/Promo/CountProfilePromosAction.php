<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Enums\ProfileTab;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * How many promos the tabs of the personal account have, by the values of App\Enums\ProfileTab. One query counts them
 * by the same rules that list them.
 *
 * @method static array<string, int> run(User $user)
 */
final readonly class CountProfilePromosAction
{
    use AsAction;

    /**
     * @return array<string, int>
     */
    public function handle(User $user): array
    {
        $counts = DB::query();

        foreach (ProfileTab::OWN_PROMOS as $tab) {
            $counts->selectSub($user->promosOfTab($tab)->toBase()->selectRaw('COUNT(*)'), $tab->value);
        }

        if ($user->can('moderate', Promo::class)) {
            $counts->selectSub(Promo::query()->pending()->toBase()->selectRaw('COUNT(*)'), ProfileTab::MODERATION->value);
        }

        return array_map(intval(...), (array) $counts->first());
    }
}
