<?php

declare(strict_types=1);

return [
    /** The form of a new promo offers it as a sample. */
    'description_example' => <<<'HTML'
        <p>✨ «-30% на всё от Desigual» ✨</p>
        <p>Приготовьтесь к яркому обновлению гардероба! Бренд Desigual дарит вам уникальную возможность приобрести любую вещь из своего ассортимента со скидкой 30%.</p>
        <p>🗓️ Срок действия акции: Предложение действует с [Укажите дату начала акции] по [Укажите последний день текущего месяца]. Успейте воспользоваться!</p>
        <p>🛍️ Что входит в акцию: Скидка 30% распространяется на абсолютно все товары в каталоге Desigual:</p>
        <p>Одежда: платья, юбки, брюки, джинсы, куртки, пальто, футболки, рубашки, свитера и многое другое для мужчин и женщин.</p>
        <p>Обувь: кроссовки, ботинки, сапоги, туфли, сандалии.</p>
        <p>Аксессуары: сумки, рюкзаки, шарфы, головные уборы, украшения, ремни.</p>
        <p>И другие категории товаров бренда Desigual.</p>
        <p>📍 Где действует акция:</p>
        <p>Онлайн: на официальном сайте Desigual [укажите ссылку на сайт, если применимо].</p>
        <p>Оффлайн: во всех фирменных магазинах Desigual, расположенных в [укажите города или регионы, где действует акция, например: "Москве и Санкт-Петербурге"].</p>
        <p>⚠️ Важные условия:</p>
        <p>Скидка 30% применяется автоматически при оформлении заказа или на кассе.</p>
        <p>Акция не суммируется с другими скидками, специальными предложениями и промокодами.</p>
        <p>Количество товаров ограничено.</p>
        <p>Возврат и обмен товаров осуществляется согласно стандартным правилам магазина.</p>
        <p>Организатор акции оставляет за собой право изменить условия или досрочно завершить акцию.</p>
        <p>Не упустите шанс добавить красок в свою жизнь с Desigual! 💖</p>
        HTML,

    'weekdays' => [
        ['id' => 'md', 'label' => 'пн'],
        ['id' => 'tu', 'label' => 'вт'],
        ['id' => 'wd', 'label' => 'ср'],
        ['id' => 'th', 'label' => 'чт'],
        ['id' => 'fr', 'label' => 'пт'],
        ['id' => 'su', 'label' => 'сб'],
        ['id' => 'sn', 'label' => 'вс'],
    ],

    'social_networks' => [
        ['id' => 'web', 'name' => 'Веб-сайт', 'icon' => '/images/png/constructor/socialWeb.png', 'placeholder' => 'Веб-сайт'],
        ['id' => 'email', 'name' => 'Электронная почта', 'icon' => '/images/png/constructor/socialemail.png', 'placeholder' => 'Электронная почта'],
        ['id' => 'vk', 'name' => 'Вконтакте', 'icon' => '/images/png/constructor/socialVk.png', 'placeholder' => 'Вконтакте'],
        ['id' => 'ins', 'name' => 'Instagram', 'icon' => '/images/png/constructor/socialIns.png', 'placeholder' => 'Instagram'],
        ['id' => 'you', 'name' => 'YouTube', 'icon' => '/images/png/constructor/socialYou.png', 'placeholder' => 'YouTube'],
        ['id' => 'lin', 'name' => 'Linkedin', 'icon' => '/images/png/constructor/socialLinkedin.png', 'placeholder' => 'Linkedin'],
        ['id' => 'ok', 'name' => 'Одноклассники', 'icon' => '/images/png/constructor/socialOk.png', 'placeholder' => 'Одноклассники'],
        ['id' => 'tel', 'name' => 'Telegram', 'icon' => '/images/png/constructor/socialTelegram.png', 'placeholder' => 'Telegram'],
        ['id' => 'wha', 'name' => 'WhatsApp', 'icon' => '/images/png/constructor/socialWha.png', 'placeholder' => 'WhatsApp'],
        ['id' => 'vib', 'name' => 'Viber', 'icon' => '/images/png/constructor/socialViber.png', 'placeholder' => 'Viber'],
    ],
];
