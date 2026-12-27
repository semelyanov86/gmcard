<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subscriptions;

use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Filament\Resources\Subscriptions\Pages\EditSubscription;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Filament\Resources\Subscriptions\Schemas\SubscriptionForm;
use App\Filament\Resources\Subscriptions\Tables\SubscriptionsTable;
use App\Models\Subscription;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Override;

class SubscriptionResource extends PanelResource
{
    protected static ?string $model = Subscription::class;

    protected static ?string $modelLabel = 'подписку';

    protected static ?string $pluralModelLabel = 'Подписки';

    /** Nothing in the application fills this table, so the section opens only by its address. */
    protected static bool $shouldRegisterNavigation = false;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return SubscriptionForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return SubscriptionsTable::configure($table);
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
            'index' => ListSubscriptions::route('/'),
            'create' => CreateSubscription::route('/create'),
            'edit' => EditSubscription::route('/{record}/edit'),
        ];
    }
}
