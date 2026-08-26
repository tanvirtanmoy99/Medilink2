<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('patient');

use App\Patterns\Singleton\Database;

$user = current_user();
$consultationId = (int) ($_GET['id'] ?? 0);

$pdo = Database::getInstance()->pdo();
$stmt = $pdo->prepare(
    "SELECT c.id, c.status AS consult_status, a.status AS appt_status, a.scheduled_at, u.name AS doctor_name
     FROM consultations c
     JOIN appointments a ON a.id = c.appointment_id
     JOIN users u ON u.id = a.doctor_id
     WHERE c.id = ? AND a.patient_id = ?"
);
$stmt->execute([$consultationId, $user['id']]);
$consultation = $stmt->fetch();

if (!$consultation) {
    flash('error', 'Consultation not found.');
    redirect('/patient/appointments.php');
}

$pageTitle = 'Live Consultation';
require __DIR__ . '/../templates/header.php';
?>
<div class="container narrow">
    <div class="card">
        <h2>Consultation with Dr. <?= e($consultation['doctor_name']) ?></h2>
        <p class="muted">Scheduled for <?= e($consultation['scheduled_at']) ?> ·
            <span class="badge <?= e($consultation['appt_status']) ?>"><?= e($consultation['appt_status']) ?></span></p>

        <?php if ($consultation['appt_status'] !== 'confirmed'): ?>
            <div class="alert info">This consultation opens once the appointment is confirmed.</div>
        <?php else: ?>
            <div id="chat-box" class="chat-box"></div>
            <form id="chat-form" style="display:flex;gap:0.5rem;">
                <input type="text" id="chat-input" placeholder="Type a message..." autocomplete="off" required style="flex:1;">
                <button class="btn" type="submit">Send</button>
            </form>
            <p class="muted" style="font-size:0.78rem;margin-top:0.75rem;">
                Video consultation uses WebRTC signalling via <code>ajax/signaling.php</code>
                (SignalingHandler) — a full peer-to-peer video UI is out of scope for this demo build;
                the chat channel above demonstrates the same access-controlled session.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php if ($consultation['appt_status'] === 'confirmed'): ?>
<script>
const consultationId = <?= (int) $consultationId ?>;
const myUserId = <?= (int) $user['id'] ?>;
let sinceId = 0;

const chatBox = document.getElementById('chat-box');
const form = document.getElementById('chat-form');
const input = document.getElementById('chat-input');

function renderMessage(m) {
    const div = document.createElement('div');
    div.className = 'chat-msg' + (m.sender_id == myUserId ? ' mine' : '');
    div.innerHTML = `<div class="who">${m.sender_id == myUserId ? 'You' : 'Doctor'} · ${m.sent_at}</div>
                      <div class="bubble"></div>`;
    div.querySelector('.bubble').textContent = m.body;
    chatBox.appendChild(div);
    chatBox.scrollTop = chatBox.scrollHeight;
}

async function poll() {
    try {
        const res = await fetch(`${window.BASE_URL}/ajax/chat.php?action=fetch&consultation_id=${consultationId}&since_id=${sinceId}`);
        const data = await res.json();
        if (data.success) {
            data.messages.forEach(m => { renderMessage(m); sinceId = Math.max(sinceId, m.id); });
        }
    } catch (e) { /* network hiccup, will retry on next tick */ }
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = input.value.trim();
    if (!body) return;
    input.value = '';
    await fetch(`${window.BASE_URL}/ajax/chat.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=send&consultation_id=${consultationId}&body=${encodeURIComponent(body)}`,
    });
    poll();
});

poll();
setInterval(poll, 3000);
</script>
<?php endif; ?>
<?php require __DIR__ . '/../templates/footer.php'; ?>
