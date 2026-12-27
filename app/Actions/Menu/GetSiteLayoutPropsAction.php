<?php

declare(strict_types=1);

namespace App\Actions\Menu;

use App\Data\MenuData;
use App\Enums\MenuType;
use App\Settings\GeneralSettings;
use Closure;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * What resources/js/layouts/SiteLayout.vue shows in the header and in the footer.
 *
 * @method static array{contact: array{email: string, phone: string}, navbarMenu: Closure(): array<MenuData>} run()
 */
final readonly class GetSiteLayoutPropsAction
{
    use AsAction;

    public function __construct(private GeneralSettings $settings) {}

    /**
     * @return array{contact: array{email: string, phone: string}, navbarMenu: Closure(): array<MenuData>}
     */
    public function handle(): array
    {
        return [
            'contact' => [
                'email' => $this->settings->email,
                'phone' => $this->settings->phone,
            ],
            'navbarMenu' => static fn (): array => GetMenuItemsAction::run(MenuType::NAVBAR),
        ];
    }
}
