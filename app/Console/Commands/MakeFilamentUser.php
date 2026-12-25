<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Filament\Commands\MakeUserCommand;
use Illuminate\Support\Arr;
use Override;

/**
 * The command of Filament passes the password together with the entered fields, and the model does not accept it so.
 */
final class MakeFilamentUser extends MakeUserCommand
{
    #[Override]
    protected function createUser(): User
    {
        $data = $this->getUserData();
        $user = new User(Arr::except($data, 'password'));
        $user->forceFill(Arr::only($data, 'password'))->save();

        return $user;
    }
}
