<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Promo\RaisePromosAction;
use Illuminate\Console\Command;

final class PromoRaise extends Command
{
    protected $signature = 'promo:raise';

    protected $description = 'Put the promos with the automatic raise to the top of the lists when their time comes';

    public function handle(): int
    {
        $this->info('Поднято акций: ' . RaisePromosAction::run());

        return self::SUCCESS;
    }
}
