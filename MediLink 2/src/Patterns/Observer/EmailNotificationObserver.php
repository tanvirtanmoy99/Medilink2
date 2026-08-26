<?php

namespace App\Patterns\Observer;

use App\Patterns\Decorator\NotificationInterface;
use App\Patterns\Singleton\Database;

/**
 * Simulated email channel — no SMTP configured for this demo, so it logs
 * what would have been sent to storage/logs/emails.log instead.
 */
class EmailNotificationObserver implements NotificationObserverInterface
{
    public function handle(NotificationInterface $notification): void
    {
        $pdo = Database::getInstance()->pdo();
        $stmt = $pdo->prepare('SELECT email FROM users WHERE id = ?');
        $stmt->execute([$notification->getUserId()]);
        $email = $stmt->fetchColumn() ?: 'unknown@medilink.com';

        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $line = sprintf(
            "[%s] To: %s | Subject: %s | Body: %s\n",
            date('Y-m-d H:i:s'),
            $email,
            $notification->getTitle(),
            $notification->getMessage()
        );
        file_put_contents($dir . '/emails.log', $line, FILE_APPEND);
    }
}
