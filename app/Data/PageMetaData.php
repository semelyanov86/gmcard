<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ProfileTab;
use App\Models\Category;
use App\Models\HelpPost;
use App\Models\Promo;
use App\Services\Content\RichText;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * The title and the description of a page. The template prints them for search engines, which may not run scripts, and
 * resources/js/components/system/PageHead.vue changes them on the way to another page.
 */
final class PageMetaData extends Data
{
    /** Search engines cut a longer description. */
    private const int DESCRIPTION_LENGTH = 160;

    public function __construct(
        public string $title,
        public ?string $description = null,
    ) {}

    /**
     * Pages whose title does not depend on their content. The others pass their own one.
     */
    public static function forRoute(?string $routeName): self
    {
        /** @var array<string, array{title: string, description?: string}> $pages */
        $pages = config('meta.pages');
        $page = $pages[$routeName ?? ''] ?? null;

        return $page === null
            ? new self(config()->string('app.name'))
            : self::named($page['title'], $page['description'] ?? null);
    }

    public static function forPromo(Promo $promo): self
    {
        $words = resolve(RichText::class)->toPlainText((string) $promo->description);

        return self::named($promo->name, $words);
    }

    public static function forCategory(Category $category): self
    {
        return self::named(
            "{$category->name}: акции и скидки",
            "Действующие акции в категории «{$category->name}»: скидки, купоны, кэшбэк и подарки.",
        );
    }

    public static function forHelpPost(HelpPost $post): self
    {
        return self::named("{$post->title} — справка", resolve(RichText::class)->toPlainText((string) $post->content));
    }

    public static function forProfile(ProfileTab $tab): self
    {
        return self::named(match ($tab) {
            ProfileTab::PROFILE => 'Личный кабинет',
            ProfileTab::MODERATION => 'Заявки на модерацию',
            ProfileTab::PENDING => 'Мои акции на модерации',
            ProfileTab::ACTIVE => 'Мои активные акции',
            ProfileTab::COMPLETED => 'Мои завершённые акции',
            ProfileTab::REJECTED => 'Мои отклонённые акции',
            ProfileTab::DRAFTS => 'Черновики акций',
        });
    }

    private static function named(string $title, ?string $description = null): self
    {
        return new self(
            title: $title . ' — ' . config()->string('app.name'),
            description: $description === null || $description === ''
                ? null
                : Str::limit($description, self::DESCRIPTION_LENGTH, '…', preserveWords: true),
        );
    }
}
