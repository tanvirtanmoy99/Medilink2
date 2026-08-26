<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('doctor');

use App\Services\AppointmentService;
use App\Services\PrescriptionService;

$user = current_user();
$appointmentService = new AppointmentService();
$prescriptionService = new PrescriptionService();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $appointmentId = (int) $_POST['appointment_id'];

    if (($_POST['action'] ?? '') === 'complete') {
        $appointmentService->markCompleted($appointmentId, $user['id']);
        flash('success', 'Appointment marked as completed.');
    } elseif (($_POST['action'] ?? '') === 'cancel') {
        $appointmentService->cancel($appointmentId, $user['id']);
        flash('success', 'Appointment cancelled.');
    }
    redirect('/doctor/appointments.php');
}

$appointments = $appointmentService->listForDoctor($user['id']);

$pageTitle = 'My Appointments';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">My Appointments</h2>

    <?php if (!$appointments): ?>
        <p class="muted">No appointments yet.</p>
    <?php else: ?>
        <div class="card">
            <table>
                <tr><th>Patient</th><th>When</th><th>Mode</th><th>Status</th><th></th></tr>
                <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td><?= e($a['patient_name']) ?></td>
                        <td><?= e($a['scheduled_at']) ?></td>
                        <td><?= e(str_replace('_', ' ', $a['mode'])) ?></td>
                        <td><span class="badge <?= e($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
                        <td style="white-space:nowrap;">
                            <?php if ($a['status'] === 'confirmed' && $a['mode'] === 'online' && $a['consultation_id']): ?>
                                <a class="btn small" href="<?= e(url('/doctor/consultation.php?id=' . (int) $a['consultation_id'])) ?>">Chat</a>
                            <?php endif; ?>
                            <?php if ($a['status'] === 'confirmed'): ?>
                                <a class="btn small secondary" href="<?= e(url('/doctor/write-prescription.php?appointment_id=' . (int) $a['id'])) ?>">Prescribe</a>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                                    <button class="btn small secondary" type="submit">Mark Completed</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($a['status'] === 'completed' && $prescriptionService->existsForAppointment((int) $a['id'])): ?>
                                <span class="badge success">Prescribed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
