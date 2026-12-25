<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\BonusBalance\CreditBonusBalanceAction;
use App\Jobs\SendUserToVtigerJob;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static User run(string $googleId, string $email, string $name)
 */
final readonly class ResolveYandexUserAction
{
    use AsAction;

    public function handle(string $yandexId, string $email, string $name): User
    {
        $isNewUser = false;

        $user = User::query()
            ->where('yandex_id', $yandexId)
            ->orWhere('email', $email)
            ->first();

        if (! $user) {
            $user = new User(['name' => $name, 'email' => $email]);
            $user->forceFill(['yandex_id' => $yandexId, 'password' => Str::password(32)])->save();
            $isNewUser = true;
        } elseif (! $user->yandex_id) {
            $user->forceFill(['yandex_id' => $yandexId])->save();
        }

        if ($isNewUser) {
            $user->assignRole('user');

            $registrationBonus = config('bonus.registration_bonus');
            if (is_numeric($registrationBonus) && (int) $registrationBonus > 0) {
                CreditBonusBalanceAction::run($user->id, (int) $registrationBonus);
            }

            event(new Registered($user));
            dispatch(new SendUserToVtigerJob($user->id));
        }

        return $user;
    }
}
