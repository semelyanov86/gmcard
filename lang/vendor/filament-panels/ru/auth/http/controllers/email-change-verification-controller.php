<?php

declare(strict_types=1);

/**
 * Only the texts that the package does not have in Russian, and the ones changed on purpose.
 */
return [
    'notifications' => [
        'rejected' => [
            'title' => 'Не удалось изменить email',
            'body' => 'Смена адреса не завершена. Попробуйте изменить email ещё раз.',
        ],
        'unavailable' => [
            'title' => 'Этот email уже занят.',
            'body' => 'Пока вы не открыли ссылку из письма, адрес занял другой аккаунт.',
        ],
    ],
];
