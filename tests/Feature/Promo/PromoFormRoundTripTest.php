<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Models\Address;
use App\Models\Organisation;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PromoDatabaseTestCase;

/**
 * What the owner enters in the promo form must be there when the form is opened again.
 */
class PromoFormRoundTripTest extends PromoDatabaseTestCase
{
    /**
     * @return array<string, array{int|string|null, int|null, int|null}>
     */
    public static function minimumOrderAmounts(): array
    {
        return [
            '500 roubles' => [500, 50000, 500],
            'zero' => [0, 0, 0],
            'not set' => [null, null, null],
            'cleared input' => ['', null, null],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'address longer than the column' => [
                ['addresses' => [['address' => str_repeat('а', 256)]]],
                'addresses.0.address',
                'Адрес слишком длинный.',
            ],
            'phone longer than the column' => [
                ['addresses' => [['address' => 'ул. Тверская, 7', 'phone' => '+7 (903) 123-45-67 доб. 1']]],
                'addresses.0.phone',
                'Телефон в адресе слишком длинный.',
            ],
            'phone with missing digits' => [
                ['addresses' => [['address' => 'ул. Тверская, 7', 'phone' => '+7 (903) 12_-__-__']]],
                'addresses.0.phone',
                'Укажите телефон полностью, например +7 (903) 123-45-67.',
            ],
            'second phone is not a phone' => [
                ['addresses' => [['address' => 'ул. Тверская, 7', 'phone2' => 'спросить Анну']]],
                'addresses.0.phone2',
                'Укажите телефон полностью, например +7 (903) 123-45-67.',
            ],
            'amount that does not fit into kopecks' => [
                ['minimum_order_amount' => PHP_INT_MAX],
                'minimum_order_amount',
                'Минимальная сумма заказа не больше 1000000000 ₽.',
            ],
            'delivery sum that does not fit into kopecks' => [
                ['free_delivery' => true, 'free_delivery_from' => PHP_INT_MAX],
                'free_delivery_from',
                'Сумма для бесплатной доставки не больше 1000000000 ₽.',
            ],
            'discount longer than the column' => [
                ['discount' => ['amount' => 100000000, 'currency' => '₽']],
                'discount.amount',
                'Размер скидки не больше 99999999.',
            ],
            'discount with an exponent' => [
                ['discount' => ['amount' => '1e3', 'currency' => '₽']],
                'discount.amount',
                'Укажите размер скидки цифрами, например 10 или 12.5.',
            ],
            'discount with a minus before zero' => [
                ['discount' => ['amount' => '-0', 'currency' => '%']],
                'discount.amount',
                'Укажите размер скидки цифрами, например 10 или 12.5.',
            ],
            'category that is not a number' => [
                ['category_ids' => ['abc']],
                'category_ids.0',
                'Одна из выбранных категорий указана некорректно.',
            ],
        ];
    }

