<?php

namespace App\Patterns\Proxy;

use App\Patterns\Singleton\Database;
use PDO;

/**
 * PROXY PATTERN (real subject)
 *
 * Does the actual chat persistence / room lookup for a live consultation.
 * Deliberately has no idea an access check exists — that's the proxy's job.
 */
class RealConsultationService implements ConsultationServiceInterface
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    public function sendMessage(int $consultationId, int $requestingUserId, string $body): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (consultation_id, sender_id, body) VALUES (?, ?, ?)'
        );
        $stmt->execute([$consultationId, $requestingUserId, $body]);

        $this->pdo->prepare(
            "UPDATE consultations SET status = 'active', started_at = COALESCE(started_at, NOW()) WHERE id = ?"
        )->execute([$consultationId]);
    }

    public function fetchMessages(int $consultationId, int $requestingUserId, int $sinceId = 0): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, sender_id, body, sent_at FROM messages WHERE consultation_id = ? AND id > ? ORDER BY id ASC'
        );
        $stmt->execute([$consultationId, $sinceId]);
        return $stmt->fetchAll();
    }

    public function getRoomId(int $consultationId, int $requestingUserId): string
    {
        $stmt = $this->pdo->prepare('SELECT room_id FROM consultations WHERE id = ?');
        $stmt->execute([$consultationId]);
        return (string) $stmt->fetchColumn();
    }
}
