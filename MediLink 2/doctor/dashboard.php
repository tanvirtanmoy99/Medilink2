<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('doctor');

use App\Services\AppointmentService;
use App\Services\DoctorService;

$user = current_user();
$appointmentService = new AppointmentService();
$doctorService = new DoctorService();

$profile = $doctorService->getOwnProfile($user['id']);
$appointments = $appointmentService->listForDoctor($user['id']);
$upcoming = array_values(array_filter($appointments, fn($a) => $a['status'] === 'confirmed'));
$totalEarnings = $doctorService->totalEarnings($user['id']);

$pageTitle = 'Doctor Dashboard';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Welcome, Dr. <?= e($user['name']) ?></h2>

    <?php if ($profile['verification_status'] !== 'approved'): ?>
        <div class="alert <?= $profile['verification_status'] === 'rejected' ? 'error' : 'info' ?>">
            Your verification status is <strong><?= e($profile['verification_status']) ?></strong>.
            You will appear in patient search once an administrator approves your license.
        </div>
    <?php endif; ?>

    <div class="grid cols-4">
        <div class="stat"><div class="value"><?= count($upcoming) ?></div><div class="label">Confirmed appointments</div></div>
        <div class="stat"><div class="value"><?= count($appointments) ?></div><div class="label">Total appointments</div></div>
        <div class="stat"><div class="value">৳<?= number_format($totalEarnings, 0) ?></div><div class="label">Total earnings</div></div>
        <div class="stat"><div class="value"><?= number_format((float) $profile['rating_avg'], 1) ?></div><div class="label">Average rating</div></div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <h3>Upcoming appointments</h3>
        <?php if (!$upcoming): ?>
            <p class="muted">No confirmed appointments yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Patient</th><th>When</th><th>Mode</th></tr>
                <?php foreach (array_slice($upcoming, 0, 6) as $a): ?>
                    <tr>
                        <td><?= e($a['patient_name']) ?></td>
                        <td><?= e($a['scheduled_at']) ?></td>
                        <td><?= e(str_replace('_', ' ', $a['mode'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <a class="btn small secondary" href="<?= e(url('/doctor/appointments.php')) ?>" style="margin-top:0.75rem;display:inline-block;">View all</a>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
