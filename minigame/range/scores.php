<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$file = __DIR__ . '/scores.json';
$allowedModes = ['timed', 'precision', 'endless', 'stress'];

function defaultBoard($modes) {
    $board = [];
    foreach ($modes as $m) {
        $board[$m] = [];
    }
    return $board;
}

function cleanName($raw) {
    $name = strip_tags((string)$raw);
    $name = preg_replace('/[^\p{L}\p{N}\s._-]/u', '', $name);
    $name = trim(preg_replace('/\s+/', ' ', $name));
    if ($name === '') {
        return 'Anon';
    }
    return mb_substr($name, 0, 16, 'UTF-8');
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
if (!is_array($data)) {
    $data = defaultBoard($allowedModes);
}
foreach ($allowedModes as $m) {
    if (!isset($data[$m]) || !is_array($data[$m])) {
        $data[$m] = [];
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $mode = isset($payload['mode']) ? (string)$payload['mode'] : '';
    $score = isset($payload['score']) ? (int)$payload['score'] : 0;
    $acc = isset($payload['acc']) ? max(0, min(100, (int)$payload['acc'])) : 0;
    $name = cleanName($payload['name'] ?? 'Anon');

    if (in_array($mode, $allowedModes, true) && $score > 0 && $score <= 250000) {
        $data[$mode][] = [
            'name' => $name,
            'score' => $score,
            'acc' => $acc,
            'date' => gmdate('Y-m-d')
        ];

        usort($data[$mode], function ($a, $b) {
            if ($b['score'] === $a['score']) {
                return ($b['acc'] ?? 0) <=> ($a['acc'] ?? 0);
            }
            return $b['score'] <=> $a['score'];
        });

        $data[$mode] = array_slice($data[$mode], 0, 10);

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