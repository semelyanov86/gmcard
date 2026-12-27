<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\Concerns;

use App\Data\PromoAddressData;
use App\Data\PromoAttachmentsData;
use App\Models\Address;
use App\Models\Promo;
use App\Models\PromoPhoto;
use App\Services\Promo\PromoPhotoStorage;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Categories, cities, addresses and photos in the form of a promo. They are saved by the same actions as on the site.
 */
trait SavesPromoAttachments
{
    private const array ATTACHMENT_FIELDS = ['categories', 'cities', 'addresses', 'gallery'];

    /**
     * Paths of the photos in the opened form by their form ids. The browser sends paths back, and only these ones are
     * accepted. A photo that the owner has added meanwhile is not here, so it is not taken for a removed one.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $shownPhotos = [];

    /** @var array<int, string> Paths of the photos stored for this save by their places in the gallery */
    private array $newPhotoPaths = [];

    /**
     * @return list<int>
     */
    private static function toIds(mixed $values): array
    {
        return array_values(array_map(intval(...), array_filter(Arr::wrap($values), is_numeric(...))));
    }

    /**
     * Files are stored before the transaction, so no lock waits for them, and are deleted when the save fails. The
     * form is checked first, because the files get into a public folder.
     *
     * @param  Closure(): void  $save
     */
    private function storePhotosDuring(Closure $save): void
    {
        $this->form->validate();
        $photos = array_map(
            static fn (mixed $photo): ?UploadedFile => $photo instanceof UploadedFile ? $photo : null,
            array_values(Arr::wrap(data_get($this->form->getRawState(), 'gallery'))),
        );

        try {
            resolve(PromoPhotoStorage::class)->storeDuring($photos, function (array $paths) use ($save): void {
                $this->newPhotoPaths = $paths;
                $save();
            });
        } catch (ValidationException $e) {
            // The page opens the tab with an error by this event, which only the check of the form sends itself.
            $this->dispatch('form-validation-error', livewireId: $this->getId());

            // The actions of the site name the field of the site.
            throw ValidationException::withMessages(Arr::mapWithKeys(
                $e->errors(),
                static fn (array $messages, string $field): array => [in_array($field, ['gallery', 'photos'], true) ? 'data.gallery' : $field => $messages],
            ));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function getAttachments(array $data): PromoAttachmentsData
    {
        $left = $this->shownPhotos;
        $photos = [];

        foreach (array_values(Arr::wrap($data['gallery'] ?? [])) as $place => $path) {
            if (isset($this->newPhotoPaths[$place])) {
                $photos[] = $this->newPhotoPaths[$place];

                continue;
            }

            $id = array_search($path, $left, true);

            if ($id !== false) {
                $photos[] = $id;
                unset($left[$id]);
            }
        }

        return new PromoAttachmentsData(
            categoryIds: self::toIds($data['categories'] ?? []),
            cityIds: self::toIds($data['cities'] ?? []),
            addresses: array_map(PromoAddressData::from(...), array_values(array_filter(Arr::wrap($data['addresses'] ?? []), is_array(...)))),
            photos: $photos,
            removedPhotoIds: array_keys($left),
        );
    }

    /**
     * The attachments as the opened form has to show them.
     *
     * @return array{categories: list<int>, cities: list<int>, addresses: list<array<string, mixed>>, gallery: list<string>}
     */
    private function showAttachments(Promo $promo): array
    {
        $promo->unsetRelations();
        $this->shownPhotos = $promo->galleryPhotos()
            ->mapWithKeys(static fn (PromoPhoto $photo): array => [$photo->formId() => $photo->path])
            ->all();

        return [
            'categories' => self::toIds($promo->categories->modelKeys()),
            'cities' => self::toIds($promo->cities->modelKeys()),
            'addresses' => array_values($promo->addresses
                ->map(static fn (Address $address): array => PromoAddressData::fromAddress($address)->toArray())
                ->all()),
            'gallery' => array_values($this->shownPhotos),
        ];
    }
}
