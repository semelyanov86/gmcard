<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Models\PromoPhoto;
use Filament\Forms\Components\FileUpload;

/**
 * Photos of a promo in their order, the first one is the cover. The limits are those of the form on the site.
 *
 * The page stores the files itself, see App\Filament\Resources\Promos\Concerns\SavesPromoAttachments.
 */
final class PromoGalleryInput
{
    private const int MAX_KILOBYTES = 10240;

    public static function make(string $name = 'gallery'): FileUpload
    {
        return FileUpload::make($name)
            ->label('Обложка и фото')
            ->helperText('Первое фото — обложка, порядок меняется перетаскиванием. До ' . PromoPhoto::MAX_PER_PROMO . ' фото, каждое до 10 МБ.')
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->image()
            // Unlike the types of the field, this rule refuses SVG, which can carry a script.
            ->rule('image')
            ->maxSize(self::MAX_KILOBYTES)
            // A cover from an import can make a full gallery longer. It may stay so, but not grow.
            ->maxFiles(static fn (mixed $livewire): int => max(PromoPhoto::MAX_PER_PROMO, is_object($livewire) && property_exists($livewire, 'shownPhotos') ? count($livewire->shownPhotos) : 0))
            ->panelLayout('grid')
            ->openable()
            ->storeFiles(false)
            // The cover may be an address on another site, which is not on the disk.
            ->fetchFileInformation(false)
            ->getUploadedFileUsing(static fn (string $file): array => [
                'name' => basename($file),
                'size' => 0,
                'type' => null,
                'url' => PromoPhoto::url($file),
            ]);
    }
}
