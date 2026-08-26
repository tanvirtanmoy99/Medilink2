<?php

namespace App\Services;

use App\Patterns\Singleton\Database;
use PDO;

class DoctorService
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    public function listSpecialties(): array
    {
        return $this->pdo->query('SELECT id, name FROM specialties ORDER BY name')->fetchAll();
    }

    /** Search approved, active doctors by name or specialty. */
    public function search(?string $query, ?int $specialtyId): array
    {
        $sql = "SELECT d.user_id, u.name, u.phone, s.name AS specialty_name, d.consultation_fee,
                       d.rating_avg, d.bio, d.availability_json
                FROM doctors d
                JOIN users u ON u.id = d.user_id
                JOIN specialties s ON s.id = d.specialty_id
                WHERE d.verification_status = 'approved' AND u.status = 'active'";
        $params = [];

        if ($query) {
            $sql .= ' AND u.name LIKE ?';
            $params[] = '%' . $query . '%';
        }
        if ($specialtyId) {
            $sql .= ' AND d.specialty_id = ?';
            $params[] = $specialtyId;
        }
        $sql .= ' ORDER BY d.rating_avg DESC, u.name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findApprovedDoctor(int $doctorId): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT d.*, u.name, u.phone, s.name AS specialty_name
             FROM doctors d JOIN users u ON u.id = d.user_id JOIN specialties s ON s.id = d.specialty_id
             WHERE d.user_id = ? AND d.verification_status = 'approved'"
        );
        $stmt->execute([$doctorId]);
        return $stmt->fetch();
    }

    public function getOwnProfile(int $doctorId): array|false
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.*, u.name, u.email, u.phone, s.name AS specialty_name
             FROM doctors d JOIN users u ON u.id = d.user_id JOIN specialties s ON s.id = d.specialty_id
             WHERE d.user_id = ?'
        );
        $stmt->execute([$doctorId]);
        return $stmt->fetch();
    }

    public function updateAvailability(int $doctorId, array $slotsByDay, float $fee, string $bio): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE doctors SET availability_json = ?, consultation_fee = ?, bio = ? WHERE user_id = ?'
        );
        $stmt->execute([json_encode($slotsByDay), $fee, $bio, $doctorId]);
    }

    public function earnings(int $doctorId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.amount, p.paid_at, a.scheduled_at, u.name AS patient_name
             FROM payments p
             JOIN appointments a ON a.id = p.appointment_id
             JOIN patients pt ON pt.user_id = a.patient_id
             JOIN users u ON u.id = pt.user_id
             WHERE a.doctor_id = ? AND p.status = 'success'
             ORDER BY p.paid_at DESC"
        );
        $stmt->execute([$doctorId]);
        return $stmt->fetchAll();
    }

    public function totalEarnings(int $doctorId): float
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(p.amount), 0) FROM payments p
             JOIN appointments a ON a.id = p.appointment_id
             WHERE a.doctor_id = ? AND p.status = 'success'"
        );
        $stmt->execute([$doctorId]);
        return (float) $stmt->fetchColumn();
    }
}