    #[DataProvider('minimumOrderAmounts')]
    public function test_created_promo_keeps_minimum_order_amount(int|string|null $submitted, ?int $storedKopecks, ?int $shown): void
    {
        $user = $this->createOwner();

        $promo = $this->createPromo($user, ['minimum_order_amount' => $submitted]);

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'sales_order_from' => $storedKopecks]);
        $this->assertSame($shown, $this->openForm($user, $promo)['minimum_order_amount']);
    }

    #[DataProvider('minimumOrderAmounts')]
    public function test_updated_promo_keeps_minimum_order_amount(int|string|null $submitted, ?int $storedKopecks, ?int $shown): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, ['minimum_order_amount' => 1200]);

        $this->saveForm($user, $promo, ['minimum_order_amount' => $submitted]);

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'sales_order_from' => $storedKopecks]);
        $this->assertSame($shown, $this->openForm($user, $promo)['minimum_order_amount']);
    }

    public function test_changing_only_the_title_keeps_amount_and_addresses(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, [
            'minimum_order_amount' => 500,
            'addresses' => [
                ['address' => 'ул. Тверская, 7', 'schedule' => 'пн-пт 10-20', 'phone' => '+7 (903) 123-45-67', 'phone2' => '+7 (925) 234-56-78'],
                ['address' => 'Невский пр., 25', 'schedule' => null, 'phone' => '+7 (911) 111-22-33', 'phone2' => null],
            ],
        ]);
        $before = $this->openForm($user, $promo);

        $this->saveForm($user, $promo, ['title' => 'Новый заголовок']);
        $this->saveForm($user, $promo, ['title' => 'Ещё один заголовок']);

        $after = $this->openForm($user, $promo);
        $this->assertSame('Ещё один заголовок', $after['title']);
        $this->assertSame(500, $after['minimum_order_amount']);
        $this->assertSame($before['addresses'], $after['addresses']);
        $this->assertDatabaseCount('addresses', 2);
        $this->assertDatabaseCount('address_promo', 2);
    }

    /**
     * The form shows whole roubles, an administrator can store kopecks.
     */
    public function test_kopecks_from_the_admin_panel_stay_until_the_owner_changes_the_sum(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, ['minimum_order_amount' => 500, 'free_delivery' => true, 'free_delivery_from' => 1000]);
        DB::table('promos')->where('id', $promo->id)->update(['sales_order_from' => 50050, 'free_delivery_from' => 99990]);

        $this->saveForm($user, $promo, ['title' => 'Новое название']);
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'sales_order_from' => 50050, 'free_delivery_from' => 99990]);

        $this->saveForm($user, $promo, ['minimum_order_amount' => 502, 'free_delivery_from' => 900]);
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'sales_order_from' => 50200, 'free_delivery_from' => 90000]);
    }

    public function test_address_without_phone_is_saved(): void
    {
        $user = $this->createOwner();

        $promo = $this->createPromo($user, [
            'addresses' => [['address' => 'ул. Тверская, 7', 'schedule' => '', 'phone' => '', 'phone2' => '']],
        ]);

        $this->assertSame(
            [['address' => 'ул. Тверская, 7', 'schedule' => null, 'phone' => null, 'phone2' => null]],
            $this->shownAddresses($user, $promo),
        );
    }

    public function test_second_phone_can_be_added_and_removed(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, [
            'addresses' => [['address' => 'ул. Тверская, 7', 'phone' => '+7 (903) 123-45-67']],
        ]);
        $address = $this->openForm($user, $promo)['addresses'][0];

        $this->saveForm($user, $promo, ['addresses' => [[...$address, 'phone2' => '+7 (925) 234-56-78']]]);
        $this->assertSame('+79252345678', $this->shownAddresses($user, $promo)[0]['phone2']);

        $this->saveForm($user, $promo, ['addresses' => [$address]]);
        $this->assertNull($this->shownAddresses($user, $promo)[0]['phone2']);
        $this->assertDatabaseCount('addresses', 1);
    }

    public function test_working_hours_without_address_and_phone_are_saved(): void
    {
        $user = $this->createOwner();

        $promo = $this->createPromo($user, ['addresses' => [['schedule' => 'круглосуточно']]]);

        $this->assertSame('круглосуточно', $this->shownAddresses($user, $promo)[0]['schedule']);
    }

    public function test_edited_address_is_changed_in_place(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user);
        $address = $this->createAddress(['website' => 'https://example.com']);
        $promo->addresses()->attach($address);
        $shown = $this->openForm($user, $promo)['addresses'][0];

        $this->saveForm($user, $promo, ['addresses' => [[...$shown, 'address' => 'пр. Мира, 15']]]);

        $this->assertDatabaseCount('addresses', 1);
        $this->assertDatabaseHas('addresses', ['id' => $address->id, 'name' => 'пр. Мира, 15', 'website' => 'https://example.com']);
    }

    public function test_removed_address_is_detached_and_the_others_keep_their_order(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, [
            'addresses' => [['address' => 'Первый'], ['address' => 'Второй'], ['address' => 'Третий']],
        ]);
        [$first, $second, $third] = $this->openForm($user, $promo)['addresses'];

        $this->saveForm($user, $promo, ['addresses' => [$first, $third, ['address' => 'Четвёртый']]]);

        $this->assertSame(['Первый', 'Третий', 'Четвёртый'], array_column($this->shownAddresses($user, $promo), 'address'));
        $this->assertDatabaseHas('addresses', ['id' => $second['id'], 'name' => 'Второй']);
        $this->assertDatabaseMissing('address_promo', ['address_id' => $second['id']]);
    }

    public function test_clearing_the_only_address_detaches_it(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, ['addresses' => [['address' => 'ул. Тверская, 7']]]);
        $shown = $this->openForm($user, $promo)['addresses'][0];

        $this->saveForm($user, $promo, ['addresses' => [[...$shown, 'address' => '']]]);

        $this->assertSame([], $this->shownAddresses($user, $promo));
    }

    public function test_request_without_addresses_field_keeps_addresses(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, ['addresses' => [['address' => 'ул. Тверская, 7']]]);
        $form = $this->openForm($user, $promo);
        $addresses = $form['addresses'];
        unset($form['addresses']);

        $this->actingAs($user)->put(route('promos.update', $promo), $form)->assertSessionHasNoErrors();

        $this->assertSame($addresses, $this->openForm($user, $promo)['addresses']);
    }

    public function test_editing_an_address_used_by_another_promo_leaves_that_promo_unchanged(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user);
        $otherPromo = $this->createPromo($user);
        $shared = $this->createAddress(['name' => 'Общий', 'website' => 'https://example.com']);
        $promo->addresses()->attach([$shared->id, $this->createAddress(['name' => 'Второй'])->id]);
        $otherPromo->addresses()->attach($shared);
        [$first, $second] = $this->openForm($user, $promo)['addresses'];

        $this->saveForm($user, $promo, ['addresses' => [[...$first, 'address' => 'Только для этой акции'], $second]]);

        $this->assertSame(['Общий'], array_column($this->shownAddresses($user, $otherPromo), 'address'));
        $this->assertSame(['Только для этой акции', 'Второй'], array_column($this->shownAddresses($user, $promo), 'address'));
        $this->assertSame('https://example.com', $promo->addresses()->first()?->website);
    }

    public function test_editing_an_address_used_by_an_organisation_leaves_the_organisation_unchanged(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user);
        $shared = $this->createAddress(['name' => 'Офис']);
        /** @var Organisation $organisation */
        $organisation = Organisation::factory()->create(['address_id' => $shared->id]);
        $promo->addresses()->attach($shared);
        $shown = $this->openForm($user, $promo)['addresses'][0];

        $this->saveForm($user, $promo, ['addresses' => [[...$shown, 'address' => 'Магазин']]]);

        $this->assertSame('Офис', $organisation->refresh()->address?->name);
        $this->assertSame(['Магазин'], array_column($this->shownAddresses($user, $promo), 'address'));
    }

    public function test_saving_an_unchanged_shared_address_does_not_copy_it(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user);
        $shared = $this->createAddress(['phone' => '8 (903) 123-45-67']);
        $promo->addresses()->attach($shared);
        $this->createPromo($user)->addresses()->attach($shared);

        $this->saveForm($user, $promo, ['title' => 'Новый заголовок']);

        $this->assertDatabaseCount('addresses', 1);
        $this->assertTrue($promo->addresses()->whereKey($shared->id)->exists());
    }

    public function test_address_of_another_owner_cannot_be_changed_or_attached_by_id(): void
    {
        $stranger = $this->createOwner();
        $strangerPromo = $this->createPromo($stranger, ['addresses' => [['address' => 'Чужой адрес']]]);
        $strangerAddress = $this->openForm($stranger, $strangerPromo)['addresses'][0];
        $user = $this->createOwner();
        $promo = $this->createPromo($user);

        $this->saveForm($user, $promo, ['addresses' => [['id' => $strangerAddress['id'], 'address' => 'Мой адрес']]]);

        $this->assertDatabaseHas('addresses', ['id' => $strangerAddress['id'], 'name' => 'Чужой адрес']);
        $this->assertDatabaseMissing('address_promo', ['promo_id' => $promo->id, 'address_id' => $strangerAddress['id']]);
        $this->assertSame(['Мой адрес'], array_column($this->shownAddresses($user, $promo), 'address'));
    }

    public function test_incomplete_phone_saved_earlier_does_not_block_other_changes(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user);
        $promo->addresses()->attach($this->createAddress(['phone' => '+7 (903) 12_-__-__']));

        $this->saveForm($user, $promo, ['title' => 'Новый заголовок']);

        $form = $this->openForm($user, $promo);
        $this->assertSame('Новый заголовок', $form['title']);
        $this->assertSame('+790312', $form['addresses'][0]['phone']);
    }

    public function test_opening_hours_entered_in_the_admin_panel_survive_saving(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user);
        $address = $this->createAddress(['open_hours' => 'пн-вс: 09:00-21:00']);
        $promo->addresses()->attach($address);

        $this->assertSame('пн-вс: 09:00-21:00', $this->shownAddresses($user, $promo)[0]['schedule']);

        $this->saveForm($user, $promo, ['title' => 'Новый заголовок']);

        $this->assertSame('пн-вс: 09:00-21:00', $address->refresh()->open_hours);
    }

    public function test_public_page_shows_opening_hours_entered_in_the_admin_panel(): void
    {
        /** @var Promo $promo */
        $promo = Promo::factory()->active()->create();
        $promo->addresses()->attach($this->createAddress(['open_hours' => 'пн-вс: 09:00-21:00']));

        $openHours = $this->get(route('promo.show', $promo))->assertOk()->inertiaProps('promo.addresses.0.openHours');

        $this->assertSame(['schedule' => 'пн-вс: 09:00-21:00'], $openHours);
    }

    public function test_duplicate_keeps_amount_and_addresses_and_is_independent(): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user, [
            'minimum_order_amount' => 500,
            'addresses' => [['address' => 'Без телефона'], ['address' => 'С телефоном', 'phone' => '+7 (903) 123-45-67']],
        ]);
        $sourceAddresses = $this->shownAddresses($user, $promo);

        $this->actingAs($user)->post(route('promos.duplicate', $promo))->assertSessionHasNoErrors();

        $copy = Promo::query()->whereKeyNot($promo->id)->sole();
        $form = $this->openForm($user, $copy);
        $this->assertSame(500, $form['minimum_order_amount']);
        $this->assertSame($sourceAddresses, $this->shownAddresses($user, $copy));

        $this->saveForm($user, $copy, ['addresses' => [[...$form['addresses'][0], 'address' => 'Другой'], $form['addresses'][1]]]);

        $this->assertSame($sourceAddresses, $this->shownAddresses($user, $promo));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_returns_to_the_form_with_a_message(array $input, string $field, string $message): void
    {
        $user = $this->createOwner();
        $promo = $this->createPromo($user);
        $form = $this->openForm($user, $promo);

        $this->actingAs($user)
            ->from(route('promos.create'))
            ->post(route('promos.store'), [...$this->validInput(), ...$input])
            ->assertRedirect(route('promos.create'))
            ->assertSessionHasErrors([$field => $message]);
        $this->actingAs($user)
            ->from(route('promos.edit', $promo))
            ->put(route('promos.update', $promo), [...$form, ...$input])
            ->assertRedirect(route('promos.edit', $promo))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('promos', 1);
        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_longest_allowed_address_is_saved(): void
    {
        $user = $this->createOwner();
        $address = str_repeat('а', 255);

        $promo = $this->createPromo($user, ['addresses' => [['address' => $address]]]);

        $this->assertSame($address, $this->shownAddresses($user, $promo)[0]['address']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAddress(array $attributes = []): Address
    {
        /** @var Address $address */
        $address = Address::factory()->create(['phone' => '+79031234567', 'phone_secondary' => null, ...$attributes]);

        return $address;
    }

    /**
     * Creates a draft through the form, because drafts do not need a balance.
     *
     * @param  array<string, mixed>  $input
     */
    private function createPromo(User $user, array $input = []): Promo
    {
        $this->actingAs($user)
            ->post(route('promos.store'), [...$this->validInput(), ...$input])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('promos.create'));

        return Promo::query()->whereBelongsTo($user)->latest('id')->firstOrFail();
    }

    /**
     * Submits the form as it was opened, with the given fields changed.
     *
     * @param  array<string, mixed>  $changes
     */
    private function saveForm(User $user, Promo $promo, array $changes): void
    {
        $form = $this->openForm($user, $promo);

        $this->actingAs($user)
            ->put(route('promos.update', $promo), [...$form, ...$changes])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile'));
    }

    /**
     * @return array{title: string, minimum_order_amount: int|null, addresses: list<array{id: int, address: string|null, schedule: string|null, phone: string|null, phone2: string|null}>}
     */
    private function openForm(User $user, Promo $promo): array
    {
        /** @var array{title: string, minimum_order_amount: int|null, addresses: list<array{id: int, address: string|null, schedule: string|null, phone: string|null, phone2: string|null}>} $form */
        $form = $this->actingAs($user)->get(route('promos.edit', $promo))->assertOk()->inertiaProps('promo');

        return $form;
    }

    /**
     * @return list<array{address: string|null, schedule: string|null, phone: string|null, phone2: string|null}>
     */
    private function shownAddresses(User $user, Promo $promo): array
    {
        return array_map(static function (array $address): array {
            unset($address['id']);

            return $address;
        }, $this->openForm($user, $promo)['addresses']);
    }
}
