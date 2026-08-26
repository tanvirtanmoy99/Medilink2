<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('patient');

use App\Services\PrescriptionService;

$user = current_user();
$prescriptionService = new PrescriptionService();
$prescription = $prescriptionService->findWithItems((int) ($_GET['id'] ?? 0));

if (!$prescription || (int) $prescription['patient_id'] !== $user['id']) {
    flash('error', 'Prescription not found.');
    redirect('/patient/prescriptions.php');
}

$pageTitle = 'Prescription';
require __DIR__ . '/../templates/header.php';
?>
<div class="container narrow">
    <div class="card" id="print-area">
        <h2>Digital Prescription</h2>
        <p class="muted">Issued by Dr. <?= e($prescription['doctor_name']) ?> on <?= e($prescription['created_at']) ?></p>
        <p><strong>Patient:</strong> <?= e($prescription['patient_name']) ?></p>

        <?php if ($prescription['notes']): ?>
            <p><strong>Notes:</strong> <?= nl2br(e($prescription['notes'])) ?></p>
        <?php endif; ?>

        <h3>Medicines</h3>
        <table>
            <tr><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th></tr>
            <?php foreach ($prescription['items'] as $item): ?>
                <tr>
                    <td><?= e($item['medicine_name']) ?></td>
                    <td><?= e($item['dosage']) ?></td>
                    <td><?= e($item['frequency']) ?></td>
                    <td><?= e($item['duration']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <button class="btn secondary" onclick="window.print()">Download / Print</button>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
