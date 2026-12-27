<?php

declare(strict_types=1);

namespace App\Services\Panel;

use App\Exceptions\RecordDeletionException;
use App\Models\Address;
use App\Models\AdvCampaign;
use App\Models\Category;
use App\Models\City;
use App\Models\Organisation;
use App\Models\Promo;
use App\Models\PromoActionButton;
use App\Models\PromoType;
use App\Models\TariffPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Deletes the records of the admin panel that other data refers to. The database either fails on such a record or
 * silently clears the links to it, so the first is refused with a reason and the second is told beforehand.
 *
 * Users and promos have their own actions: App\Actions\User\DeleteUserAction and App\Actions\Promo\DeletePromoAction.
 */
final readonly class RecordDeletion
{
    /** @var array<class-string<Model>, array<string, string>> Relations that keep a record, with the titles of their data */
    private const array KEEPING_RELATIONS = [
        Address::class => ['organisations' => 'организации'],
        AdvCampaign::class => ['promos' => 'акции'],
        Organisation::class => ['promos' => 'акции'],
        TariffPlan::class => ['users' => 'пользователи'],
    ];

    /** @var array<class-string<Model>, array<string, string>> Relations that lose their link to the record */
    private const array CLEARED_RELATIONS = [
        Address::class => ['promos' => 'Адрес исчезнет из акций'],
        City::class => ['promos' => 'Город исчезнет из акций'],
        PromoActionButton::class => ['promos' => 'Акции, которые останутся без этого текста кнопки'],
        PromoType::class => ['promos' => 'Акции, которые останутся без типа'],
        Role::class => ['users' => 'Пользователи, которые потеряют роль'],
        TariffPlan::class => ['requests' => 'Заявки, которые останутся без тарифа'],
    ];

    /**
     * @throws RecordDeletionException
     * @throws Throwable
     */
    public function delete(Model $record): bool
    {
        return DB::transaction(function () use ($record): bool {
            // A new link to the record waits for this lock, so none can appear between the check and the deletion.
            $current = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            if ($current instanceof TariffPlan && $current->slug === TariffPlan::FREE_SLUG) {
                throw RecordDeletionException::isBasePlan();
            }

            $counts = $this->countRelated($current, self::KEEPING_RELATIONS[$current::class] ?? []);

            if ($counts !== []) {
                throw RecordDeletionException::isUsed($counts);
            }

            return $current->delete() === true;
        });
    }

    /**
     * What the deletion changes in other records, null when it changes nothing.
     *
     * @param  Collection<int, covariant Model>  $records
     */
    public function describeConsequences(Collection $records): ?string
    {
        $totals = [];

        foreach ($records as $record) {
            $counts = $record instanceof Category
                ? $this->countInBranch($record)
                : $this->countRelated($record, self::CLEARED_RELATIONS[$record::class] ?? []);

            foreach ($counts as $title => $count) {
                $totals[$title] = ($totals[$title] ?? 0) + $count;
            }
        }

        return $totals === [] ? null : implode(' ', array_map(
            static fn (string $title, int $count): string => "{$title}: {$count}.",
            array_keys($totals),
            $totals,
        ));
    }

    /**
     * A category is deleted together with everything below it.
     *
     * @return array<string, int>
     */
    private function countInBranch(Category $category): array
    {
        $branch = [$category->getLft(), $category->getRgt()];

        return array_filter([
            'Удалятся и подкатегории' => Category::query()->whereBetween('_lft', $branch)->whereKeyNot($category->id)->count(),
            'Категория исчезнет из акций' => Promo::query()
                ->whereHas('categories', static fn (Builder $query): Builder => $query->whereBetween('_lft', $branch))
                ->count(),
        ]);
    }

    /**
     * @param  array<string, string>  $relations
     * @return array<string, int>
     */
    private function countRelated(Model $record, array $relations): array
    {
        $counted = $relations === [] ? $record : $record->newQuery()->whereKey($record->getKey())->withCount(array_keys($relations))->firstOrFail();
        $counts = [];

        foreach ($relations as $relation => $title) {
            $count = $counted->getAttribute(Str::snake($relation) . '_count');

            if (is_numeric($count) && (int) $count > 0) {
                $counts[$title] = (int) $count;
            }
        }

        return $counts;
    }
}
