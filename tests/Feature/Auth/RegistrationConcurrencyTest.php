<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Auth\ResolveSocialUserAction;
use App\Data\SocialAccountData;
use App\Enums\SocialProvider;
use App\Exceptions\SocialSignInException;
use App\Models\User;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\RunsCompetingProcesses;
use Tests\TestCase;

class RegistrationConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use RunsCompetingProcesses;

    /** The jobs stay in the table, so no process can reach the CRM, and they can be counted. */
    private const array PROCESS_ENV = ['QUEUE_CONNECTION' => 'database', 'MAIL_MAILER' => 'array'];

    public function test_repeated_callback_of_one_provider_registers_one_account(): void
    {
        $email = 'google-google@example.com';

        [$outputs, $newJobs] = $this->signInAtOnce(SocialProvider::GOOGLE, SocialProvider::GOOGLE, $email);

        $user = $this->assertRegisteredOnce($email, $newJobs);
        $this->assertSame(["Signed in as {$user->id}.", "Signed in as {$user->id}."], $outputs);
        $this->assertSame("google:{$email}", $user->google_id);
    }

    /**
     * The email of the new account is not confirmed yet, so only the provider that has created it opens it.
     */
    public function test_simultaneous_sign_ins_at_two_providers_register_one_account_for_the_first_of_them(): void
    {
        $email = 'google-yandex@example.com';

        [$outputs, $newJobs] = $this->signInAtOnce(SocialProvider::GOOGLE, SocialProvider::YANDEX, $email);

        $user = $this->assertRegisteredOnce($email, $newJobs);
        $isGoogleFirst = $user->google_id !== null;
        $this->assertSame($isGoogleFirst ? ["google:{$email}", null] : [null, "yandex:{$email}"], [$user->google_id, $user->yandex_id]);
        $this->assertSame($isGoogleFirst ? ["Signed in as {$user->id}.", 'Refused.'] : ['Refused.', "Signed in as {$user->id}."], $outputs);
    }

    /**
     * @return array{list<string>, int} What the processes have answered and how many jobs they have added
     */
    private function signInAtOnce(SocialProvider $first, SocialProvider $second, string $email): array
    {
        config(['bonus.registration_bonus' => 100]);
        $jobs = DB::table('jobs')->count();
        $processes = [];

        // The email is taken by a registration that fails in the end, so both processes find no account and create one.
        $this->compete(
            static fn (): User => User::factory()->createOne(['email' => $email]),
            function () use (&$processes, $email, $first, $second): array {
                return $processes = [$this->startSignIn($first, $email), $this->startSignIn($second, $email)];
            },
            commit: false,
        );

        $outputs = array_map(
            static fn (InvokedProcess $process): string => preg_match('/Signed in as \d+\.|Refused\./', $process->output(), $answer) === 1 ? $answer[0] : $process->output(),
            $processes,
        );

        return [$outputs, DB::table('jobs')->count() - $jobs];
    }

    private function assertRegisteredOnce(string $email, int $newJobs): User
    {
        $user = User::query()->where('email', $email)->sole();
        $this->assertSame(['user'], $user->getRoleNames()->all());
        $this->assertSame(100, $user->bonus_balance);
        $this->assertSame(1, $newJobs);

        return $user;
    }

    private function startSignIn(SocialProvider $provider, string $email): InvokedProcess
    {
        return $this->startClosure(static function () use ($provider, $email): void {
            try {
                $user = ResolveSocialUserAction::run(new SocialAccountData($provider, "{$provider->value}:{$email}", $email, 'Новый пользователь'));
                fwrite(STDOUT, "Signed in as {$user->id}.");
            } catch (SocialSignInException) {
                fwrite(STDOUT, 'Refused.');
            }
        }, self::PROCESS_ENV);
    }
}
