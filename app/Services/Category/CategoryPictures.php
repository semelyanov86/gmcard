<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Models\Category;
use Illuminate\Support\Facades\File;

/**
 * Pictures of the categories in the menu of the site, see resources/js/components/CategoriesMenu.vue. The menu has
 * them on two levels: the sections and their direct subcategories.
 */
final readonly class CategoryPictures
{
    public const string NONE = 'none';

    private const string COMMON_FOLDER = '/images/svg/12icons';

    /** The set that a category refers to by its number. The same list is in the component of the menu. */
    private const array COMMON = [
        1 => 'kid',
        2 => 'fash',
        3 => 'electronics',
        4 => 'sofa',
        5 => 'cart',
        6 => 'gift',
        7 => 'helth',
        8 => 'strong',
        9 => 'car',
        10 => 'edu',
        11 => 'zoo',
        12 => 'plane',
    ];

    public function isShownUnder(?Category $parent): bool
    {
        return $parent?->parent_id === null;
    }

    /**
     * The path of the picture that the menu asks for. The file may be missing.
     */
    public function pathOf(Category $category): ?string
    {
        // The menu reads the own picture of a subcategory only.
        $ownPicture = $category->parent_id === null ? null : $category->icon;

        return $ownPicture ?? $this->commonPaths()[$category->icon_index ?? 0] ?? null;
    }

    public function isMissing(Category $category): bool
    {
        $path = $this->pathOf($category);

        return $path !== null && ! File::isFile(public_path($path));
    }

    /**
     * What is chosen in the form, null when the file of the picture is missing.
     */
    public function choiceOf(Category $category): ?string
    {
        return $this->isMissing($category) ? null : $this->pathOf($category) ?? self::NONE;
    }

    /**
     * The common set and, for a subcategory, the pictures drawn for its section. The present picture of the category is
     * always among them.
     *
     * @return list<string>
     */
    public function pathsUnder(?Category $parent, ?Category $category): array
    {
        $current = $category === null || $this->isMissing($category) ? null : $this->pathOf($category);

        return array_values(array_unique([
            ...($parent === null ? [] : $this->pathsOfSection($parent)),
            ...array_values($this->commonPaths()),
            ...($current === null ? [] : [$current]),
        ]));
    }

    /**
     * @return array{icon: string|null, icon_index: int|null}
     */
    public function columnsFor(string $choice): array
    {
        $index = array_search($choice, $this->commonPaths(), true);

        return [
            'icon' => $index === false && $choice !== self::NONE ? $choice : null,
            'icon_index' => $index === false ? null : $index,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function commonPaths(): array
    {
        return array_map(static fn (string $name): string => self::COMMON_FOLDER . "/{$name}.svg", self::COMMON);
    }

    /**
     * Every section has its own folder, and its subcategories tell which one.
     *
     * @return list<string>
     */
    private function pathsOfSection(Category $section): array
    {
        $files = Category::query()
            ->where('parent_id', $section->id)
            ->whereLike('icon', '/images/%')
            ->pluck('icon')
            ->map(static fn (mixed $path): string => is_string($path) ? dirname($path) : '')
            ->unique()
            ->flatMap(static fn (string $folder): array => File::glob(public_path("{$folder}/*.png")))
            ->map(static fn (mixed $file): string => is_string($file) ? mb_substr($file, mb_strlen(public_path())) : '')
            ->all();
        natsort($files);

        return array_values($files);
    }
}
