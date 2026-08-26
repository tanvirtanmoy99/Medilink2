<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('admin');

use App\Services\AppointmentService;

$appointmentService = new AppointmentService();
$appointments = $appointmentService->listAll();

$pageTitle = 'All Appointments';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">All Appointments</h2>

    <div class="card">
        <table>
            <tr><th>Patient</th><th>Doctor</th><th>When</th><th>Mode</th><th>Status</th></tr>
            <?php foreach ($appointments as $a): ?>
                <tr>
                    <td><?= e($a['patient_name']) ?></td>
                    <td><?= e($a['doctor_name']) ?></td>
                    <td><?= e($a['scheduled_at']) ?></td>
                    <td><?= e(str_replace('_', ' ', $a['mode'])) ?></td>
                    <td><span class="badge <?= e($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
