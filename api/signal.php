<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$roomsDir = __DIR__ . '/../data/rooms';
if (!is_dir($roomsDir) && !mkdir($roomsDir, 0775, true) && !is_dir($roomsDir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Storage directory unavailable.']);
    exit;
}

function sanitizeCode(string $code): string {
    $code = strtolower(trim($code));
    return preg_match('/^[a-z0-9]{3}-[a-z0-9]{4}-[a-z0-9]{3}$/', $code) ? $code : '';
}

function sanitizeId(string $id): string {
    return preg_replace('/[^a-zA-Z0-9_\-]/', '', $id) ?? '';
}

function appendEvent(array &$room, string $type, string $senderId, string $senderName, array $payload): void {
    $room['events'][] = [
        'id' => 'evt_' . microtime(true) . '_' . bin2hex(random_bytes(3)),
        'type' => $type,
        'senderId' => $senderId,
        'senderName' => $senderName,
        'payload' => $payload,
        'timestamp' => time(),
    ];
    if (count($room['events']) > 120) {
        $room['events'] = array_slice($room['events'], -120);
    }
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '[]', true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload.']);
    exit;
}

$action = (string) ($data['action'] ?? '');
$roomCode = sanitizeCode((string) ($data['roomCode'] ?? ''));
$participantId = sanitizeId((string) ($data['participantId'] ?? ''));

if ($roomCode === '' || $participantId === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing or invalid roomCode or participantId.']);
    exit;
}

$filePath = $roomsDir . '/' . $roomCode . '.json';
$fp = fopen($filePath, 'c+');
if ($fp === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Cannot open room storage.']);
    exit;
}

if (!flock($fp, LOCK_EX)) {
    fclose($fp);
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'Room busy, retry.']);
    exit;
}

rewind($fp);
$contents = stream_get_contents($fp);
$room = json_decode($contents ?: '', true);
if (!is_array($room)) {
    $room = [
        'code' => $roomCode,
        'createdAt' => time(),
        'participants' => [],
        'signals' => [],
        'events' => [],
    ];
}
$room['participants'] = $room['participants'] ?? [];
$room['signals'] = $room['signals'] ?? [];
$room['events'] = $room['events'] ?? [];

$now = time();
$staleTimeout = 15;

// Remove stale participants inactive > 15 seconds
foreach ($room['participants'] as $pid => $p) {
    if (($now - (int) ($p['lastSeen'] ?? 0)) > $staleTimeout) {
        $leftName = (string) ($p['name'] ?? 'Participant');
        unset($room['participants'][$pid], $room['signals'][$pid]);
        appendEvent($room, 'user_left', $pid, $leftName, ['participantId' => $pid]);
    }
}

$response = ['success' => true];

switch ($action) {
    case 'join':
        $name = mb_substr(trim((string) ($data['name'] ?? 'Google User')), 0, 60);
        if ($name === '') {
            $name = 'Google User';
        }
        $room['participants'][$participantId] = [
            'id' => $participantId,
            'name' => $name,
            'audioEnabled' => (bool) ($data['audioEnabled'] ?? true),
            'videoEnabled' => (bool) ($data['videoEnabled'] ?? true),
            'screenSharing' => (bool) ($data['screenSharing'] ?? false),
            'handRaised' => false,
            'lastSeen' => $now,
        ];
        if (!isset($room['signals'][$participantId])) {
            $room['signals'][$participantId] = [];
        }
        appendEvent($room, 'user_joined', $participantId, $name, [
            'participantId' => $participantId,
            'name' => $name,
        ]);
        $response['participants'] = $room['participants'];
        break;

    case 'heartbeat':
        if (isset($room['participants'][$participantId])) {
            $room['participants'][$participantId]['lastSeen'] = $now;
            if (isset($data['name']) && trim((string) $data['name']) !== '') {
                $room['participants'][$participantId]['name'] = mb_substr(trim((string) $data['name']), 0, 60);
            }
            if (array_key_exists('audioEnabled', $data)) {
                $room['participants'][$participantId]['audioEnabled'] = (bool) $data['audioEnabled'];
            }
            if (array_key_exists('videoEnabled', $data)) {
                $room['participants'][$participantId]['videoEnabled'] = (bool) $data['videoEnabled'];
            }
            if (array_key_exists('screenSharing', $data)) {
                $room['participants'][$participantId]['screenSharing'] = (bool) $data['screenSharing'];
            }
            if (array_key_exists('handRaised', $data)) {
                $room['participants'][$participantId]['handRaised'] = (bool) $data['handRaised'];
            }
        }
        $pendingSignals = $room['signals'][$participantId] ?? [];
        $room['signals'][$participantId] = [];

        $sinceTimestamp = (int) ($data['since'] ?? 0);
        $newEvents = array_values(array_filter(
            $room['events'],
            static fn(array $ev): bool => (int) ($ev['timestamp'] ?? 0) >= $sinceTimestamp
        ));

        $response['participants'] = $room['participants'];
        $response['signals'] = $pendingSignals;
        $response['events'] = $newEvents;
        $response['serverTime'] = $now;
        break;

    case 'signal':
        $targetId = sanitizeId((string) ($data['targetId'] ?? ''));
        $signalType = (string) ($data['signalType'] ?? '');
        $payload = $data['payload'] ?? null;
        if ($targetId === '' || !in_array($signalType, ['offer', 'answer', 'candidate'], true) || $payload === null) {
            http_response_code(400);
            $response = ['success' => false, 'error' => 'Invalid signal parameters.'];
            break;
        }
        if (!isset($room['signals'][$targetId])) {
            $room['signals'][$targetId] = [];
        }
        $room['signals'][$targetId][] = [
            'from' => $participantId,
            'type' => $signalType,
            'payload' => $payload,
            'timestamp' => $now,
        ];
        break;

    case 'event':
        $eventType = (string) ($data['eventType'] ?? '');
        $allowedEvents = ['chat', 'reaction', 'hand_raise', 'caption', 'screen_share'];
        if (!in_array($eventType, $allowedEvents, true)) {
            http_response_code(400);
            $response = ['success' => false, 'error' => 'Invalid event type.'];
            break;
        }
        $senderName = (string) ($room['participants'][$participantId]['name'] ?? ($data['senderName'] ?? 'Participant'));
        $payload = is_array($data['payload'] ?? null) ? $data['payload'] : [];
        appendEvent($room, $eventType, $participantId, $senderName, $payload);
        $response['events'] = [end($room['events'])];
        break;

    case 'leave':
        $leftName = (string) ($room['participants'][$participantId]['name'] ?? 'Participant');
        unset($room['participants'][$participantId], $room['signals'][$participantId]);
        appendEvent($room, 'user_left', $participantId, $leftName, ['participantId' => $participantId]);
        break;

    default:
        http_response_code(400);
        $response = ['success' => false, 'error' => 'Unknown action.'];
        break;
}

ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($room, JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);

echo json_encode($response);