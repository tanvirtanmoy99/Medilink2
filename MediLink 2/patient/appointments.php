<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('patient');

use App\Services\AppointmentService;
use App\Services\PrescriptionService;

$user = current_user();
$appointmentService = new AppointmentService();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    csrf_verify();
    $appointmentService->cancel((int) $_POST['appointment_id'], $user['id']);
    flash('success', 'Appointment cancelled.');
    redirect('/patient/appointments.php');
}

$appointments = $appointmentService->listForPatient($user['id']);
$prescriptionService = new PrescriptionService();

$pageTitle = 'My Appointments';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">My Appointments</h2>

    <?php if (!$appointments): ?>
        <p class="muted">No appointments yet. <a href="<?= e(url('/search-doctors.php')) ?>">Find a doctor</a>.</p>
    <?php else: ?>
        <div class="card">
            <table>
                <tr><th>Doctor</th><th>Specialty</th><th>When</th><th>Mode</th><th>Status</th><th></th></tr>
                <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td><?= e($a['doctor_name']) ?></td>
                        <td><?= e($a['specialty_name']) ?></td>
                        <td><?= e($a['scheduled_at']) ?></td>
                        <td><?= e(str_replace('_', ' ', $a['mode'])) ?></td>
                        <td><span class="badge <?= e($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
                        <td style="white-space:nowrap;">
                            <?php if ($a['status'] === 'confirmed' && $a['mode'] === 'online' && $a['consultation_id']): ?>
                                <a class="btn small" href="<?= e(url('/patient/consultation.php?id=' . (int) $a['consultation_id'])) ?>">Join Chat</a>
                            <?php endif; ?>
                            <?php if ($a['status'] === 'completed' && $prescriptionService->existsForAppointment((int) $a['id'])): ?>
                                <a class="btn small secondary" href="<?= e(url('/patient/prescriptions.php')) ?>">Prescription</a>
                            <?php endif; ?>
                            <?php if (in_array($a['status'], ['pending_payment', 'confirmed'], true)): ?>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Cancel this appointment?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                                    <button class="btn small danger" type="submit">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
