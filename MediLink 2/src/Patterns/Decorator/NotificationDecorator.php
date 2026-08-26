<?php

namespace App\Patterns\Decorator;

/**
 * DECORATOR PATTERN (base decorator)
 *
 * Wraps any NotificationInterface (a plain BaseNotification, or another
 * decorator) and delegates by default, letting each concrete decorator
 * below override only the piece it changes. This is what lets
 * NotificationService stack decorators — e.g.
 * new TimestampedNotificationDecorator(new UrgentNotificationDecorator($base))
 * — without them knowing about each other.
 */
abstract class NotificationDecorator implements NotificationInterface
{
    public function __construct(protected readonly NotificationInterface $inner)
    {
    }

    public function getUserId(): int
    {
        return $this->inner->getUserId();
    }

    public function getType(): string
    {
        return $this->inner->getType();
    }

    public function getTitle(): string
    {
        return $this->inner->getTitle();
    }

    public function getMessage(): string
    {
        return $this->inner->getMessage();
    }
}
