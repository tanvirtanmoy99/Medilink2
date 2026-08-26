<?php

namespace App\Patterns\Observer;

use App\Patterns\Decorator\NotificationInterface;

/**
 * OBSERVER PATTERN
 *
 * Each concrete observer is a delivery channel (in-app, email, SMS).
 * NotificationSubject knows nothing about *how* a channel delivers —
 * it just calls handle() on everyone subscribed.
 */
interface NotificationObserverInterface
{
    public function handle(NotificationInterface $notification): void;
}
