<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Tables;

use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Columns\ImageColumn;
use App\Services\Category\CategoryPictures;
use App\Models\Category;
use App\Filament\Components\Actions\CategoryCreateChildAction;
use App\Filament\Components\Columns\CategoryNameColumn;
use App\Filament\Components\Columns\CategoryPathColumn;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class CategoriesTable
{
    private const int PICTURE_SIZE = 32;

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('ancestors'))
            // The order of the tree: every category is followed by what is inside it.
            ->defaultSort('_lft')
            ->columns([
                ImageColumn::make('picture')
                    ->label('')
                    ->state(static function (Category $record, CategoryPictures $pictures): ?string {
                        $path = $record->ancestors->count() > 1 || $pictures->isMissing($record) ? null : $pictures->pathOf($record);

                        return $path === null ? null : asset($path);
                    })
                    ->imageSize(self::PICTURE_SIZE),
                CategoryNameColumn::make(),
                CategoryPathColumn::make()
                    ->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('promos_count')
                    ->label('Акций')
                    ->counts('promos')
                    ->alignEnd()
                    ->sortable(),
                IconColumn::make('is_starred')
                    ->label('Избранное')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Обновлено')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('branch')
                    ->label('Внутри категории')
                    ->options(static fn (): array => Category::query()->whereNull('parent_id')->orderBy('_lft')->pluck('name', 'id')->all())
                    ->searchable()
                    ->getSearchResultsUsing(self::findParents(...))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => Category::query()->whereKey($value)->first()?->name)
                    ->query(static function (Builder $query, array $data): void {
                        $branch = blank($data['value'] ?? null) ? null : Category::query()->whereKey($data['value'])->first();

                        if ($branch !== null) {
                            $query->whereBetween('_lft', [$branch->getLft(), $branch->getRgt()]);
                        }
                    }),
            ])
            ->recordActions([
                CategoryCreateChildAction::make()
                    ->iconButton()
                    ->tooltip('Добавить подкатегорию'),
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Изменить'),
            ]);
    }

    /**
     * Categories with something inside, the whole path tells apart those with the same name.
     *
     * @return array<int, string>
     */
    private static function findParents(string $search): array
    {
        return Category::query()
            ->whereLike('name', "%{$search}%")
            ->has('children')
            ->with('ancestors')
            ->orderBy('_lft')
            ->limit(50)
            ->get()
            ->mapWithKeys(static fn (Category $category): array => [
                $category->id => mb_ltrim(CategoryPathColumn::pathOf($category) . ' / ' . $category->name, ' /'),
            ])
            ->all();
    }
}
