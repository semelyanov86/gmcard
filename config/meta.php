<?php

declare(strict_types=1);

return [
    /** Titles and descriptions of the pages by the names of their routes, see App\Data\PageMetaData. */
    'pages' => [
        'main' => [
            'title' => 'Акции, скидки и купоны вашего города',
            'description' => 'Действующие акции магазинов, кафе и сервисов: скидки, купоны, кэшбэк и подарки. Выберите город и категорию или найдите акцию по названию.',
        ],
        'user.landing' => [
            'title' => 'Кэшбэк и скидки для покупателей',
            'description' => 'Зарегистрируйтесь в GM, покупайте в любимых магазинах как обычно и получайте кэшбэк, бесплатные купоны и промокоды.',
        ],
        'tarif.plans' => [
            'title' => 'Тарифы для бизнеса',
            'description' => 'Сравните тарифы Free, Pro и Expert: сколько акций можно запускать бесплатно, сколько стоит акция сверх лимита и место в баннере.',
        ],
        'help' => [
            'title' => 'Справка',
            'description' => 'Как устроены сервисы GM: правила сообщества, пользовательское соглашение и ответы о скидках, конкурсах и заданиях.',
        ],
        'login' => ['title' => 'Вход', 'description' => 'Войдите в GM, чтобы запускать акции и следить за ними в личном кабинете.'],
        'register' => ['title' => 'Регистрация', 'description' => 'Создайте аккаунт GM: один вход для всех сервисов, первая акция бесплатно.'],
        'password.request' => ['title' => 'Восстановление пароля'],
        'password.reset' => ['title' => 'Новый пароль'],
        'password.confirm' => ['title' => 'Подтверждение пароля'],
        'two-factor.login' => ['title' => 'Код для входа'],
        'verification.notice' => ['title' => 'Подтверждение почты'],
        'promos.create' => ['title' => 'Новая акция'],
        'promos.edit' => ['title' => 'Редактирование акции'],
        'profile.edit' => ['title' => 'Настройки профиля'],
        'password.edit' => ['title' => 'Смена пароля'],
        'two-factor.settings' => ['title' => 'Двухфакторная аутентификация'],
        'appearance' => ['title' => 'Оформление'],
    ],

    'business' => [
        'title' => 'GM CARD для бизнеса: Привлекайте клиентов скидками и бонусами | Партнерская программа',
        'description' => 'Подключите свой бизнес, ИП или самозанятость к GM Card. Получите новых клиентов, увеличьте средний чек и лояльность с помощью нашей программы скидок и бонусов.',
        'canonical' => 'https://gmcard.ru/',
        'keywords' => 'акции',
        'og' => [
            'title' => 'GM CARD для бизнеса: Привлекайте клиентов скидками и бонусами | Партнерская программа',
            'description' => 'Подключите свой бизнес, ИП или самозанятость к GM Card. Получите новых клиентов, увеличьте средний чек и лояльность с помощью нашей программы скидок и бонусов.',
            'image' => 'https://gmcard.ru/images/png/og-business.jpg',
            'type' => 'website',
        ],
        'twitter' => [
            'card' => 'summary_large_image',
            'title' => 'GM CARD для бизнеса: Привлекайте клиентов скидками и бонусами | Партнерская программа',
            'description' => 'Подключите свой бизнес, ИП или самозанятость к GM Card. Получите новых клиентов, увеличьте средний чек и лояльность с помощью нашей программы скидок и бонусов.',
            'image' => 'https://gmcard.ru/images/png/twitter-card.jpg',
            'site' => '@gmcard',
        ],
        'schema' => [
            'organization' => [
                '@type' => 'Organization',
                'name' => 'GM CARD',
                'url' => 'https://gmcard.ru/',
                'logo' => 'https://gmcard.ru/images/png/gm-logo.png',
                'description' => 'Платформа для подключения бизнеса к программе скидок и бонусов',
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer service',
                    'email' => 'support@gmcard.ru',
                ],
            ],
            'website' => [
                '@type' => 'WebSite',
                'name' => 'GM CARD для бизнеса',
                'url' => 'https://gmcard.ru/',
                'description' => 'Подключите свой бизнес, ИП или самозанятость к GM Card. Получите новых клиентов, увеличьте средний чек и лояльность с помощью нашей программы скидок и бонусов.',
            ],
        ],
    ],
];
