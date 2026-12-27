<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\BonusBalance\CreditBonusBalanceAction;
use App\Data\RegistrationData;
use App\Enums\RoleType;
use App\Jobs\SendUserToVtigerJob;
use App\Models\CrmSync;
use App\Models\User;
use App\Services\CRM\CrmSyncLifecycle;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

/**
 * Registers a person, whichever way they came. The account, its role, its bonus and the note that the CRM has to get
 * it are saved together or not at all. The email and the CRM job are sent only after the commit.
 *
 * The CRM job of a new account is dispatched only here. A listener of Registered must not dispatch it, because the
 * event may be dispatched again.
 *
 * @method static User run(RegistrationData $registration)
 */
final readonly class RegisterUserAction
{
    use AsAction;

    /** Competing registrations of one email may deadlock in MySQL. */
    private const int TRANSACTION_ATTEMPTS = 3;

    public function __construct(private CrmSyncLifecycle $crmSyncLifecycle) {}

    /**
     * @throws UniqueConstraintViolationException When an account already has this email or this id of the provider
     * @throws Throwable
     */
    public function handle(RegistrationData $registration): User
    {
        return DB::transaction(function () use ($registration): User {
            $user = $this->createUser($registration);
            $user->assignRole(RoleType::USER->value);
            $this->creditRegistrationBonus($user);

            if (CrmSync::isTableReady()) {
                $this->crmSyncLifecycle->open($user->id);
            }

            DB::afterCommit(static function () use ($user): void {
                // The account is already saved and works without both. The sync gets another job later, and the person
                // can ask for another email.
                rescue(static function () use ($user): void {
                    dispatch(new SendUserToVtigerJob($user->id));
                });
                rescue(static function () use ($user): void {
                    event(new Registered($user));
                });
            });

            return $user;
        }, self::TRANSACTION_ATTEMPTS);
    }

    private function createUser(RegistrationData $registration): User
    {
        $account = $registration->socialAccount;
        $user = new User([
            'name' => $registration->name,
            'email' => $registration->email,
            'code' => $registration->code,
        ]);

        $user->forceFill([
            'password' => Hash::make($registration->password),
            ...($account === null ? [] : [$account->provider->idColumn() => $account->id]),
        ])->save();

        return $user;
    }

    private function creditRegistrationBonus(User $user): void
    {
        $bonus = config('bonus.registration_bonus');

        if (is_numeric($bonus) && (int) $bonus > 0) {
            CreditBonusBalanceAction::run($user->id, (int) $bonus);
        }
    }
}
