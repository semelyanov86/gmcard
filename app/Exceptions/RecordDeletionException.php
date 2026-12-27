<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * The record has to stay, nothing was changed. The message is meant for the user.
 */
final class RecordDeletionException extends RuntimeException implements ShouldntReport
{
    /**
     * @param  non-empty-array<string, int>  $counts  Number of records by the title of the data
     */
    public static function isUsed(array $counts): self
    {
        $list = implode(', ', array_map(
            static fn (string $title, int $count): string => "{$title}: {$count}",
            array_keys($counts),
            $counts,
        ));

        return new self("Запись используется ({$list}). Пока эти данные есть, удалить её нельзя.");
    }

    public static function isBasePlan(): self
    {
        return new self('Это базовый тариф. Его условия действуют для всех, кому тариф не назначен, поэтому удалить его нельзя.');
    }

    public static function isSystem(string $name): self
    {
        return new self("«{$name}» — системная запись, на её имени держатся права доступа. Удалить её нельзя.");
    }
}
