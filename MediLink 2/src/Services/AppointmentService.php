<?php

namespace App\Services;

use App\Patterns\Singleton\Database;
use PDO;

class AppointmentService
{
    private PDO $pdo;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
        $this->notifications = new NotificationService();
    }

    public function listForPatient(int $patientId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.name AS doctor_name, s.name AS specialty_name, c.id AS consultation_id
             FROM appointments a
             JOIN users u ON u.id = a.doctor_id
             JOIN doctors d ON d.user_id = a.doctor_id
             JOIN specialties s ON s.id = d.specialty_id
             LEFT JOIN consultations c ON c.appointment_id = a.id
             WHERE a.patient_id = ?
             ORDER BY a.scheduled_at DESC"
        );
        $stmt->execute([$patientId]);
        return $stmt->fetchAll();
    }

    public function listForDoctor(int $doctorId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.name AS patient_name, c.id AS consultation_id
             FROM appointments a
             JOIN users u ON u.id = a.patient_id
             LEFT JOIN consultations c ON c.appointment_id = a.id
             WHERE a.doctor_id = ?
             ORDER BY a.scheduled_at DESC"
        );
        $stmt->execute([$doctorId]);
        return $stmt->fetchAll();
    }

    public function listAll(): array
    {
        $stmt = $this->pdo->query(
            "SELECT a.*, up.name AS patient_name, ud.name AS doctor_name
             FROM appointments a
             JOIN users up ON up.id = a.patient_id
             JOIN users ud ON ud.id = a.doctor_id
             ORDER BY a.scheduled_at DESC"
        );
        return $stmt->fetchAll();
    }

    public function find(int $appointmentId): array|false
    {
        $stmt = $this->pdo->prepare('SELECT * FROM appointments WHERE id = ?');
        $stmt->execute([$appointmentId]);
        return $stmt->fetch();
    }

    public function markCompleted(int $appointmentId, int $doctorId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE appointments SET status = 'completed' WHERE id = ? AND doctor_id = ? AND status = 'confirmed'"
        );
        $stmt->execute([$appointmentId, $doctorId]);
        if ($stmt->rowCount() > 0) {
            $this->pdo->prepare("UPDATE consultations SET status = 'ended', ended_at = NOW() WHERE appointment_id = ?")
                ->execute([$appointmentId]);
            return true;
        }
        return false;
    }

    public function cancel(int $appointmentId, int $actorUserId): bool
    {
        $appt = $this->find($appointmentId);
        if (!$appt) {
            return false;
        }
        if (!in_array($actorUserId, [(int) $appt['patient_id'], (int) $appt['doctor_id']], true)) {
            return false;
        }
        if (!in_array($appt['status'], ['pending_payment', 'confirmed'], true)) {
            return false;
        }

        $this->pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$appointmentId]);

        $otherPartyId = $actorUserId === (int) $appt['patient_id'] ? (int) $appt['doctor_id'] : (int) $appt['patient_id'];
        $this->notifications->send(
            $otherPartyId,
            'appointment_cancelled',
            'Appointment cancelled',
            "The appointment scheduled for {$appt['scheduled_at']} has been cancelled.",
            urgent: true
        );

        return true;
    }
}
