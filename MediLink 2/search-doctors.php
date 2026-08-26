<?php
require_once __DIR__ . '/config/bootstrap.php';

use App\Services\DoctorService;

$doctorService = new DoctorService();
$specialties = $doctorService->listSpecialties();

$query = trim($_GET['q'] ?? '');
$specialtyId = isset($_GET['specialty_id']) && $_GET['specialty_id'] !== '' ? (int) $_GET['specialty_id'] : null;

$doctors = $doctorService->search($query ?: null, $specialtyId);

$pageTitle = 'Find a Doctor';
require __DIR__ . '/templates/header.php';
?>
<div class="container">
    <h2 class="section-title">Find a Doctor</h2>

    <form method="get" class="card" style="display:flex;gap:1rem;align-items:end;flex-wrap:wrap;">
        <div class="field" style="flex:2;min-width:200px;margin-bottom:0;">
            <label>Search by name</label>
            <input type="text" name="q" value="<?= e($query) ?>" placeholder="Dr. Rahman...">
        </div>
        <div class="field" style="flex:1;min-width:180px;margin-bottom:0;">
            <label>Specialty</label>
            <select name="specialty_id">
                <option value="">All specialties</option>
                <?php foreach ($specialties as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= $specialtyId === (int) $s['id'] ? 'selected' : '' ?>>
                        <?= e($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Search</button>
    </form>

    <?php if (!$doctors): ?>
        <p class="muted" style="margin-top:1.5rem;">No verified doctors match your search yet.</p>
    <?php endif; ?>

    <div class="grid cols-3" style="margin-top:1.5rem;">
        <?php foreach ($doctors as $doc): ?>
            <div class="card doctor-card">
                <h3><?= e($doc['name']) ?></h3>
                <div class="meta"><?= e($doc['specialty_name']) ?></div>
                <div class="rating">★ <?= number_format((float) $doc['rating_avg'], 1) ?></div>
                <p class="muted" style="font-size:0.88rem;"><?= e($doc['bio'] ?: 'No bio provided.') ?></p>
                <div class="muted">৳<?= number_format((float) $doc['consultation_fee'], 2) ?> / consultation</div>
                <?php if (current_user() && current_user()['role'] === 'patient'): ?>
                    <a class="btn small" href="<?= e(url('/patient/book.php?doctor_id=' . (int) $doc['user_id'])) ?>">Book Appointment</a>
                <?php elseif (!current_user()): ?>
                    <a class="btn small secondary" href="<?= e(url('/login.php')) ?>">Log in to book</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/templates/footer.php'; ?>
