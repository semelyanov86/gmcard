<?php

declare(strict_types=1);

namespace App\Actions\Asset;

use Illuminate\Foundation\Vite;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Files of the pages that people usually open after the current one. The browser gets them in advance while it is
 * idle. Everything else, such as the text editor, is loaded only by the pages that need it.
 *
 * @method static list<string> run(string $component)
 */
final readonly class GetNextPageAssetsAction
{
    use AsAction;

    /** Names of the Inertia pages. */
    public const array NEXT_PAGES = [
        'MainPage' => ['Category/CategoryPromosPage', 'Promo/ShowPromo', 'auth/AuthPage'],
        'Category/CategoryPromosPage' => ['Promo/ShowPromo', 'MainPage'],
        'Promo/ShowPromo' => ['Category/CategoryPromosPage', 'MainPage'],
        'TarifPlans' => ['Modals/TariffInfoModal', 'Modals/TariffRequestModal', 'auth/AuthPage'],
        'help/Help' => ['help/Post'],
        'Profile/Profile' => ['Promo/EditPromo', 'Promo/CreatePromo'],
    ];

    public function __construct(private Vite $vite) {}

    /**
     * @return list<string> Addresses of the files, without those that the current page has already loaded
     */
    public function handle(string $component): array
    {
        $entrypoints = array_map(
            static fn (string $page): string => "resources/js/pages/{$page}.vue",
            self::NEXT_PAGES[$component] ?? [],
        );

        // A copy, because the original sends the files it knows as urgent ones in the "Link" header.
        $vite = clone $this->vite;
        $vite($entrypoints);

        return array_keys(array_diff_key($vite->preloadedAssets(), $this->vite->preloadedAssets()));
    }
}
