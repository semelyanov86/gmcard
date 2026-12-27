<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\Collapsible;
use Filament\Support\Contracts\HasLabel;

/**
 * Groups of the menu of the admin panel, in the order of the menu.
 */
enum PanelNavigationGroup: string implements Collapsible, HasLabel
{
    case PROMOS = 'Акции';
    case CLIENTS = 'Клиенты';
    case FINANCES = 'Тарифы и финансы';
    case DICTIONARIES = 'Справочники';
    case SITE = 'Сайт';
    case SYSTEM = 'Система';

    public function getLabel(): string
    {
        return $this->value;
    }

    public function isCollapsible(): bool
    {
        return true;
    }

    /** Groups that are rarely needed stay closed until somebody opens them. */
    public function isCollapsed(): bool
    {
        return match ($this) {
            self::DICTIONARIES, self::SYSTEM => true,
            default => false,
        };
    }
}
