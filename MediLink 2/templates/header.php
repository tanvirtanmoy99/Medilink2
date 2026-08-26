<?php
/** @var string $pageTitle */
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'MediLink') ?> · MediLink</title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
    <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
<header class="navbar">
    <a class="brand" href="<?= e(url('/index.php')) ?>">🩺 MediLink</a>
    <nav>
        <?php if (!$user): ?>
            <a href="<?= e(url('/search-doctors.php')) ?>">Find Doctors</a>
            <a href="<?= e(url('/login.php')) ?>">Log in</a>
            <a href="<?= e(url('/signup.php')) ?>">Sign up</a>
        <?php elseif ($user['role'] === 'patient'): ?>
            <a href="<?= e(url('/patient/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(url('/search-doctors.php')) ?>">Find Doctors</a>
            <a href="<?= e(url('/patient/appointments.php')) ?>">My Appointments</a>
            <a href="<?= e(url('/patient/prescriptions.php')) ?>">Prescriptions</a>
            <a href="<?= e(url('/logout.php')) ?>">Log out</a>
        <?php elseif ($user['role'] === 'doctor'): ?>
            <a href="<?= e(url('/doctor/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(url('/doctor/appointments.php')) ?>">Appointments</a>
            <a href="<?= e(url('/doctor/availability.php')) ?>">Availability</a>
            <a href="<?= e(url('/doctor/earnings.php')) ?>">Earnings</a>
            <a href="<?= e(url('/logout.php')) ?>">Log out</a>
        <?php elseif ($user['role'] === 'admin'): ?>
            <a href="<?= e(url('/admin/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(url('/admin/verify-doctors.php')) ?>">Verify Doctors</a>
            <a href="<?= e(url('/admin/users.php')) ?>">Users</a>
            <a href="<?= e(url('/admin/appointments.php')) ?>">Appointments</a>
            <a href="<?= e(url('/admin/payments.php')) ?>">Payments</a>
            <a href="<?= e(url('/logout.php')) ?>">Log out</a>
        <?php endif; ?>
        <?php if ($user): ?><span class="role-badge"><?= e($user['role']) ?></span><?php endif; ?>
    </nav>
</header>
<main>
<?php if ($msg = flash('success')): ?>
    <div class="container" style="padding-bottom:0;"><div class="alert success"><?= e($msg) ?></div></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
    <div class="container" style="padding-bottom:0;"><div class="alert error"><?= e($msg) ?></div></div>
<?php endif; ?>
