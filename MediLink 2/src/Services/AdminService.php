<?php

namespace App\Services;

use App\Patterns\Singleton\Database;
use PDO;

class AdminService
{
    private PDO $pdo;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
        $this->notifications = new NotificationService();
    }

    public function stats(): array
    {
        return [
            'patients' => (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn(),
            'doctors' => (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'")->fetchColumn(),
            'pending_verifications' => (int) $this->pdo->query("SELECT COUNT(*) FROM doctors WHERE verification_status = 'pending'")->fetchColumn(),
            'appointments' => (int) $this->pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn(),
            'revenue' => (float) $this->pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'success'")->fetchColumn(),
        ];
    }

    public function listUsers(?string $role = null): array
    {
        if ($role) {
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE role = ? ORDER BY created_at DESC');
            $stmt->execute([$role]);
        } else {
            $stmt = $this->pdo->query('SELECT * FROM users ORDER BY created_at DESC');
        }
        return $stmt->fetchAll();
    }

    public function setUserStatus(int $userId, string $status, int $adminId): void
    {
        $this->pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $userId]);
        $this->log($adminId, 'user_status_change', "user #{$userId} set to {$status}");
    }

    public function pendingVerifications(): array
    {
        $stmt = $this->pdo->query(
            "SELECT dv.id AS verification_id, dv.submitted_at, u.name, u.email, u.phone,
                    d.license_no, d.bio, s.name AS specialty_name, d.user_id AS doctor_id
             FROM doctor_verifications dv
             JOIN doctors d ON d.user_id = dv.doctor_id
             JOIN users u ON u.id = d.user_id
             JOIN specialties s ON s.id = d.specialty_id
             WHERE dv.status = 'pending'
             ORDER BY dv.submitted_at ASC"
        );
        return $stmt->fetchAll();
    }

    public function approveDoctor(int $doctorId, int $adminId): void
    {
        $this->pdo->prepare("UPDATE doctors SET verification_status = 'approved' WHERE user_id = ?")->execute([$doctorId]);
        $this->pdo->prepare(
            "UPDATE doctor_verifications SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE doctor_id = ? AND status = 'pending'"
        )->execute([$adminId, $doctorId]);

        $this->notifications->send(
            $doctorId,
            'verification_approved',
            'Verification approved',
            'Congratulations — your MediLink doctor account has been verified. Patients can now book you.'
        );
        $this->log($adminId, 'doctor_approved', "doctor #{$doctorId} approved");
    }

    public function rejectDoctor(int $doctorId, int $adminId, string $reason): void
    {
        $this->pdo->prepare("UPDATE doctors SET verification_status = 'rejected' WHERE user_id = ?")->execute([$doctorId]);
        $this->pdo->prepare(
            "UPDATE doctor_verifications SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW() WHERE doctor_id = ? AND status = 'pending'"
        )->execute([$adminId, $doctorId]);

        $this->notifications->send(
            $doctorId,
            'verification_rejected',
            'Verification rejected',
            "Your doctor verification was rejected: {$reason}",
            urgent: true
        );
        $this->log($adminId, 'doctor_rejected', "doctor #{$doctorId} rejected: {$reason}");
    }

    public function listPayments(): array
    {
        $stmt = $this->pdo->query(
            "SELECT p.*, u.name AS patient_name, ud.name AS doctor_name
             FROM payments p
             JOIN appointments a ON a.id = p.appointment_id
             JOIN users u ON u.id = p.patient_id
             JOIN users ud ON ud.id = a.doctor_id
             ORDER BY p.id DESC"
        );
        return $stmt->fetchAll();
    }

    private function log(int $actorId, string $action, string $details): void
    {
        $this->pdo->prepare('INSERT INTO audit_logs (actor_id, action, details) VALUES (?, ?, ?)')
            ->execute([$actorId, $action, $details]);
    }
}
