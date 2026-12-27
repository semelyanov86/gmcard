<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Payments\PaymentResource;

class PaymentsRelationManager extends UserRecordsRelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $relatedResource = PaymentResource::class;

    protected static ?string $title = 'Платежи';
}
