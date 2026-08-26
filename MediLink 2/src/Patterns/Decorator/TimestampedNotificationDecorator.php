<?php

namespace App\Patterns\Decorator;

/** Appends a human-readable timestamp to the notification body. */
class TimestampedNotificationDecorator extends NotificationDecorator
{
    public function getMessage(): string
    {
        return $this->inner->getMessage() . ' (at ' . date('Y-m-d H:i') . ')';
    }
}
