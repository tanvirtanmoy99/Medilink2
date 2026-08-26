<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('patient');

use App\Services\PrescriptionService;

$user = current_user();
$prescriptionService = new PrescriptionService();
$prescriptions = $prescriptionService->listForPatient($user['id']);

$pageTitle = 'My Prescriptions';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">My Prescriptions</h2>

    <?php if (!$prescriptions): ?>
        <p class="muted">No prescriptions yet.</p>
    <?php else: ?>
        <div class="card">
            <table>
                <tr><th>Doctor</th><th>Date</th><th></th></tr>
                <?php foreach ($prescriptions as $p): ?>
                    <tr>
                        <td><?= e($p['doctor_name']) ?></td>
                        <td><?= e($p['created_at']) ?></td>
                        <td><a class="btn small secondary" href="<?= e(url('/patient/prescription-view.php?id=' . (int) $p['id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
