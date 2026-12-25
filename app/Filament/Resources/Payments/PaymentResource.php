<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments;

use App\Enums\RoleType;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Schemas\PaymentForm;
use App\Filament\Resources\Payments\Tables\PaymentsTable;
use App\Models\Payment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Override;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationLabel = 'Платежи';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    /**
     * Payments are history: a mistake is corrected by a compensation.
     */
    #[Override]
    public static function canEdit(Model $record): bool
    {
        return false;
    }

    /**
     * Delete actions ask for this response, an override of canDelete() would not stop them.
     */
    #[Override]
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    #[Override]
    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function canCompensate(): bool
    {
        return auth()->user()?->hasRole([RoleType::SUPER_ADMIN->value, RoleType::ADMIN->value]) ?? false;
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return PaymentForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return PaymentsTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'create' => CreatePayment::route('/create'),
        ];
    }
}
