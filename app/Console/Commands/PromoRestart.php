<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Promo\RestartPromosAction;
use Illuminate\Console\Command;

final class PromoRestart extends Command
{
    protected $signature = 'promo:restart';

    protected $description = 'Start a new free term of the completed promos with the automatic restart';

    public function handle(): int
    {
        $this->info('Перезапущено акций: ' . RestartPromosAction::run());

        return self::SUCCESS;
    }
}
