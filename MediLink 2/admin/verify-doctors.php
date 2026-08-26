<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('admin');

use App\Services\AdminService;

$user = current_user();
$adminService = new AdminService();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $doctorId = (int) $_POST['doctor_id'];

    if (($_POST['action'] ?? '') === 'approve') {
        $adminService->approveDoctor($doctorId, $user['id']);
        flash('success', 'Doctor approved.');
    } elseif (($_POST['action'] ?? '') === 'reject') {
        $reason = trim($_POST['reason'] ?? 'Not specified');
        $adminService->rejectDoctor($doctorId, $user['id'], $reason);
        flash('success', 'Doctor rejected.');
    }
    redirect('/admin/verify-doctors.php');
}

$pending = $adminService->pendingVerifications();

$pageTitle = 'Verify Doctors';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Doctor Verification Requests</h2>

    <?php if (!$pending): ?>
        <p class="muted">No pending verification requests.</p>
    <?php endif; ?>

    <div class="grid cols-2">
        <?php foreach ($pending as $p): ?>
            <div class="card">
                <h3><?= e($p['name']) ?></h3>
                <p class="muted"><?= e($p['specialty_name']) ?> · License #<?= e($p['license_no']) ?></p>
                <p><?= e($p['email']) ?> · <?= e($p['phone']) ?></p>
                <p class="muted"><?= e($p['bio'] ?: 'No bio provided.') ?></p>
                <p class="muted" style="font-size:0.8rem;">Submitted <?= e($p['submitted_at']) ?></p>

                <form method="post" style="display:inline-block;margin-right:0.5rem;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="doctor_id" value="<?= (int) $p['doctor_id'] ?>">
                    <button class="btn small" type="submit">Approve</button>
                </form>

                <form method="post" style="display:inline-block;" onsubmit="return promptReason(this);">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="doctor_id" value="<?= (int) $p['doctor_id'] ?>">
                    <input type="hidden" name="reason" class="reason-field">
                    <button class="btn small danger" type="submit">Reject</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<script>
function promptReason(form) {
    const reason = prompt('Reason for rejection:');
    if (!reason) return false;
    form.querySelector('.reason-field').value = reason;
    return true;
}
</script>
<?php require __DIR__ . '/../templates/footer.php'; ?>
