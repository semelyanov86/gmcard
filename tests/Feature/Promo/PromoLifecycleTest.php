<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Enums\ProfileTab;
use App\Enums\Promo\PromoModerationStatus;
use App\Models\Category;
use App\Models\Promo;
use App\Models\PromoModerationDecision;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\AssertsMoney;
use Tests\PromoDatabaseTestCase;

/**
 * The way of a promo through the pages of its owner, of a moderator and of a visitor.
 */
class PromoLifecycleTest extends PromoDatabaseTestCase
{
    use AssertsMoney;

    private User $owner;

    private User $moderator;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-01 12:00:00');
        $this->owner = $this->createOwner();
        $this->moderator = $this->createOwner();
        $this->moderator->givePermissionTo(Permission::findOrCreate('moderate promos', 'web'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function decisions(): array
    {
        return ['approval' => ['approve'], 'rejection' => ['reject']];
    }

    /**
     * What the owner does while the moderator still has the old list on the screen.
     *
     * @return iterable<string, array{string, list<bool>, PromoModerationStatus}>
     */
    public static function staleDecisions(): iterable
    {
        foreach (self::decisions() as $name => [$decision]) {
            yield "{$name} after a withdrawal" => [$decision, [true], PromoModerationStatus::DRAFT];
            yield "{$name} after a withdrawal and a new request" => [$decision, [true, false], PromoModerationStatus::PENDING];
            yield "{$name} after a change during the moderation" => [$decision, [false], PromoModerationStatus::PENDING];
        }
    }

    /**
     * @return array<string, array{string, bool, bool, string|null}>
     */
    public static function daysInTheForm(): array
    {
        return [
            'free before the publication' => ['pending', false, false, null],
            'paid before the publication' => ['pending', true, true, 'paid'],
            'published' => ['active', false, true, 'started'],
            'over' => ['completed', true, false, 'new_placement'],
        ];
    }

    public function test_promo_is_shown_for_the_whole_ordered_term_after_a_late_approval(): void
    {
        $promo = $this->submitNewPromo(['duration_days' => 1]);
        $this->assertNotPublic($promo);

        $this->travelTo('2027-01-03 12:00:00');
        $this->decide('approve', $promo)->assertSessionHas('success', 'Акция одобрена');
        $this->assertActive($promo);

        $this->travelTo('2027-01-04 11:59:59');
        $this->assertActive($promo);

        $this->travelTo('2027-01-04 12:00:00');
        $this->assertArchived($promo);
        $this->assertOwnerSees(ProfileTab::COMPLETED, 'completed', $promo);
    }

    public function test_completed_promo_leaves_the_active_lists_at_once(): void
    {
        $promo = $this->createPublishedPromo();
        $this->assertActive($promo);

        $this->actingAs($this->owner)->post(route('promos.complete', $promo))->assertSessionHas('success', 'Акция завершена');

        $this->assertArchived($promo);
        $this->assertOwnerSees(ProfileTab::COMPLETED, 'completed', $promo);
        $this->assertSame(0, $this->owner->placedPromos()->count());
    }

    public function test_archive_has_neither_a_promo_code_nor_an_action_button(): void
    {
        $promo = $this->submitNewPromo(['duration_days' => 1, 'promo_code' => 'SECRET']);
        $this->decide('approve', $promo);
        $page = $this->get(route('promo.show', $promo))->assertHeaderMissing('X-Robots-Tag');
        $this->assertFalse($page->inertiaProps('promo.isCompleted'));
        $this->assertSame('SECRET', $page->inertiaProps('promo.promoCode'));
        $this->assertNotNull($page->inertiaProps('promo.simpleActionButtonTitle'));

        $this->travel(1)->days();

        $archive = $this->get(route('promo.show', $promo))->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertTrue($archive->inertiaProps('promo.isCompleted'));
        $this->assertNull($archive->inertiaProps('promo.promoCode'));
        $this->assertNull($archive->inertiaProps('promo.simpleActionButtonTitle'));
        $archive->assertDontSee('SECRET');
    }

    public function test_promo_with_a_later_start_is_shown_only_from_its_start(): void
    {
        $promo = $this->createPublishedPromo(['started_at' => '2027-01-02 09:00:00', 'available_till' => '2027-01-03 09:00:00']);

        $this->assertNotPublic($promo);
        $this->assertOwnerSees(ProfileTab::ACTIVE, 'scheduled', $promo);
        $this->actingAs($this->owner)->post(route('promos.complete', $promo))->assertSessionHas('error');
        $this->assertSame('2027-01-03 09:00:00', $promo->refresh()->available_till?->toDateTimeString());

        $this->travelTo('2027-01-02 09:00:00');
        $this->assertActive($promo);
        $this->assertOwnerSees(ProfileTab::ACTIVE, 'active', $promo);
    }

    public function test_moderator_gets_the_version_that_the_decision_needs(): void
    {
        $promo = $this->submitNewPromo();
        $this->saveForm($promo, isDraft: false);

        $listed = $this->actingAs($this->moderator)->get(route('profile', ['tab' => 'moderation']))->assertOk()->inertiaProps('promos.0');
        $this->assertIsArray($listed);
        $this->assertSame($promo->id, $listed['id']);
        $this->assertSame('moderation', $listed['status']);
        $this->assertNull($listed['availableTill']);
        $this->assertSame(2, $listed['revision']);

        $this->decide('approve', $promo, revision: 2)->assertSessionHas('success');
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->refresh()->moderation_status);
    }

    /**
     * The window can open after the owner has changed the promo, so it must not take the current version.
     */
    public function test_reject_form_keeps_the_version_of_the_list(): void
    {
        $promo = $this->submitNewPromo();
        $this->saveForm($promo, isDraft: false);

        $this->actingAs($this->moderator);
        $this->assertSame(1, $this->get(route('moderation.promos.reject-form', ['promo' => $promo, 'revision' => 1]))->inertiaProps('revision'));
        $this->assertNull($this->get(route('moderation.promos.reject-form', $promo))->inertiaProps('revision'));
    }

    /**
     * @param  list<bool>  $saves  Whether the owner saves the promo as a draft, in the order of the saves
     */
    #[DataProvider('staleDecisions')]
    public function test_decision_about_an_old_version_does_not_change_the_new_one(string $decision, array $saves, PromoModerationStatus $status): void
    {
        $promo = $this->submitNewPromo();

        foreach ($saves as $isDraft) {
            $this->saveForm($promo, $isDraft, ['title' => 'Другая акция']);
        }

        $this->decide($decision, $promo, revision: 1)
            ->assertRedirect(route('profile'))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');

        $promo->refresh();
        $this->assertSame($status, $promo->moderation_status);
        $this->assertNull($promo->started_at);
        $this->assertNull($promo->approved_at);
        $this->assertNull($promo->rejected_at);
        $this->assertDatabaseCount('promo_moderation_decisions', 0);
    }

    #[DataProvider('decisions')]
    public function test_decision_without_a_version_is_refused(string $decision): void
    {
        $promo = $this->submitNewPromo();

        $this->decide($decision, $promo, revision: null)->assertSessionHas('error');

        $this->assertSame(PromoModerationStatus::PENDING, $promo->refresh()->moderation_status);
    }

    public function test_api_client_gets_a_conflict_for_an_outdated_decision(): void
    {
        $promo = $this->createPublishedPromo();

        $this->actingAs($this->moderator)
            ->postJson(route('moderation.promos.approve', $promo), ['revision' => 1])
            ->assertConflict()
            ->assertJsonStructure(['message']);
    }

    #[DataProvider('decisions')]
    public function test_second_decision_changes_nothing(string $decision): void
    {
        $promo = $this->submitNewPromo(['duration_days' => 5]);
        $this->decide('approve', $promo);

        $this->travel(1)->hours();
        $this->decide($decision, $promo)->assertSessionHas('error');

        $promo->refresh();
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->moderation_status);
        $this->assertSame('2027-01-01 12:00:00', $promo->approved_at?->toDateTimeString());
        $this->assertSame('2027-01-06 12:00:00', $promo->available_till?->toDateTimeString());
        $this->assertDatabaseCount('promo_moderation_decisions', 1);
    }

