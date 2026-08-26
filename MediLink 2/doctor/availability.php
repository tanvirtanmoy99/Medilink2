<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('doctor');

use App\Services\DoctorService;

$user = current_user();
$doctorService = new DoctorService();
$profile = $doctorService->getOwnProfile($user['id']);
$availability = json_decode($profile['availability_json'] ?? '{}', true) ?: [];

$days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $slots = [];
    foreach ($days as $key => $label) {
        if (!empty($_POST['enabled'][$key])) {
            $start = trim($_POST['start'][$key] ?? '');
            $end = trim($_POST['end'][$key] ?? '');
            if ($start && $end) {
                $slots[$key] = ["{$start}-{$end}"];
            }
        }
    }
    $fee = (float) ($_POST['fee'] ?? 0);
    $bio = trim($_POST['bio'] ?? '');

    $doctorService->updateAvailability($user['id'], $slots, $fee, $bio);
    flash('success', 'Availability updated.');
    redirect('/doctor/availability.php');
}

$pageTitle = 'Availability';
require __DIR__ . '/../templates/header.php';
?>
<div class="container narrow">
    <div class="card">
        <h2>Manage Availability</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <?php foreach ($days as $key => $label): ?>
                <?php $slot = $availability[$key][0] ?? null; [$start, $end] = $slot ? explode('-', $slot) : ['', '']; ?>
                <div class="field" style="display:flex;align-items:center;gap:0.75rem;">
                    <label style="min-width:110px;margin:0;">
                        <input type="checkbox" name="enabled[<?= $key ?>]" value="1" <?= $slot ? 'checked' : '' ?> style="width:auto;"> <?= $label ?>
                    </label>
                    <input type="time" name="start[<?= $key ?>]" value="<?= e($start) ?>">
                    <span class="muted">to</span>
                    <input type="time" name="end[<?= $key ?>]" value="<?= e($end) ?>">
                </div>
            <?php endforeach; ?>

            <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">

            <div class="field">
                <label>Consultation fee (BDT)</label>
                <input type="number" name="fee" min="0" step="0.01" value="<?= e((string) $profile['consultation_fee']) ?>">
            </div>
            <div class="field">
                <label>Bio</label>
                <textarea name="bio" rows="3"><?= e($profile['bio']) ?></textarea>
            </div>

            <button class="btn" type="submit" style="width:100%;">Save availability</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
