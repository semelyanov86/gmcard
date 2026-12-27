<?php

declare(strict_types=1);

namespace App\Data;

use Inertia\Inertia;
use Inertia\MergeProp;
use Spatie\LaravelData\Data;

/**
 * A portion of a list of promos.
 */
final class PromoPageData extends Data
{
    /**
     * @param  list<PromoCardData>|list<PromoListItemData>  $promos
     * @param  string|null  $nextCursor  Where the next portion starts, null after the last one
     * @param  bool  $continues  Whether it follows a portion that the browser already has
     */
    public function __construct(
        public array $promos = [],
        public ?string $nextCursor = null,
        public bool $continues = false,
    ) {}

    /**
     * The first portion replaces the list in the browser, for example after a change of a filter, and the next ones
     * are added to it.
     *
     * @return array{promos: MergeProp|list<PromoCardData>|list<PromoListItemData>, nextCursor: string|null}
     */
    public function toProps(): array
    {
        return [
            'promos' => $this->continues ? Inertia::merge($this->promos)->matchOn('id') : $this->promos,
            'nextCursor' => $this->nextCursor,
        ];
    }
}
