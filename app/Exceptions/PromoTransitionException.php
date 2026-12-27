<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The promo is no longer in the state that the user saw, nothing was changed. The message is meant for the user.
 */
final class PromoTransitionException extends RuntimeException implements ShouldntReport
{
    public static function decisionIsOutdated(): self
    {
        return new self('Решение не применено: владелец изменил или отозвал акцию, или её уже проверил другой модератор. Проверьте обновлённый список.');
    }

    public static function placementDaysAreUnknown(): self
    {
        return new self('Акция не одобрена: у неё не сохранился срок размещения. Владелец может подать её заново, а администратор может указать срок в карточке акции.');
    }

    public static function isNotActive(): self
    {
        return new self('Завершить можно только действующую акцию. Проверьте обновлённый список.');
    }

    public static function placementCannotBePaid(): self
    {
        return new self('Акция не одобрена: на счёте владельца не хватает денег или бонусов, зарезервированных за размещение. Отклоните заявку или обратитесь к администратору.');
    }

    public static function ownerIsChanged(): self
    {
        return new self('Изменения не сохранены: у акции только что сменился владелец. Проверьте обновлённый список.');
    }

    public static function submissionIsAlreadyUsed(): self
    {
        return new self('Эта заявка уже обработана. Проверьте список акций.');
    }

    public static function submissionHasOtherData(): self
    {
        return new self('Эта форма уже отправлена с другими данными, новые изменения не сохранены. Проверьте список акций.');
    }

    /**
     * The profile shows the current lists together with the message. Its open tab stays open.
     */
    public function render(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], JsonResponse::HTTP_CONFLICT);
        }

        $previous = url()->previous();
        $isInProfile = Str::before($previous, '?') === route('profile');

        return redirect()->to($isInProfile ? $previous : route('profile'))->with('error', $this->getMessage());
    }
}
