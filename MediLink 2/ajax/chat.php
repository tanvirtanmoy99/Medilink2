<?php
require_once __DIR__ . '/../config/bootstrap.php';

use App\Patterns\Proxy\ConsultationAccessProxy;

header('Content-Type: application/json');

if (!current_user()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

$userId = (int) current_user()['id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Every call goes through the Proxy — it decides, per request, whether this
// user may touch this consultation at all (see Patterns/Proxy).
$consultation = new ConsultationAccessProxy();

try {
    if ($action === 'fetch') {
        $consultationId = (int) ($_GET['consultation_id'] ?? 0);
        $sinceId = (int) ($_GET['since_id'] ?? 0);
        $messages = $consultation->fetchMessages($consultationId, $userId, $sinceId);
        echo json_encode(['success' => true, 'messages' => $messages]);
    } elseif ($action === 'send') {
        $consultationId = (int) ($_POST['consultation_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($body === '') {
            throw new InvalidArgumentException('Message cannot be empty.');
        }
        $consultation->sendMessage($consultationId, $userId, $body);
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
} catch (\Throwable $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
