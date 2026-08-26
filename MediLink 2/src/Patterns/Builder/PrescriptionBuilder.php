<?php

namespace App\Patterns\Builder;

use App\Patterns\Singleton\Database;
use InvalidArgumentException;
use PDO;

/**
 * BUILDER PATTERN
 *
 * A prescription is one header row plus a variable number of medicine
 * lines (see prescriptions / prescription_items in schema.sql) — exactly
 * the kind of multi-step, multi-part object construction a plain
 * constructor handles poorly. The doctor's "write prescription" page adds
 * medicines one at a time via a repeating form section, so a fluent
 * addMedicine() call per line maps directly onto that UI, and nothing is
 * written to the database until build() commits the whole thing in one
 * transaction.
 */
class PrescriptionBuilder
{
    private ?int $appointmentId = null;
    private ?int $doctorId = null;
    private ?int $patientId = null;
    private string $notes = '';

    /** @var array<int,array{name:string,dosage:string,frequency:string,duration:string}> */
    private array $medicines = [];

    public function forAppointment(int $appointmentId, int $doctorId, int $patientId): self
    {
        $this->appointmentId = $appointmentId;
        $this->doctorId = $doctorId;
        $this->patientId = $patientId;
        return $this;
    }

    public function withNotes(string $notes): self
    {
        $this->notes = $notes;
        return $this;
    }

    public function addMedicine(string $name, string $dosage, string $frequency, string $duration): self
    {
        $this->medicines[] = compact('name', 'dosage', 'frequency', 'duration');
        return $this;
    }

    /** @return int the new prescription id */
    public function build(): int
    {
        if (!$this->appointmentId || !$this->doctorId || !$this->patientId) {
            throw new InvalidArgumentException('forAppointment() must be called before build().');
        }
        if (empty($this->medicines)) {
            throw new InvalidArgumentException('A prescription needs at least one medicine.');
        }

        $pdo = Database::getInstance()->pdo();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO prescriptions (appointment_id, doctor_id, patient_id, notes) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$this->appointmentId, $this->doctorId, $this->patientId, $this->notes]);
            $prescriptionId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO prescription_items (prescription_id, medicine_name, dosage, frequency, duration) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($this->medicines as $medicine) {
                $itemStmt->execute([
                    $prescriptionId,
                    $medicine['name'],
                    $medicine['dosage'],
                    $medicine['frequency'],
                    $medicine['duration'],
                ]);
            }

            $pdo->commit();
            return $prescriptionId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
