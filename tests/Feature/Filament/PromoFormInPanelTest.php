<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Models\Organisation;
use App\Data\PromoAddressData;
use App\Enums\Promo\PromoModerationStatus;
use App\Enums\PromoType as PromoTypeEnum;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Models\Address;
use App\Models\Category;
use App\Models\City;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\PromoDatabaseTestCase;

/**
 * Categories, cities, addresses and photos in the form of a promo in the admin panel.
 */
class PromoFormInPanelTest extends PromoDatabaseTestCase
{
    private User $admin;

    private FilesystemAdapter $disk;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->disk = Storage::fake('public');
        $this->admin = $this->createOwner()->assignRole(Role::findOrCreate('admin', 'web'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function attachments(): array
    {
        return [
            'categories' => ['categories'],
            'cities' => ['cities'],
            'addresses' => ['addresses'],
            'photos' => ['gallery'],
        ];
    }

    /**
     * @return array<string, array{UploadedFile}>
     */
    public static function filesThatAreNotPhotos(): array
    {
        return [
            'document' => [UploadedFile::fake()->create('photo.pdf', 10, 'application/pdf')],
            'image that can carry a script' => [UploadedFile::fake()->createWithContent('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
            'too large' => [UploadedFile::fake()->create('photo.jpg', 10241, 'image/jpeg')],
        ];
    }

    public function test_change_of_the_name_keeps_everything_else(): void
    {
        $promo = $this->createOnSite(photos: 3);
        $before = $this->attachmentsOf($promo);

        $this->open($promo)->fillForm(['name' => 'Новое название'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Новое название', $promo->refresh()->name);
        $this->assertSame($before, $this->attachmentsOf($promo));
    }

    public function test_categories_cities_and_addresses_are_changed(): void
    {
        $promo = $this->createOnSite();
        $address = $promo->addresses()->sole();
        [$categoryId, $cityId] = $this->createPlaces();

        $this->open($promo)
            ->fillForm([
                'categories' => [$categoryId],
                'cities' => [$cityId],
                'addresses' => [
                    ['address' => 'ул. Новая, 1', 'schedule' => 'сб 10-14', 'phone' => '+7 (903) 765-43-21'],
                    ['id' => $address->id, 'address' => 'ул. Тверская, 8', 'schedule' => 'пн-пт 10-20', 'phone' => '+79031234567'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertSame([[$categoryId], [$cityId]], [$promo->categories->modelKeys(), $promo->cities->modelKeys()]);
        $this->assertSame(['ул. Новая, 1', 'ул. Тверская, 8'], $promo->addresses->pluck('name')->all());
        $this->assertSame($address->id, $promo->addresses->last()?->id);
        $this->assertSame('+79037654321', $promo->addresses->first()?->phone?->toE164());
    }

    public function test_photos_are_reordered_added_and_removed(): void
    {
        $promo = $this->createOnSite(photos: 3);
        [$first, $second, $third] = $this->photosOf($promo);

        $this->open($promo)
            ->set('data.gallery', ['a' => $third, 'b' => $first])
            ->set('data.gallery.c', UploadedFile::fake()->image('new.jpg'))
            ->call('save')
            ->assertHasNoFormErrors();

        $photos = $this->photosOf($promo);
        $this->assertCount(3, $photos);
        $this->assertSame([$third, $first], array_slice($photos, 0, 2));
        $this->assertSame($third, $promo->refresh()->img);
        $this->disk->assertExists($photos)->assertMissing($second);
    }

    /**
     * The opened form goes on with what it has just saved.
     */
    public function test_form_can_be_saved_again(): void
    {
        $promo = $this->createOnSite();
        $page = $this->open($promo)
            ->set('data.gallery.new', UploadedFile::fake()->image('new.jpg'))
            ->fillForm(['addresses' => [['address' => 'ул. Новая, 1']]])
            ->call('save')
            ->assertHasNoFormErrors();
        $before = $this->attachmentsOf($promo);

        $page->call('save')->assertHasNoFormErrors();

        $this->assertCount(2, $this->photosOf($promo));
        $this->assertSame($before, $this->attachmentsOf($promo));
    }

    /**
     * The form stays open after saving and must not bring the previous choice back.
     */
    public function test_other_categories_and_cities_stay_chosen_after_saving(): void
    {
        [$category, $city] = $this->createPlaces();
        $promo = $this->createOnSite(['city_ids' => [$city]]);

        $page = $this->open($promo)
            ->assertFormSet(['cities' => [$city]])
            ->fillForm(['categories' => [$category], 'cities' => []])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertFormSet(['categories' => [$category], 'cities' => []]);
        $page->fillForm(['name' => 'Новое название'])->call('save')->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertSame([[$category], []], [$promo->categories->modelKeys(), $promo->cities->modelKeys()]);
    }

    public function test_choice_survives_a_refused_saving(): void
    {
        [$category] = $this->createPlaces();
        $promo = $this->createOnSite(['is_draft' => false]);

        $this->open($promo)
            ->fillForm(['categories' => [$category], 'show_on_home' => ! $promo->show_on_home])
            ->call('save')
            ->assertHasFormErrors(['show_on_home'])
            ->assertFormSet(['categories' => [$category]]);
    }

    /**
     * A moderator who is reading the promo does not have to start again because of them.
     */
    public function test_fields_for_the_staff_do_not_ask_for_a_new_decision(): void
    {
        $promo = $this->createOnSite(['is_draft' => false]);
        $revision = $promo->moderationRevision();
        /** @var Organisation $organisation */
        $organisation = Organisation::factory()->createOne();

        $page = $this->open($promo)->fillForm(['organisation_id' => $organisation->id])->call('save')->assertHasNoFormErrors();
        $promo->refresh();
        $this->assertSame([$organisation->id, $revision], [$promo->organisation_id, $promo->moderationRevision()]);

        $page->fillForm(['name' => 'Новое название'])->call('save')->assertHasNoFormErrors();
        $this->assertSame($revision + 1, $promo->refresh()->moderationRevision());
    }

    public function test_photo_that_the_owner_added_meanwhile_is_kept(): void
    {
        $promo = $this->createOnSite(photos: 1);
        $page = $this->open($promo);
        $promo->photos()->create(['path' => 'promos/added.jpg', 'sort_order' => 1]);

        $page->fillForm(['name' => 'Новое название'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('promos/added.jpg', $this->photosOf($promo)[1] ?? null);
    }

    public function test_paths_from_the_browser_do_not_become_photos(): void
    {
        $promo = $this->createOnSite(photos: 1);
        $another = $this->createOnSite(photos: 1);
        $before = $this->photosOf($promo);

        $this->open($promo)
            ->set('data.gallery', ['a' => $before[0], 'b' => $this->photosOf($another)[0], 'c' => '../.env'])
            ->call('save');

        $this->assertSame($before, $this->photosOf($promo));
    }

    #[DataProvider('filesThatAreNotPhotos')]
    public function test_file_that_is_not_a_photo_is_refused(UploadedFile $file): void
    {
        $promo = $this->createOnSite(photos: 1);
        $before = $this->disk->files(PromoPhoto::DIRECTORY);

        $this->open($promo)
            ->set('data.gallery.new', $file)
            ->call('save')
            ->assertHasFormErrors(['gallery']);

        $this->assertCount(1, $this->photosOf($promo));
        $this->assertSame($before, $this->disk->files(PromoPhoto::DIRECTORY));
    }

    public function test_failed_save_leaves_neither_files_nor_changes(): void
    {
        $promo = $this->createOnSite(photos: 1);
        $before = $this->attachmentsOf($promo);
        $files = $this->disk->files(PromoPhoto::DIRECTORY);
        $page = $this->open($promo)
            ->fillForm(['cities' => [], 'addresses' => []])
            ->set('data.gallery.new', UploadedFile::fake()->image('new.jpg'));
        PromoPhoto::creating(static fn () => throw new RuntimeException('The photo is not saved.'));

        $error = null;

        try {
            $page->call('save');
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } finally {
            PromoPhoto::flushEventListeners();
        }

        $this->assertSame('The photo is not saved.', $error);

        $this->assertSame($before, $this->attachmentsOf($promo));
        $this->assertSame($files, $this->disk->files(PromoPhoto::DIRECTORY));
    }

    public function test_incomplete_phone_is_an_error_of_its_field(): void
    {
        $promo = $this->createOnSite();

        $this->open($promo)
            ->fillForm(['addresses' => [['address' => 'ул. Новая, 1', 'phone' => '+7 903']]])
            ->call('save')
            ->assertHasFormErrors(['addresses.0.phone']);

        $this->assertSame(['ул. Тверская, 7'], $promo->addresses()->pluck('name')->all());
    }

    #[DataProvider('attachments')]
    public function test_moderator_has_to_look_at_the_changed_content(string $field): void
    {
        $promo = $this->createOnSite(['is_draft' => false]);
        $seen = $promo->moderationRevision();

        $this->open($promo)->call('save')->assertHasNoFormErrors();
        $this->assertSame($seen, $promo->refresh()->moderationRevision());

        $this->open($promo)->set("data.{$field}", [])->call('save')->assertHasNoFormErrors();
        $this->assertSame($seen + 1, $promo->refresh()->moderationRevision());
    }

    #[DataProvider('attachments')]
    public function test_approved_promo_stays_on_the_site(string $field): void
    {
        $promo = $this->createOnSite();
        $promo->forceFill([
            'moderation_status' => PromoModerationStatus::APPROVED,
            'started_at' => now()->subDay(),
            'available_till' => now()->addWeek(),
        ])->save();

        $this->open($promo)->set("data.{$field}", [])->call('save')->assertHasNoFormErrors();

        $this->assertSame(PromoModerationStatus::APPROVED, $promo->refresh()->moderation_status);
        $this->get(route('promo.show', $promo))->assertOk();
    }

    public function test_promo_is_created_with_everything(): void
    {
        [$categoryId, $cityId] = $this->createPlaces();

        Livewire::actingAs($this->admin)->test(CreatePromo::class)
            ->fillForm([
                'name' => 'Акция из админки',
                'user_id' => $this->createOwner()->id,
                'promo_type_id' => $this->type(PromoTypeEnum::SIMPLE)->id,
                'description' => 'Описание',
                'extra_conditions' => 'Условия',
                'available_till' => now()->addMonth()->format('Y-m-d H:i:s'),
                'categories' => [$categoryId],
                'cities' => [$cityId],
                'addresses' => [['address' => 'ул. Новая, 1']],
            ])
            ->set('data.gallery.a', UploadedFile::fake()->image('a.jpg'))
            ->set('data.gallery.b', UploadedFile::fake()->image('b.jpg'))
            ->call('create')
            ->assertHasNoFormErrors();

        $promo = Promo::query()->sole();
        $photos = $this->photosOf($promo);
        $this->assertCount(2, $photos);
        $this->assertSame($photos[0], $promo->img);
        $this->disk->assertExists($photos);
        $this->assertSame([[$categoryId], [$cityId]], [$promo->categories->modelKeys(), $promo->cities->modelKeys()]);
        $this->assertSame(['ул. Новая, 1'], $promo->addresses->pluck('name')->all());
    }

    /**
     * @return Testable<EditPromo>
     */
    private function open(Promo $promo): Testable
    {
        $this->actingAs($this->admin);

        return Livewire::test(EditPromo::class, ['record' => $promo->id]);
    }

    /**
     * @return array{int, int} Ids of a new category and a new city
     */
    private function createPlaces(): array
    {
        /** @var Category $category */
        $category = Category::factory()->createOne();
        /** @var City $city */
        $city = City::factory()->createOne();

        return [$category->id, $city->id];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function createOnSite(array $input = [], int $photos = 1): Promo
    {
        $this->actingAs($this->createOwner())
            ->post(route('promos.store'), [
                ...$this->validInput(),
                'photos' => array_map(static fn (int $number): UploadedFile => UploadedFile::fake()->image("photo{$number}.jpg"), range(1, $photos)),
                'addresses' => [['address' => 'ул. Тверская, 7', 'schedule' => 'пн-пт 10-20', 'phone' => '+7 (903) 123-45-67']],
                ...$input,
            ])
            ->assertSessionHasNoErrors();

        return Promo::query()->latest('id')->firstOrFail();
    }

    /**
     * @return list<string>
     */
    private function photosOf(Promo $promo): array
    {
        return array_values($promo->refresh()->galleryPhotos()->map(static fn (PromoPhoto $photo): string => $photo->path)->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function attachmentsOf(Promo $promo): array
    {
        return [
            'photos' => $this->photosOf($promo),
            'categories' => $promo->categories->modelKeys(),
            'cities' => $promo->cities->modelKeys(),
            'addresses' => $promo->addresses->map(static fn (Address $address): array => PromoAddressData::fromAddress($address)->toArray())->all(),
        ];
    }
}
