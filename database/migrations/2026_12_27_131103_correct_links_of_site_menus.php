<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * A row is changed only while it is as the seeder has made it: an administrator could have corrected the others.
     *
     * @var list<array{type: string, label: string, url: string, new: array<string, bool|string>}>
     */
    private const array CHANGES = [
        ['type' => 'navbar', 'label' => 'Кэшбэк', 'url' => '/#popular', 'new' => ['url' => '/?promo_type=cashback']],
        ['type' => 'navbar', 'label' => 'GM', 'url' => '/help/about-gm1lp', 'new' => ['label' => 'О GM']],
        ['type' => 'navbar', 'label' => '₽', 'url' => '/help/about-discounts-service', 'new' => ['label' => 'О скидках']],
        ['type' => 'promo_sidebar', 'label' => 'Мои акции', 'url' => '/profile', 'new' => ['url' => '/profile?tab=active']],
        ['type' => 'promo_sidebar', 'label' => 'Мои черновики', 'url' => '/profile', 'new' => ['url' => '/profile?tab=drafts']],
        // There are no pages for these two.
        ['type' => 'promo_sidebar', 'label' => 'Мои акции с купонами', 'url' => '/profile', 'new' => ['is_active' => false]],
        ['type' => 'promo_sidebar', 'label' => 'Мои купоны', 'url' => '/profile', 'new' => ['is_active' => false]],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::CHANGES as ['type' => $type, 'label' => $label, 'url' => $url, 'new' => $new]) {
            DB::table('menus')->where(['type' => $type, 'label' => $label, 'url' => $url])->update($new);
        }
    }

    /**
     * The previous code opens the same pages by the corrected links, so there is nothing to restore.
     */
    public function down(): void {}
};
