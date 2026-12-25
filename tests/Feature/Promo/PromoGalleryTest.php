<?php

declare(strict_types=1);

namespace Tests\Feature\Promo;

use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Address;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Tests\PromoDatabaseTestCase;

/**
 * The photos of a promo and their files when the promo is edited, copied and deleted.
 *
 * @phpstan-type GalleryPhoto array{id: int, path: string}
 */
class PromoGalleryTest extends PromoDatabaseTestCase
{
    private FilesystemAdapter $disk;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->disk = Storage::fake('public');
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidGalleries(): array
    {
        return [
            'file is not an image' => [
                ['gallery' => [['file' => UploadedFile::fake()->create('photo.pdf', 10, 'application/pdf')]]],
                'gallery.0.file',
                'Разрешены только изображения.',
            ],
            'file is too large' => [
                ['gallery' => [['file' => UploadedFile::fake()->create('photo.jpg', 10241, 'image/jpeg')]]],
                'gallery.0.file',
                'Размер одного изображения не больше 10240 КБ.',
            ],
            'id is not a number' => [
                ['gallery' => [['id' => 'promos/photo.jpg', 'remove' => true]]],
                'gallery.0.id',
                'Одна из фотографий указана некорректно.',
            ],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function coversOutsideTheUploadFolder(): array
    {
        return [
            'external url' => ['https://example.com/promos/photo.jpg'],
            'other folder' => ['promo-types/icon.png'],
            'path that leaves the folder' => ['promos/../promo-types/icon.png'],
        ];
    }

    public function test_changing_only_the_title_keeps_all_photos(): void
    {
        $promo = $this->createPromo(3);
        $before = $this->openGallery($promo);
        $rows = PromoPhoto::query()->orderBy('id')->get()->toArray();
        $this->travel(5)->minutes();

        $this->saveForm($promo, ['title' => 'Новый заголовок', 'gallery' => $this->keep(...$before)]);

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'name' => 'Новый заголовок']);
        $this->assertGallery($before, $promo);
        $this->assertSame($rows, PromoPhoto::query()->orderBy('id')->get()->toArray());
        $this->assertFileCount(3);
    }

    /**
     * Such a form sends the path of the cover and only new files.
     */
    public function test_form_opened_before_the_release_keeps_all_photos(): void
    {
        $promo = $this->createPromo(3);
        $before = $this->openGallery($promo);

        $this->saveForm($promo, ['title' => 'Новый заголовок', 'photos' => [], 'existing_photo' => $before[0]['path']]);

        $this->assertGallery($before, $promo);
        $this->assertFileCount(3);
    }

    public function test_form_opened_before_the_release_replaces_and_adds_photos_by_slot(): void
    {
        $promo = $this->createPromo(2);
        [$cover, $second] = $this->openGallery($promo);

        $this->saveForm($promo, ['photos' => [null, $this->image(), null, $this->image()], 'existing_photo' => $cover['path']]);

        $gallery = $this->openGallery($promo);
        $this->assertCount(3, $gallery);
        $this->assertSame($cover, $gallery[0]);
        $this->assertNotContains($second, $gallery);
        $this->assertGallery($gallery, $promo);
        $this->disk->assertMissing($second['path']);
        $this->assertFileCount(3);
    }

    public function test_photos_are_reordered(): void
    {
        $promo = $this->createPromo(3);
        [$first, $second, $third] = $this->openGallery($promo);

        $this->saveForm($promo, ['gallery' => $this->keep($third, $first, $second)]);

        $this->assertGallery([$third, $first, $second], $promo);
        $this->assertFileCount(3);
    }

    /**
     * A form with a file is sent as multipart data, where every value is a string.
     */
    public function test_replacing_the_cover_keeps_the_other_photos(): void
    {
        $promo = $this->createPromo(3);
        [$cover, $second, $third] = $this->openGallery($promo);

        $this->saveForm($promo, ['gallery' => [
            ['file' => $this->image()],
            ['id' => (string) $second['id']],
            ['id' => (string) $third['id']],
            ['id' => (string) $cover['id'], 'remove' => '1'],
        ]]);

        $gallery = $this->openGallery($promo);
        $this->assertNotSame($cover['path'], $gallery[0]['path']);
        $this->assertGallery([$gallery[0], $second, $third], $promo);
        $this->disk->assertMissing($cover['path']);
        $this->assertFileCount(3);
    }

