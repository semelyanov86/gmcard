<?php

declare(strict_types=1);

namespace App\Actions\Sitemap;

use App\Models\Category;
use App\Models\HelpPost;
use App\Models\Promo;
use Carbon\CarbonInterface;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use RuntimeException;
use XMLWriter;

/**
 * Writes the map of the pages that are made for search engines. A new public page has to be added here by hand, so
 * that a page of an account or of the admin panel never gets into the map by itself.
 *
 * @method static int run(string $path, int $limit = self::MAX_URLS)
 */
final readonly class GenerateSitemapAction
{
    use AsAction;

    /** The protocol allows no more in one file. */
    public const int MAX_URLS = 50_000;

    private const int PORTION = 500;

    /** Route names of the pages that show no certain record, so the date of their last change is not known. */
    private const array PAGES = ['main', 'user.landing', 'business.landing', 'tarif.plans', 'help'];

    /**
     * The file is replaced only when the new one is complete.
     *
     * @return int Number of addresses in the map
     */
    public function handle(string $path, int $limit = self::MAX_URLS): int
    {
        // The draft lies next to the file: a rename is atomic only on the same disk, and the folder gives the web
        // server the right to read its new files.
        $draft = $path . '.' . Str::random(12);

        try {
            $count = $this->write($draft, LazyCollection::make($this->addresses(...))->take($limit));
            File::move($draft, $path);
        } finally {
            File::delete($draft);
        }

        return $count;
    }

    /**
     * @param  LazyCollection<string, CarbonInterface|null>  $addresses
     */
    private function write(string $path, LazyCollection $addresses): int
    {
        $count = 0;

        $xml = XMLWriter::toUri($path);
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($addresses as $address => $changedAt) {
            $xml->startElement('url');
            $xml->writeElement('loc', $address);

            if ($changedAt !== null) {
                $xml->writeElement('lastmod', $changedAt->toAtomString());
            }

            $xml->endElement();
            $count++;
        }

        $xml->endElement();
        $xml->endDocument();
        $xml->flush();

        return $count;
    }

    /**
     * New promos go first, so only the oldest ones do not fit into a full map.
     *
     * @return Generator<string, CarbonInterface|null> Dates of the last change by the addresses
     */
    private function addresses(): Generator
    {
        $site = $this->siteAddress();

        foreach (self::PAGES as $page) {
            yield $site . route($page, absolute: false) => null;
        }

        foreach (HelpPost::query()->select(['id', 'slug', 'updated_at'])->lazyById(self::PORTION) as $post) {
            yield $site . route('help.post', $post->slug, false) => $post->updated_at;
        }

        // The list of a category changes also when a promo ends, so its record does not know the date of the change.
        foreach ($this->categoriesWithPromos() as $category) {
            yield $site . route('categories.promos', $category->id, false) => null;
        }

        foreach (Promo::query()->select(['id', 'started_at', 'updated_at'])->active()->lazyByIdDesc(self::PORTION) as $promo) {
            // A promo approved in advance appears on the site later than it was changed.
            yield $site . route('promo.show', $promo->id, false) => collect([$promo->updated_at, $promo->started_at])->filter()->max();
        }
    }

    /**
     * The page of a category shows also the promos of its branches. Pages without promos are empty and all look the
     * same, so they are left out until a promo appears.
     *
     * @return LazyCollection<int, Category>
     */
    private function categoriesWithPromos(): LazyCollection
    {
        // Compared here and not in the query: a join of every branch with its promos takes seconds in a large catalog.
        /** @var list<int> $filled */
        $filled = Category::query()
            ->whereHas('promos', static fn (Builder $promos): Builder => $promos->active())
            ->pluck('_lft')
            ->all();

        return Category::query()
            ->select(['id', '_lft', '_rgt'])
            ->lazyById(self::PORTION)
            ->filter(static fn (Category $category): bool => array_any(
                $filled,
                static fn (int $left): bool => $left >= $category->getLft() && $left <= $category->getRgt(),
            ));
    }

    /**
     * Taken from the settings, because a command has no request that would tell the domain.
     */
    private function siteAddress(): string
    {
        $address = Config::get('app.url');

        if (! is_string($address) || ! Str::isUrl($address, ['http', 'https'])) {
            throw new RuntimeException('The sitemap needs the full address of the site in APP_URL.');
        }

        return mb_rtrim($address, '/');
    }
}
