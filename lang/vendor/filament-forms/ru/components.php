<?php

declare(strict_types=1);

/**
 * Only the texts that the package does not have in Russian, and the ones changed on purpose.
 */
return [
    'builder' => [
        'reordering' => [
            'item' => 'Блок',
            'position' => ':label: место :position из :count',
            'moved' => ':label: место :position из :count',
        ],
        'block_picker' => [
            'no_search_results_message' => 'Подходящих блоков нет.',
            'search_prompt' => 'Поиск блоков',
        ],
    ],
    'checkbox_list' => [
        'required_description' => 'Отметьте хотя бы один вариант.',
    ],
    'color_picker' => [
        'panel_label' => 'Выбор цвета',
    ],
    'date_time_picker' => [
        'month_select' => [
            'label' => 'Месяц',
        ],
        'year_input' => [
            'label' => 'Год',
        ],
        'hour_input' => [
            'label' => 'Часы',
        ],
        'minute_input' => [
            'label' => 'Минуты',
        ],
        'second_input' => [
            'label' => 'Секунды',
        ],
    ],
    'file_upload' => [
        'placeholder' => 'Файлов нет',
        'actions' => [
            'download' => [
                'label' => 'Скачать',
            ],
            'open' => [
                'label' => 'Открыть в новой вкладке',
            ],
        ],
        'editor' => [
            'label' => 'Редактор изображения',
        ],
    ],
    'key_value' => [
        'actions' => [
            'move_down' => [
                'label' => 'Переместить ниже',
            ],
            'move_up' => [
                'label' => 'Переместить выше',
            ],
        ],
        'columns' => [
            'actions' => [
                'label' => 'Действия',
            ],
            'reorder' => [
                'label' => 'Порядок',
            ],
        ],
        'reordering' => [
            'row' => 'Строка',
            'position' => ':label: место :position из :count',
            'moved' => ':label: место :position из :count',
        ],
    ],
    'repeater' => [
        'reordering' => [
            'item' => 'Элемент',
            'position' => ':label: место :position из :count',
            'moved' => ':label: место :position из :count',
        ],
        'columns' => [
            'actions' => [
                'label' => 'Действия',
            ],
            'reorder' => [
                'label' => 'Порядок',
            ],
        ],
    ],
    'rich_editor' => [
        'actions' => [
            'close_panel' => [
                'label' => 'Закрыть панель',
            ],
        ],
        'custom_blocks' => [
            'actions' => [
                'delete' => [
                    'label' => 'Удалить блок',
                ],
                'edit' => [
                    'label' => 'Изменить блок',
                ],
            ],
            'no_search_results_message' => 'Подходящих блоков нет.',
            'search_label' => 'Поиск блоков',
            'search_prompt' => 'Поиск блоков',
        ],
        'toolbar' => [
            'label' => 'Панель редактора',
        ],
    ],
    'select' => [
        'actions' => [
            'clear' => [
                'label' => 'Очистить выбор',
            ],
            'remove_option' => [
                'label' => 'Убрать «:label»',
            ],
        ],
        'error_message' => 'Не удалось загрузить варианты. Попробуйте ещё раз.',
        'required_description' => 'Выберите вариант.',
        'search_label' => 'Поиск',
    ],
    'tags_input' => [
        'tag_added' => 'Добавлено: :tag',
        'tag_removed' => 'Удалено: :tag',
    ],
    'toggle_buttons' => [
        'required_description' => 'Выберите хотя бы один вариант.',
    ],
];
