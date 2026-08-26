<?php

namespace App\Patterns\Decorator;

/** Flags a notification as urgent — e.g. a doctor verification rejection. */
class UrgentNotificationDecorator extends NotificationDecorator
{
    public function getTitle(): string
    {
        return '🚨 URGENT: ' . $this->inner->getTitle();
    }

    public function getMessage(): string
    {
        return '[Action required] ' . $this->inner->getMessage();
    }
}
