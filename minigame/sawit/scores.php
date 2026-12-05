<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$file = __DIR__ . '/scores.json';$defaultBoards = [
    'seedling_9x9_10',
    'plantation_16x16_40',
    'estate_16x30_99'
];

function cleanName($raw) {
    $name = strip_tags((string)$raw);
    $name = preg_replace('/[^\p{L}\p{N}\s._-]/u', '',$name);
    $name = trim(preg_replace('/\s+/', ' ',$name));
    if ($name === '') {
        return 'Anon';
    }
    return mb_substr($name, 0, 16, 'UTF-8');
}

function validBoardKey($raw) {
    $key = strtolower(trim((string)$raw));
    return preg_match('/^[a-z0-9_]{3,36}$/', $key) ?$key : '';
}

$fp = fopen($file, 'c+');
if (!$fp) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Storage unavailable']);
    exit;
}

flock($fp, LOCK_EX);
$rawContent = stream_get_contents($fp);
$data = json_decode($rawContent, true);
if (!is_array($data)) {$data = [];
}
foreach ($defaultBoards as$b) {
    if (!isset($data[$b]) || !is_array($data[$b])) {
        $data[$b] = [];
    }
}

$method =$_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {$payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        $payload =$_POST;
    }

    $board = validBoardKey($payload['board'] ?? '');$sec = isset($payload['sec']) ? (int)$payload['sec'] : 0;
    $name = cleanName($payload['name'] ?? 'Anon');

    if ($board !== '' && $sec >= 1 &&$sec <= 999) {
        if (!isset($data[$board]) || !is_array($data[$board])) {
            $data[$board] = [];
        }

        $data[$board][] = [
            'name' => $name,
            'sec' => $sec,
            'date' => gmdate('Y-m-d')
        ];

        usort($data[$board], function ($a,$b) {
            return $a['sec'] <=>$b['sec'];
        });

        $data[$board] = array_slice($data[$board], 0, 10);

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
    }
}

flock($fp, LOCK_UN);
fclose($fp);

echo json_encode([
    'ok' => true,
    'boards' => $data
], JSON_UNESCAPED_UNICODE);