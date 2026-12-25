<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\User;
use App\ValueObjects\MoneyValueObject;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

final class UserAddPayment extends Command
{
    protected $signature = 'user:add-payment {user_id} {amount} {type} {description} {--tx=} {--key= : Ключ операции, повторный запуск с ним не создаёт второй платёж}';

    protected $description = 'Создать платёж пользователю и изменить его баланс';

    public function handle(): int
    {
        $userId = (int) $this->argument('user_id');
        $amountInput = (string) $this->argument('amount');
        $typeInput = (string) $this->argument('type');
        $description = (string) $this->argument('description');
        $txInput = $this->option('tx');
        $operationKey = (string) $this->option('key');

        $user = User::query()->find($userId);
        if ($user === null) {
            $this->error('User not found: ' . $userId);

            return self::FAILURE;
        }

        if (preg_match('/^\d{1,12}(?:[.,]\d{1,2})?$/', $amountInput) !== 1) {
            $this->error('Amount must be a positive number (e.g., 100 or 99.50).');

            return self::FAILURE;
        }

        $type = $this->mapType($typeInput);
        if ($type === null) {
            $this->error('Тип должен быть: incoming, outgoing, Поступление, Списание');

            return self::FAILURE;
        }

        $transactionId = null;
        if ($txInput !== null && $txInput !== '') {
            if (! ctype_digit((string) $txInput)) {
                $this->error('--tx должен быть целым числом');

                return self::FAILURE;
            }
            $transactionId = (int) $txInput;
        }

        $dto = new PaymentData(
            userId: $user->id,
            amount: MoneyValueObject::fromString($amountInput, 'RUB'),
            type: $type,
            description: $description,
            transactionId: $transactionId,
            operationKey: $operationKey === '' ? null : $operationKey,
        );

        try {
            /** @var Payment $payment */
            $payment = CreatePaymentAction::run($dto);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error('Ошибка при создании платежа: ' . $e->getMessage());

            return self::FAILURE;
        }

        $user->refresh();
        $balance = $user->balance ?? MoneyValueObject::fromCents(0);

        $this->info(($payment->wasRecentlyCreated ? 'Платёж создан: ID=' : 'Платёж уже был проведён с этим ключом: ID=') . $payment->id);
        $this->line('Пользователь: ' . $user->id);
        $this->line('Тип: ' . $dto->type->value);
        $this->line('Описание: ' . $dto->description);
        $this->line('Сумма: ' . $dto->amount->toDisplayValue());

        $this->info('Баланс: ' . $balance->toDisplayValue());
        $this->line('Баланс (копейки): ' . $balance->toCents());

        return self::SUCCESS;
    }

    private function mapType(string $input): ?PaymentType
    {
        $normalized = mb_strtolower(mb_trim($input));

        return match ($normalized) {
            'incoming', 'поступление' => PaymentType::INCOMING,
            'outgoing', 'списание' => PaymentType::OUTGOING,
            default => null,
        };
    }
}
