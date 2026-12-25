<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\User\SendUserToVtigerAction;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendUserToVtigerJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected int $userId
    ) {}

    public function handle(): void
    {
        $user = User::find($this->userId);

        if ($user) {
            SendUserToVtigerAction::run($user);
        }
    }
}
