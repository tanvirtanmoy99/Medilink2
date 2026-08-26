<?php

namespace App\Patterns\Decorator;

/**
 * Adds a side effect (an audit-trail log line) without changing the
 * content itself — proof the decorator can add behaviour, not just alter
 * text, while still satisfying NotificationInterface.
 */
class LoggingNotificationDecorator extends NotificationDecorator
{
    public function __construct(NotificationInterface $inner)
    {
        parent::__construct($inner);
        // Logged once here, when this layer is applied — NOT in getMessage(),
        // which NotificationSubject::notify() calls once per observer and
        // would otherwise write one audit line per delivery channel.
        $this->log();
    }

    private function log(): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $line = sprintf(
            "[%s] user=%d type=%s title=%s\n",
            date('Y-m-d H:i:s'),
            $this->inner->getUserId(),
            $this->inner->getType(),
            $this->inner->getTitle()
        );
        file_put_contents($dir . '/notifications.log', $line, FILE_APPEND);
    }
}
