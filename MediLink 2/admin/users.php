<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('admin');

use App\Services\AdminService;

$user = current_user();
$adminService = new AdminService();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $targetId = (int) $_POST['user_id'];
    $newStatus = $_POST['action'] === 'suspend' ? 'suspended' : 'active';
    if ($targetId !== $user['id']) {
        $adminService->setUserStatus($targetId, $newStatus, $user['id']);
        flash('success', 'User status updated.');
    }
    redirect('/admin/users.php' . (isset($_GET['role']) ? '?role=' . urlencode($_GET['role']) : ''));
}

$role = $_GET['role'] ?? null;
$users = $adminService->listUsers($role ?: null);

$pageTitle = 'Manage Users';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Manage Users</h2>

    <div class="tabs">
        <a href="<?= e(url('/admin/users.php')) ?>" class="<?= !$role ? 'active' : '' ?>">All</a>
        <a href="<?= e(url('/admin/users.php?role=patient')) ?>" class="<?= $role === 'patient' ? 'active' : '' ?>">Patients</a>
        <a href="<?= e(url('/admin/users.php?role=doctor')) ?>" class="<?= $role === 'doctor' ? 'active' : '' ?>">Doctors</a>
        <a href="<?= e(url('/admin/users.php?role=admin')) ?>" class="<?= $role === 'admin' ? 'active' : '' ?>">Admins</a>
    </div>

    <div class="card">
        <table>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['role']) ?></td>
                    <td><span class="badge <?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
                    <td><?= e($u['created_at']) ?></td>
                    <td>
                        <?php if ((int) $u['id'] !== $user['id']): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <?php if ($u['status'] === 'active'): ?>
                                    <input type="hidden" name="action" value="suspend">
                                    <button class="btn small danger" type="submit">Suspend</button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="activate">
                                    <button class="btn small secondary" type="submit">Activate</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
