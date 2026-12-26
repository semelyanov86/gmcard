<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Yandex\YandexExtendSocialite;

/**
 * Must not extend the provider of the framework: the application registers that one itself, and each copy of it
 * subscribes the confirmation of the email to Registered, so a new user would get two letters.
 */
class EventServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(SocialiteWasCalled::class, YandexExtendSocialite::class . '@handle');
    }
}
