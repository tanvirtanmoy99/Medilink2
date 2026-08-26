<?php

namespace App\Patterns\Observer;

use App\Patterns\Decorator\NotificationInterface;
use App\Patterns\Singleton\Database;

/**
 * Simulated SMS channel — logs what would have been sent to
 * storage/logs/sms.log instead of calling a real telecom gateway.
 */
class SmsNotificationObserver implements NotificationObserverInterface
{
    public function handle(NotificationInterface $notification): void
    {
        $pdo = Database::getInstance()->pdo();
        $stmt = $pdo->prepare('SELECT phone FROM users WHERE id = ?');
        $stmt->execute([$notification->getUserId()]);
        $phone = $stmt->fetchColumn() ?: 'unknown';

        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $line = sprintf(
            "[%s] To: %s | %s: %s\n",
            date('Y-m-d H:i:s'),
            $phone,
            $notification->getTitle(),
            $notification->getMessage()
        );
        file_put_contents($dir . '/sms.log', $line, FILE_APPEND);
    }
}
