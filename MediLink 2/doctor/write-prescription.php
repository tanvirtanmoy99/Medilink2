<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('doctor');

use App\Services\AppointmentService;
use App\Services\PrescriptionService;

$user = current_user();
$appointmentId = (int) ($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);

$appointmentService = new AppointmentService();
$appointment = $appointmentService->find($appointmentId);

if (!$appointment || (int) $appointment['doctor_id'] !== $user['id']) {
    flash('error', 'Appointment not found.');
    redirect('/doctor/appointments.php');
}

$prescriptionService = new PrescriptionService();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $notes = trim($_POST['notes'] ?? '');
    $names = $_POST['medicine_name'] ?? [];
    $dosages = $_POST['dosage'] ?? [];
    $frequencies = $_POST['frequency'] ?? [];
    $durations = $_POST['duration'] ?? [];

    $medicines = [];
    foreach ($names as $i => $name) {
        $name = trim($name);
        if ($name === '') {
            continue;
        }
        $medicines[] = [
            'name' => $name,
            'dosage' => trim($dosages[$i] ?? ''),
            'frequency' => trim($frequencies[$i] ?? ''),
            'duration' => trim($durations[$i] ?? ''),
        ];
    }

    if (empty($medicines)) {
        $error = 'Add at least one medicine.';
    } else {
        $prescriptionService->create($appointmentId, $user['id'], (int) $appointment['patient_id'], $notes, $medicines);
        flash('success', 'Prescription issued to the patient.');
        redirect('/doctor/appointments.php');
    }
}

$pageTitle = 'Write Prescription';
require __DIR__ . '/../templates/header.php';
?>
<div class="container">
    <div class="card">
        <h2>Write Prescription</h2>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

        <form method="post" id="rx-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="appointment_id" value="<?= (int) $appointmentId ?>">

            <div class="field">
                <label>Notes / Diagnosis</label>
                <textarea name="notes" rows="3"></textarea>
            </div>

            <label>Medicines</label>
            <div id="medicine-rows">
                <div class="medicine-row">
                    <input type="text" name="medicine_name[]" placeholder="Medicine name" required>
                    <input type="text" name="dosage[]" placeholder="Dosage (e.g. 500mg)">
                    <input type="text" name="frequency[]" placeholder="Frequency (e.g. 2x/day)">
                    <input type="text" name="duration[]" placeholder="Duration (e.g. 5 days)">
                    <button type="button" class="btn small danger remove-row">✕</button>
                </div>
            </div>
            <button type="button" id="add-row" class="btn small secondary" style="margin:0.5rem 0 1.25rem;">+ Add medicine</button>

            <button class="btn" type="submit" style="width:100%;">Issue Prescription</button>
        </form>
    </div>
</div>
<script>
document.getElementById('add-row').addEventListener('click', () => {
    const rows = document.getElementById('medicine-rows');
    const row = rows.firstElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach(i => i.value = '');
    rows.appendChild(row);
});
document.getElementById('medicine-rows').addEventListener('click', (e) => {
    if (e.target.classList.contains('remove-row')) {
        const rows = document.getElementById('medicine-rows');
        if (rows.children.length > 1) e.target.closest('.medicine-row').remove();
    }
});
</script>
<?php require __DIR__ . '/../templates/footer.php'; ?>
