<?php

declare(strict_types=1);

namespace App\Filament\Resources\HelpPosts;

use UnitEnum;
use App\Enums\PanelNavigationGroup;
use App\Filament\Resources\HelpPosts\Pages\CreateHelpPost;
use App\Filament\Resources\HelpPosts\Pages\EditHelpPost;
use App\Filament\Resources\HelpPosts\Pages\ListHelpPosts;
use App\Filament\Resources\HelpPosts\Schemas\HelpPostForm;
use App\Filament\Resources\HelpPosts\Tables\HelpPostsTable;
use App\Models\HelpPost;
use BackedEnum;
use App\Filament\Resources\PanelResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;

class HelpPostResource extends PanelResource
{
    protected static ?string $model = HelpPost::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'статью справки';

    protected static ?string $pluralModelLabel = 'Справка';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::SITE;

    protected static ?int $navigationSort = 20;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return HelpPostForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return HelpPostsTable::configure($table);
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
            'index' => ListHelpPosts::route('/'),
            'create' => CreateHelpPost::route('/create'),
            'edit' => EditHelpPost::route('/{record}/edit'),
        ];
    }
}
