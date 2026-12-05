<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$game = isset($_GET['game']) && $_GET['game'] === 'sawit' ? 'sawit' : 'range';

$defaults = [
    'sawit' => [
        ['name' => 'Treven', 'score' => 18, 'mode' => 'SEEDLING'],
        ['name' => 'Raka',   'score' => 54, 'mode' => 'PLANTATION'],
        ['name' => 'Kevin',  'score' => 96, 'mode' => 'ESTATE'],
    ],
    'range' => [
        ['name' => 'Treven', 'score' => 2450, 'mode' => 'TIMED 45S'],
        ['name' => 'Raka',   'score' => 1900, 'mode' => 'PRECISION'],
        ['name' => 'Kevin',  'score' => 1650, 'mode' => 'TIMED 45S'],
    ],
];

$storageFile = __DIR__ . '/scores_' . $game . '.json';

function clipText(string $value, int $maxLen): string {
    $cleaned = preg_replace('/[\x00-\x1F\x7F]/u', '', strip_tags(trim($value)));
    if ($cleaned === null) {
        $cleaned = '';
    }
    return function_exists('mb_substr')
        ? mb_substr($cleaned, 0, $maxLen, 'UTF-8')
        : substr($cleaned, 0, $maxLen);
}

function sortEntries(array $entries, string $game): array {
    usort($entries, static function (array $a, array $b) use ($game): int {
        $sa = (int)($a['score'] ?? 0);
        $sb = (int)($b['score'] ?? 0);
        return $game === 'sawit' ? ($sa <=> $sb) : ($sb <=> $sa);
    });
    return array_slice($entries, 0, 15);
}

function loadEntries(string $file, array $fallback, string $game): array {
    if (!file_exists($file)) {
        return $fallback;
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return $fallback;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || count($decoded) === 0) {
        return $fallback;
    }
    return sortEntries($decoded, $game);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = file_get_contents('php://input');
    $payload = json_decode($rawBody ?: '', true);

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON payload']);
        exit;
    }

    $name = clipText((string)($payload['name'] ?? ''), 18);
    $mode = clipText((string)($payload['mode'] ?? ($game === 'sawit' ? 'SEEDLING' : 'TIMED 45S')), 20);
    $score = isset($payload['score']) && is_numeric($payload['score']) ? (int)$payload['score'] : -1;

    $validScore = $game === 'sawit'
        ? ($score >= 1 && $score <= 9999)
        : ($score >= 0 && $score <= 999999);

    if ($name === '' || !$validScore) {
        http_response_code(422);
        echo json_encode(['error' => 'Invalid name or score']);
        exit;
    }

    $entries = loadEntries($storageFile, $defaults[$game], $game);
    $entries[] = [
        'name'  => $name,
        'score' => $score,
        'mode'  => $mode !== '' ? $mode : ($game === 'sawit' ? 'SEEDLING' : 'TIMED 45S'),
    ];

    $entries = sortEntries($entries, $game);
    @file_put_contents(
        $storageFile,
        json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    echo json_encode($entries, JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(loadEntries($storageFile, $defaults[$game], $game), JSON_UNESCAPED_UNICODE);