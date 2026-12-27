<?php

declare(strict_types=1);

namespace App\Filament\Resources\HelpPosts\Schemas;

use App\Models\HelpPost;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class HelpPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Заголовок')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Слаг')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->rule(self::fitsIntoAddress(...))
                    ->maxLength(255),
                Textarea::make('content')
                    ->label('Контент')
                    ->rows(10)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * The address of a post has one part for the slug, so a page of a slug with a slash cannot be opened. An address
     * saved before this check does not block other changes.
     */
    private static function fitsIntoAddress(?HelpPost $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (is_string($value) && str_contains($value, '/') && $value !== $record?->slug) {
                $fail('Слаг не может содержать знак «/».');
            }
        };
    }
}
