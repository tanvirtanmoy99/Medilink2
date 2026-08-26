<?php

namespace App\Patterns\Decorator;

/**
 * DECORATOR PATTERN (component interface)
 *
 * Both the plain BaseNotification and every decorator that wraps it expose
 * this same interface, so a NotificationObserver (see Patterns/Observer)
 * never needs to know whether it's holding a decorated instance or not.
 */
interface NotificationInterface
{
    public function getUserId(): int;

    public function getType(): string;

    public function getTitle(): string;

    public function getMessage(): string;
}
