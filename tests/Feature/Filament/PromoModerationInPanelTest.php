<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use PHPUnit\Framework\Attributes\TestWith;
use App\Actions\Promo\ApprovePromoAction;
use App\Data\ApprovePromoData;
use App\Enums\PermissionType;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\Promo\PromoState;
use App\Enums\RoleType;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Filament\Resources\Promos\RelationManagers\DecisionsRelationManager;
use App\Models\Promo;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\CreatesActors;
use Tests\PromoDatabaseTestCase;
use Tests\ReadsPanelNotifications;

class PromoModerationInPanelTest extends PromoDatabaseTestCase
{
    use CreatesActors;
    use ReadsPanelNotifications;

    private const string REASON = 'Нет описания условий акции';

    /**
     * @return array<string, array{class-string<ListPromos>|class-string<EditPromo>}>
     */
    public static function pages(): array
    {
        return ['in the list' => [ListPromos::class], 'on the page of the promo' => [EditPromo::class]];
    }

    /**
     * @param  class-string<ListPromos>|class-string<EditPromo>  $page
     */
    #[DataProvider('pages')]
    public function test_moderator_reads_the_promo_and_approves_it(string $page): void
    {
        $moderator = $this->signIn('a moderator');
        $promo = $this->createPendingPromo(['description' => '<p>Вторая пицца бесплатно</p>']);

        $this->open($page, $promo)
            ->mountAction($this->action('approve', $page, $promo))
            ->assertMountedActionModalSee('Вторая пицца бесплатно')
            ->setActionData(['message' => 'Проверено'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertSame(PromoState::ACTIVE, $promo->state());
        $this->assertSame($moderator->id, $promo->approved_by);
        $this->assertSame('Проверено', $promo->approving_notes);
    }

    /**
     * @param  class-string<ListPromos>|class-string<EditPromo>  $page
     */
    #[DataProvider('pages')]
    public function test_moderator_rejects_a_promo_only_with_a_reason(string $page): void
    {
        $this->signIn('a moderator');
        $promo = $this->createPendingPromo();

        $this->open($page, $promo)
            ->mountAction($this->action('reject', $page, $promo))
            ->setActionData(['rejection_reason' => 'Коротко'])
            ->callMountedAction()
            ->assertHasFormErrors(['rejection_reason' => 'min'])
            ->setActionData(['rejection_reason' => self::REASON, 'message' => 'Допишите условия'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertSame(PromoState::REJECTED, $promo->state());
        $this->assertSame(self::REASON, $promo->rejection_reason);
        $this->assertSame('Допишите условия', $promo->rejection_message);
    }

    /**
     * @param  class-string<ListPromos>|class-string<EditPromo>  $page
     */
    #[DataProvider('pages')]
    public function test_promo_changed_while_the_moderator_was_reading_is_not_approved(string $page): void
    {
        $this->signIn('a moderator');
        $promo = $this->createPendingPromo();
        $component = $this->open($page, $promo)->mountAction($this->action('approve', $page, $promo));

        Promo::query()->whereKey($promo->id)->update(['moderation_revision' => $promo->moderation_revision + 1]);
        $component->callMountedAction();

        $this->assertSame(PromoState::MODERATION, $promo->refresh()->state());
        $this->assertNotificationSays('владелец изменил или отозвал акцию');
    }

    /**
     * @param  class-string<ListPromos>|class-string<EditPromo>  $page
     */
    #[TestWith([ListPromos::class, 'all'])]
    #[TestWith([ListPromos::class, PromoState::MODERATION->value])]
    #[TestWith([EditPromo::class, null])]
    public function test_promo_decided_by_another_moderator_meanwhile_keeps_that_decision(string $page, ?string $tab): void
    {
        $this->signIn('a moderator');
        $promo = $this->createPendingPromo();
        $component = $this->open($page, $promo);

        if ($tab !== null) {
            $component->set('activeTab', $tab);
        }

        $component->mountAction($this->action('reject', $page, $promo));

        /** @var User $another */
        $another = User::factory()->create();
        ApprovePromoAction::run(new ApprovePromoData($promo->id, $another->id, $promo->moderationRevision()));
        $component->setActionData(['rejection_reason' => self::REASON])->callMountedAction();

        $this->assertNotificationSays('уже');
        $component->assertActionHidden($this->action('reject', $page, $promo));
        $this->assertSame(PromoState::ACTIVE, $promo->refresh()->state());
        $this->assertSame($another->id, $promo->approved_by);
    }

    public function test_administrator_without_the_permission_does_not_decide(): void
    {
        $this->signIn('an admin');
        Role::findByName(RoleType::ADMIN->value)->revokePermissionTo(PermissionType::MODERATE_PROMOS->value);
        $promo = $this->createPendingPromo();

        foreach ([ListPromos::class, EditPromo::class] as $page) {
            $this->open($page, $promo)
                ->assertActionHidden($this->action('approve', $page, $promo))
                ->assertActionHidden($this->action('reject', $page, $promo));
        }
    }

    public function test_only_a_promo_on_moderation_can_be_decided(): void
    {
        $this->signIn('a moderator');
        $promo = Promo::factory()->active()->create();

        $this->open(ListPromos::class, $promo)->assertActionHidden($this->action('approve', ListPromos::class, $promo));
    }

    public function test_page_of_a_promo_shows_the_earlier_decisions(): void
    {
        $moderator = $this->signIn('a moderator');
        $promo = $this->createPendingPromo();
        $promo->moderationDecisions()->create([
            'moderation_revision' => 1,
            'moderator_id' => $moderator->id,
            'status' => PromoModerationStatus::REJECTED,
            'reason' => self::REASON,
        ]);

        Livewire::test(DecisionsRelationManager::class, ['ownerRecord' => $promo, 'pageClass' => EditPromo::class])
            ->assertSee([self::REASON, $moderator->name, 'Отклонена']);
    }

    private function signIn(string $actor): User
    {
        $user = $this->createActor($actor);
        $this->actingAs($user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPendingPromo(array $attributes = []): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->pending()->create($attributes);

        return $promo;
    }

    /**
     * @param  class-string<ListPromos>|class-string<EditPromo>  $page
     * @return Testable<ListPromos|EditPromo>
     */
    private function open(string $page, Promo $promo): Testable
    {
        return Livewire::test($page, $page === EditPromo::class ? ['record' => $promo->id] : [])->assertOk();
    }

    /**
     * @param  class-string<ListPromos>|class-string<EditPromo>  $page
     */
    private function action(string $name, string $page, Promo $promo): TestAction
    {
        $action = TestAction::make($name);

        return $page === ListPromos::class ? $action->table($promo) : $action;
    }
}
