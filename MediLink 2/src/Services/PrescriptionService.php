<?php

namespace App\Services;

use App\Patterns\Builder\PrescriptionBuilder;
use App\Patterns\Singleton\Database;
use PDO;

class PrescriptionService
{
    private PDO $pdo;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
        $this->notifications = new NotificationService();
    }

    /**
     * @param array<int,array{name:string,dosage:string,frequency:string,duration:string}> $medicines
     */
    public function create(int $appointmentId, int $doctorId, int $patientId, string $notes, array $medicines): int
    {
        $builder = new PrescriptionBuilder();
        $builder->forAppointment($appointmentId, $doctorId, $patientId)->withNotes($notes);
        foreach ($medicines as $medicine) {
            $builder->addMedicine($medicine['name'], $medicine['dosage'], $medicine['frequency'], $medicine['duration']);
        }
        $prescriptionId = $builder->build();

        $this->notifications->send(
            $patientId,
            'prescription_ready',
            'New prescription available',
            'Your doctor has issued a new digital prescription. You can view and download it from your dashboard.'
        );

        return $prescriptionId;
    }

    public function listForPatient(int $patientId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, u.name AS doctor_name
             FROM prescriptions p JOIN users u ON u.id = p.doctor_id
             WHERE p.patient_id = ? ORDER BY p.created_at DESC"
        );
        $stmt->execute([$patientId]);
        return $stmt->fetchAll();
    }

    public function listForDoctor(int $doctorId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, u.name AS patient_name
             FROM prescriptions p JOIN users u ON u.id = p.patient_id
             WHERE p.doctor_id = ? ORDER BY p.created_at DESC"
        );
        $stmt->execute([$doctorId]);
        return $stmt->fetchAll();
    }

    public function findWithItems(int $prescriptionId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, ud.name AS doctor_name, up.name AS patient_name
             FROM prescriptions p
             JOIN users ud ON ud.id = p.doctor_id
             JOIN users up ON up.id = p.patient_id
             WHERE p.id = ?"
        );
        $stmt->execute([$prescriptionId]);
        $prescription = $stmt->fetch();
        if (!$prescription) {
            return null;
        }

        $itemStmt = $this->pdo->prepare('SELECT * FROM prescription_items WHERE prescription_id = ?');
        $itemStmt->execute([$prescriptionId]);
        $prescription['items'] = $itemStmt->fetchAll();

        return $prescription;
    }

    public function existsForAppointment(int $appointmentId): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM prescriptions WHERE appointment_id = ?');
        $stmt->execute([$appointmentId]);
        return (bool) $stmt->fetch();
    }
}
