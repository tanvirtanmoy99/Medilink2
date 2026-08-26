<?php

namespace App\Services;

use App\Patterns\Decorator\BaseNotification;
use App\Patterns\Decorator\LoggingNotificationDecorator;
use App\Patterns\Decorator\NotificationInterface;
use App\Patterns\Decorator\TimestampedNotificationDecorator;
use App\Patterns\Decorator\UrgentNotificationDecorator;
use App\Patterns\Observer\EmailNotificationObserver;
use App\Patterns\Observer\InAppNotificationObserver;
use App\Patterns\Observer\NotificationSubject;
use App\Patterns\Observer\SmsNotificationObserver;

/**
 * Wires the Observer subject with its channels and applies Decorator
 * layers before dispatch. This is the one place both patterns meet:
 * Decorator controls *what the message looks like*, Observer controls
 * *who gets told and how*.
 */
class NotificationService
{
    private NotificationSubject $subject;

    public function __construct()
    {
        $this->subject = new NotificationSubject();
        $this->subject->attach(new InAppNotificationObserver());
        $this->subject->attach(new EmailNotificationObserver());
        $this->subject->attach(new SmsNotificationObserver());
    }

    /**
     * @param bool $urgent Wrap with the Urgent decorator (e.g. rejections, cancellations).
     * @param bool $logAudit Wrap with the Logging decorator (writes an audit-trail line).
     */
    public function send(
        int $userId,
        string $type,
        string $title,
        string $message,
        bool $urgent = false,
        bool $logAudit = true
    ): void {
        $notification = new BaseNotification($userId, $type, $title, $message);

        $notification = $this->decorate($notification, $urgent, $logAudit);

        $this->subject->notify($notification);
    }

    private function decorate(NotificationInterface $notification, bool $urgent, bool $logAudit): NotificationInterface
    {
        $notification = new TimestampedNotificationDecorator($notification);

        if ($urgent) {
            $notification = new UrgentNotificationDecorator($notification);
        }

        if ($logAudit) {
            $notification = new LoggingNotificationDecorator($notification);
        }

        return $notification;
    }
}
