<?php

namespace App\Patterns\Observer;

use App\Patterns\Decorator\NotificationInterface;
use App\Patterns\Singleton\Database;

/** Persists the notification so it shows up in the user's in-app bell/feed. */
class InAppNotificationObserver implements NotificationObserverInterface
{
    public function handle(NotificationInterface $notification): void
    {
        $pdo = Database::getInstance()->pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $notification->getUserId(),
            $notification->getType(),
            $notification->getTitle(),
            $notification->getMessage(),
        ]);
    }
}
