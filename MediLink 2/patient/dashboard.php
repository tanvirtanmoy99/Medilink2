<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('patient');

use App\Services\AppointmentService;
use App\Patterns\Singleton\Database;

$user = current_user();
$appointmentService = new AppointmentService();
$appointments = $appointmentService->listForPatient($user['id']);
$upcoming = array_values(array_filter($appointments, fn($a) => in_array($a['status'], ['pending_payment', 'confirmed'], true)));

$pdo = Database::getInstance()->pdo();
$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Patient Dashboard';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Welcome back, <?= e($user['name']) ?></h2>

    <div class="grid cols-3">
        <div class="stat"><div class="value"><?= count($upcoming) ?></div><div class="label">Upcoming appointments</div></div>
        <div class="stat"><div class="value"><?= count($appointments) ?></div><div class="label">Total appointments</div></div>
        <div class="stat"><div class="value"><a href="<?= e(url('/search-doctors.php')) ?>">Find a doctor →</a></div><div class="label">Book a new consultation</div></div>
    </div>

    <div class="grid cols-2" style="margin-top:1.5rem;">
        <div class="card">
            <h3>Upcoming appointments</h3>
            <?php if (!$upcoming): ?>
                <p class="muted">No upcoming appointments. <a href="<?= e(url('/search-doctors.php')) ?>">Book one now</a>.</p>
            <?php else: ?>
                <table>
                    <tr><th>Doctor</th><th>When</th><th>Status</th></tr>
                    <?php foreach (array_slice($upcoming, 0, 5) as $a): ?>
                        <tr>
                            <td><?= e($a['doctor_name']) ?></td>
                            <td><?= e($a['scheduled_at']) ?></td>
                            <td><span class="badge <?= e($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <a class="btn small secondary" href="<?= e(url('/patient/appointments.php')) ?>" style="margin-top:0.75rem;display:inline-block;">View all</a>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3>Recent notifications</h3>
            <?php if (!$notifications): ?>
                <p class="muted">Nothing yet.</p>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div style="margin-bottom:0.75rem;">
                        <strong><?= e($n['title']) ?></strong>
                        <div class="muted" style="font-size:0.85rem;"><?= e($n['message']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
