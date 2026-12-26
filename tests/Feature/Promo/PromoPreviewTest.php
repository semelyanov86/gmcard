<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Data\PromoAddressData;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\PromoType as PromoTypeEnum;
use App\Models\Address;
use App\Models\Promo;
use App\Models\PromoActionButton;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

/**
 * The owner sees the unsaved form as the page of the published promo, and nothing is saved.
 */
class PromoPreviewTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{bool}>
     */
    public static function forms(): array
    {
        return ['new promo' => [false], 'edited promo' => [true]];
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function wrongValues(): array
    {
        return [
            'no type' => [['promo_type_id' => null], 'Выберите тип акции.'],
            'long title' => [['title' => str_repeat('я', 65)], 'Название акции не длиннее 64 символов.'],
            'incomplete phone' => [['addresses' => [['phone' => '+7 (903) 1']]], 'Укажите телефон полностью, например +7 (903) 123-45-67.'],
        ];
    }

    #[DataProvider('forms')]
    public function test_preview_is_the_same_as_the_page_after_the_approval(bool $isEdited): void
    {
        $this->travelTo('2027-01-01 12:00:00');
        $owner = $this->createOwner();
        $promo = $isEdited ? $this->createDraftWithAddress($owner) : null;
        $form = [...$this->filledForm(), 'addresses' => [
            ['id' => $promo?->addresses()->value('addresses.id'), 'address' => 'Тестовая, 1', 'schedule' => 'пн-пт 10-20', 'phone' => '+7 (903) 123-45-67'],
            ['address' => '', 'schedule' => '', 'phone' => ''],
        ]];

        $preview = $this->preview($owner, $promo, $form)->assertOk()->json();

        $published = $this->publish($owner, $promo, $form);
        $this->assertIsArray($preview);
        $this->assertSame(['availableTill' => null, 'placementDays' => 7], Arr::only($preview, ['availableTill', 'placementDays']));
        $this->assertSame('2027-01-08T12:00:00+00:00', $published['availableTill']);
        $this->assertSame($this->content($published), $this->content($preview));
        $this->assertSame('<p>Скидка <strong>20%</strong></p>', $preview['description']);
        $this->assertSame('CODE-1', $preview['promoCode']);
        $this->assertSame('https://shop.example', $preview['siteUrl']);
        $this->assertSame('пн, ср, 10:00–18:00', $preview['schedule']);
        $this->assertSame($isEdited ? 'https://office.example' : null, Arr::get($preview, 'addresses.0.website'));
    }

    #[DataProvider('forms')]
    public function test_preview_changes_nothing(bool $isEdited): void
    {
        Storage::fake('public');
        $owner = $this->createOwner();
        $promo = $isEdited ? $this->createDraftWithAddress($owner) : null;
        $form = [...$this->filledForm(), 'is_draft' => false];
        $stored = $this->everyRow();
        Queue::fake();

        $this->preview($owner, $promo, $form)->assertOk();

        $this->assertSame($stored, $this->everyRow());
        $this->assertSame([], Storage::disk('public')->allFiles());
        Queue::assertNothingPushed();
    }

    public function test_preview_of_a_running_promo_keeps_its_term(): void
    {
        $this->travelTo('2027-01-01 12:00:00');
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create();

        $preview = $this->preview($promo->user()->sole(), $promo, $this->filledForm())->assertOk();

        $preview->assertJson(['availableTill' => '2027-01-02T12:00:00+00:00', 'placementDays' => null, 'isCompleted' => false]);
    }

    /**
     * The form cannot show hours by days, so it sends an empty schedule, and saving keeps the stored one.
     */
    public function test_preview_keeps_the_hours_that_the_form_cannot_show(): void
    {
        $promo = $this->createDraftWithAddress($this->createOwner(), ['open_hours' => ['mon' => '10:00-20:00']]);
        $address = PromoAddressData::fromAddress($promo->addresses()->sole())->toArray();
        $this->assertNull($address['schedule']);

        $preview = $this->preview($promo->user()->sole(), $promo, [
            ...$this->filledForm(),
            'addresses' => [[...$address, 'address' => 'Новая, 2']],
        ])->assertOk();

        $preview->assertJsonPath('addresses.0.openHours', ['mon' => '10:00-20:00'])
            ->assertJsonFragment(['website' => 'https://office.example']);
    }

    /**
     * The owner may have removed or moved the photos, and only the form knows that.
     */
    public function test_photos_are_left_to_the_form(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create(['img' => 'promos/cover.jpg']);
        $promo->photos()->create(['path' => 'promos/second.jpg', 'sort_order' => 1]);

        $preview = $this->preview($promo->user()->sole(), $promo, $this->filledForm())->assertOk();

        $preview->assertJson(['img' => null, 'photos' => []]);
    }

    public function test_preview_of_a_completed_promo_is_its_next_placement(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->completed()->create();

        $preview = $this->preview($promo->user()->sole(), $promo, $this->filledForm())->assertOk();

        $preview->assertJson(['availableTill' => null, 'placementDays' => 7, 'isCompleted' => false, 'promoCode' => 'CODE-1']);
    }

    public function test_form_that_is_not_filled_in_yet_has_a_preview(): void
    {
        $preview = $this->preview($this->createOwner(), null, [
            'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
            'title' => '',
            'description' => '',
            'duration_days' => 1,
        ])->assertOk();

        $preview->assertJson(['name' => '', 'description' => '', 'promoCode' => null, 'siteUrl' => null, 'addresses' => [], 'photos' => []]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    #[DataProvider('wrongValues')]
    public function test_wrong_value_is_refused_with_the_message_of_the_form(array $values, string $message): void
    {
        $response = $this->preview($this->createOwner(), null, [...$this->filledForm(), ...$values])->assertUnprocessable();

        $errors = $response->json('errors');
        $this->assertIsArray($errors);
        $this->assertSame([[$message]], array_values($errors));
    }

    public function test_preview_is_only_for_the_owner_of_the_promo(): void
    {
        $promo = $this->createDraftWithAddress($this->createOwner());

        $this->postJson(route('promos.preview'), $this->filledForm())->assertUnauthorized();
        $this->postJson(route('promos.edit.preview', $promo), $this->filledForm())->assertUnauthorized();
        $this->preview($this->createOwner(), $promo, $this->filledForm())->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function filledForm(): array
    {
        return [
            ...$this->validInput(),
            'simple_action_button_id' => PromoActionButton::factory()->createOne(['title' => 'Записаться'])->id,
            'description' => '<p onclick="alert(1)">Скидка <b>20%</b></p><script>alert(1)</script>',
            'conditions' => '<p>Только <i>новым</i> клиентам</p>',
            'minimum_order_amount' => 1500,
            'promo_code' => 'CODE-1',
            'free_delivery' => true,
            'social_links' => ['web' => ['https://shop.example'], 'vk' => ['https://vk.com/shop']],
            'schedule' => ['enabled' => true, 'days' => ['md', 'wd'], 'timeRange' => ['enabled' => true, 'start' => '10:00', 'end' => '18:00']],
        ];
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function createDraftWithAddress(User $owner, array $address = []): Promo
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->create(['user_id' => $owner->id, 'img' => null]);
        $promo->addresses()->attach(Address::factory()->createOne(['website' => 'https://office.example', ...$address]));

        return $promo->refresh();
    }

    /**
     * @param  array<string, mixed>  $form
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function preview(User $user, ?Promo $promo, array $form): TestResponse
    {
        $this->actingAs($user);

        return $this->postJson($promo === null ? route('promos.preview') : route('promos.edit.preview', $promo), $form);
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<mixed>
     */
    private function publish(User $owner, ?Promo $promo, array $form): array
    {
        $this->actingAs($owner);
        ($promo === null ? $this->post(route('promos.store'), $form) : $this->put(route('promos.update', $promo), $form))
            ->assertSessionHasNoErrors();
        $saved = Promo::query()->sole();
        $saved->forceFill([
            'moderation_status' => PromoModerationStatus::APPROVED,
            'started_at' => now(),
            'available_till' => now()->addDays(7),
        ])->save();
        $page = $this->get(route('promo.show', $saved))->assertOk()->inertiaProps('promo');
        $this->assertIsArray($page);

        return $page;
    }

    /**
     * Everything that does not depend on the publication.
     *
     * @param  array<mixed>  $page
     * @return array<mixed>
     */
    private function content(array $page): array
    {
        $addresses = array_map(
            static fn (mixed $address): array => Arr::except(is_array($address) ? $address : [], 'id'),
            is_array($page['addresses']) ? $page['addresses'] : [],
        );

        // The page takes the links by their names, and MySQL stores the keys of JSON in its own order.
        $links = is_array($page['socialLinks']) ? $page['socialLinks'] : [];
        ksort($links);

        return [...Arr::except($page, ['id', 'availableTill', 'placementDays']), 'addresses' => $addresses, 'socialLinks' => $links];
    }

    /**
     * @return array<string, string>
     */
    private function everyRow(): array
    {
        $rows = [];

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            $rows[$table] = DB::table($table)->get()->toJson();
        }

        return $rows;
    }
}
