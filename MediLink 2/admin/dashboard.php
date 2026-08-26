<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('admin');

use App\Services\AdminService;

$adminService = new AdminService();
$stats = $adminService->stats();
$pending = $adminService->pendingVerifications();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Platform Overview</h2>

    <div class="grid cols-4">
        <div class="stat"><div class="value"><?= $stats['patients'] ?></div><div class="label">Patients</div></div>
        <div class="stat"><div class="value"><?= $stats['doctors'] ?></div><div class="label">Doctors</div></div>
        <div class="stat"><div class="value"><?= $stats['appointments'] ?></div><div class="label">Appointments</div></div>
        <div class="stat"><div class="value">৳<?= number_format($stats['revenue'], 0) ?></div><div class="label">Total revenue</div></div>
    </div>

    <div class="card" style="margin-top:1.5rem;">
        <h3>Pending doctor verifications (<?= $stats['pending_verifications'] ?>)</h3>
        <?php if (!$pending): ?>
            <p class="muted">Nothing pending.</p>
        <?php else: ?>
            <table>
                <tr><th>Name</th><th>Specialty</th><th>License</th><th>Submitted</th></tr>
                <?php foreach (array_slice($pending, 0, 5) as $p): ?>
                    <tr>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['specialty_name']) ?></td>
                        <td><?= e($p['license_no']) ?></td>
                        <td><?= e($p['submitted_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <a class="btn small secondary" href="<?= e(url('/admin/verify-doctors.php')) ?>" style="margin-top:0.75rem;display:inline-block;">Review all</a>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