    /**
     * Neither a new moderation nor a withdrawal gives back the days or starts the term again.
     */
    public function test_dates_of_a_published_promo_stay_after_a_new_moderation(): void
    {
        $promo = $this->submitNewPromo(['duration_days' => 7]);
        $this->decide('approve', $promo);

        $this->travelTo('2027-01-03 12:00:00');
        $this->saveForm($promo, isDraft: true);
        $this->assertNotPublic($promo);
        $this->travelTo('2027-01-04 12:00:00');
        $this->saveForm($promo, isDraft: false);
        $this->travelTo('2027-01-06 12:00:00');
        $this->decide('approve', $promo, revision: 2)->assertSessionHas('success', 'Акция одобрена');

        $promo->refresh();
        $this->assertSame('2027-01-01 12:00:00', $promo->started_at?->toDateTimeString());
        $this->assertSame('2027-01-08 12:00:00', $promo->available_till?->toDateTimeString());
        $this->assertActive($promo);
    }

    public function test_promo_approved_after_the_end_of_its_term_goes_to_the_archive(): void
    {
        $promo = $this->submitNewPromo(['duration_days' => 2]);
        $this->decide('approve', $promo);
        $this->saveForm($promo, isDraft: false);

        $this->travel(3)->days();
        $this->decide('approve', $promo, revision: 2)
            ->assertSessionHas('success', 'Акция одобрена, но срок её размещения уже закончился');

        $this->assertArchived($promo);
    }

