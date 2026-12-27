<?php

declare(strict_types=1);

namespace App\Filament\Components;

use App\Models\Category;
use App\Services\Category\CategoryPictures;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;

/**
 * The picture of a category in the menu of the site. It is stored in two columns, see getColumns().
 */
final class CategoryPictureInput
{
    private const string NAME = 'picture';

    public static function make(): ToggleButtons
    {
        return ToggleButtons::make(self::NAME)
            ->label('Картинка в меню сайта')
            ->helperText(static fn (?Category $record, CategoryPictures $pictures): string => match (true) {
                $record !== null && $pictures->isMissing($record) => 'Файла нынешней картинки нет, на сайте её место пустое. Выберите другую.',
                $record !== null && $record->parent_id === null => 'Основным разделам сайт сам подбирает картинку по названию, выбор нужен только новому разделу.',
                default => 'Показывается у разделов и их прямых подкатегорий.',
            })
            ->options(static fn (Get $get, ?Category $record, CategoryPictures $pictures): array => [
                CategoryPictures::NONE => 'Без картинки',
                ...Arr::mapWithKeys(
                    $pictures->pathsUnder(self::getParent($get), $record),
                    static fn (string $path): array => [$path => 'Картинка ' . pathinfo($path, PATHINFO_FILENAME)],
                ),
            ])
            ->icons(static fn (Get $get, ?Category $record, CategoryPictures $pictures): array => [
                CategoryPictures::NONE => Heroicon::NoSymbol,
                ...Arr::mapWithKeys($pictures->pathsUnder(self::getParent($get), $record), static fn (string $path): array => [$path => asset($path)]),
            ])
            ->formatStateUsing(static fn (?Category $record, CategoryPictures $pictures): ?string => $record === null
                ? CategoryPictures::NONE
                : $pictures->choiceOf($record))
            ->visible(static fn (Get $get, CategoryPictures $pictures): bool => $pictures->isShownUnder(self::getParent($get)))
            ->hiddenButtonLabels()
            ->inline()
            ->extraFieldWrapperAttributes(['class' => 'app-category-pictures'])
            ->columnSpanFull();
    }

    /**
     * Replaces the field with the columns of the table. A picture that nobody has changed is left as it is.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function getColumns(array $data, ?Category $category = null): array
    {
        $choice = $data[self::NAME] ?? null;
        $pictures = resolve(CategoryPictures::class);

        return [
            ...Arr::except($data, [self::NAME]),
            ...is_string($choice) && ($category === null || $choice !== $pictures->choiceOf($category)) ? $pictures->columnsFor($choice) : [],
        ];
    }

    private static function getParent(Get $get): ?Category
    {
        $parentId = $get('parent_id');

        return is_numeric($parentId) ? Category::query()->find((int) $parentId) : null;
    }
}
