<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Auth\ResolveSocialUserAction;
use App\Data\SocialAccountData;
use App\Enums\SocialProvider;
use App\Models\User;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\RunsCompetingProcesses;
use Tests\TestCase;

class RegistrationConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use RunsCompetingProcesses;

    /** The jobs stay in the table, so no process can reach the CRM, and they can be counted. */
    private const array PROCESS_ENV = ['QUEUE_CONNECTION' => 'database', 'MAIL_MAILER' => 'array'];

    /**
     * @return iterable<string, array{SocialProvider, SocialProvider}>
     */
    public static function simultaneousSignIns(): iterable
    {
        yield 'the callback of one provider comes twice' => [SocialProvider::GOOGLE, SocialProvider::GOOGLE];
        yield 'two providers with one email' => [SocialProvider::GOOGLE, SocialProvider::YANDEX];
    }

    #[DataProvider('simultaneousSignIns')]
    public function test_simultaneous_first_sign_ins_register_one_account(SocialProvider $first, SocialProvider $second): void
    {
        config(['bonus.registration_bonus' => 100]);
        $email = "{$first->value}-{$second->value}@example.com";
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

        $user = User::query()->where('email', $email)->sole();

        foreach ($processes as $process) {
            $this->assertStringContainsString("Signed in as {$user->id}.", $process->output());
        }

        $this->assertSame("{$first->value}:{$email}", $user->getAttribute($first->idColumn()));
        $this->assertSame("{$second->value}:{$email}", $user->getAttribute($second->idColumn()));
        $this->assertSame(['user'], $user->getRoleNames()->all());
        $this->assertSame(100, $user->bonus_balance);
        $this->assertDatabaseCount('jobs', $jobs + 1);
    }

    private function startSignIn(SocialProvider $provider, string $email): InvokedProcess
    {
        return $this->startClosure(static function () use ($provider, $email): void {
            $user = ResolveSocialUserAction::run(new SocialAccountData($provider, "{$provider->value}:{$email}", $email, 'Новый пользователь'));

            fwrite(STDOUT, "Signed in as {$user->id}.");
        }, self::PROCESS_ENV);
    }
}
