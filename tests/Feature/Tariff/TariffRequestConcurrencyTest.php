<?php

declare(strict_types=1);

namespace Tests\Feature\Tariff;

use App\Data\TariffOrderData;
use App\Enums\TariffPeriod;
use App\Enums\TariffRequestStatus;
use App\Models\TariffPlan;
use App\Models\TariffPromoCode;
use App\Models\TariffRequest;
use App\Models\User;
use App\Services\Tariff\TariffRequestLifecycle;
use Closure;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\RunsCompetingProcesses;
use Tests\TestCase;

class TariffRequestConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use RunsCompetingProcesses;

    public function test_last_use_of_a_code_goes_to_one_of_two_users(): void
    {
        $plan = $this->createPlan();
        $code = $this->createCode($plan, ['max_uses' => 1]);
        $operations = array_map(
            fn (User $user): Closure => $this->submission($user, $plan, $code),
            [User::factory()->createOne(), User::factory()->createOne()],
        );

        $this->compete(
            static fn (): TariffPromoCode => TariffPromoCode::query()->lockForUpdate()->findOrFail($code->id),
            fn (): array => $this->start(...$operations),
        );

        $this->assertSame(1, $code->requests()->count());
    }

    public function test_simultaneous_repetitions_of_one_request_are_applied_once(): void
    {
        $plan = $this->createPlan();
        $code = $this->createCode($plan, ['once_per_user' => true]);
        $user = User::factory()->createOne();
        $operation = $this->submission($user, $plan, $code);

        $this->competeForTheUser($user, $operation, $operation);

        $this->assertSame(1, $user->tariffRequests()->count());
    }

    /**
     * Whatever comes first, the plan is given only together with a connected request.
     */
    public function test_simultaneous_withdrawal_and_connection_leave_one_result(): void
    {
        $plan = $this->createPlan();
        $request = TariffRequest::factory()->createOne(['tariff_plan_id' => $plan->id]);
        $user = $request->user()->sole();
        $adminId = User::factory()->createOne()->id;
        $requestId = $request->id;

        $this->competeForTheUser(
            $user,
            static fn () => resolve(TariffRequestLifecycle::class)->connect($requestId, $adminId),
            static fn () => resolve(TariffRequestLifecycle::class)->cancel($requestId),
        );

        $isConnected = $request->refresh()->status === TariffRequestStatus::CONNECTED;
        $this->assertFalse($request->isPending());
        $this->assertSame($isConnected ? $plan->id : null, $user->refresh()->tariff_plan_id);
    }

    private function createPlan(): TariffPlan
    {
        return TariffPlan::factory()->createOne(['price' => 20000]);
    }

    /**
     * @param  array<string, mixed>  $limits
     */
    private function createCode(TariffPlan $plan, array $limits): TariffPromoCode
    {
        $code = TariffPromoCode::factory()->createOne($limits);
        $code->plans()->attach($plan);

        return $code;
    }

    /**
     * @return Closure(): TariffRequest
     */
    private function submission(User $user, TariffPlan $plan, TariffPromoCode $code): Closure
    {
        [$userId, $planId, $order] = [$user->id, $plan->id, new TariffOrderData(TariffPeriod::MONTH, $code->code)];

        return static fn (): TariffRequest => resolve(TariffRequestLifecycle::class)->submit($userId, $planId, $order, 16000);
    }

    /**
     * @param  Closure(): mixed  ...$operations
     */
    private function competeForTheUser(User $user, Closure ...$operations): void
    {
        $this->compete(
            static fn (): User => User::query()->lockForUpdate()->findOrFail($user->id),
            fn (): array => $this->start(...$operations),
        );
    }

    /**
     * @param  Closure(): mixed  ...$operations
     * @return list<InvokedProcess>
     */
    private function start(Closure ...$operations): array
    {
        return array_map($this->startClosure(...), array_values($operations));
    }
}
