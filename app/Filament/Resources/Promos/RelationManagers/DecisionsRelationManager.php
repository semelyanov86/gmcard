<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promos\RelationManagers;

use App\Enums\Promo\PromoModerationStatus;
use App\Filament\Resources\Promos\PromoResource;
use App\Models\PromoModerationDecision;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Every decision of the moderators about a promo. The records are only read.
 */
class DecisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'moderationDecisions';

    protected static ?string $title = 'История решений';

    #[Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return PromoResource::canEdit($ownerRecord);
    }

    #[Override]
    public function isReadOnly(): bool
    {
        return true;
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Когда')
                    ->dateTime(),
                TextColumn::make('status')
                    ->label('Решение')
                    ->badge()
                    ->formatStateUsing(static fn (PromoModerationStatus $state): string => $state === PromoModerationStatus::APPROVED ? 'Одобрена' : 'Отклонена')
                    ->color(static fn (PromoModerationStatus $state): string => $state === PromoModerationStatus::APPROVED ? 'success' : 'danger'),
                TextColumn::make('moderator.name')
                    ->label('Модератор')
                    ->placeholder('не известен'),
                TextColumn::make('reason')
                    ->label('Причина и сообщение')
                    ->state(static fn (PromoModerationDecision $record): ?string => $record->reason ?? $record->message)
                    ->description(static fn (PromoModerationDecision $record): ?string => $record->reason === null ? null : $record->message)
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->emptyStateHeading('Решений пока не было')
            ->emptyStateDescription('Здесь появятся одобрения и отказы модераторов.');
    }
}