    public function test_added_photo_takes_its_place_in_the_order(): void
    {
        $promo = $this->createPromo(2);
        [$first, $second] = $this->openGallery($promo);

        $this->saveForm($promo, ['gallery' => [...$this->keep($first), ['file' => $this->image()], ...$this->keep($second)]]);

        $gallery = $this->openGallery($promo);
        $this->assertCount(3, $gallery);
        $this->assertGallery([$first, $gallery[1], $second], $promo);
        $this->assertFileCount(3);
    }

    public function test_one_photo_is_removed(): void
    {
        $promo = $this->createPromo(3);
        [$first, $second, $third] = $this->openGallery($promo);

        $this->saveForm($promo, ['gallery' => [...$this->keep($first, $third), ...$this->remove($second)]]);

        $this->assertGallery([$first, $third], $promo);
        $this->disk->assertMissing($second['path']);
        $this->assertFileCount(2);
    }

    public function test_all_photos_are_removed(): void
    {
        $promo = $this->createPromo(3);

        $this->saveForm($promo, ['gallery' => $this->remove(...$this->openGallery($promo))]);

        $this->assertGallery([], $promo);
        $this->assertFileCount(0);
    }

    public function test_photo_that_the_form_does_not_mention_is_kept_at_the_end(): void
    {
        $promo = $this->createPromo(3);
        [$first, $second, $third] = $this->openGallery($promo);

        $this->saveForm($promo, ['gallery' => $this->keep($third)]);

        $this->assertGallery([$third, $first, $second], $promo);
        $this->assertFileCount(3);
    }

    public function test_cover_without_a_gallery_is_kept(): void
    {
        $promo = $this->createPromoWithCoverOnly();
        $before = $this->openGallery($promo);

        $this->saveForm($promo, ['gallery' => [...$this->keep(...$before), ['file' => $this->image()]]]);

        $gallery = $this->openGallery($promo);
        $this->assertSame('promos/cover.jpg', $gallery[0]['path']);
        $this->assertCount(2, $gallery);
        $this->assertGallery($gallery, $promo);
        $this->assertFileCount(2);
    }

    public function test_cover_without_a_gallery_is_removed(): void
    {
        $promo = $this->createPromoWithCoverOnly();

        $this->saveForm($promo, ['gallery' => $this->remove(...$this->openGallery($promo))]);

        $this->assertGallery([], $promo);
        $this->assertFileCount(0);
    }

    public function test_cover_set_in_the_admin_panel_comes_first(): void
    {
        $promo = $this->createPromo(2);
        $photos = $this->openGallery($promo);
        $this->disk->put('promos/admin.jpg', 'photo');
        $promo->refresh()->forceFill(['img' => 'promos/admin.jpg'])->save();

        $this->saveForm($promo, ['title' => 'Новый заголовок', 'gallery' => $this->keep(...$this->openGallery($promo))]);

        $gallery = $this->openGallery($promo);
        $this->assertSame('promos/admin.jpg', $gallery[0]['path']);
        $this->assertGallery([$gallery[0], ...$photos], $promo);
    }

    public function test_photos_of_another_promo_are_not_changed(): void
    {
        $foreign = $this->createPromo(2);
        $foreignGallery = $this->openGallery($foreign);
        $promo = $this->createPromo(1);
        $before = $this->openGallery($promo);

        $this->saveForm($promo, [
            'gallery' => [...$this->keep($foreignGallery[0], ...$before), ...$this->remove($foreignGallery[1])],
        ]);

        $this->assertGallery($before, $promo);
        $this->assertGallery($foreignGallery, $foreign);
        $this->assertFileCount(3);
    }

