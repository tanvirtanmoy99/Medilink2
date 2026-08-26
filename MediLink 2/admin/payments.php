<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('admin');

use App\Services\AdminService;

$adminService = new AdminService();
$payments = $adminService->listPayments();

$pageTitle = 'Payments';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Payments</h2>

    <div class="card">
        <table>
            <tr><th>Patient</th><th>Doctor</th><th>Method</th><th>Amount</th><th>Status</th><th>Ref</th><th>Paid at</th></tr>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= e($p['patient_name']) ?></td>
                    <td><?= e($p['doctor_name']) ?></td>
                    <td><?= e(strtoupper($p['method'])) ?></td>
                    <td>৳<?= number_format((float) $p['amount'], 2) ?></td>
                    <td><span class="badge <?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
                    <td><?= e($p['transaction_ref'] ?? '—') ?></td>
                    <td><?= e($p['paid_at'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
