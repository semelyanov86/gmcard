<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Actions\Promo\ApprovePromoAction;
use App\Data\ApprovePromoData;
use App\Enums\Promo\PromoModerationStatus;
use App\Exceptions\PromoTransitionException;
use App\Filament\Resources\Addresses\Pages\EditAddress;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Address;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

/**
 * The admin panel edits the promos that their owners made in the form on the site.
 */
class PromoAdminContentTest extends PromoDatabaseTestCase
{
    private User $admin;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-03 12:00:00');
        $this->admin = $this->createOwner()->assignRole(Role::findOrCreate('admin', 'web'));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function formsOfOwners(): array
    {
        return [
            'without conditions' => [['conditions' => null]],
            'several links of one network' => [['social_links' => ['web' => ['https://example.com'], 'vk' => ['https://vk.com/a', 'https://vk.com/b']]]],
            'a mailbox next to the links' => [['social_links' => ['email' => ['shop@example.com', 'help@example.com'], 'vk' => ['https://vk.com/a']]]],
            'opened networks without links' => [['social_links' => ['web' => [], 'vk' => []]]],
            'roubles, a promo code and a delivery' => [[
                'discount' => ['amount' => 500, 'currency' => '₽'],
                'promo_code' => 'SYNTH',
                'minimum_order_amount' => 500,
                'free_delivery' => true,
                'free_delivery_from' => 1000,
            ]],
            'days and hours' => [[
                'schedule' => ['enabled' => true, 'days' => ['md', 'tu'], 'timeRange' => ['enabled' => true, 'start' => '09:30', 'end' => '18:45']],
            ]],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function valuesThatDoNotFit(): array
    {
        return [
            'name' => ['name', str_repeat('а', 65)],
            'discount' => ['discount', '100000000%'],
            'code' => ['code', str_repeat('A', 256)],
            'minimum order' => ['sales_order_from', '99999999999999999999'],
            'free delivery' => ['free_delivery_from', '10000000000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('formsOfOwners')]
    public function test_change_of_the_name_keeps_everything_that_the_owner_entered(array $input): void
    {
        $promo = $this->createOnSite($input);
        $before = $this->storedPromo($promo);

        $this->saveInPanel($promo, ['name' => 'Новое название']);

        $this->assertSame([...$before, 'name' => 'Новое название'], $this->storedPromo($promo));
    }

    public function test_links_entered_in_the_panel_are_opened_by_the_owner(): void
    {
        $promo = $this->createOnSite();

        $this->saveInPanel($promo, ['smm_links' => ['web' => 'https://example.com', 'vk' => 'https://vk.com/a  https://vk.com/b']]);

        $form = $this->actingAs($this->ownerOf($promo))->get(route('promos.edit', $promo))->assertOk();
        $this->assertEquals(
            ['web' => ['https://example.com'], 'vk' => ['https://vk.com/a', 'https://vk.com/b']],
            $form->inertiaProps('promo.social_links'),
        );
    }

    /**
     * The form on the site has no field for the video, so it must not decide about it.
     */
    public function test_video_set_in_the_panel_stays_when_the_owner_saves_the_form(): void
    {
        $promo = $this->createOnSite();
        $this->saveInPanel($promo, ['video_link' => 'https://youtube.com/watch?v=1']);

        $this->actingAs($this->ownerOf($promo))
            ->put(route('promos.update', $promo), [...$this->validInput(), 'title' => 'Новое название'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'name' => 'Новое название', 'video_link' => 'https://youtube.com/watch?v=1']);
    }

    public function test_list_names_the_network_of_every_link(): void
    {
        $promo = $this->createOnSite(['social_links' => ['ok' => [], 'vk' => ['https://vk.com/a', 'https://vk.com/b'], 'web' => ['https://example.com']]]);

        Livewire::actingAs($this->admin)->test(ListPromos::class)
            ->assertTableColumnStateSet('smm_links', ['vk: https://vk.com/a, https://vk.com/b', 'web: https://example.com'], $promo);
    }

    #[DataProvider('valuesThatDoNotFit')]
    public function test_value_that_does_not_fit_is_an_error_of_its_field(string $field, string $value): void
    {
        $promo = $this->createOnSite();
        $before = $this->storedPromo($promo);

        Livewire::actingAs($this->admin)->test(EditPromo::class, ['record' => $promo->id])
            ->fillForm([$field => $value])
            ->call('save')
            ->assertHasFormErrors([$field]);

        $this->assertSame($before, $this->storedPromo($promo));
    }

    public function test_moderator_has_to_look_at_the_content_changed_in_the_panel(): void
    {
        $promo = $this->createOnSite(['is_draft' => false]);
        $seen = $promo->moderationRevision();

        $this->saveInPanel($promo, ['name' => 'Новое название']);

        try {
            $this->approve($promo, $seen);
            $this->fail('The decision about the previous content is accepted.');
        } catch (PromoTransitionException) {
            $this->assertSame(PromoModerationStatus::PENDING, $promo->refresh()->moderation_status);
        }

        $this->approve($promo, $promo->moderationRevision());
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->refresh()->moderation_status);
    }

    public function test_change_that_visitors_do_not_read_leaves_the_open_request_valid(): void
    {
        $promo = $this->createOnSite(['is_draft' => false]);
        $seen = $promo->moderationRevision();

        $this->saveInPanel($promo, ['crmid' => '15x1']);

        $this->approve($promo, $seen);
        $this->assertSame(PromoModerationStatus::APPROVED, $promo->refresh()->moderation_status);
    }

    public function test_address_of_the_promo_form_can_be_saved_in_the_panel(): void
    {
        $this->createOnSite(['addresses' => [['address' => 'ул. Тверская, 7', 'schedule' => 'пн-пт 10-20', 'phone' => '+7 (903) 123-45-67']]]);
        $address = Address::query()->sole();

        Livewire::actingAs($this->admin)->test(EditAddress::class, ['record' => $address->id])
            ->assertFormSet(['open_hours' => 'пн-пт 10-20'])
            ->fillForm(['name' => 'ул. Тверская, 8'])
            ->call('save')
            ->assertHasNoFormErrors();

        $address->refresh();
        $this->assertSame(['ул. Тверская, 8', ['schedule' => 'пн-пт 10-20']], [$address->name, $address->openHoursList()]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function createOnSite(array $input = []): Promo
    {
        $this->actingAs($this->createOwner())
            ->post(route('promos.store'), [...$this->validInput(), ...$input])
            ->assertSessionHasNoErrors();

        return Promo::query()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function saveInPanel(Promo $promo, array $changes): void
    {
        Livewire::actingAs($this->admin)->test(EditPromo::class, ['record' => $promo->id])
            ->fillForm($changes)
            ->call('save')
            ->assertHasNoFormErrors();
    }

    private function approve(Promo $promo, int $revision): void
    {
        ApprovePromoAction::run(new ApprovePromoData($promo->id, $this->admin->id, revision: $revision));
    }

    private function ownerOf(Promo $promo): User
    {
        return User::query()->findOrFail($promo->user_id);
    }

    /**
     * @return array<string, mixed>
     */
    private function storedPromo(Promo $promo): array
    {
        /** @var array<string, mixed> $row */
        $row = (array) DB::table('promos')->find($promo->id);

        // MySQL sorts the keys of JSON, and the panel saves an empty list instead of a missing one.
        foreach (['smm_links', 'days_availability'] as $list) {
            $row[$list] = is_string($row[$list]) ? json_decode($row[$list], true) : [];
        }

        return Arr::except($row, ['updated_at']);
    }
}
