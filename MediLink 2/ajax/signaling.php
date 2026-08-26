<?php

/**
 * SignalingHandler — relays WebRTC offer/answer/ICE-candidate payloads
 * between the two participants of a consultation so a browser-side WebRTC
 * client can establish a peer-to-peer video connection. Kept as a minimal
 * polling relay (no WebSocket server available in plain PHP hosting); a
 * production build would swap this for a persistent WebSocket/Ratchet
 * server but the access-control boundary below would stay the same.
 *
 * Every request is authorized through the same ConsultationAccessProxy
 * used by ajax/chat.php, so video signalling is gated by the exact same
 * "appointment must be confirmed and you must be a participant" rule.
 */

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
$consultationId = (int) ($_GET['consultation_id'] ?? $_POST['consultation_id'] ?? 0);

$consultation = new ConsultationAccessProxy();

try {
    $roomId = $consultation->getRoomId($consultationId, $userId); // throws if not authorized

    $storeDir = BASE_PATH . '/storage/signaling';
    if (!is_dir($storeDir)) {
        mkdir($storeDir, 0777, true);
    }
    $storeFile = $storeDir . '/' . preg_replace('/[^a-zA-Z0-9_]/', '', $roomId) . '.json';

    if ($action === 'send') {
        $type = $_POST['type'] ?? '';
        $payload = $_POST['payload'] ?? '';
        if (!in_array($type, ['offer', 'answer', 'candidate'], true)) {
            throw new InvalidArgumentException('Invalid signal type.');
        }

        $signals = is_file($storeFile) ? json_decode(file_get_contents($storeFile), true) : [];
        $signals[] = ['id' => count($signals) + 1, 'from' => $userId, 'type' => $type, 'payload' => $payload, 'ts' => time()];
        file_put_contents($storeFile, json_encode($signals));

        echo json_encode(['success' => true]);
    } elseif ($action === 'poll') {
        $sinceId = (int) ($_GET['since_id'] ?? 0);
        $signals = is_file($storeFile) ? json_decode(file_get_contents($storeFile), true) : [];
        $new = array_values(array_filter($signals, fn($s) => $s['id'] > $sinceId && $s['from'] !== $userId));
        echo json_encode(['success' => true, 'signals' => $new]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }
} catch (\Throwable $e) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
