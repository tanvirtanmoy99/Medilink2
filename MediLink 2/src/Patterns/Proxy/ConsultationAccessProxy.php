<?php

namespace App\Patterns\Proxy;

use App\Patterns\Singleton\Database;
use PDO;
use RuntimeException;

/**
 * PROXY PATTERN (protection proxy)
 *
 * A patient and doctor can only chat/video-consult once the appointment
 * they share is actually confirmed (paid) — not while it's still
 * pending_payment, not if the requester wasn't part of that appointment
 * at all. Every entry point into a consultation (ajax/chat.php,
 * ajax/signaling.php) goes through this proxy instead of
 * RealConsultationService directly, so that rule can never be
 * accidentally bypassed by a new caller.
 */
class ConsultationAccessProxy implements ConsultationServiceInterface
{
    private PDO $pdo;
    private RealConsultationService $real;

    public function __construct(?RealConsultationService $real = null)
    {
        $this->pdo = Database::getInstance()->pdo();
        $this->real = $real ?? new RealConsultationService();
    }

    public function sendMessage(int $consultationId, int $requestingUserId, string $body): void
    {
        $this->assertAccess($consultationId, $requestingUserId);
        $this->real->sendMessage($consultationId, $requestingUserId, $body);
    }

    public function fetchMessages(int $consultationId, int $requestingUserId, int $sinceId = 0): array
    {
        $this->assertAccess($consultationId, $requestingUserId);
        return $this->real->fetchMessages($consultationId, $requestingUserId, $sinceId);
    }

    public function getRoomId(int $consultationId, int $requestingUserId): string
    {
        $this->assertAccess($consultationId, $requestingUserId);
        return $this->real->getRoomId($consultationId, $requestingUserId);
    }

    private function assertAccess(int $consultationId, int $requestingUserId): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.status, a.patient_id, a.doctor_id
             FROM consultations c
             JOIN appointments a ON a.id = c.appointment_id
             WHERE c.id = ?'
        );
        $stmt->execute([$consultationId]);
        $appt = $stmt->fetch();

        if (!$appt) {
            throw new RuntimeException('Consultation not found.');
        }

        $isParticipant = $requestingUserId === (int) $appt['patient_id']
            || $requestingUserId === (int) $appt['doctor_id'];

        if (!$isParticipant) {
            throw new RuntimeException('You are not part of this consultation.');
        }

        if (!in_array($appt['status'], ['confirmed', 'completed'], true)) {
            throw new RuntimeException('This consultation is not available until the appointment is confirmed and paid.');
        }
    }
}
