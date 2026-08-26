<?php

namespace App\Patterns\Observer;

use App\Patterns\Decorator\NotificationInterface;

/**
 * OBSERVER PATTERN (subject)
 *
 * Events like "appointment booked", "prescription created", or "doctor
 * verified" all funnel through here. Services attach whichever channels
 * matter (see Services/NotificationService) and call notify() once —
 * every attached observer decides independently whether/how to act.
 */
class NotificationSubject
{
    /** @var NotificationObserverInterface[] */
    private array $observers = [];

    public function attach(NotificationObserverInterface $observer): void
    {
        $this->observers[] = $observer;
    }

    public function notify(NotificationInterface $notification): void
    {
        foreach ($this->observers as $observer) {
            $observer->handle($notification);
        }
    }
}
