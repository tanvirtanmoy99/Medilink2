<?php
require_once __DIR__ . '/config/bootstrap.php';

use App\Services\AuthService;
use App\Services\DoctorService;

if (current_user()) {
    redirect(current_user()['role'] === 'patient' ? '/patient/dashboard.php'
        : (current_user()['role'] === 'doctor' ? '/doctor/dashboard.php' : '/admin/dashboard.php'));
}

$role = $_GET['role'] ?? 'patient';
$role = in_array($role, ['patient', 'doctor'], true) ? $role : 'patient';
$error = null;
$success = null;

$doctorService = new DoctorService();
$specialties = $doctorService->listSpecialties();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $role = $_POST['role'] === 'doctor' ? 'doctor' : 'patient';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($name === '' || $email === '') {
        $error = 'Name and email are required.';
    } else {
        $auth = new AuthService();

        if ($role === 'patient') {
            $result = $auth->registerPatient($name, $email, $password, $phone);
        } else {
            $result = $auth->registerDoctor(
                $name,
                $email,
                $password,
                $phone,
                (int) ($_POST['specialty_id'] ?? 0),
                trim($_POST['license_no'] ?? ''),
                trim($_POST['bio'] ?? ''),
                (float) ($_POST['fee'] ?? 0)
            );
        }

        if ($result['success']) {
            flash('success', $result['message']);
            redirect('/login.php');
        }
        $error = $result['message'];
    }
}

$pageTitle = 'Sign up';
require __DIR__ . '/templates/header.php';
?>
<div class="container narrow">
    <div class="card">
        <h2>Create your MediLink account</h2>
        <div class="tabs">
            <a href="<?= e(url('/signup.php?role=patient')) ?>" class="<?= $role === 'patient' ? 'active' : '' ?>">I'm a Patient</a>
            <a href="<?= e(url('/signup.php?role=doctor')) ?>" class="<?= $role === 'doctor' ? 'active' : '' ?>">I'm a Doctor</a>
        </div>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="role" value="<?= e($role) ?>">

            <div class="field">
                <label>Full name</label>
                <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Phone</label>
                <input type="text" name="phone" placeholder="01XXXXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" required minlength="6">
            </div>

            <?php if ($role === 'doctor'): ?>
                <div class="field">
                    <label>Specialty</label>
                    <select name="specialty_id" required>
                        <?php foreach ($specialties as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Medical license number</label>
                    <input type="text" name="license_no" required>
                </div>
                <div class="field">
                    <label>Consultation fee (BDT)</label>
                    <input type="number" name="fee" min="0" step="0.01" required>
                </div>
                <div class="field">
                    <label>Short bio</label>
                    <textarea name="bio" rows="3"></textarea>
                </div>
                <p class="muted" style="font-size:0.85rem;">An administrator must approve your license before
                    patients can book you.</p>
            <?php endif; ?>

            <button class="btn" type="submit" style="width:100%;">Create account</button>
        </form>
        <p class="muted" style="margin-top:1rem;">Already have an account? <a href="<?= e(url('/login.php')) ?>">Log in</a></p>
    </div>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
