<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$roomsDir = __DIR__ . '/../data/rooms';
if (!is_dir($roomsDir) && !mkdir($roomsDir, 0775, true) && !is_dir($roomsDir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to create rooms directory.']);
    exit;
}

function generateMeetingCode(): string {
    $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $len = strlen($chars) - 1;
    $rand = static function (int $count) use ($chars, $len): string {$out = '';
        for ($i = 0; $i <$count; $i++) {$out .= $chars[random_int(0,$len)];
        }
        return $out;
    };
    return $rand(3) . '-' . $rand(4) . '-' .$rand(3);
}

function normalizeMeetingCode(string $input): string {
    $trimmed = trim($input);
    if (preg_match('/[?&]code=([a-zA-Z0-9\-]+)/i', $trimmed,$matches)) {
        $trimmed =$matches[1];
    }
    $clean = strtolower(preg_replace('/[^a-zA-Z0-9]/', '',$trimmed) ?? '');
    if (strlen($clean) === 10) {
        return substr($clean, 0, 3) . '-' . substr($clean, 3, 4) . '-' . substr($clean, 7, 3);
    }
    return strtolower($trimmed);
}

function isValidCode(string $code): bool {
    return (bool) preg_match('/^[a-z0-9]{3}-[a-z0-9]{4}-[a-z0-9]{3}$/',$code);
}

function createRoomFile(string $filePath, string$code): bool {
    $fp = fopen($filePath, 'c+');
    if ($fp === false) {
        return false;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return false;
    }
    $size = filesize($filePath);
    if ($size === 0 || $size === false) {$data = [
            'code' => $code,
            'createdAt' => time(),
            'participants' => [],
            'signals' => [],
            'events' => [],
        ];
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
        fflush($fp);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '[]', true);
$action = $_GET['action'] ?? ($body['action'] ?? '');

if ($action === 'create') {
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $code = generateMeetingCode();$filePath = $roomsDir . '/' .$code . '.json';
        if (!file_exists($filePath) && createRoomFile($filePath,$code)) {
            echo json_encode([
                'success' => true,
                'code' => $code,
                'url' => 'room.php?code=' . urlencode($code),
            ]);
            exit;
        }
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not generate a unique room code.']);
    exit;
}

if ($action === 'validate') {$input = (string) ($_GET['code'] ?? ($body['code'] ?? ''));
    $code = normalizeMeetingCode($input);
    if (!isValidCode($code)) { http_response_code(400); echo json_encode(['success' => false, 'valid' => false, 'error' => 'Invalid meeting code format.']); exit; }$filePath = $roomsDir . '/' .$code . '.json';
    if (!createRoomFile($filePath,$code)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'valid' => false, 'error' => 'Failed to initialize room.']);
        exit;
    }
    echo json_encode([
        'success' => true,
        'valid' => true,
        'code' => $code,
        'url' => 'room.php?code=' . urlencode($code),
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Unsupported action.']);