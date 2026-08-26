<?php

namespace App\Patterns\Facade;

use App\Patterns\Singleton\Database;
use App\Patterns\Strategy\PaymentContext;
use App\Services\NotificationService;
use PDO;

/**
 * FACADE PATTERN
 *
 * Booking an online appointment touches five different subsystems:
 * doctor-availability/verification checks, the appointments table, a
 * payment strategy (which itself goes through an adapter), a consultation
 * room, and two notification sends. patient/book.php would otherwise need
 * to know all of that; instead it calls one method here.
 *
 * @return array{success:bool,message:string,appointmentId?:int}
 */
class BookingFacade
{
    private PDO $pdo;
    private PaymentContext $paymentContext;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
        $this->paymentContext = new PaymentContext();
        $this->notifications = new NotificationService();
    }

    public function bookAppointment(
        int $patientId,
        int $doctorId,
        string $scheduledAt,
        string $mode,
        string $reason,
        string $paymentMethod,
        string $payerReference
    ): array {
        $doctor = $this->fetchBookableDoctor($doctorId);
        if (!$doctor) {
            return ['success' => false, 'message' => 'Doctor not found or not yet verified for bookings.'];
        }

        $appointmentId = $this->createAppointment($patientId, $doctorId, $scheduledAt, $mode, $reason);
        $invoiceId = 'MEDI-' . $appointmentId . '-' . time();

        try {
            $paymentResult = $this->paymentContext->charge(
                $paymentMethod,
                (float) $doctor['consultation_fee'],
                $payerReference,
                $invoiceId
            );
        } catch (\InvalidArgumentException $e) {
            $this->recordPayment($appointmentId, $patientId, (float) $doctor['consultation_fee'], $paymentMethod, 'failed', null);
            return ['success' => false, 'message' => $e->getMessage()];
        }

        $this->recordPayment(
            $appointmentId,
            $patientId,
            (float) $doctor['consultation_fee'],
            $paymentMethod,
            $paymentResult->success ? 'success' : 'failed',
            $paymentResult->transactionRef
        );

        if (!$paymentResult->success) {
            $this->notifications->send(
                $patientId,
                'payment_failed',
                'Payment failed',
                "Your payment for the appointment on {$scheduledAt} could not be completed: {$paymentResult->message}",
                urgent: true
            );
            return ['success' => false, 'message' => 'Payment failed: ' . $paymentResult->message];
        }

        $this->confirmAppointment($appointmentId);
        if ($mode === 'online') {
            $this->createConsultationRoom($appointmentId);
        }

        $this->notifications->send(
            $patientId,
            'appointment_confirmed',
            'Appointment confirmed',
            "Your appointment with Dr. {$doctor['name']} on {$scheduledAt} is confirmed."
        );
        $this->notifications->send(
            $doctorId,
            'new_appointment',
            'New appointment booked',
            "A patient booked an appointment with you on {$scheduledAt}."
        );

        return ['success' => true, 'message' => 'Appointment booked and paid successfully.', 'appointmentId' => $appointmentId];
    }

    private function fetchBookableDoctor(int $doctorId): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT d.user_id, d.consultation_fee, u.name
             FROM doctors d JOIN users u ON u.id = d.user_id
             WHERE d.user_id = ? AND d.verification_status = 'approved' AND u.status = 'active'"
        );
        $stmt->execute([$doctorId]);
        return $stmt->fetch();
    }

    private function createAppointment(int $patientId, int $doctorId, string $scheduledAt, string $mode, string $reason): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO appointments (patient_id, doctor_id, scheduled_at, mode, status, reason)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$patientId, $doctorId, $scheduledAt, $mode, 'pending_payment', $reason]);
        return (int) $this->pdo->lastInsertId();
    }

    private function recordPayment(int $appointmentId, int $patientId, float $amount, string $method, string $status, ?string $ref): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payments (appointment_id, patient_id, amount, method, status, transaction_ref, paid_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $appointmentId,
            $patientId,
            $amount,
            $method,
            $status,
            $ref,
            $status === 'success' ? date('Y-m-d H:i:s') : null,
        ]);
    }

    private function confirmAppointment(int $appointmentId): void
    {
        $this->pdo->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?")
            ->execute([$appointmentId]);
    }

    private function createConsultationRoom(int $appointmentId): void
    {
        $roomId = 'room_' . bin2hex(random_bytes(8));
        $stmt = $this->pdo->prepare('INSERT INTO consultations (appointment_id, room_id) VALUES (?, ?)');
        $stmt->execute([$appointmentId, $roomId]);
    }
}
