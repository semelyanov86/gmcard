<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MakeFilamentUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_of_the_panel_creates_a_user_with_the_password(): void
    {
        $exitCode = Artisan::call('make:filament-user', [
            '--name' => 'Анна',
            '--email' => 'anna@example.com',
            '--password' => 'Str0ng-passw0rd!',
            '--panel' => 'admin',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $user = User::query()->where('email', 'anna@example.com')->sole();
        $this->assertSame('Анна', $user->name);
        $this->assertTrue(Hash::check('Str0ng-passw0rd!', $user->password));
    }
}