    public function test_submitted_paths_are_ignored(): void
    {
        $promo = $this->createPromo(1);
        $before = $this->openGallery($promo);
        $this->disk->put('promos/foreign.jpg', 'photo');

        $this->saveForm($promo, [
            'existing_photo' => 'promos/foreign.jpg',
            'gallery' => [['path' => 'promos/foreign.jpg'], ['path' => 'promos/foreign.jpg', 'remove' => true]],
        ]);

        $this->assertGallery($before, $promo);
        $this->disk->assertExists('promos/foreign.jpg');
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidGalleries')]
    public function test_invalid_gallery_is_rejected_with_a_clear_message(array $input, string $field, string $message): void
    {
        $promo = $this->createPromo(2);
        $before = $this->openGallery($promo);

        $this->submitForm($promo, $input)->assertSessionHasErrors([$field => $message]);

        $this->assertGallery($before, $promo);
        $this->assertFileCount(2);
    }

    public function test_gallery_does_not_grow_beyond_ten_photos(): void
    {
        $promo = $this->createPromo(9);
        $before = $this->openGallery($promo);

        $this->submitForm($promo, ['gallery' => [['file' => $this->image()], ['file' => $this->image()]]])
            ->assertSessionHasErrors(['gallery' => 'В акции может быть не более 10 фотографий.']);

        $this->assertGallery($before, $promo);
        $this->assertFileCount(9);
    }

    public function test_gallery_that_is_already_longer_can_still_be_saved(): void
    {
        $promo = $this->createPromo(10);
        $this->disk->put('promos/admin.jpg', 'photo');
        $promo->refresh()->forceFill(['img' => 'promos/admin.jpg'])->save();

        $this->saveForm($promo, ['title' => 'Новый заголовок', 'gallery' => $this->keep(...$this->openGallery($promo))]);

        $gallery = $this->openGallery($promo);
        $this->assertCount(11, $gallery);
        $this->assertGallery($gallery, $promo);
    }

    public function test_change_of_a_copy_does_not_break_the_source(): void
    {
        $source = $this->createPromo(3);
        $sourceGallery = $this->openGallery($source);
        $copy = $this->duplicate($source);
        $copyGallery = $this->openGallery($copy);
        $this->assertSame(array_column($sourceGallery, 'path'), array_column($copyGallery, 'path'));

        $this->saveForm($copy, ['gallery' => [
            ['file' => $this->image()],
            ...$this->keep($copyGallery[2]),
            ...$this->remove($copyGallery[0], $copyGallery[1]),
        ]]);

        $this->assertGallery($sourceGallery, $source);
        $this->assertFileCount(4);
    }

    public function test_shared_file_is_deleted_with_its_last_reference(): void
    {
        $source = $this->createPromo(2);
        [$cover, $second] = $this->openGallery($source);
        $copy = $this->duplicate($source);

        $this->saveForm($source, ['gallery' => $this->remove($second)]);
        $this->disk->assertExists($second['path']);

        $this->saveForm($copy, ['gallery' => $this->remove($this->openGallery($copy)[1])]);
        $this->disk->assertMissing($second['path']);
        $this->disk->assertExists($cover['path']);
    }

    public function test_file_that_another_promo_uses_as_its_only_cover_is_kept(): void
    {
        $source = $this->createPromoWithCoverOnly();
        $copy = $this->duplicate($source);

        $this->saveForm($copy, ['gallery' => $this->remove(...$this->openGallery($copy))]);

        $this->assertGallery([], $copy);
        $this->assertSame('promos/cover.jpg', $this->openGallery($source)[0]['path']);
        $this->disk->assertExists('promos/cover.jpg');
    }

    #[DataProvider('coversOutsideTheUploadFolder')]
    public function test_removing_a_cover_deletes_only_uploaded_photos(string $cover): void
    {
        $promo = $this->createPromoWithCoverOnly($cover);
        $this->disk->put('promo-types/icon.png', 'icon');
        $this->disk->put('promos/photo.jpg', 'photo');

        $this->saveForm($promo, ['gallery' => $this->remove(...$this->openGallery($promo))]);

        $this->assertGallery([], $promo);
        $this->disk->assertExists(['promo-types/icon.png', 'promos/photo.jpg']);
    }

    public function test_failed_upload_changes_nothing(): void
    {
        $promo = $this->createPromo(2);
        $before = $this->openGallery($promo);

        $this->submitForm($promo, ['title' => 'Новый заголовок', 'gallery' => [
            ['file' => $this->image()],
            ['file' => $this->imageThatIsNotStored()],
            ...$this->remove(...$before),
        ]])->assertSessionHasErrors(['photos' => 'Не удалось сохранить фотографию. Изменения не применены, попробуйте ещё раз.']);

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'name' => 'Синтетическая акция']);
        $this->assertGallery($before, $promo);
        $this->assertFileCount(2);
    }

    public function test_failed_save_changes_nothing(): void
    {
        $promo = $this->createPromo(2);
        $before = $this->openGallery($promo);
        // Addresses are saved after the gallery.
        Address::creating(static fn () => throw new RuntimeException('Database error'));

        $this->submitForm($promo, [
            'title' => 'Новый заголовок',
            'addresses' => [['address' => 'ул. Тверская, 7']],
            'gallery' => [['file' => $this->image()], ...$this->remove(...$before)],
        ])->assertServerError();

        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'name' => 'Синтетическая акция']);
        $this->assertGallery($before, $promo);
        $this->assertFileCount(2);
    }

    public function test_files_of_a_promo_that_was_not_created_are_deleted(): void
    {
        // Addresses are saved after the photos.
        Address::creating(static fn () => throw new RuntimeException('Database error'));

        $this->actingAs($this->createOwner())->post(route('promos.store'), [
            ...$this->validInput(),
            'addresses' => [['address' => 'ул. Тверская, 7']],
            'photos' => [$this->image()],
        ])->assertServerError();

        $this->assertDatabaseCount('promos', 0);
        $this->assertFileCount(0);
    }

    /**
     * Saving a promo locks the owner's balance, so slow file writes must stay outside.
     */
    public function test_photos_are_stored_before_the_transaction(): void
    {
        $image = UploadedFile::fake()->image('photo.jpg');
        $photo = new class ($image->name, $image->tempFile) extends File {
            /** @var list<int> */
            public array $transactionLevels = [];

            /**
             * @param  string  $path
             * @param  array<string, mixed>|string  $options
             */
            #[Override]
            public function store($path = '', $options = []): string|false
            {
                $this->transactionLevels[] = DB::transactionLevel();

                return parent::store($path, $options);
            }
        };
        $promo = $this->createPromo(1);

        $this->saveForm($promo, ['gallery' => [['file' => $photo]]]);
        $this->post(route('promos.store'), [...$this->validInput(), 'photos' => [$photo]])->assertSessionHasNoErrors();

        // The test itself runs in a transaction.
        $this->assertSame([DB::transactionLevel(), DB::transactionLevel()], $photo->transactionLevels);
    }

    public function test_deleting_a_promo_deletes_only_its_own_files(): void
    {
        $source = $this->createPromo(2);
        [$cover, $second] = $this->openGallery($source);
        $copy = $this->duplicate($source);
        $this->saveForm($copy, ['gallery' => $this->remove($this->openGallery($copy)[1])]);

        $this->actingAs($source->user()->firstOrFail())->delete(route('promos.destroy', $source))->assertRedirect();

        $this->disk->assertMissing($second['path']);
        $this->disk->assertExists($cover['path']);
        $this->assertSame([$cover['path']], array_column($this->openGallery($copy), 'path'));
    }

    public function test_deleting_promos_in_the_admin_panel_deletes_their_files(): void
    {
        $first = $this->createPromo(2);
        $second = $this->createPromoWithCoverOnly();
        $this->actingAs($this->createAdmin());

        Livewire::test(EditPromo::class, ['record' => $first->getKey()])->callAction(DeleteAction::class);
        $this->assertModelMissing($first);
        $this->assertFileCount(1);

        Livewire::test(ListPromos::class)
            ->selectTableRecords([$second->getKey()])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());
        $this->assertModelMissing($second);
        $this->assertFileCount(0);
    }

    /**
     * @param  list<GalleryPhoto>  $expected
     */
    private function assertGallery(array $expected, Promo $promo): void
    {
        $this->assertSame($expected, $this->openGallery($promo));
        $this->assertSame(
            array_map(static fn (array $photo, int $position): array => [...$photo, 'sort_order' => $position], $expected, array_keys($expected)),
            $promo->photos()->get(['id', 'path', 'sort_order'])->toArray(),
        );
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'img' => $expected[0]['path'] ?? null]);
        $this->disk->assertExists(array_column($expected, 'path'));
    }

    private function assertFileCount(int $expected): void
    {
        $this->assertCount($expected, $this->disk->files(PromoPhoto::DIRECTORY));
    }

    /**
     * @param  GalleryPhoto  ...$photos
     * @return list<array{id: int}>
     */
    private function keep(array ...$photos): array
    {
        return array_values(array_map(static fn (array $photo): array => ['id' => $photo['id']], $photos));
    }

    /**
     * @param  GalleryPhoto  ...$photos
     * @return list<array{id: int, remove: true}>
     */
    private function remove(array ...$photos): array
    {
        return array_values(array_map(static fn (array $photo): array => ['id' => $photo['id'], 'remove' => true], $photos));
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->image('photo.jpg');
    }

    /**
     * The storage reports a failed write by returning false.
     */
    private function imageThatIsNotStored(): UploadedFile
    {
        $image = UploadedFile::fake()->image('photo.jpg');

        return new class ($image->name, $image->tempFile) extends File {
            /**
             * @param  string  $path
             * @param  array<string, mixed>|string  $options
             */
            #[Override]
            public function store($path = '', $options = []): false
            {
                return false;
            }
        };
    }

    private function createAdmin(): User
    {
        $admin = $this->createOwner();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        return $admin;
    }

    /**
     * Creates a draft through the form, because drafts do not need a balance.
     */
    private function createPromo(int $photoCount): Promo
    {
        $user = $this->createOwner();
        $photos = array_map($this->image(...), range(1, $photoCount));

        $this->actingAs($user)
            ->post(route('promos.store'), [...$this->validInput(), 'photos' => $photos])
            ->assertSessionHasNoErrors();

        return Promo::query()->whereBelongsTo($user)->firstOrFail();
    }

    /**
     * Promos created before the gallery existed and in the admin panel look like this.
     */
    private function createPromoWithCoverOnly(string $cover = 'promos/cover.jpg'): Promo
    {
        $promo = $this->createPromo(1);
        $promo->photos()->delete();
        $this->disk->deleteDirectory(PromoPhoto::DIRECTORY);

        if ($cover === 'promos/cover.jpg') {
            $this->disk->put($cover, 'photo');
        }

        $promo->forceFill(['img' => $cover])->save();

        return $promo;
    }

    private function duplicate(Promo $promo): Promo
    {
        $owner = $promo->user()->firstOrFail();
        $this->actingAs($owner)->post(route('promos.duplicate', $promo))->assertSessionHasNoErrors();

        return Promo::query()->whereBelongsTo($owner)->latest('id')->firstOrFail();
    }

    /**
     * @return list<GalleryPhoto>
     */
    private function openGallery(Promo $promo): array
    {
        /** @var list<GalleryPhoto> $gallery */
        $gallery = $this->openForm($promo)['gallery'];

        return $gallery;
    }

    /**
     * @return array<string, mixed>
     */
    private function openForm(Promo $promo): array
    {
        /** @var array<string, mixed> $form */
        $form = $this->actingAs($promo->user()->firstOrFail())
            ->get(route('promos.edit', $promo))
            ->assertOk()
            ->inertiaProps('promo');

        return $form;
    }

    /**
     * Submits the form as it was opened, with the given fields changed. The page sends
     * a POST request with a spoofed method, because files need it.
     *
     * @param  array<string, mixed>  $changes
     * @return TestResponse<Response>
     */
    private function submitForm(Promo $promo, array $changes): TestResponse
    {
        $form = $this->openForm($promo);
        unset($form['gallery']);

        return $this->post(route('promos.update', $promo), [...$form, ...$changes, '_method' => 'put']);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function saveForm(Promo $promo, array $changes): void
    {
        $this->submitForm($promo, $changes)->assertSessionHasNoErrors()->assertRedirect(route('profile'));
    }
}