    public function test_changed_completed_promo_gets_a_new_whole_term(): void
    {
        $promo = $this->createPublishedPromo(['payment_required' => true, 'daily_cost' => 1000, 'placement_days' => 2]);
        $this->travelTo('2027-02-01 12:00:00');
        $this->assertArchived($promo);

        $this->saveForm($promo, isDraft: false, changes: ['duration_days' => 3])->assertSessionHasNoErrors();
        $this->assertNotPublic($promo);

        $this->travelTo('2027-02-02 12:00:00');
        $this->decide('approve', $promo, revision: 2);

        $promo->refresh();
        $this->assertSame('2027-02-02 12:00:00', $promo->started_at?->toDateTimeString());
        $this->assertSame('2027-02-05 12:00:00', $promo->available_till?->toDateTimeString());
        $this->assertFalse($promo->payment_required);
        $this->assertActive($promo);
    }

    public function test_new_placement_of_a_completed_promo_keeps_the_limit(): void
    {
        $promo = $this->createPublishedPromo(['available_till' => '2027-02-15 12:00:00', 'placement_days' => 45]);
        $this->travelTo('2027-02-15 12:00:00');

        $this->saveForm($promo, isDraft: false, changes: ['duration_days' => 31])->assertSessionHasErrors('duration_days');
        $this->saveForm($promo, isDraft: false, changes: ['duration_days' => 30])->assertSessionHasNoErrors();
    }

    /**
     * The previous release charged a promo when it was sent to moderation. A newer request can still be changed,
     * see PromoPlacementBillingTest.
     */
    public function test_term_paid_before_the_publication_cannot_be_changed(): void
    {
        /** @var User $payer */
        $payer = User::factory()->withFunds(93000)->create();
        $this->owner = $payer;
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create(['user_id' => $payer->id, 'payment_required' => true, 'show_on_home' => true]);
        $form = $this->actingAs($payer)->get(route('promos.edit', $promo))->assertOk();
        $this->assertSame(7, $form->inertiaProps('promo.duration_days'));
        $this->assertTrue($form->inertiaProps('promo.placement_is_fixed'));

        foreach ([true, false] as $isDraft) {
            $this->saveForm($promo, $isDraft, ['duration_days' => 30])
                ->assertSessionHasErrors(['duration_days' => 'Число дней уже нельзя изменить. У этой акции срок размещения 7 дн.']);
        }

        $this->saveForm($promo, isDraft: false, changes: ['title' => 'Новое название'])->assertSessionHasNoErrors();
        $promo->refresh();
        $this->assertSame('Новое название', $promo->name);
        $this->assertSame(7, $promo->placement_days);
        $this->assertMoney($payer->refresh(), balance: 93000, ledger: 93000);
    }

