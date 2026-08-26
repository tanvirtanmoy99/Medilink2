<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('doctor');

use App\Services\DoctorService;

$user = current_user();
$doctorService = new DoctorService();
$earnings = $doctorService->earnings($user['id']);
$total = $doctorService->totalEarnings($user['id']);

$pageTitle = 'Earnings';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Earnings</h2>

    <div class="stat" style="max-width:260px;margin-bottom:1.5rem;">
        <div class="value">৳<?= number_format($total, 2) ?></div>
        <div class="label">Total earned</div>
    </div>

    <?php if (!$earnings): ?>
        <p class="muted">No payments received yet.</p>
    <?php else: ?>
        <div class="card">
            <table>
                <tr><th>Patient</th><th>Appointment</th><th>Paid at</th><th>Amount</th></tr>
                <?php foreach ($earnings as $row): ?>
                    <tr>
                        <td><?= e($row['patient_name']) ?></td>
                        <td><?= e($row['scheduled_at']) ?></td>
                        <td><?= e($row['paid_at']) ?></td>
                        <td>৳<?= number_format((float) $row['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
