<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * The request is no longer in the state that the user saw, nothing was changed. The message is meant for the user.
 */
final class TariffRequestException extends RuntimeException implements ShouldntReport
{
    public static function isAlreadyProcessed(): self
    {
        return new self('Заявка уже обработана или отменена. Проверьте обновлённый список.');
    }

    public static function planIsDeleted(): self
    {
        return new self('Тариф из этой заявки удалён, подключить его нельзя. Отклоните заявку и укажите причину.');
    }

    public function render(): RedirectResponse
    {
        return to_route('tarif.plans')->with('error', $this->getMessage());
    }
}