    /**
     * The end of such a promo was set by hand, so nobody knows how many days were paid.
     */
    public function test_paid_promo_without_a_known_term_needs_an_administrator(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create([
            'user_id' => $this->owner->id,
            'payment_required' => true,
            'placement_days' => null,
            'available_till' => '2027-01-08 23:59:59',
        ]);

        $this->saveForm($promo, isDraft: false)
            ->assertSessionHasErrors(['duration_days' => 'Срок оплаченной акции не сохранился. Обратитесь к администратору, он укажет число дней.']);

        $this->assertNull($promo->refresh()->placement_days);
    }

    #[DataProvider('daysInTheForm')]
    public function test_form_explains_the_days(string $state, bool $isPaid, bool $isFixed, ?string $hint): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->{$state}()->create(['user_id' => $this->owner->id, 'payment_required' => $isPaid]);

        $form = $this->actingAs($this->owner)->get(route('promos.edit', $promo))->assertOk();

        $this->assertSame($isFixed, $form->inertiaProps('promo.placement_is_fixed'));
        $this->assertSame($hint === null ? null : trans("promo.placement_days.{$hint}"), $form->inertiaProps('promo.placement_hint'));
    }

    public function test_free_term_can_be_changed_until_the_first_publication(): void
    {
        $promo = $this->submitNewPromo(['duration_days' => 7]);
        $this->assertFalse($this->actingAs($this->owner)->get(route('promos.edit', $promo))->inertiaProps('promo.placement_is_fixed'));

        $this->saveForm($promo, isDraft: false, changes: ['duration_days' => 10])->assertSessionHasNoErrors();
        $this->decide('approve', $promo, revision: 2);
        $this->assertSame('2027-01-11 12:00:00', $promo->refresh()->available_till?->toDateTimeString());

        $this->saveForm($promo, isDraft: false, changes: ['duration_days' => 30])->assertSessionHasErrors('duration_days');
        $this->assertSame('2027-01-11 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
    }

    /**
     * An administrator can give more days than the form offers, and the form sends them back.
     */
    public function test_owner_can_change_a_promo_with_a_term_above_the_limit(): void
    {
        $promo = $this->createPublishedPromo(['available_till' => '2027-02-15 12:00:00', 'placement_days' => 45]);
        $this->assertSame(45, $this->actingAs($this->owner)->get(route('promos.edit', $promo))->inertiaProps('promo.duration_days'));

        $this->saveForm($promo, isDraft: false, changes: ['duration_days' => 46])->assertSessionHasErrors('duration_days');
        $this->saveForm($promo, isDraft: false, changes: ['duration_days' => 45])->assertSessionHasNoErrors();

        $this->assertSame('2027-02-15 12:00:00', $promo->refresh()->available_till?->toDateTimeString());
    }

    /**
     * The promo shows only the decision about its current version, the journal keeps all of them.
     */
    public function test_new_request_forgets_the_old_decision_but_the_journal_keeps_it(): void
    {
        $promo = $this->submitNewPromo();
        $this->decide('reject', $promo);
        $this->assertOwnerSees(ProfileTab::REJECTED, 'rejected', $promo);

        $this->saveForm($promo, isDraft: true);
        $promo->refresh();
        $this->assertNull($promo->rejected_at);
        $this->assertNull($promo->rejected_by);
        $this->assertNull($promo->rejection_reason);
        $this->assertNull($promo->rejection_message);

        $this->saveForm($promo, isDraft: false);
        $this->decide('approve', $promo, revision: 2);

        $decisions = PromoModerationDecision::query()->orderBy('id')->get();
        $this->assertSame([PromoModerationStatus::REJECTED, PromoModerationStatus::APPROVED], $decisions->pluck('status')->all());
        $this->assertSame([1, 2], $decisions->pluck('moderation_revision')->all());
        $this->assertSame(['Недостоверная информация', null], $decisions->pluck('reason')->all());
        $this->assertSame([$this->moderator->id, $this->moderator->id], $decisions->pluck('moderator_id')->all());
    }

    public function test_copy_of_a_published_promo_is_a_new_one(): void
    {
        $promo = $this->createPublishedPromo([
            'available_till' => '2027-01-31 12:00:00',
            'placement_days' => 30,
            'payment_required' => true,
            'daily_cost' => 1000,
            'approved_by' => $this->moderator->id,
            'approving_notes' => 'Ок',
        ]);
        $this->travelTo('2027-01-21 12:00:00');

        $this->actingAs($this->owner)->post(route('promos.duplicate', $promo))->assertSessionHasNoErrors();

        $copy = Promo::query()->whereKeyNot($promo->id)->sole();
        $this->assertSame(PromoModerationStatus::DRAFT, $copy->moderation_status);
        $this->assertSame(30, $copy->placement_days);
        $this->assertSame(0, $copy->moderation_revision);
        $this->assertNull($copy->started_at);
        $this->assertNull($copy->approved_at);
        $this->assertNull($copy->approving_notes);
        $this->assertFalse($copy->payment_required);
        $this->assertSame(0, $copy->daily_cost?->toCents());
        $this->assertFalse($copy->hasFixedPlacement());
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function submitNewPromo(array $input = []): Promo
    {
        $this->actingAs($this->owner)
            ->post(route('promos.store'), [...$this->validInput(), 'show_in_banner' => true, 'is_draft' => false, ...$input])
            ->assertSessionHasNoErrors();

        return Promo::query()->whereBelongsTo($this->owner)->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPublishedPromo(array $attributes = []): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create([
            'user_id' => $this->owner->id,
            'started_at' => '2027-01-01 12:00:00',
            'available_till' => '2027-01-03 12:00:00',
            'show_on_home' => true,
            'promo_type_id' => $this->validInput()['promo_type_id'],
            ...$attributes,
        ]);
        $promo->categories()->attach(Category::factory()->createOne());

        return $promo;
    }

    /**
     * Sends the form as the page of the owner does, with the days that the page shows.
     *
     * @param  array<string, mixed>  $changes
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function saveForm(Promo $promo, bool $isDraft, array $changes = []): TestResponse
    {
        return $this->actingAs($this->owner)->put(route('promos.update', $promo), [
            ...$this->validInput(),
            'duration_days' => $promo->refresh()->placementDaysForForm(),
            'show_in_banner' => true,
            'is_draft' => $isDraft,
            ...$changes,
        ]);
    }

    /**
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function decide(string $decision, Promo $promo, ?int $revision = 1): TestResponse
    {
        return $this->actingAs($this->moderator)->post(route("moderation.promos.{$decision}", $promo), [
            'revision' => $revision,
            ...($decision === 'reject' ? ['rejection_reason' => 'Недостоверная информация'] : []),
        ]);
    }

    private function assertActive(Promo $promo): void
    {
        $this->assertSame([$promo->id], $this->publicPromoIds($promo));
        $this->get(route('promo.show', $promo))->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }

    private function assertArchived(Promo $promo): void
    {
        $this->assertSame([], $this->publicPromoIds($promo));
        $this->get(route('promo.show', $promo))->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
    }

    private function assertNotPublic(Promo $promo): void
    {
        $this->assertSame([], $this->publicPromoIds($promo));
        $this->get(route('promo.show', $promo))->assertNotFound();
    }

    /**
     * Promos of the home page, which have to be the same in the category.
     *
     * @return list<int>
     */
    private function publicPromoIds(Promo $promo): array
    {
        /** @var list<array{id: int}> $onHomePage */
        $onHomePage = $this->get(route('main'))->assertOk()->inertiaProps('promos');
        /** @var list<array{id: int}> $inCategory */
        $inCategory = $this->get(route('categories.promos', $promo->categories()->firstOrFail()))->assertOk()->inertiaProps('promos');

        $this->assertSame($onHomePage, $inCategory);

        return array_column($onHomePage, 'id');
    }

    private function assertOwnerSees(ProfileTab $expectedTab, string $status, Promo $promo): void
    {
        $this->actingAs($this->owner);

        foreach (ProfileTab::OWN_PROMOS as $tab) {
            /** @var list<array{id: int, status: string}> $promos */
            $promos = $this->get(route('profile', ['tab' => $tab]))->assertOk()->inertiaProps('promos');
            $this->assertSame($tab === $expectedTab ? [$promo->id => $status] : [], array_column($promos, 'status', 'id'));
        }
    }
}
