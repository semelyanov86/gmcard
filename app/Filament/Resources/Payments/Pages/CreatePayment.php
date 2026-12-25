<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments\Pages;

use App\Actions\Payment\CreatePaymentAction;
use App\Data\PaymentData;
use App\Exceptions\PaymentException;
use App\Filament\Resources\Payments\PaymentResource;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\ValueObjects\MoneyValueObject;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Override;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    /**
     * One filled form is one operation: a repeated request of the same form does not add a second payment.
     */
    #[Locked]
    public string $operationKey = '';

    protected function afterFill(): void
    {
        $this->operationKey = 'admin:' . Str::uuid();
    }

    /**
     * @param  array{user_id: int|string, amount: MoneyValueObject, type: PaymentType|string, description: string, transaction_id: int|string|null, payment_date: string}  $data
     */
    #[Override]
    protected function handleRecordCreation(array $data): Payment
    {
        try {
            return CreatePaymentAction::run(PaymentData::from([
                'userId' => $data['user_id'],
                'amount' => $data['amount'],
                'type' => $data['type'],
                'description' => $data['description'],
                'transactionId' => $data['transaction_id'],
                'paymentDate' => Date::parse($data['payment_date']),
                'operationKey' => $this->operationKey,
                'authorId' => auth()->id(),
            ]));
        } catch (PaymentException $e) {
            throw ValidationException::withMessages(['data.amount' => $e->getMessage()]);
        }
    }

    #[Override]
    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->record?->wasRecentlyCreated === false
            ? 'Этот платёж уже был проведён'
            : parent::getCreatedNotificationTitle();
    }
}
