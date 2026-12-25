<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class UserHasRelatedDataException extends RuntimeException
{
    /**
     * @param  non-empty-array<string, int>  $counts  Number of records by the title of the data
     */
    public function __construct(array $counts)
    {
        $list = implode(', ', array_map(
            static fn (string $title, int $count): string => "{$title}: {$count}",
            array_keys($counts),
            $counts,
        ));

        parent::__construct("У пользователя есть связанные данные ({$list}). Пока они есть, удалить его нельзя.");
    }
}
