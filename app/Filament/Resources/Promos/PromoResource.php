<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos;

use App\Filament\Resources\Users\UserResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Support\Htmlable;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Filament\Resources\Promos\RelationManagers\DecisionsRelationManager;
use App\Filament\Resources\Promos\Schemas\PromoForm;
use App\Filament\Resources\Promos\Tables\PromosTable;
use App\Models\Promo;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Override;
use UnitEnum;

class PromoResource extends PanelResource
{
    protected static ?string $model = Promo::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'акцию';

    protected static ?string $pluralModelLabel = 'Акции';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::PROMOS;

    protected static ?int $navigationSort = 10;

    protected static bool $isGloballySearchable = true;

    protected static string|Htmlable|null $navigationBadgeTooltip = 'Ждут модерации';

    /**
     * The other abilities of the policy are about the owner on the site.
     */
    #[Override]
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        return parent::getAuthorizationResponse('manage', $record);
    }

    #[Override]
    public static function getNavigationBadge(): ?string
    {
        $pending = Promo::query()->pending()->count();

        return $pending === 0 ? null : (string) $pending;
    }

    /**
     * @return Builder<Promo>
     */
    #[Override]
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return Promo::query()->with('user');
    }

    /**
     * @param  Promo  $record
     * @return array<string, string>
     */
    #[Override]
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Владелец' => UserResource::getRecordTitle($record->user),
            'Статус' => $record->state()->label(),
        ];
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return PromoForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return PromosTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            DecisionsRelationManager::class,
        ];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListPromos::route('/'),
            'create' => CreatePromo::route('/create'),
            'edit' => EditPromo::route('/{record}/edit'),
        ];
    }
}
