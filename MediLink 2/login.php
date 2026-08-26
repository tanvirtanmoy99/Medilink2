<?php
require_once __DIR__ . '/config/bootstrap.php';

use App\Services\AuthService;

if (current_user()) {
    redirect(current_user()['role'] === 'patient' ? '/patient/dashboard.php'
        : (current_user()['role'] === 'doctor' ? '/doctor/dashboard.php' : '/admin/dashboard.php'));
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $auth = new AuthService();
    $user = $auth->attemptLogin($email, $password);

    if ($user) {
        $_SESSION['user'] = $auth->toSessionArray($user);
        redirect($user->dashboardPath());
    }
    $error = 'Invalid email or password, or your account is suspended.';
}

$pageTitle = 'Log in';
require __DIR__ . '/templates/header.php';
?>
<div class="container narrow">
    <div class="card">
        <h2>Log in to MediLink</h2>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" required autofocus>
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button class="btn" type="submit" style="width:100%;">Log in</button>
        </form>
        <p class="muted" style="margin-top:1rem;">No account? <a href="<?= e(url('/signup.php')) ?>">Sign up</a></p>
        <p class="muted" style="font-size:0.8rem;">Demo admin: admin@medilink.com / Admin@123 (after running database/seed.php)</p>
    </div>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
