<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\GetUserPromosAction;
use App\Enums\ProfileTab;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Category;
use App\Models\Promo;
use App\Models\PromoActionButton;
use App\Models\PromoType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

/**
 * The previous release wrote the name of a type to promos.type, the admin panel wrote only the link.
 */
class PromoTypeReadingTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{PromoTypeEnum, string, string, list<string>}>
     */
    public static function systemTypes(): array
    {
        return [
            'simple' => [PromoTypeEnum::SIMPLE, 'simple', 'Простая акция', ['discount', 'action_button', 'promo_code', 'free_delivery']],
            'coupon' => [PromoTypeEnum::COUPON, 'coupon', 'Купон', ['discount', 'promo_code', 'free_delivery']],
            'gift' => [PromoTypeEnum::GIFT, 'gift', 'Подарок', ['discount', 'free_delivery']],
            'one plus one' => [PromoTypeEnum::ONE_PLUS_ONE, 'one_plus_one', 'Один плюс один', []],
            'two plus one' => [PromoTypeEnum::TWO_PLUS_ONE, 'two_plus_one', 'Два плюс один', []],
            'cashback' => [PromoTypeEnum::CASHBACK, 'cashback', 'Кэшбэк', ['cashback']],
            'konkurs' => [PromoTypeEnum::KONKURS, 'konkurs', 'Конкурс', ['cashback', 'free_delivery']],
        ];
    }

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function unknownTypes(): array
    {
        return [
            'nothing is stored' => [null, null],
            'unknown name' => ['Распродажа', null],
        ];
    }

    /**
     * @param  list<string>  $fields
     */
    #[DataProvider('systemTypes')]
    public function test_owner_sees_the_same_type_however_it_is_stored(PromoTypeEnum $type, string $code, string $name, array $fields): void
    {
        $owner = $this->createOwner();
        $linked = $this->createPromo($owner, $this->type($type)->id, null);
        $named = $this->createPromo($owner, null, $name);
        $both = $this->createPromo($owner, $this->type($type)->id, $name);

        $profile = $this->actingAs($owner)->get(route('profile', ['tab' => 'drafts']))->assertOk();

        /** @var list<array<string, mixed>> $drafts */
        $drafts = $profile->inertiaProps('promos');
        $this->assertCount(3, $drafts);

        foreach ($drafts as $draft) {
            $this->assertSame($name, $draft['type']);
            $this->assertSame("/storage/promo-types/{$code}.png", $draft['promoTypeIcon']);
        }

        foreach ([$linked, $named, $both] as $promo) {
            $form = $this->get(route('promos.edit', $promo))->assertOk();
            $this->assertSame($this->type($type)->id, $form->inertiaProps('promo.promo_type_id'));

            /** @var list<array<string, mixed>> $types */
            $types = $form->inertiaProps('promoTypes');
            $this->assertSame($fields, array_column($types, 'fields', 'code')[$code]);
        }
    }

    /**
     * The previous release kept in a promo the values of the fields that another type has.
     *
     * @param  list<string>  $fields
     */
    #[DataProvider('systemTypes')]
    public function test_page_shows_only_what_the_type_has(PromoTypeEnum $type, string $code, string $name, array $fields): void
    {
        $promo = Promo::factory()->active()->createOne(['type' => $type, 'code' => 'SYNTH', 'free_delivery' => true]);

        $page = $this->get(route('promo.show', $promo))->assertOk();

        $hasPromoCode = in_array('promo_code', $fields, true);
        $this->assertSame($hasPromoCode, $page->inertiaProps('promo.offersPromoCode'));
        $this->assertSame($hasPromoCode ? 'SYNTH' : null, $page->inertiaProps('promo.promoCode'));
        $this->assertSame(in_array('free_delivery', $fields, true), $page->inertiaProps('promo.hasFreeDeliveryBadge'));
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'code' => 'SYNTH', 'free_delivery' => true]);
    }

    public function test_page_of_a_type_made_in_the_admin_panel_offers_no_promo_code(): void
    {
        $promo = Promo::factory()->active()->createOne([
            'type' => null,
            'promo_type_id' => PromoType::factory()->createOne()->id,
            'code' => 'SYNTH',
            'free_delivery' => true,
        ]);

        $page = $this->get(route('promo.show', $promo))->assertOk();

        $this->assertFalse($page->inertiaProps('promo.offersPromoCode'));
        $this->assertNull($page->inertiaProps('promo.promoCode'));
        $this->assertFalse($page->inertiaProps('promo.hasFreeDeliveryBadge'));
    }

    public function test_link_decides_when_the_name_contradicts_it(): void
    {
        $owner = $this->createOwner();
        $promo = $this->createPromo($owner, $this->type(PromoTypeEnum::CASHBACK)->id, 'Купон', ['discount' => '5%']);

        $profile = $this->actingAs($owner)->get(route('profile', ['tab' => 'drafts']))->assertOk();
        $form = $this->get(route('promos.edit', $promo))->assertOk();

        $this->assertSame('Кэшбэк', $profile->inertiaProps('promos.0.type'));
        $this->assertSame(['amount' => 5, 'currency' => '%'], $form->inertiaProps('promo.cashback'));
        $this->assertNull($form->inertiaProps('promo.discount'));
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'type' => 'Купон']);
    }

    public function test_type_made_in_the_admin_panel_is_shown_under_its_own_name(): void
    {
        $owner = $this->createOwner();
        $type = PromoType::factory()->createOne(['name' => 'Розыгрыш', 'icon' => 'promo-types/raffle.png']);
        $promo = $this->createPromo($owner, $type->id, null);

        $profile = $this->actingAs($owner)->get(route('profile', ['tab' => 'drafts']))->assertOk();
        $form = $this->get(route('promos.edit', $promo))->assertOk();

        $this->assertSame('Розыгрыш', $profile->inertiaProps('promos.0.type'));
        $this->assertSame('/storage/promo-types/raffle.png', $profile->inertiaProps('promos.0.promoTypeIcon'));
        $this->assertSame($type->id, $form->inertiaProps('promo.promo_type_id'));
    }

    #[DataProvider('unknownTypes')]
    public function test_unknown_type_is_not_replaced_with_another_one(?string $name, ?string $shownName): void
    {
        $owner = $this->createOwner();
        $promo = $this->createPromo($owner, null, $name);

        $profile = $this->actingAs($owner)->get(route('profile', ['tab' => 'drafts']))->assertOk();
        $form = $this->get(route('promos.edit', $promo))->assertOk();

        $this->assertSame($shownName, $profile->inertiaProps('promos.0.type'));
        $this->assertNull($profile->inertiaProps('promos.0.promoTypeIcon'));
        $this->assertNull($form->inertiaProps('promo.promo_type_id'));
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'promo_type_id' => null, 'type' => $name]);
    }

    public function test_named_type_that_is_not_in_the_reference_keeps_its_name(): void
    {
        $owner = $this->createOwner();
        $this->createPromo($owner, null, 'Подарок');
        DB::table('promo_types')->where('code', 'gift')->delete();

        $profile = $this->actingAs($owner)->get(route('profile', ['tab' => 'drafts']))->assertOk();

        $this->assertSame('Подарок', $profile->inertiaProps('promos.0.type'));
        $this->assertNull($profile->inertiaProps('promos.0.promoTypeIcon'));
    }

    public function test_number_of_queries_does_not_depend_on_the_number_of_old_promos(): void
    {
        $owner = $this->createOwner();
        // The photos are read only for promos without a cover.
        $withoutCover = ['img' => null];
        $this->createPromo($owner, null, 'Купон', $withoutCover);
        $this->createPromo($owner, null, 'Распродажа', $withoutCover);
        $queriesForTwo = $this->countQueriesOfTheProfile($owner);

        foreach (PromoTypeEnum::cases() as $type) {
            $this->createPromo($owner, null, $type->label(), $withoutCover);
            $this->createPromo($owner, null, 'Распродажа', $withoutCover);
        }

        $this->assertSame($queriesForTwo, $this->countQueriesOfTheProfile($owner));
    }

    public function test_public_pages_show_and_filter_promos_without_a_link(): void
    {
        $category = Category::factory()->createOne();
        $published = [...$this->published(), 'show_on_home' => true];
        $gift = $this->type(PromoTypeEnum::GIFT);
        $linked = $this->createPromo($this->createOwner(), $gift->id, null, $published);
        $named = $this->createPromo($this->createOwner(), null, 'Подарок', $published);
        $contradictory = $this->createPromo($this->createOwner(), $this->type(PromoTypeEnum::COUPON)->id, 'Подарок', $published);

        foreach ([$linked, $named, $contradictory] as $promo) {
            $promo->categories()->attach($category);
        }

        $urls = [
            route('categories.promos', ['category' => $category, 'promo_type' => $gift->id]),
            route('main', ['promo_type' => $gift->id]),
        ];

        foreach ($urls as $url) {
            /** @var list<array<string, mixed>> $promos */
            $promos = $this->get($url)->assertOk()->inertiaProps('promos');
            $this->assertEqualsCanonicalizing([$linked->id, $named->id], array_column($promos, 'id'));
            $this->assertSame(['Подарок', 'Подарок'], array_column($promos, 'type'));
            $this->assertSame(array_fill(0, 2, '/storage/promo-types/gift.png'), array_column($promos, 'promoTypeIcon'));
        }

        foreach ([$linked, $named] as $promo) {
            $page = $this->get(route('promo.show', $promo))->assertOk();
            $this->assertSame('gift', $page->inertiaProps('promo.promoTypeCode'));
            $this->assertSame('promo-types/gift.png', $page->inertiaProps('promo.promoTypeIcon'));
        }
    }

    public function test_filter_by_a_type_made_in_the_admin_panel_skips_promos_of_an_unknown_type(): void
    {
        $category = Category::factory()->createOne();
        $published = [...$this->published(), 'show_on_home' => true];
        $type = PromoType::factory()->createOne();
        $custom = $this->createPromo($this->createOwner(), $type->id, null, $published);
        $unknown = $this->createPromo($this->createOwner(), null, null, $published);

        foreach ([$custom, $unknown] as $promo) {
            $promo->categories()->attach($category);
        }

        foreach ([route('main', ['promo_type' => $type->id]), route('categories.promos', ['category' => $category, 'promo_type' => $type->id])] as $url) {
            /** @var list<array<string, mixed>> $promos */
            $promos = $this->get($url)->assertOk()->inertiaProps('promos');
            $this->assertSame([$custom->id], array_column($promos, 'id'));
        }
    }

    public function test_public_page_uses_the_button_text_only_for_a_type_that_has_it(): void
    {
        $button = PromoActionButton::factory()->createOne(['title' => 'Записаться']);
        $attributes = [...$this->published(), 'simple_action_button_id' => $button->id];
        $simple = $this->createPromo($this->createOwner(), null, 'Простая акция', $attributes);
        $coupon = $this->createPromo($this->createOwner(), $this->type(PromoTypeEnum::COUPON)->id, 'Простая акция', $attributes);

        $this->assertSame('Записаться', $this->get(route('promo.show', $simple))->assertOk()->inertiaProps('promo.simpleActionButtonTitle'));
        $this->assertNull($this->get(route('promo.show', $coupon))->assertOk()->inertiaProps('promo.simpleActionButtonTitle'));
    }

    /**
     * @return array<string, mixed>
     */
    private function published(): array
    {
        return [
            'moderation_status' => PromoModerationStatus::APPROVED,
            'started_at' => now()->subDay(),
            'available_till' => now()->addDay(),
        ];
    }

    private function countQueriesOfTheProfile(User $owner): int
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        GetUserPromosAction::run($owner, ProfileTab::DRAFTS);

        return count(DB::getQueryLog());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPromo(User $owner, ?int $typeId, ?string $name, array $attributes = []): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create([
            'user_id' => $owner->id,
            'moderation_status' => PromoModerationStatus::DRAFT,
            'promo_type_id' => $typeId,
            ...$attributes,
        ]);
        DB::table('promos')->where('id', $promo->id)->update(['type' => $name]);

        return $promo->refresh();
    }
}
