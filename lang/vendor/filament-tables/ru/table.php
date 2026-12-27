<?php

declare(strict_types=1);

/**
 * Only the texts that the package does not have in Russian, and the ones changed on purpose.
 */
return [
    'column_manager' => [
        'position' => 'Место :position из :count.',
        'position_in_group' => 'Место :position из :count в группе «:group».',
        'reordered' => '«:column»: место :position из :count.',
        'reordered_deferred' => '«:column»: место :position из :count. Примените столбцы, чтобы сохранить порядок.',
        'reordered_in_group' => '«:column»: место :position из :count в группе «:group».',
        'reordered_in_group_deferred' => '«:column»: место :position из :count в группе «:group». Примените столбцы, чтобы сохранить порядок.',
        'actions' => [
            'move_up' => [
                'label' => 'Поднять «:column»',
            ],
            'move_down' => [
                'label' => 'Опустить «:column»',
            ],
            'reorder' => [
                'label' => 'Изменить порядок столбца',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Сохраняем...',
            'saved' => 'Сохранено.',
            'failure' => 'Не удалось подтвердить сохранение. Обновите страницу и попробуйте ещё раз.',
            'unavailable' => 'Эту запись больше нельзя изменить.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Да',
                'false' => 'Нет',
            ],
        ],
    ],
    'actions' => [
        'reorder_record' => [
            'label' => 'Переместить запись :key',
        ],
        'move_record_up' => [
            'label' => 'Поднять: :label',
        ],
        'move_record_down' => [
            'label' => 'Опустить: :label',
        ],
        'toggle_record_content' => [
            'label' => 'Развернуть или свернуть запись :key',
        ],
    ],
    'loading' => 'Загрузка...',
    'reordering' => [
        'position' => ':label: место :position из :count.',
        'moved' => ':label: место :position из :count.',
    ],
    'result_count' => ':count результат|:count результата|:count результатов',
    'empty' => [
        'heading' => 'Записей нет',
        'description' => 'Здесь появится первая запись, когда вы её создадите.',
    ],
    'summary' => [
        'subheadings' => [
            'all' => 'Все записи',
        ],
    ],
];
