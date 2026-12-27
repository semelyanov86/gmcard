<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Sitemap\GenerateSitemapAction;
use Illuminate\Console\Command;

final class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Write public/sitemap.xml with the public pages, active promos and their categories';

    public function handle(): int
    {
        $count = GenerateSitemapAction::run(public_path('sitemap.xml'));

        $this->info("Адресов в карте сайта: {$count}");

        if ($count === GenerateSitemapAction::MAX_URLS) {
            $this->warn('Достигнут предел одного файла, самые старые акции могли не войти в карту.');
        }

        return self::SUCCESS;
    }
}
