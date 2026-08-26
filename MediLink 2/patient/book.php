<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('patient');

use App\Services\DoctorService;
use App\Patterns\Facade\BookingFacade;

$user = current_user();
$doctorService = new DoctorService();

$doctorId = (int) ($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$doctor = $doctorService->findApprovedDoctor($doctorId);

if (!$doctor) {
    flash('error', 'That doctor is not available for booking.');
    redirect('/search-doctors.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $scheduledAt = $_POST['scheduled_at'] ?? '';
    $mode = $_POST['mode'] === 'in_person' ? 'in_person' : 'online';
    $reason = trim($_POST['reason'] ?? '');
    $method = $_POST['payment_method'] ?? 'card';
    $payerReference = trim($_POST['payer_reference'] ?? '');

    if ($scheduledAt === '' || $payerReference === '') {
        $error = 'Please fill in the appointment time and payment details.';
    } else {
        $scheduledAtSql = str_replace('T', ' ', $scheduledAt) . ':00';

        $facade = new BookingFacade();
        $result = $facade->bookAppointment(
            $user['id'],
            $doctorId,
            $scheduledAtSql,
            $mode,
            $reason,
            $method,
            $payerReference
        );

        if ($result['success']) {
            flash('success', $result['message']);
            redirect('/patient/appointments.php');
        }
        $error = $result['message'];
    }
}

$pageTitle = 'Book Appointment';
require __DIR__ . '/../templates/header.php';
?>
<div class="container narrow">
    <div class="card">
        <h2>Book with <?= e($doctor['name']) ?></h2>
        <p class="muted"><?= e($doctor['specialty_name']) ?> · ৳<?= number_format((float) $doctor['consultation_fee'], 2) ?></p>

        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="doctor_id" value="<?= (int) $doctorId ?>">

            <div class="field">
                <label>Date & time</label>
                <input type="datetime-local" name="scheduled_at" required>
            </div>
            <div class="field">
                <label>Consultation mode</label>
                <select name="mode">
                    <option value="online">Online (live chat)</option>
                    <option value="in_person">In-person</option>
                </select>
            </div>
            <div class="field">
                <label>Reason for visit</label>
                <textarea name="reason" rows="3" placeholder="Briefly describe your symptoms..."></textarea>
            </div>

            <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">
            <h3 style="margin-top:0;">Payment — ৳<?= number_format((float) $doctor['consultation_fee'], 2) ?></h3>

            <div class="field">
                <label>Payment method</label>
                <select name="payment_method" id="payment_method">
                    <option value="card">Card</option>
                    <option value="bkash">bKash</option>
                    <option value="nagad">Nagad</option>
                    <option value="rocket">Rocket</option>
                </select>
            </div>
            <div class="field">
                <label id="payer_label">Card number</label>
                <input type="text" name="payer_reference" id="payer_reference" required placeholder="e.g. 4111111111111111">
                <p class="muted" style="font-size:0.78rem;margin-top:0.25rem;">
                    Demo gateway — any well-formed card number or 01XXXXXXXXX mobile number succeeds.
                </p>
            </div>

            <button class="btn" type="submit" style="width:100%;">Pay & Confirm Booking</button>
        </form>
    </div>
</div>
<script>
document.getElementById('payment_method').addEventListener('change', function () {
    const label = document.getElementById('payer_label');
    const input = document.getElementById('payer_reference');
    if (this.value === 'card') {
        label.textContent = 'Card number';
        input.placeholder = 'e.g. 4111111111111111';
    } else {
        label.textContent = this.options[this.selectedIndex].text + ' account number';
        input.placeholder = 'e.g. 01712345678';
    }
});
</script>
<?php require __DIR__ . '/../templates/footer.php'; ?>
