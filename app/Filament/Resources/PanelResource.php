<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use Filament\Resources\Resource;

/**
 * A section of the admin panel. Filament puts the labels of a resource into ready phrases, so the forms are fixed:
 * the singular one is in the accusative case ("Создать акцию"), the plural one starts with a capital letter, because it
 * is also the title of the list.
 */
abstract class PanelResource extends Resource
{
    /** Title case is English: "Заявки На Тариф". */
    protected static bool $hasTitleCaseModelLabel = false;

    /** A name of the record turns the global search on, but only a few sections are worth searching. */
    protected static bool $isGloballySearchable = false;
}
