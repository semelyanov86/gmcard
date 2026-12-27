<?php

declare(strict_types=1);

namespace Tests;

use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;

/**
 * The texts below the title of the notifications, which assertNotified() of Filament does not compare on their own.
 */
trait ReadsPanelNotifications
{
    private function assertNotificationSays(string $text): void
    {
        resolve(NotificationMailbox::class)->flush();
        $component = new Notifications();
        $component->mount();
        $component->pullNotifications();
        $bodies = [];

        foreach ($component->notifications as $notification) {
            assert($notification instanceof Notification);
            $bodies[] = (string) $notification->getBody();
        }

        $this->assertStringContainsString($text, implode("\n", $bodies));
    }
}
