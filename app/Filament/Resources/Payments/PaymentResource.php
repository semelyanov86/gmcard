<?php

declare(strict_types=1);

namespace App\Filament\Resources\Payments;

use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Schemas\PaymentForm;
use App\Filament\Resources\Payments\Tables\PaymentsTable;
use App\Models\Payment;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class PaymentResource extends PanelResource
{
    protected static ?string $model = Payment::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $modelLabel = 'платёж';

    protected static ?string $pluralModelLabel = 'Платежи';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::FINANCES;

    protected static ?int $navigationSort = 20;

    #[Override]
    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Payment ? "платёж № {$record->id}" : self::getModelLabel();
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
