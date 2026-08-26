<?php
require_once __DIR__ . '/config/bootstrap.php';

use App\Services\DoctorService;

$pageTitle = 'Home';
$doctorService = new DoctorService();
$featuredDoctors = array_slice($doctorService->search(null, null), 0, 3);

require __DIR__ . '/templates/header.php';
?>
<section class="hero">
    <h1>MediLink</h1>
    <p>A unified digital ecosystem connecting patients, doctors, and administrators —
       online booking, live consultations, digital prescriptions, and secure local payments.</p>
    <a class="btn" style="background:#fff;color:var(--primary);" href="<?= e(url('/search-doctors.php')) ?>">Find a Doctor</a>
    <a class="btn secondary" style="border-color:#fff;color:#fff;" href="<?= e(url('/signup.php')) ?>">Create an Account</a>
</section>

<div class="container">
    <h2 class="section-title">Three roles, one ecosystem</h2>
    <div class="grid cols-3">
        <div class="card">
            <h3>Patient</h3>
            <p class="muted">Search and book verified doctors, join live consultations, pay via card or mobile
               banking, and access your prescription history.</p>
        </div>
        <div class="card">
            <h3>Doctor</h3>
            <p class="muted">Manage your availability and appointments, run live chat consultations, write digital
               prescriptions, and track your earnings.</p>
        </div>
        <div class="card">
            <h3>Administrator</h3>
            <p class="muted">Oversee the platform — verify doctors, manage users, and monitor appointments and
               payments.</p>
        </div>
    </div>

    <?php if ($featuredDoctors): ?>
    <h2 class="section-title" style="margin-top:2.5rem;">Verified doctors on MediLink</h2>
    <div class="grid cols-3">
        <?php foreach ($featuredDoctors as $doc): ?>
            <div class="card doctor-card">
                <h3><?= e($doc['name']) ?></h3>
                <div class="meta"><?= e($doc['specialty_name']) ?></div>
                <div class="rating">★ <?= number_format((float) $doc['rating_avg'], 1) ?></div>
                <div class="muted">৳<?= number_format((float) $doc['consultation_fee'], 2) ?> / consultation</div>
                <a class="btn small secondary" href="<?= e(url('/search-doctors.php')) ?>">View & Book</a>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
