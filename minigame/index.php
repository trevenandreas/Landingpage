<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

$scoreFile = __DIR__ . '/minigame_scores.json';

function loadAllScores(string $file): array
{
    $default = ['sawit' => [], 'range' => []];
    if (!is_file($file)) {
        return $default;
    }
    $raw = @file_get_contents($file);
    if (!is_string($raw)) {
        return $default;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $default;
    }
    return [
        'sawit' => is_array($decoded['sawit'] ?? null) ? $decoded['sawit'] : [],
        'range' => is_array($decoded['range'] ?? null) ? $decoded['range'] : [],
    ];
}

// Built-in JSON score API (GET = fetch leaderboards, POST = save score)
if (isset($_GET['api']) && $_GET['api'] === 'scores') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(['ok' => true, 'scores' => loadAllScores($scoreFile)]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
        if ($contentLength > 4096) {
            http_response_code(413);
            echo json_encode(['ok' => false, 'error' => 'Payload too large']);
            exit;
        }

        // Per-IP 2-second cooldown against automated score flooding
        $ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $rateFile = rtrim(sys_get_temp_dir(), '/\\') . '/onlyven_mg_' . substr($ipHash, 0, 24) . '.txt';
        $now = time();
        if (is_file($rateFile)) {
            $lastTs = (int)@file_get_contents($rateFile);
            if ($lastTs > 0 && ($now - $lastTs) < 2) {
                http_response_code(429);
                echo json_encode(['ok' => false, 'error' => 'Too fast']);
                exit;
            }
        }
        @file_put_contents($rateFile, (string)$now, LOCK_EX);

        $game = ($_POST['game'] ?? '') === 'range' ? 'range' : 'sawit';
        $rawName = preg_replace('/[\x00-\x1F\x7F]/u', '', strip_tags(trim((string)($_POST['name'] ?? ''))));
        if ($rawName === null || $rawName === '') {
            $rawName = 'Player';
        }
        $name = function_exists('mb_substr')
            ? mb_substr($rawName, 0, 18, 'UTF-8')
            : substr($rawName, 0, 18);

        $tierInput = trim((string)($_POST['tier'] ?? ''));
        $value = (int)($_POST['value'] ?? 0);

        $data = loadAllScores($scoreFile);

        if ($game === 'sawit') {
            $allowedTiers = ['Biji Sawit', 'Anak Sawit', 'Raja Sawit'];
            if (!in_array($tierInput, $allowedTiers, true) || $value < 1 || $value > 9999) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Invalid score']);
                exit;
            }
            $data['sawit'][] = [
                'name'  => $name,
                'tier'  => $tierInput,
                'value' => $value,
                'ts'    => $now,
            ];
            usort($data['sawit'], static fn(array $a, array $b): int => ($a['value'] <=> $b['value']));
            $data['sawit'] = array_slice($data['sawit'], 0, 15);
        } else {
            $allowedModes = ['Timed', 'Precision', 'Endless'];
            if (!in_array($tierInput, $allowedModes, true) || $value < 1 || $value > 999999) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Invalid score']);
                exit;
            }
            $data['range'][] = [
                'name'  => $name,
                'tier'  => $tierInput,
                'value' => $value,
                'ts'    => $now,
            ];
            usort($data['range'], static fn(array $a, array $b): int => ($b['value'] <=> $a['value']));
            $data['range'] = array_slice($data['range'], 0, 15);
        }

        @file_put_contents(
            $scoreFile,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
            LOCK_EX
        );

        echo json_encode(['ok' => true, 'scores' => $data]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title>MINIGAME // ONLYVEN.CLICK</title>
  <meta name="description" content="Browser mini-games by Treven: Sawit Sweeper & Ballistic Range." />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230B0C0E'/%3E%3Ccircle cx='11' cy='16' r='4' fill='%2310B981'/%3E%3Ccircle cx='21' cy='16' r='4' fill='%23FF5500'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root {
      --bg: #F6F6F3;
      --surface: rgba(255, 255, 255, 0.90);
      --surface-solid: #FFFFFF;
      --surface-sub: #F0EFEA;
      --ink: #111215;
      --ink-muted: #5C606A;
      --border: #DCDAD2;
      --border-strong: #B8B5AA;
      --emerald: #0D9488;
      --orange: #EA580C;
      --dot-rgb: 17, 18, 21;
      --dot-active-rgb: 234, 88, 12;
      --font-sans: 'Space Grotesk', -apple-system, BlinkMacSystemFont, sans-serif;
      --font-mono: 'JetBrains Mono', monospace;
    }

    [data-theme="dark"] {
      --bg: #0B0C0E;
      --surface: rgba(18, 20, 24, 0.88);
      --surface-solid: #121418;
      --surface-sub: #181B20;
      --ink: #F1F2F4;
      --ink-muted: #8E94A0;
      --border: #232730;
      --border-strong: #343A46;
      --emerald: #10B981;
      --orange: #FF5500;
      --dot-rgb: 241, 242, 244;
      --dot-active-rgb: 255, 85, 0;
    }

    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    html, body {
      min-height: 100vh;
      background-color: var(--bg);
      color: var(--ink);
      font-family: var(--font-sans);
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
      transition: background-color 0.2s ease, color 0.2s ease;
    }

    button {
      touch-action: manipulation;
    }

    #dotCanvas {
      position: fixed;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      pointer-events: none;
    }

    .shell {
      position: relative;
      z-index: 1;
    }

    .wrap {
      width: 100%;
      max-width: 1060px;
      margin: 0 auto;
      padding: 0 16px;
    }
    @media (min-width: 768px) {
      .wrap { padding: 0 28px; }
    }

    /* Sticky Topbar */
    .topbar {
      position: sticky;
      top: 0;
      z-index: 50;
      background: color-mix(in srgb, var(--bg) 84%, transparent);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 56px;
      gap: 8px;
    }
    .brand {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      text-decoration: none;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.04em;
      white-space: nowrap;
    }
    .brand:hover { color: var(--emerald); }

    .nav-right {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .pill-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 32px;
      padding: 0 10px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
      transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    }
    .pill-btn:hover:not(:disabled) { border-color: var(--border-strong); }
    .pill-btn:disabled {
      opacity: 0.45;
      cursor: default;
    }
    .pill-btn.reload-ready {
      border-color: var(--orange);
      color: var(--orange);
    }
    .pill-btn.reloading-active {
      background: var(--orange);
      border-color: var(--orange);
      color: #FFFFFF;
    }
    .sfx-off { color: var(--ink-muted); }

    .lang-group {
      display: inline-flex;
      height: 32px;
      padding: 2px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
    }
    .lang-btn {
      height: 26px;
      padding: 0 7px;
      border: none;
      border-radius: 4px;
      background: transparent;
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
    }
    .lang-btn.active {
      background: var(--ink);
      color: var(--bg);
    }

    /* Views */
    .view {
      padding: 28px 0 42px;
    }
    .view.hidden {
      display: none;
    }

    /* =========================================
       VIEW 1: GAME LIST HUB
       ========================================= */
    .hub-head {
      margin-bottom: 22px;
    }
    .eyebrow {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      color: var(--ink-muted);
      margin-bottom: 6px;
    }
    .hub-title {
      font-size: clamp(1.6rem, 3.6vw, 2.2rem);
      font-weight: 700;
      letter-spacing: -0.03em;
    }
    .hub-sub {
      margin-top: 6px;
      font-size: 14px;
      color: var(--ink-muted);
      max-width: 560px;
      line-height: 1.5;
    }

    .games-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 18px;
    }
    @media (min-width: 760px) {
      .games-grid {
        grid-template-columns: 1fr 1fr;
        gap: 22px;
      }
    }

    .game-card {
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 20px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 14px;
      transition: border-color 0.15s ease, transform 0.15s ease;
    }
    .game-card:hover {
      border-color: var(--border-strong);
      transform: translateY(-2px);
    }
    .game-card-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .game-num {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
    }
    .num-emerald { color: var(--emerald); }
    .num-orange { color: var(--orange); }

    .game-badge {
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      padding: 3px 7px;
      border-radius: 4px;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      color: var(--ink-muted);
    }
    .game-title {
      font-size: 1.35rem;
      font-weight: 700;
      margin-top: 6px;
      letter-spacing: -0.02em;
    }
    .game-desc {
      margin-top: 6px;
      font-size: 13.5px;
      line-height: 1.5;
      color: var(--ink-muted);
    }
    .mode-pills {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-top: 12px;
    }
    .mode-pill {
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 600;
      padding: 3px 8px;
      border-radius: 4px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      color: var(--ink);
    }

    .play-launch-btn {
      width: 100%;
      height: 40px;
      border-radius: 6px;
      border: none;
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      color: #FFFFFF;
      cursor: pointer;
      transition: opacity 0.15s ease;
    }
    .play-launch-btn:hover { opacity: 0.9; }
    .btn-emerald { background: var(--emerald); }
    .btn-orange { background: var(--orange); }

    /* =========================================
       GAME WORKSPACE HEADER & CONTROLS
       ========================================= */
    .game-topbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 16px;
    }
    .back-list-btn {
      height: 34px;
      padding: 0 12px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
    }
    .back-list-btn:hover { border-color: var(--border-strong); }

    .panel {
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 16px;
      margin-bottom: 18px;
      user-select: none;
      -webkit-user-select: none;
    }
    @media (min-width: 768px) {
      .panel { padding: 20px; }
    }

    .toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 14px;
    }
    .tier-group {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }
    .tier-btn {
      height: 32px;
      padding: 0 11px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
    }
    .tier-btn.active-emerald {
      background: var(--emerald);
      border-color: var(--emerald);
      color: #FFFFFF;
    }
    .tier-btn.active-orange {
      background: var(--orange);
      border-color: var(--orange);
      color: #FFFFFF;
    }

    .hud-strip {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
    }
    .hud-box {
      height: 32px;
      padding: 0 10px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
    }

    /* Sawit Sweeper Board */
    .board-scroll {
      width: 100%;
      overflow-x: auto;
      padding: 6px 0;
      display: flex;
      justify-content: center;
    }
    .sawit-grid {
      display: grid;
      gap: 4px;
      user-select: none;
      -webkit-user-select: none;
    }
    .tile {
      width: 31px;
      height: 31px;
      border-radius: 4px;
      border: 1px solid var(--border-strong);
      background: var(--surface-solid);
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 13px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background-color 0.1s ease, border-color 0.1s ease, transform 0.08s ease;
    }
    .tile:hover:not(.revealed) {
      border-color: var(--emerald);
    }
    .tile.revealed {
      background: var(--surface-sub);
      border-color: var(--border);
      cursor: default;
    }
    .tile.revealed.chordable {
      cursor: pointer;
    }
    .tile.revealed.chordable:hover {
      border-color: var(--emerald);
    }
    .tile.chord-hint {
      border-color: var(--orange) !important;
      transform: scale(0.93);
    }
    .tile.flagged {
      border-color: var(--emerald);
      color: var(--emerald);
    }
    .tile.boom {
      background: var(--orange);
      border-color: var(--orange);
      color: #FFFFFF;
    }
    .n1 { color: #3B82F6; }
    .n2 { color: #10B981; }
    .n3 { color: #F97316; }
    .n4 { color: #A855F7; }
    .n5 { color: #EF4444; }
    .n6 { color: #06B6D4; }

    .win-banner {
      margin-top: 12px;
      padding: 12px;
      border-radius: 6px;
      background: var(--surface-sub);
      border: 1px solid var(--emerald);
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      font-family: var(--font-mono);
      font-size: 12px;
    }
    .win-banner.hidden { display: none; }
    .name-input {
      height: 32px;
      padding: 0 10px;
      border-radius: 5px;
      border: 1px solid var(--border-strong);
      background: var(--surface-solid);
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      outline: none;
      user-select: text;
      -webkit-user-select: text;
    }

    /* Ballistic Range Canvas */
    .range-wrap {
      width: 100%;
      border-radius: 8px;
      overflow: hidden;
      border: 1px solid var(--border-strong);
      background: #0F131C;
      user-select: none;
      -webkit-user-select: none;
      -webkit-touch-callout: none;
    }
    #rangeCanvas {
      display: block;
      width: 100%;
      height: 360px;
      cursor: crosshair;
      touch-action: none;
      user-select: none;
      -webkit-user-select: none;
      -webkit-touch-callout: none;
    }
    @media (min-width: 768px) {
      #rangeCanvas { height: 420px; }
    }

    /* Leaderboard Card */
    .lb-panel {
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 16px;
    }
    @media (min-width: 768px) {
      .lb-panel { padding: 20px; }
    }
    .lb-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 14px;
    }
    .lb-title {
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.05em;
      color: var(--ink);
    }
    .lb-sub {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      color: var(--emerald);
    }
    .lb-list {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .lb-row {
      display: grid;
      grid-template-columns: 44px 1fr auto 58px;
      align-items: center;
      gap: 10px;
      padding: 10px 14px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      font-family: var(--font-mono);
      font-size: 12px;
    }
    .lb-rank {
      color: var(--orange);
      font-weight: 700;
    }
    .lb-name {
      color: var(--ink);
      font-weight: 700;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .lb-tier {
      padding: 3px 8px;
      border-radius: 4px;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      color: var(--ink-muted);
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      white-space: nowrap;
    }
    .lb-val {
      text-align: right;
      color: var(--emerald);
      font-weight: 700;
    }
    .lb-empty {
      padding: 16px;
      text-align: center;
      font-family: var(--font-mono);
      font-size: 12px;
      color: var(--ink-muted);
      border: 1px dashed var(--border);
      border-radius: 6px;
    }

    /* Walking Pixel Duck Pet Lane */
    .duck-lane {
      position: relative;
      width: 100%;
      height: 64px;
      border-top: 1px solid var(--border);
      background: color-mix(in srgb, var(--surface-solid) 72%, transparent);
      overflow: hidden;
    }
    .duck-pet {
      position: absolute;
      bottom: 8px;
      left: 0;
      width: 34px;
      height: 34px;
      cursor: pointer;
      user-select: none;
      will-change: transform;
    }
    .duck-pet svg {
      width: 100%;
      height: 100%;
      display: block;
    }
    .duck-pet.flip svg {
      transform: scaleX(-1);
    }
    .duck-bubble {
      position: absolute;
      bottom: 38px;
      left: 50%;
      transform: translateX(-50%);
      padding: 2px 6px;
      background: var(--ink);
      color: var(--bg);
      border-radius: 3px;
      font-family: var(--font-mono);
      font-size: 9px;
      font-weight: 700;
      white-space: nowrap;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.15s ease;
    }
    .duck-bubble.show { opacity: 1; }
  </style>
</head>
<body>
  <canvas id="dotCanvas" aria-hidden="true"></canvas>

  <div class="shell">
    <header class="topbar">
      <div class="wrap topbar-inner">
        <a href="../" class="brand">
          <span>← ONLYVEN.CLICK // MINIGAME</span>
        </a>

        <div class="nav-right">
          <button type="button" class="pill-btn" id="sfxBtn">SFX: ON</button>
          <div class="lang-group" role="group" aria-label="Language">
            <button type="button" class="lang-btn active" data-lang="en">EN</button>
            <button type="button" class="lang-btn" data-lang="id">ID</button>
          </div>
          <button type="button" class="pill-btn" id="themeBtn" aria-label="Toggle Theme">☀ / ☾</button>
        </div>
      </div>
    </header>

    <main class="wrap">
      <!-- =========================================
           VIEW 1: GAME LIST HUB (DEFAULT ENTRY VIEW)
           ========================================= -->
      <section class="view" id="hubView">
        <div class="hub-head">
          <div class="eyebrow" data-i18n="hub.eyebrow">ONLYVEN // ARCADE</div>
          <h1 class="hub-title" data-i18n="hub.title">Choose a Minigame</h1>
          <p class="hub-sub" data-i18n="hub.sub">
            Pick a game from the list below to play in your browser and post your best score.
          </p>
        </div>

        <div class="games-grid">
          <!-- Game 1: Sawit Sweeper -->
          <article class="game-card">
            <div>
              <div class="game-card-top">
                <span class="game-num num-emerald">01 // PUZZLE</span>
                <span class="game-badge" data-i18n="hub.tag1">MINESWEEPER</span>
              </div>
              <h2 class="game-title">Sawit Sweeper</h2>
              <p class="game-desc" data-i18n="hub.desc1">
                Clear the plantation without triggering hidden sawit palms. Choose from Biji Sawit, Anak Sawit, or Raja Sawit tiers.
              </p>
              <div class="mode-pills">
                <span class="mode-pill">Biji Sawit (9×9)</span>
                <span class="mode-pill">Anak Sawit (14×12)</span>
                <span class="mode-pill">Raja Sawit (18×14)</span>
              </div>
            </div>
            <button type="button" class="play-launch-btn btn-emerald" id="openSawitBtn" data-i18n="hub.play1">
              Play Sawit Sweeper →
            </button>
          </article>

          <!-- Game 2: Ballistic Range -->
          <article class="game-card">
            <div>
              <div class="game-card-top">
                <span class="game-num num-orange">02 // AIM &amp; STRESS</span>
                <span class="game-badge" data-i18n="hub.tag2">SHOOTING RANGE</span>
              </div>
              <h2 class="game-title">Ballistic Range</h2>
              <p class="game-desc" data-i18n="hub.desc2">
                8-round auto-reload target practice across Timed, Precision, and Endless modes—or switch to the unlimited LMG Stress Swarm.
              </p>
              <div class="mode-pills">
                <span class="mode-pill">Timed (30s)</span>
                <span class="mode-pill">Precision</span>
                <span class="mode-pill">Endless</span>
                <span class="mode-pill">LMG Stress</span>
              </div>
            </div>
            <button type="button" class="play-launch-btn btn-orange" id="openRangeBtn" data-i18n="hub.play2">
              Play Ballistic Range →
            </button>
          </article>
        </div>
      </section>

      <!-- =========================================
           VIEW 2: SAWIT SWEEPER
           ========================================= -->
      <section class="view hidden" id="sawitView">
        <div class="game-topbar">
          <button type="button" class="back-list-btn" id="backFromSawit" data-i18n="nav.backList">← Games List</button>
          <div class="eyebrow" style="margin:0;">01 // SAWIT SWEEPER</div>
        </div>

        <div class="panel">
          <div class="toolbar">
            <div class="tier-group" id="sawitTierGroup">
              <button type="button" class="tier-btn active-emerald" data-tier="Biji Sawit">Biji Sawit</button>
              <button type="button" class="tier-btn" data-tier="Anak Sawit">Anak Sawit</button>
              <button type="button" class="tier-btn" data-tier="Raja Sawit">Raja Sawit</button>
            </div>

            <div class="hud-strip">
              <div class="hud-box">🌴 <span id="sawitMinesLeft">10</span></div>
              <div class="hud-box">⏱ <span id="sawitTimer">0s</span></div>
              <button type="button" class="pill-btn" id="sawitTouchModeBtn">TAP: DIG</button>
              <button type="button" class="pill-btn" id="sawitRestartBtn" data-i18n="sawit.restart">Restart</button>
            </div>
          </div>

          <div class="board-scroll">
            <div class="sawit-grid" id="sawitGrid" role="grid" aria-label="Sawit Sweeper Board"></div>
          </div>

          <!-- Win Score Submission -->
          <div class="win-banner hidden" id="sawitWinBanner">
            <span id="sawitWinText">Cleared in 14s!</span>
            <form id="sawitScoreForm" style="display:flex; gap:6px; flex-wrap:wrap;">
              <input type="text" class="name-input" id="sawitNameInput" maxlength="18" placeholder="Your name..." required />
              <button type="submit" class="pill-btn" style="background:var(--emerald); border-color:var(--emerald); color:#fff;" data-i18n="lb.save">Save Score</button>
            </form>
          </div>
        </div>

        <!-- Sawit Leaderboard -->
        <div class="lb-panel">
          <div class="lb-header">
            <h2 class="lb-title" data-i18n="lb.sawitTitle">FASTEST SAWIT CLEARANCES</h2>
            <span class="lb-sub" data-i18n="lb.topBadge">TOP SCORES</span>
          </div>
          <div class="lb-list" id="sawitLbList"></div>
        </div>
      </section>

      <!-- =========================================
           VIEW 3: BALLISTIC RANGE
           ========================================= -->
      <section class="view hidden" id="rangeView">
        <div class="game-topbar">
          <button type="button" class="back-list-btn" id="backFromRange" data-i18n="nav.backList">← Games List</button>
          <div class="eyebrow" style="margin:0;">02 // BALLISTIC RANGE</div>
        </div>

        <div class="panel" id="rangePanel">
          <div class="toolbar">
            <div class="tier-group" id="rangeModeGroup">
              <button type="button" class="tier-btn active-orange" data-mode="Timed">Timed (30s)</button>
              <button type="button" class="tier-btn" data-mode="Precision">Precision</button>
              <button type="button" class="tier-btn" data-mode="Endless">Endless</button>
              <button type="button" class="tier-btn" data-mode="LMG Stress">LMG Stress</button>
            </div>

            <div class="hud-strip">
              <div class="hud-box"><span data-i18n="range.scoreLbl">SCORE</span>: <span id="rangeScore">0</span></div>
              <div class="hud-box"><span data-i18n="range.ammoLbl">MAG</span>: <span id="rangeAmmo">8/8</span></div>
              <div class="hud-box" id="rangeTimeBox">⏱ <span id="rangeClock">30s</span></div>
              <button type="button" class="pill-btn" id="rangeReloadBtn" data-i18n="range.reload">Reload [R]</button>
              <button type="button" class="pill-btn" id="rangeRestartBtn" data-i18n="sawit.restart">Restart</button>
            </div>
          </div>

          <div class="range-wrap" id="rangeWrap">
            <canvas id="rangeCanvas"></canvas>
          </div>

          <!-- Range Game-Over Score Submission -->
          <div class="win-banner hidden" id="rangeEndBanner" style="border-color:var(--orange);">
            <span id="rangeEndText">Round finished!</span>
            <form id="rangeScoreForm" style="display:flex; gap:6px; flex-wrap:wrap;">
              <input type="text" class="name-input" id="rangeNameInput" maxlength="18" placeholder="Your name..." required />
              <button type="submit" class="pill-btn" style="background:var(--orange); border-color:var(--orange); color:#fff;" data-i18n="lb.save">Save Score</button>
            </form>
          </div>
        </div>

        <!-- Range Leaderboard -->
        <div class="lb-panel">
          <div class="lb-header">
            <h2 class="lb-title" data-i18n="lb.rangeTitle">TOP BALLISTIC RANGE SCORES</h2>
            <span class="lb-sub" style="color:var(--orange);" data-i18n="lb.topBadge">TOP SCORES</span>
          </div>
          <div class="lb-list" id="rangeLbList"></div>
        </div>
      </section>
    </main>

    <!-- Walking Pixel Duck Pet Lane -->
    <div class="duck-lane" id="duckLane" aria-hidden="true">
      <div class="duck-pet" id="duckPet" title="Quack">
        <div class="duck-bubble" id="duckBubble">QUACK!</div>
        <svg viewBox="0 0 16 16" shape-rendering="crispEdges">
          <rect x="6" y="2" width="5" height="4" fill="#FACC15" />
          <rect x="3" y="6" width="9" height="5" fill="#FACC15" />
          <rect x="2" y="7" width="2" height="3" fill="#EAB308" />
          <rect x="5" y="7" width="4" height="3" fill="#EAB308" />
          <rect x="9" y="3" width="1" height="1" fill="#111111" />
          <rect x="11" y="4" width="3" height="2" fill="#FF5500" />
          <rect x="5" y="11" width="2" height="3" fill="#FF5500" />
          <rect x="8" y="11" width="2" height="3" fill="#FF5500" />
        </svg>
      </div>
    </div>
  </div>

  <script>
    (function () {
      /* =========================================
         1. INTERACTIVE CURSOR + CLICK-RIPPLE DOTS
         ========================================= */
      const dotCanvas = document.getElementById('dotCanvas');
      const dCtx = dotCanvas.getContext('2d');
      let cw = 0, ch = 0;
      const mouse = { x: -9999, y: -9999, tx: -9999, ty: -9999 };
      const parallax = { x: 0, y: 0 };
      const ripples = [];

      function resizeDots() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        cw = window.innerWidth;
        ch = window.innerHeight;
        dotCanvas.width = cw * dpr;
        dotCanvas.height = ch * dpr;
        dCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }

      window.addEventListener('resize', resizeDots);
      window.addEventListener('mousemove', (e) => {
        mouse.tx = e.clientX;
        mouse.ty = e.clientY;
      }, { passive: true });
      window.addEventListener('touchmove', (e) => {
        if (e.touches && e.touches[0]) {
          mouse.tx = e.touches[0].clientX;
          mouse.ty = e.touches[0].clientY;
        }
      }, { passive: true });
      window.addEventListener('pointerdown', (e) => {
        if (ripples.length >= 6) ripples.shift();
        ripples.push({ x: e.clientX, y: e.clientY, start: performance.now(), maxRadius: 270, duration: 740 });
      }, { passive: true });

      resizeDots();

      function renderDots(now) {
        mouse.x += (mouse.tx - mouse.x) * 0.16;
        mouse.y += (mouse.ty - mouse.y) * 0.16;

        if (mouse.x > -1000) {
          const targetPx = ((mouse.x / Math.max(1, cw)) - 0.5) * -14;
          const targetPy = ((mouse.y / Math.max(1, ch)) - 0.5) * -14;
          parallax.x += (targetPx - parallax.x) * 0.08;
          parallax.y += (targetPy - parallax.y) * 0.08;
        } else {
          parallax.x *= 0.94;
          parallax.y *= 0.94;
        }

        const activeRipples = [];
        for (let i = ripples.length - 1; i >= 0; i--) {
          const rp = ripples[i];
          const elapsed = now - rp.start;
          if (elapsed >= rp.duration) {
            ripples.splice(i, 1);
          } else {
            const p = elapsed / rp.duration;
            activeRipples.push({
              x: rp.x,
              y: rp.y,
              radius: (1 - Math.pow(1 - p, 3)) * rp.maxRadius,
              band: 46,
              fade: (1 - p) * (1 - p)
            });
          }
        }

        dCtx.clearRect(0, 0, cw, ch);
        const styles = getComputedStyle(document.documentElement);
        const dotRgb = styles.getPropertyValue('--dot-rgb').trim() || '241, 242, 244';
        const activeRgb = styles.getPropertyValue('--dot-active-rgb').trim() || '255, 85, 0';

        const spacing = 28;
        const hoverRadius = 135;
        const hoverRadiusSq = hoverRadius * hoverRadius;
        const startX = (parallax.x % spacing) - spacing;
        const startY = (parallax.y % spacing) - spacing;

        for (let gx = startX; gx < cw + spacing; gx += spacing) {
          for (let gy = startY; gy < ch + spacing; gy += spacing) {
            let offsetX = 0, offsetY = 0, boost = 0;

            const dx = gx - mouse.x;
            const dy = gy - mouse.y;
            const distSq = dx * dx + dy * dy;
            if (distSq < hoverRadiusSq && distSq > 0.001) {
              const dist = Math.sqrt(distSq);
              const t = 1 - dist / hoverRadius;
              offsetX += (dx / dist) * (t * 7);
              offsetY += (dy / dist) * (t * 7);
              boost = Math.max(boost, t);
            }

            for (let rIdx = 0; rIdx < activeRipples.length; rIdx++) {
              const rp = activeRipples[rIdx];
              const rdx = gx - rp.x;
              const rdy = gy - rp.y;
              const outer = rp.radius + rp.band;
              if (Math.abs(rdx) > outer || Math.abs(rdy) > outer) continue;
              const rDist = Math.sqrt(rdx * rdx + rdy * rdy);
              const delta = Math.abs(rDist - rp.radius);
              if (delta < rp.band && rDist > 0.001) {
                const wave = (1 - delta / rp.band) * rp.fade;
                offsetX += (rdx / rDist) * (wave * 7.5);
                offsetY += (rdy / rDist) * (wave * 7.5);
                boost = Math.max(boost, wave);
              }
            }

            if (boost > 0.01) {
              dCtx.fillStyle = `rgba(${activeRgb}, ${Math.min(0.85, 0.18 + boost * 0.6).toFixed(3)})`;
              dCtx.beginPath();
              dCtx.arc(gx + offsetX, gy + offsetY, 1.15 + boost * 1.4, 0, Math.PI * 2);
              dCtx.fill();
            } else {
              dCtx.fillStyle = `rgba(${dotRgb}, 0.14)`;
              dCtx.fillRect(gx - 0.8, gy - 0.8, 1.6, 1.6);
            }
          }
        }
      }

      /* =========================================
         2. THEME, AUDIO & BILINGUAL (EN / ID)
         ========================================= */
      const htmlEl = document.documentElement;
      const savedTheme = localStorage.getItem('onlyven_theme');
      if (savedTheme) htmlEl.setAttribute('data-theme', savedTheme);

      document.getElementById('themeBtn').addEventListener('click', () => {
        const next = htmlEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        htmlEl.setAttribute('data-theme', next);
        localStorage.setItem('onlyven_theme', next);
      });

      let sfxEnabled = true;
      let audioCtx = null;
      const sfxBtn = document.getElementById('sfxBtn');
      sfxBtn.addEventListener('click', () => {
        sfxEnabled = !sfxEnabled;
        sfxBtn.classList.toggle('sfx-off', !sfxEnabled);
        sfxBtn.textContent = sfxEnabled ? 'SFX: ON' : 'SFX: OFF';
      });

      function playTone(freq, dur, type = 'triangle', gainVal = 0.05) {
        if (!sfxEnabled) return;
        try {
          if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
          if (audioCtx.state === 'suspended') audioCtx.resume();
          const osc = audioCtx.createOscillator();
          const gain = audioCtx.createGain();
          osc.type = type;
          osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
          osc.frequency.exponentialRampToValueAtTime(Math.max(45, freq * 0.35), audioCtx.currentTime + dur);
          gain.gain.setValueAtTime(gainVal, audioCtx.currentTime);
          gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + dur);
          osc.connect(gain);
          gain.connect(audioCtx.destination);
          osc.start();
          osc.stop(audioCtx.currentTime + dur);
        } catch (_) {}
      }

      function playLmgShot() {
        playTone(150 + Math.random() * 45, 0.055, 'sawtooth', 0.06);
      }

      const dict = {
        en: {
          'hub.eyebrow': 'ONLYVEN // ARCADE',
          'hub.title': 'Choose a Minigame',
          'hub.sub': 'Pick a game from the list below to play in your browser and post your best score.',
          'hub.tag1': 'MINESWEEPER',
          'hub.desc1': 'Clear the plantation without triggering hidden sawit palms. Choose from Biji Sawit, Anak Sawit, or Raja Sawit tiers.',
          'hub.play1': 'Play Sawit Sweeper →',
          'hub.tag2': 'SHOOTING RANGE',
          'hub.desc2': '8-round auto-reload target practice across Timed, Precision, and Endless modes—or switch to the unlimited LMG Stress Swarm.',
          'hub.play2': 'Play Ballistic Range →',
          'nav.backList': '← Games List',
          'sawit.restart': 'Restart',
          'lb.save': 'Save Score',
          'lb.sawitTitle': 'FASTEST SAWIT CLEARANCES',
          'lb.rangeTitle': 'TOP BALLISTIC RANGE SCORES',
          'lb.topBadge': 'TOP SCORES',
          'range.scoreLbl': 'SCORE',
          'range.ammoLbl': 'MAG',
          'range.reload': 'Reload [R]'
        },
        id: {
          'hub.eyebrow': 'ONLYVEN // ARCADE',
          'hub.title': 'Pilih Minigame',
          'hub.sub': 'Pilih game dari daftar di bawah untuk langsung bermain di browser dan catat rekor terbaikmu.',
          'hub.tag1': 'MINESWEEPER',
          'hub.desc1': 'Bersihkan lahan tanpa meledakkan pohon sawit tersembunyi. Tersedia tingkat Biji Sawit, Anak Sawit, dan Raja Sawit.',
          'hub.play1': 'Main Sawit Sweeper →',
          'hub.tag2': 'ARENA TEMBAK',
          'hub.desc2': 'Latihan tembak 8 peluru auto-reload dalam mode Timed, Precision, Endless—atau mode LMG Stress Swarm tanpa batas peluru.',
          'hub.play2': 'Main Ballistic Range →',
          'nav.backList': '← Daftar Game',
          'sawit.restart': 'Ulangi',
          'lb.save': 'Simpan Skor',
          'lb.sawitTitle': 'WAKTU TERCEPAT MEMBANTAI SAWIT',
          'lb.rangeTitle': 'SKOR TERTINGGI BALLISTIC RANGE',
          'lb.topBadge': 'REKOR TERBAIK',
          'range.scoreLbl': 'SKOR',
          'range.ammoLbl': 'PELURU',
          'range.reload': 'Isi Ulang [R]'
        }
      };

      let lang = 'en';
      let tapModeFlag = false;

      function updateTapModeLabel() {
        const btn = document.getElementById('sawitTouchModeBtn');
        if (lang === 'id') {
          btn.textContent = tapModeFlag ? 'TAP: TANDAI 🚩' : 'TAP: GALI';
        } else {
          btn.textContent = tapModeFlag ? 'TAP: FLAG 🚩' : 'TAP: DIG';
        }
      }

      document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          lang = btn.dataset.lang;
          htmlEl.setAttribute('lang', lang);
          document.querySelectorAll('.lang-btn').forEach(b => b.classList.toggle('active', b.dataset.lang === lang));
          document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (dict[lang][key]) el.textContent = dict[lang][key];
          });
          updateTapModeLabel();
          updateRangeReloadButton();
        });
      });

      /* =========================================
         3. VIEW SWITCHING (ALWAYS OPENS GAME LIST)
         ========================================= */
      const hubView = document.getElementById('hubView');
      const sawitView = document.getElementById('sawitView');
      const rangeView = document.getElementById('rangeView');
      let activeView = 'hub';

      function showView(target) {
        activeView = target;
        hubView.classList.toggle('hidden', target !== 'hub');
        sawitView.classList.toggle('hidden', target !== 'sawit');
        rangeView.classList.toggle('hidden', target !== 'range');
        if (target === 'sawit') {
          initSawitGame();
        } else if (target === 'range') {
          resizeRangeCanvas();
          initRangeGame();
        }
      }

      document.getElementById('openSawitBtn').addEventListener('click', () => showView('sawit'));
      document.getElementById('openRangeBtn').addEventListener('click', () => showView('range'));
      document.getElementById('backFromSawit').addEventListener('click', () => showView('hub'));
      document.getElementById('backFromRange').addEventListener('click', () => showView('hub'));

      /* =========================================
         4. LEADERBOARD SYNC
         ========================================= */
      let leaderboardData = {
        sawit: [
          { name: 'Treven', tier: 'Biji Sawit', value: 13 },
          { name: 'Treven', tier: 'Biji Sawit', value: 18 },
          { name: 'Raka', tier: 'Anak Sawit', value: 54 },
          { name: 'Kevin', tier: 'Raja Sawit', value: 96 }
        ],
        range: [
          { name: 'Treven', tier: 'Timed', value: 420 },
          { name: 'Alvin', tier: 'Precision', value: 350 }
        ]
      };

      function normalizeSawitTier(tier) {
        const map = {
          'Seedling': 'Biji Sawit',
          'Plantation': 'Anak Sawit',
          'Estate': 'Raja Sawit'
        };
        return map[tier] || tier;
      }

      function renderLeaderboards() {
        const sawitListEl = document.getElementById('sawitLbList');
        sawitListEl.innerHTML = '';
        if (!leaderboardData.sawit.length) {
          const empty = document.createElement('div');
          empty.className = 'lb-empty';
          empty.textContent = lang === 'id' ? 'Belum ada catatan waktu.' : 'No times recorded yet.';
          sawitListEl.appendChild(empty);
        } else {
          leaderboardData.sawit.slice(0, 10).forEach((row, idx) => {
            const item = document.createElement('div');
            item.className = 'lb-row';

            const rank = document.createElement('span');
            rank.className = 'lb-rank';
            rank.textContent = `#${idx + 1}`;

            const name = document.createElement('span');
            name.className = 'lb-name';
            name.textContent = row.name;

            const tier = document.createElement('span');
            tier.className = 'lb-tier';
            tier.textContent = normalizeSawitTier(row.tier);

            const val = document.createElement('span');
            val.className = 'lb-val';
            val.textContent = `${row.value}s`;

            item.append(rank, name, tier, val);
            sawitListEl.appendChild(item);
          });
        }

        const rangeListEl = document.getElementById('rangeLbList');
        rangeListEl.innerHTML = '';
        if (!leaderboardData.range.length) {
          const empty = document.createElement('div');
          empty.className = 'lb-empty';
          empty.textContent = lang === 'id' ? 'Belum ada skor.' : 'No scores recorded yet.';
          rangeListEl.appendChild(empty);
        } else {
          leaderboardData.range.slice(0, 10).forEach((row, idx) => {
            const item = document.createElement('div');
            item.className = 'lb-row';

            const rank = document.createElement('span');
            rank.className = 'lb-rank';
            rank.textContent = `#${idx + 1}`;

            const name = document.createElement('span');
            name.className = 'lb-name';
            name.textContent = row.name;

            const tier = document.createElement('span');
            tier.className = 'lb-tier';
            tier.textContent = row.tier;

            const val = document.createElement('span');
            val.className = 'lb-val';
            val.style.color = 'var(--orange)';
            val.textContent = String(row.value);

            item.append(rank, name, tier, val);
            rangeListEl.appendChild(item);
          });
        }
      }

      async function fetchScoresFromServer() {
        try {
          const res = await fetch('?api=scores', { cache: 'no-store' });
          const data = await res.json();
          if (res.ok && data && data.ok && data.scores) {
            if (Array.isArray(data.scores.sawit) && data.scores.sawit.length) {
              leaderboardData.sawit = data.scores.sawit;
            }
            if (Array.isArray(data.scores.range) && data.scores.range.length) {
              leaderboardData.range = data.scores.range;
            }
            renderLeaderboards();
          }
        } catch (_) {}
      }

      async function postScoreToServer(game, name, tier, value) {
        if (game === 'sawit') {
          leaderboardData.sawit.push({ name, tier, value });
          leaderboardData.sawit.sort((a, b) => a.value - b.value);
          leaderboardData.sawit = leaderboardData.sawit.slice(0, 15);
        } else {
          leaderboardData.range.push({ name, tier, value });
          leaderboardData.range.sort((a, b) => b.value - a.value);
          leaderboardData.range = leaderboardData.range.slice(0, 15);
        }
        renderLeaderboards();

        try {
          const body = new URLSearchParams({
            game,
            name,
            tier,
            value: String(value)
          });
          const res = await fetch('?api=scores', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body
          });
          const data = await res.json();
          if (res.ok && data && data.ok && data.scores) {
            leaderboardData = data.scores;
            renderLeaderboards();
          }
        } catch (_) {}
      }

      renderLeaderboards();
      fetchScoresFromServer();

      /* =========================================
         5. SAWIT SWEEPER (WITH CHORDING / QUICK-CLEAR)
         ========================================= */
      const SAWIT_TIERS = {
        'Biji Sawit': { rows: 9, cols: 9, mines: 10 },
        'Anak Sawit': { rows: 12, cols: 14, mines: 26 },
        'Raja Sawit': { rows: 14, cols: 18, mines: 48 }
      };

      let currentSawitTier = 'Biji Sawit';
      let sawitBoard = [];
      let sawitStarted = false;
      let sawitOver = false;
      let sawitElapsed = 0;
      let sawitInterval = null;
      let sawitFlags = 0;

      const sawitGridEl = document.getElementById('sawitGrid');
      const sawitMinesLeftEl = document.getElementById('sawitMinesLeft');
      const sawitTimerEl = document.getElementById('sawitTimer');
      const sawitWinBanner = document.getElementById('sawitWinBanner');
      const sawitWinText = document.getElementById('sawitWinText');

      document.querySelectorAll('#sawitTierGroup .tier-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          currentSawitTier = btn.dataset.tier;
          document.querySelectorAll('#sawitTierGroup .tier-btn').forEach(b => b.classList.remove('active-emerald'));
          btn.classList.add('active-emerald');
          initSawitGame();
        });
      });

      document.getElementById('sawitTouchModeBtn').addEventListener('click', () => {
        tapModeFlag = !tapModeFlag;
        updateTapModeLabel();
      });

      document.getElementById('sawitRestartBtn').addEventListener('click', initSawitGame);

      function getSawitNeighbors(r, c) {
        const cfg = SAWIT_TIERS[currentSawitTier];
        const list = [];
        for (let dr = -1; dr <= 1; dr++) {
          for (let dc = -1; dc <= 1; dc++) {
            if (dr === 0 && dc === 0) continue;
            const nr = r + dr;
            const nc = c + dc;
            if (nr >= 0 && nr < cfg.rows && nc >= 0 && nc < cfg.cols) {
              list.push(sawitBoard[nr][nc]);
            }
          }
        }
        return list;
      }

      function refreshChordableStates() {
        const cfg = SAWIT_TIERS[currentSawitTier];
        for (let r = 0; r < cfg.rows; r++) {
          for (let c = 0; c < cfg.cols; c++) {
            const cell = sawitBoard[r][c];
            if (!cell.revealed || cell.adj <= 0) {
              cell.el.classList.remove('chordable');
              continue;
            }
            const neighbors = getSawitNeighbors(r, c);
            const flagCount = neighbors.filter(n => n.flagged).length;
            const hasClosed = neighbors.some(n => !n.revealed && !n.flagged);
            cell.el.classList.toggle('chordable', flagCount === cell.adj && hasClosed);
          }
        }
      }

      function initSawitGame() {
        clearInterval(sawitInterval);
        sawitInterval = null;
        sawitStarted = false;
        sawitOver = false;
        sawitElapsed = 0;
        sawitFlags = 0;
        sawitWinBanner.classList.add('hidden');

        const cfg = SAWIT_TIERS[currentSawitTier];
        sawitMinesLeftEl.textContent = String(cfg.mines);
        sawitTimerEl.textContent = '0s';

        sawitBoard = [];
        sawitGridEl.style.gridTemplateColumns = `repeat(${cfg.cols}, 31px)`;
        sawitGridEl.innerHTML = '';

        for (let r = 0; r < cfg.rows; r++) {
          const row = [];
          for (let c = 0; c < cfg.cols; c++) {
            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'tile';
            el.addEventListener('click', () => {
              if (sawitOver) return;
              const cell = sawitBoard[r][c];
              if (cell.revealed) {
                if (cell.adj > 0) chordSawitCell(r, c);
                return;
              }
              if (tapModeFlag) {
                toggleSawitFlag(r, c);
              } else {
                handleSawitReveal(r, c);
              }
            });
            el.addEventListener('contextmenu', (e) => {
              e.preventDefault();
              if (sawitOver) return;
              const cell = sawitBoard[r][c];
              if (cell.revealed && cell.adj > 0) {
                chordSawitCell(r, c);
              } else {
                toggleSawitFlag(r, c);
              }
            });
            sawitGridEl.appendChild(el);
            row.push({ r, c, mine: false, revealed: false, flagged: false, adj: 0, el });
          }
          sawitBoard.push(row);
        }
      }

      function placeSawitMines(safeR, safeC) {
        const cfg = SAWIT_TIERS[currentSawitTier];
        let placed = 0;
        while (placed < cfg.mines) {
          const r = Math.floor(Math.random() * cfg.rows);
          const c = Math.floor(Math.random() * cfg.cols);
          if (Math.abs(r - safeR) <= 1 && Math.abs(c - safeC) <= 1) continue;
          if (!sawitBoard[r][c].mine) {
            sawitBoard[r][c].mine = true;
            placed++;
          }
        }
        for (let r = 0; r < cfg.rows; r++) {
          for (let c = 0; c < cfg.cols; c++) {
            if (sawitBoard[r][c].mine) continue;
            sawitBoard[r][c].adj = getSawitNeighbors(r, c).filter(n => n.mine).length;
          }
        }
      }

      function toggleSawitFlag(r, c) {
        if (sawitOver) return;
        const cell = sawitBoard[r][c];
        if (cell.revealed) return;
        cell.flagged = !cell.flagged;
        cell.el.classList.toggle('flagged', cell.flagged);
        cell.el.textContent = cell.flagged ? '🚩' : '';
        sawitFlags += cell.flagged ? 1 : -1;
        const cfg = SAWIT_TIERS[currentSawitTier];
        sawitMinesLeftEl.textContent = String(Math.max(0, cfg.mines - sawitFlags));
        playTone(460, 0.03);
        refreshChordableStates();
      }

      function triggerSawitExplosion(hitCell) {
        sawitOver = true;
        clearInterval(sawitInterval);
        hitCell.el.classList.add('revealed', 'boom');
        hitCell.el.textContent = '🌴';
        playTone(110, 0.25, 'sawtooth', 0.08);
        sawitBoard.forEach(row => row.forEach(item => {
          item.el.classList.remove('chordable');
          if (item.mine && item !== hitCell) {
            item.el.classList.add('revealed');
            item.el.textContent = '🌴';
          }
        }));
      }

      function chordSawitCell(r, c) {
        if (sawitOver) return;
        const cell = sawitBoard[r][c];
        if (!cell.revealed || cell.adj <= 0) return;

        const neighbors = getSawitNeighbors(r, c);
        const flaggedNeighbors = neighbors.filter(n => n.flagged);
        const closedUnflagged = neighbors.filter(n => !n.revealed && !n.flagged);

        if (closedUnflagged.length === 0) return;

        if (flaggedNeighbors.length !== cell.adj) {
          closedUnflagged.forEach(n => {
            n.el.classList.add('chord-hint');
            setTimeout(() => n.el.classList.remove('chord-hint'), 180);
          });
          playTone(230, 0.04, 'sine', 0.03);
          return;
        }

        const trippedMine = closedUnflagged.find(n => n.mine);
        if (trippedMine) {
          triggerSawitExplosion(trippedMine);
          return;
        }

        closedUnflagged.forEach(n => floodReveal(n.r, n.c));
        playTone(690, 0.035);
        refreshChordableStates();
        checkSawitWin();
      }

      function handleSawitReveal(r, c) {
        if (sawitOver) return;
        const cell = sawitBoard[r][c];
        if (cell.flagged || cell.revealed) return;

        if (!sawitStarted) {
          sawitStarted = true;
          placeSawitMines(r, c);
          sawitInterval = setInterval(() => {
            sawitElapsed++;
            sawitTimerEl.textContent = `${sawitElapsed}s`;
          }, 1000);
        }

        if (cell.mine) {
          triggerSawitExplosion(cell);
          return;
        }

        floodReveal(r, c);
        playTone(620, 0.025);
        refreshChordableStates();
        checkSawitWin();
      }

      function floodReveal(startR, startC) {
        const stack = [[startR, startC]];
        while (stack.length) {
          const [r, c] = stack.pop();
          const cell = sawitBoard[r][c];
          if (cell.revealed || cell.flagged || cell.mine) continue;
          cell.revealed = true;
          cell.el.classList.add('revealed');
          if (cell.adj > 0) {
            cell.el.textContent = String(cell.adj);
            cell.el.classList.add(`n${cell.adj}`);
          } else {
            getSawitNeighbors(r, c).forEach(n => {
              if (!n.revealed && !n.flagged && !n.mine) {
                stack.push([n.r, n.c]);
              }
            });
          }
        }
      }

      function checkSawitWin() {
        const cfg = SAWIT_TIERS[currentSawitTier];
        let unrevealedSafe = 0;
        for (let r = 0; r < cfg.rows; r++) {
          for (let c = 0; c < cfg.cols; c++) {
            if (!sawitBoard[r][c].mine && !sawitBoard[r][c].revealed) {
              unrevealedSafe++;
            }
          }
        }
        if (unrevealedSafe === 0) {
          sawitOver = true;
          clearInterval(sawitInterval);
          const finalSec = Math.max(1, sawitElapsed);
          sawitWinText.textContent = lang === 'id'
            ? `Selesai (${currentSawitTier}) dalam ${finalSec}s!`
            : `Cleared (${currentSawitTier}) in ${finalSec}s!`;
          sawitWinBanner.classList.remove('hidden');
          playTone(780, 0.14);
        }
      }

      document.getElementById('sawitScoreForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const name = document.getElementById('sawitNameInput').value.trim();
        if (!name) return;
        const sec = Math.max(1, sawitElapsed);
        sawitWinBanner.classList.add('hidden');
        await postScoreToServer('sawit', name, currentSawitTier, sec);
      });

      /* =========================================
         6. BALLISTIC RANGE + RELOAD ANIMATION
         ========================================= */
      const rangeCanvas = document.getElementById('rangeCanvas');
      const rCtx = rangeCanvas.getContext('2d');
      const MAX_MAG = 8;
      const RELOAD_DURATION = 0.68;

      let rangeMode = 'Timed';
      let rangeScore = 0;
      let rangeAmmo = MAX_MAG;
      let rangeReloading = false;
      let reloadElapsed = 0;
      let reloadFromAmmo = 0;
      let rangeClock = 30;
      let rangeTimerInt = null;
      let rangeOver = false;

      let targets = [];
      let bats = [];
      let crates = [];
      let tracers = [];
      let casings = [];
      let popups = [];
      let particles = [];

      let muzzleFlash = 0;
      let shakeTime = 0;
      let gunRecoil = 0;
      let beltFeedPhase = 0;
      let lmgVentTimer = 0;
      let lmgFiring = false;
      let outsidePressActive = false;
      let lastLmgShotTs = 0;
      let pointerInsideCanvas = false;
      let pointerPos = { x: 320, y: 190 };

      const rangeScoreEl = document.getElementById('rangeScore');
      const rangeAmmoEl = document.getElementById('rangeAmmo');
      const rangeClockEl = document.getElementById('rangeClock');
      const rangeTimeBox = document.getElementById('rangeTimeBox');
      const rangeReloadBtn = document.getElementById('rangeReloadBtn');
      const rangeEndBanner = document.getElementById('rangeEndBanner');
      const rangeEndText = document.getElementById('rangeEndText');

      function updateRangeReloadButton() {
        if (!rangeReloadBtn) return;
        rangeReloadBtn.classList.remove('reload-ready', 'reloading-active');

        if (rangeMode === 'LMG Stress') {
          rangeReloadBtn.disabled = lmgVentTimer > 0;
          rangeReloadBtn.textContent = lmgVentTimer > 0
            ? (lang === 'id' ? 'DINGINKAN...' : 'VENTING...')
            : (lang === 'id' ? 'Dinginkan [R]' : 'Vent Heat [R]');
          return;
        }

        if (rangeReloading) {
          rangeReloadBtn.disabled = true;
          rangeReloadBtn.classList.add('reloading-active');
          rangeReloadBtn.textContent = lang === 'id' ? 'MENGISI...' : 'RELOADING...';
        } else if (rangeAmmo >= MAX_MAG) {
          rangeReloadBtn.disabled = true;
          rangeReloadBtn.textContent = dict[lang]['range.reload'];
        } else {
          rangeReloadBtn.disabled = false;
          if (rangeAmmo <= 3) rangeReloadBtn.classList.add('reload-ready');
          rangeReloadBtn.textContent = dict[lang]['range.reload'];
        }
      }

      function resizeRangeCanvas() {
        const rect = rangeCanvas.getBoundingClientRect();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        rangeCanvas.width = Math.max(300, rect.width) * dpr;
        rangeCanvas.height = Math.max(300, rect.height) * dpr;
        rCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }
      window.addEventListener('resize', () => {
        if (activeView === 'range') resizeRangeCanvas();
      });

      document.querySelectorAll('#rangeModeGroup .tier-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          rangeMode = btn.dataset.mode;
          document.querySelectorAll('#rangeModeGroup .tier-btn').forEach(b => b.classList.remove('active-orange'));
          btn.classList.add('active-orange');
          initRangeGame();
        });
      });

      rangeReloadBtn.addEventListener('click', triggerReload);
      document.getElementById('rangeRestartBtn').addEventListener('click', initRangeGame);
      window.addEventListener('keydown', (e) => {
        if (activeView === 'range' && (e.key === 'r' || e.key === 'R')) {
          triggerReload();
        }
      });

      function triggerReload() {
        if (rangeOver) return;

        if (rangeMode === 'LMG Stress') {
          if (lmgVentTimer > 0) return;
          lmgVentTimer = 0.55;
          gunRecoil = 0.6;
          const w = rangeCanvas.clientWidth || 640;
          const h = rangeCanvas.clientHeight || 380;
          for (let i = 0; i < 14; i++) {
            particles.push({
              x: w - 120 + (Math.random() - 0.5) * 40,
              y: h - 55,
              vx: -30 - Math.random() * 80,
              vy: -40 - Math.random() * 70,
              life: 0.45,
              color: 'rgba(203, 213, 225, 0.75)'
            });
          }
          playTone(260, 0.14, 'triangle', 0.05);
          updateRangeReloadButton();
          return;
        }

        if (rangeReloading || rangeAmmo >= MAX_MAG) return;

        rangeReloading = true;
        reloadElapsed = 0;
        reloadFromAmmo = rangeAmmo;
        rangeAmmoEl.textContent = 'RLD...';
        updateRangeReloadButton();

        playTone(300, 0.06, 'triangle', 0.05);
      }

      function initRangeGame() {
        clearInterval(rangeTimerInt);
        rangeTimerInt = null;
        rangeScore = 0;
        rangeAmmo = MAX_MAG;
        rangeReloading = false;
        reloadElapsed = 0;
        reloadFromAmmo = MAX_MAG;
        rangeOver = false;
        lmgFiring = false;
        outsidePressActive = false;
        targets = [];
        bats = [];
        crates = [];
        tracers = [];
        casings = [];
        popups = [];
        particles = [];
        muzzleFlash = 0;
        shakeTime = 0;
        gunRecoil = 0;
        lmgVentTimer = 0;
        rangeEndBanner.classList.add('hidden');
        rangeScoreEl.textContent = '0';

        if (rangeMode === 'LMG Stress') {
          rangeAmmoEl.textContent = '∞';
          rangeTimeBox.style.display = 'none';
          buildStressArena();
        } else {
          rangeAmmoEl.textContent = `${MAX_MAG}/${MAX_MAG}`;
          rangeTimeBox.style.display = rangeMode === 'Timed' ? 'inline-flex' : 'none';
          rangeClock = 30;
          rangeClockEl.textContent = '30s';
          spawnTarget();
          spawnTarget();
          if (rangeMode === 'Timed') {
            rangeTimerInt = setInterval(() => {
              rangeClock--;
              rangeClockEl.textContent = `${rangeClock}s`;
              if (rangeClock <= 0) {
                endRangeRound();
              }
            }, 1000);
          }
        }
        updateRangeReloadButton();
      }

      function spawnBat(fromEdge = false) {
        const w = rangeCanvas.clientWidth || 640;
        const h = rangeCanvas.clientHeight || 380;
        const dir = Math.random() < 0.5 ? 1 : -1;
        const x = fromEdge
          ? (dir === 1 ? -24 : w + 24)
          : 30 + Math.random() * Math.max(80, w - 60);
        const y = 44 + Math.random() * Math.max(80, h * 0.56);
        bats.push({
          x,
          y,
          baseY: y,
          vx: dir * (75 + Math.random() * 95),
          phase: Math.random() * Math.PI * 2,
          scale: 0.95 + Math.random() * 0.35
        });
      }

      function buildStressArena() {
        const w = rangeCanvas.clientWidth || 640;
        const h = rangeCanvas.clientHeight || 380;
        bats = [];
        crates = [];
        for (let i = 0; i < 8; i++) {
          spawnBat(false);
        }
        const cols = Math.max(6, Math.min(10, Math.floor((w - 48) / 62)));
        const cwBox = (w - 48) / cols;
        const chBox = 32;
        for (let r = 0; r < 2; r++) {
          for (let c = 0; c < cols; c++) {
            crates.push({
              x: 24 + c * cwBox,
              y: h - 42 - (r + 1) * (chBox + 4),
              w: cwBox - 5,
              h: chBox,
              hp: 2
            });
          }
        }
      }

      function spawnTarget() {
        const w = rangeCanvas.clientWidth || 640;
        const h = rangeCanvas.clientHeight || 380;
        const r = rangeMode === 'Precision' ? 18 : 26;
        targets.push({
          x: r + 24 + Math.random() * Math.max(60, w - (r + 24) * 2),
          y: r + 48 + Math.random() * Math.max(60, h - (r + 48) - 48),
          r,
          vx: rangeMode === 'Precision' ? (Math.random() - 0.5) * 145 : 0,
          vy: rangeMode === 'Precision' ? (Math.random() - 0.5) * 95 : 0
        });
      }

      function endRangeRound() {
        rangeOver = true;
        lmgFiring = false;
        clearInterval(rangeTimerInt);
        if (rangeScore > 0 && rangeMode !== 'LMG Stress') {
          rangeEndText.textContent = lang === 'id'
            ? `Selesai (${rangeMode}) — Skor: ${rangeScore}`
            : `Finished (${rangeMode}) — Score: ${rangeScore}`;
          rangeEndBanner.classList.remove('hidden');
        }
      }

      function addBurst(x, y, color, count = 10) {
        for (let i = 0; i < count; i++) {
          const a = Math.random() * Math.PI * 2;
          const sp = 45 + Math.random() * 150;
          particles.push({ x, y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, life: 0.36, color });
        }
      }

      function addPopup(x, y, text, color) {
        popups.push({ x, y, text, color, life: 0.55 });
      }

      function ejectBrassCasing(w, h) {
        casings.push({
          x: w - 88,
          y: h - 48,
          vx: 55 + Math.random() * 75,
          vy: -130 - Math.random() * 65,
          rot: Math.random() * Math.PI,
          vrot: 14 + Math.random() * 10,
          life: 0.55
        });
      }

      function fireAt(x, y) {
        if (rangeOver) return;
        const w = rangeCanvas.clientWidth || 640;
        const h = rangeCanvas.clientHeight || 380;

        if (rangeMode === 'LMG Stress') {
          muzzleFlash = 0.08;
          gunRecoil = 1.0;
          beltFeedPhase += 1;
          ejectBrassCasing(w, h);
          tracers.push({
            x1: w - 115 + (Math.random() - 0.5) * 10,
            y1: h - 54,
            x2: x,
            y2: y,
            life: 0.09
          });
          playLmgShot();
          shakeTime = 0.06;
          addBurst(x, y, '#FF5500', 6);

          let hitSomething = false;

          for (let i = bats.length - 1; i >= 0; i--) {
            const b = bats[i];
            if (Math.abs(x - b.x) <= 24 * b.scale && Math.abs(y - b.y) <= 16 * b.scale) {
              hitSomething = true;
              addBurst(b.x, b.y, '#EF4444', 12);
              addBurst(b.x, b.y, '#A855F7', 8);
              addPopup(b.x, b.y - 8, '+15', '#FACC15');
              bats.splice(i, 1);
              spawnBat(true);
              rangeScore += 15;
              rangeScoreEl.textContent = String(rangeScore);
              break;
            }
          }

          if (!hitSomething) {
            for (let i = crates.length - 1; i >= 0; i--) {
              const c = crates[i];
              if (x >= c.x && x <= c.x + c.w && y >= c.y && y <= c.y + c.h) {
                c.hp--;
                rangeScore += 5;
                rangeScoreEl.textContent = String(rangeScore);
                if (c.hp <= 0) {
                  addBurst(c.x + c.w / 2, c.y + c.h / 2, '#D97706', 12);
                  addPopup(c.x + c.w / 2, c.y, '+10', '#FB923C');
                  crates.splice(i, 1);
                  if (bats.length < 12) spawnBat(true);
                } else {
                  addBurst(x, y, '#F59E0B', 5);
                }
                break;
              }
            }
          }

          if (crates.length === 0 && bats.length < 6) {
            buildStressArena();
          }
          return;
        }

        if (rangeReloading) return;
        if (rangeAmmo <= 0) {
          triggerReload();
          return;
        }

        rangeAmmo--;
        rangeAmmoEl.textContent = `${rangeAmmo}/${MAX_MAG}`;
        updateRangeReloadButton();

        muzzleFlash = 0.08;
        gunRecoil = 1.0;
        ejectBrassCasing(w, h);
        tracers.push({
          x1: w - 95,
          y1: h - 52,
          x2: x,
          y2: y,
          life: 0.09
        });
        playTone(210, 0.06, 'sawtooth', 0.06);

        let hit = false;
        for (let i = targets.length - 1; i >= 0; i--) {
          const t = targets[i];
          if (Math.hypot(x - t.x, y - t.y) <= t.r + 4) {
            hit = true;
            const pts = rangeMode === 'Precision' ? 25 : 15;
            addBurst(t.x, t.y, '#10B981', 12);
            addPopup(t.x, t.y - 10, `+${pts}`, '#10B981');
            targets.splice(i, 1);
            spawnTarget();
            rangeScore += pts;
            rangeScoreEl.textContent = String(rangeScore);
            break;
          }
        }

        if (!hit && rangeMode === 'Precision' && rangeScore > 0) {
          endRangeRound();
          return;
        }

        if (rangeAmmo === 0) {
          triggerReload();
        }
      }

      function clearStraySelection() {
        const sel = window.getSelection ? window.getSelection() : null;
        if (sel && sel.rangeCount > 0) {
          try { sel.removeAllRanges(); } catch (_) {}
        }
      }

      function updatePointerCoords(clientX, clientY) {
        const rect = rangeCanvas.getBoundingClientRect();
        const inside = (
          clientX >= rect.left &&
          clientX <= rect.right &&
          clientY >= rect.top &&
          clientY <= rect.bottom
        );
        pointerPos.x = Math.max(0, Math.min(rect.width, clientX - rect.left));
        pointerPos.y = Math.max(0, Math.min(rect.height, clientY - rect.top));
        return inside;
      }

      // Prevent native drag/selection lockouts when clicking outside and returning to canvas
      rangeCanvas.addEventListener('dragstart', (e) => e.preventDefault());
      rangeCanvas.addEventListener('selectstart', (e) => e.preventDefault());
      rangeCanvas.addEventListener('contextmenu', (e) => e.preventDefault());

      window.addEventListener('pointerdown', (e) => {
        if (activeView !== 'range') return;
        const tag = e.target && e.target.tagName;
        if (tag !== 'INPUT' && tag !== 'TEXTAREA') {
          clearStraySelection();
        }
        if (e.target !== rangeCanvas && tag !== 'BUTTON' && tag !== 'A' && tag !== 'INPUT') {
          outsidePressActive = true;
        }
      });

      rangeCanvas.addEventListener('pointerenter', () => { pointerInsideCanvas = true; });
      rangeCanvas.addEventListener('pointerleave', () => {
        if (!lmgFiring) pointerInsideCanvas = false;
      });

      rangeCanvas.addEventListener('pointerdown', (e) => {
        e.preventDefault();
        clearStraySelection();
        outsidePressActive = false;
        pointerInsideCanvas = true;
        updatePointerCoords(e.clientX, e.clientY);
        lmgFiring = true;
        try { rangeCanvas.setPointerCapture(e.pointerId); } catch (_) {}
        fireAt(pointerPos.x, pointerPos.y);
      });

      window.addEventListener('pointermove', (e) => {
        if (activeView !== 'range') return;
        const inside = updatePointerCoords(e.clientX, e.clientY);
        if (inside) {
          pointerInsideCanvas = true;
          // If user accidentally pressed just outside the box and dragged in, engage immediately
          if (outsidePressActive && e.buttons > 0) {
            outsidePressActive = false;
            lmgFiring = true;
            fireAt(pointerPos.x, pointerPos.y);
          }
        } else if (!lmgFiring) {
          pointerInsideCanvas = false;
        }
      }, { passive: true });

      function stopAllRangeFiring(e) {
        lmgFiring = false;
        outsidePressActive = false;
        if (e && typeof e.pointerId === 'number') {
          try {
            if (rangeCanvas.hasPointerCapture(e.pointerId)) {
              rangeCanvas.releasePointerCapture(e.pointerId);
            }
          } catch (_) {}
        }
      }

      window.addEventListener('pointerup', stopAllRangeFiring);
      window.addEventListener('pointercancel', stopAllRangeFiring);
      window.addEventListener('blur', () => {
        lmgFiring = false;
        outsidePressActive = false;
      });

      document.getElementById('rangeScoreForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const name = document.getElementById('rangeNameInput').value.trim();
        if (!name) return;
        rangeEndBanner.classList.add('hidden');
        await postScoreToServer('range', name, rangeMode, rangeScore);
      });

      function drawRangeBackdrop(w, h) {
        const wallGrad = rCtx.createLinearGradient(0, 0, 0, h);
        wallGrad.addColorStop(0, '#121722');
        wallGrad.addColorStop(0.76, '#182030');
        wallGrad.addColorStop(1, '#0F131B');
        rCtx.fillStyle = wallGrad;
        rCtx.fillRect(0, 0, w, h);

        // Overhead acoustic ceiling baffles
        rCtx.fillStyle = '#0B0E15';
        rCtx.fillRect(0, 0, w, 28);
        const baffleStep = 76;
        for (let bx = 18; bx < w; bx += baffleStep) {
          rCtx.fillStyle = '#1F2737';
          rCtx.fillRect(bx, 6, 44, 16);
          const spotGrad = rCtx.createLinearGradient(bx + 22, 22, bx + 22, h * 0.78);
          spotGrad.addColorStop(0, 'rgba(255, 185, 95, 0.10)');
          spotGrad.addColorStop(1, 'rgba(255, 185, 95, 0)');
          rCtx.fillStyle = spotGrad;
          rCtx.beginPath();
          rCtx.moveTo(bx + 8, 22);
          rCtx.lineTo(bx + 36, 22);
          rCtx.lineTo(bx + 76, h * 0.78);
          rCtx.lineTo(bx - 32, h * 0.78);
          rCtx.closePath();
          rCtx.fill();
        }

        // Vertical lane dividers & distance markers
        const lanes = 4;
        rCtx.strokeStyle = 'rgba(148, 163, 184, 0.11)';
        rCtx.lineWidth = 1;
        rCtx.font = '700 10px "JetBrains Mono", monospace';
        rCtx.fillStyle = 'rgba(148, 163, 184, 0.28)';

        for (let i = 1; i < lanes; i++) {
          const lx = (w / lanes) * i;
          rCtx.beginPath();
          rCtx.moveTo(lx, 28);
          rCtx.lineTo(lx, h - 42);
          rCtx.stroke();
        }

        const markers = [
          { y: h * 0.30, label: '30M' },
          { y: h * 0.54, label: '20M' },
          { y: h * 0.76, label: '10M' }
        ];
        markers.forEach(m => {
          rCtx.beginPath();
          rCtx.moveTo(14, m.y);
          rCtx.lineTo(w - 14, m.y);
          rCtx.stroke();
          rCtx.fillText(m.label, 16, m.y - 4);
        });

        // Concrete shooting range floor
        const floorY = h - 42;
        rCtx.fillStyle = '#111621';
        rCtx.fillRect(0, floorY, w, 42);
        rCtx.strokeStyle = 'rgba(255, 85, 0, 0.35)';
        rCtx.lineWidth = 2;
        rCtx.beginPath();
        rCtx.moveTo(0, floorY);
        rCtx.lineTo(w, floorY);
        rCtx.stroke();

        if (muzzleFlash > 0) {
          const flashGrad = rCtx.createRadialGradient(w - 110, h - 54, 8, w - 110, h - 54, w * 0.45);
          flashGrad.addColorStop(0, `rgba(255, 165, 55, ${(muzzleFlash * 3.8).toFixed(2)})`);
          flashGrad.addColorStop(1, 'rgba(255, 85, 0, 0)');
          rCtx.fillStyle = flashGrad;
          rCtx.fillRect(0, 0, w, h);
        }
      }

      function drawBat(b) {
        const wingY = Math.sin(b.phase) * 7 * b.scale;
        const s = b.scale;
        rCtx.save();
        rCtx.translate(b.x, b.y);

        rCtx.fillStyle = '#3B2F4A';
        rCtx.strokeStyle = '#181222';
        rCtx.lineWidth = 1.5;

        rCtx.beginPath();
        rCtx.moveTo(-4 * s, 0);
        rCtx.quadraticCurveTo(-16 * s, (-12 + wingY) * s, -24 * s, (-2 + wingY) * s);
        rCtx.lineTo(-15 * s, 5 * s);
        rCtx.lineTo(-9 * s, 2 * s);
        rCtx.closePath();
        rCtx.fill();
        rCtx.stroke();

        rCtx.beginPath();
        rCtx.moveTo(4 * s, 0);
        rCtx.quadraticCurveTo(16 * s, (-12 + wingY) * s, 24 * s, (-2 + wingY) * s);
        rCtx.lineTo(15 * s, 5 * s);
        rCtx.lineTo(9 * s, 2 * s);
        rCtx.closePath();
        rCtx.fill();
        rCtx.stroke();

        rCtx.fillStyle = '#4C3B63';
        rCtx.beginPath();
        rCtx.arc(0, 0, 6.5 * s, 0, Math.PI * 2);
        rCtx.fill();

        rCtx.beginPath();
        rCtx.moveTo(-5 * s, -4 * s);
        rCtx.lineTo(-3 * s, -10 * s);
        rCtx.lineTo(-1 * s, -5 * s);
        rCtx.moveTo(5 * s, -4 * s);
        rCtx.lineTo(3 * s, -10 * s);
        rCtx.lineTo(1 * s, -5 * s);
        rCtx.fill();

        rCtx.fillStyle = '#FF5500';
        rCtx.fillRect(-3 * s, -2 * s, 2 * s, 2 * s);
        rCtx.fillRect(1.5 * s, -2 * s, 2 * s, 2 * s);

        rCtx.restore();
      }

      function drawWeaponAndAmmoHud(w, h) {
        const reloadProg = rangeReloading ? Math.min(1, reloadElapsed / RELOAD_DURATION) : 0;

        // 1. Bottom-Left 8-Round Brass Shell Strip
        rCtx.save();
        if (rangeMode === 'LMG Stress') {
          rCtx.font = '700 11px "JetBrains Mono", monospace';
          rCtx.fillStyle = lmgVentTimer > 0 ? '#38BDF8' : '#FF5500';
          const beltLabel = lmgVentTimer > 0 ? 'COOLING BARREL...' : 'BELT-FED // UNLIMITED';
          rCtx.fillText(beltLabel, 16, h - 15);
        } else {
          const displayedShells = rangeReloading
            ? Math.min(MAX_MAG, reloadFromAmmo + Math.floor(reloadProg * (MAX_MAG - reloadFromAmmo + 1)))
            : rangeAmmo;

          for (let i = 0; i < MAX_MAG; i++) {
            const sx = 16 + i * 14;
            const sy = h - 28;
            const loaded = i < displayedShells;

            rCtx.fillStyle = loaded ? '#F59E0B' : 'rgba(148, 163, 184, 0.16)';
            rCtx.fillRect(sx, sy + 5, 8, 14);

            rCtx.fillStyle = loaded ? '#FF5500' : 'rgba(148, 163, 184, 0.10)';
            rCtx.beginPath();
            rCtx.moveTo(sx, sy + 5);
            rCtx.lineTo(sx + 4, sy);
            rCtx.lineTo(sx + 8, sy + 5);
            rCtx.closePath();
            rCtx.fill();
          }
        }
        rCtx.restore();

        // 2. Bottom-Right Tactical Weapon Viewmodel with Reload Animation
        rCtx.save();
        let gunX = w - 68;
        let gunY = h - 14 + gunRecoil * 8;
        let tilt = -0.12 - gunRecoil * 0.18;
        let slideBack = gunRecoil * 12;
        let magOffsetY = 0;

        if (rangeReloading) {
          if (reloadProg < 0.35) {
            const t = reloadProg / 0.35;
            tilt = -0.12 - t * 0.42;
            gunY -= t * 8;
            magOffsetY = t * 38;
          } else if (reloadProg < 0.72) {
            const t = (reloadProg - 0.35) / 0.37;
            tilt = -0.54 + t * 0.25;
            gunY -= 8 - t * 3;
            magOffsetY = (1 - t) * 34;
          } else {
            const t = (reloadProg - 0.72) / 0.28;
            tilt = -0.29 + t * 0.17;
            gunY -= 5 * (1 - t);
            slideBack = Math.sin(t * Math.PI) * 14;
          }
        }

        rCtx.translate(gunX, gunY);
        rCtx.rotate(tilt);

        if (rangeMode === 'LMG Stress') {
          rCtx.fillStyle = '#1E293B';
          rCtx.strokeStyle = '#475569';
          rCtx.lineWidth = 1.5;
          rCtx.fillRect(-58, -36, 68, 22);
          rCtx.strokeRect(-58, -36, 68, 22);

          rCtx.fillStyle = '#0F766E';
          rCtx.fillRect(-26, -16, 26, 22);

          for (let k = 0; k < 4; k++) {
            const offset = ((beltFeedPhase * 4 + k * 6) % 20);
            rCtx.fillStyle = '#F59E0B';
            rCtx.fillRect(-22, -20 - offset * 0.6, 10, 3);
          }

          rCtx.fillStyle = '#334155';
          rCtx.fillRect(-84, -31, 26, 10);
          rCtx.fillStyle = '#FF5500';
          rCtx.fillRect(-90, -32, 7, 12);
        } else {
          rCtx.save();
          rCtx.translate(-6, magOffsetY);
          rCtx.rotate(0.18);
          rCtx.fillStyle = reloadProg >= 0.35 ? '#F59E0B' : '#334155';
          rCtx.fillRect(-8, -14, 13, 28);
          rCtx.restore();

          rCtx.fillStyle = '#1E293B';
          rCtx.beginPath();
          rCtx.moveTo(-14, -22);
          rCtx.lineTo(6, -22);
          rCtx.lineTo(12, 8);
          rCtx.lineTo(-8, 8);
          rCtx.closePath();
          rCtx.fill();

          rCtx.fillStyle = '#334155';
          rCtx.strokeStyle = '#64748B';
          rCtx.lineWidth = 1.2;
          rCtx.fillRect(-46 + slideBack, -34, 54, 14);
          rCtx.strokeRect(-46 + slideBack, -34, 54, 14);

          rCtx.fillStyle = '#FF5500';
          rCtx.fillRect(-43 + slideBack, -38, 4, 4);
        }
        rCtx.restore();

        // 3. Center Canvas Reload Progress Bar + Crosshair Ring
        if (rangeReloading) {
          const barW = 148;
          const barH = 8;
          const bx = (w - barW) * 0.5;
          const by = h - 64;

          rCtx.save();
          rCtx.fillStyle = 'rgba(15, 19, 28, 0.85)';
          rCtx.strokeStyle = '#334155';
          rCtx.lineWidth = 1;
          rCtx.fillRect(bx - 6, by - 20, barW + 12, 34);
          rCtx.strokeRect(bx - 6, by - 20, barW + 12, 34);

          rCtx.font = '700 10px "JetBrains Mono", monospace';
          rCtx.fillStyle = '#FF5500';
          rCtx.textAlign = 'center';
          rCtx.fillText(lang === 'id' ? 'MENGISI PELURU...' : 'RELOADING...', w * 0.5, by - 6);

          rCtx.fillStyle = '#1E293B';
          rCtx.fillRect(bx, by, barW, barH);
          rCtx.fillStyle = '#FF5500';
          rCtx.fillRect(bx, by, barW * reloadProg, barH);
          rCtx.restore();
        }

        if (pointerInsideCanvas) {
          rCtx.save();
          rCtx.translate(pointerPos.x, pointerPos.y);
          if (rangeReloading) {
            rCtx.strokeStyle = 'rgba(255, 85, 0, 0.25)';
            rCtx.lineWidth = 3;
            rCtx.beginPath();
            rCtx.arc(0, 0, 16, 0, Math.PI * 2);
            rCtx.stroke();

            rCtx.strokeStyle = '#FF5500';
            rCtx.beginPath();
            rCtx.arc(0, 0, 16, -Math.PI * 0.5, -Math.PI * 0.5 + reloadProg * Math.PI * 2);
            rCtx.stroke();
          } else {
            rCtx.strokeStyle = 'rgba(255, 255, 255, 0.65)';
            rCtx.lineWidth = 1.5;
            rCtx.beginPath();
            rCtx.arc(0, 0, 11, 0, Math.PI * 2);
            rCtx.stroke();
            rCtx.fillStyle = '#FF5500';
            rCtx.fillRect(-1.5, -1.5, 3, 3);
          }
          rCtx.restore();
        }
      }

      function updateAndRenderRange(dt, now) {
        if (activeView !== 'range') return;
        const w = rangeCanvas.clientWidth || 640;
        const h = rangeCanvas.clientHeight || 380;

        if (muzzleFlash > 0) muzzleFlash = Math.max(0, muzzleFlash - dt);
        if (shakeTime > 0) shakeTime = Math.max(0, shakeTime - dt);
        if (gunRecoil > 0) gunRecoil = Math.max(0, gunRecoil - dt * 6.5);

        if (lmgVentTimer > 0) {
          lmgVentTimer = Math.max(0, lmgVentTimer - dt);
          if (lmgVentTimer === 0) updateRangeReloadButton();
        }

        if (rangeReloading) {
          const prevProg = reloadElapsed / RELOAD_DURATION;
          reloadElapsed += dt;
          const nextProg = reloadElapsed / RELOAD_DURATION;

          if (prevProg < 0.38 && nextProg >= 0.38) {
            playTone(430, 0.05, 'triangle', 0.05);
          }
          if (reloadElapsed >= RELOAD_DURATION) {
            rangeAmmo = MAX_MAG;
            rangeReloading = false;
            reloadElapsed = 0;
            rangeAmmoEl.textContent = `${MAX_MAG}/${MAX_MAG}`;
            updateRangeReloadButton();
            playTone(620, 0.06, 'triangle', 0.06);
          }
        }

        if (rangeMode === 'LMG Stress' && lmgFiring && now - lastLmgShotTs > 82) {
          lastLmgShotTs = now;
          fireAt(pointerPos.x, pointerPos.y);
        }

        rCtx.save();
        if (shakeTime > 0) {
          const mag = 3.5 * (shakeTime / 0.06);
          rCtx.translate((Math.random() - 0.5) * mag, (Math.random() - 0.5) * mag);
        }

        drawRangeBackdrop(w, h);

        if (rangeMode === 'LMG Stress') {
          crates.forEach(c => {
            rCtx.fillStyle = c.hp === 2 ? '#784B2A' : '#5C371D';
            rCtx.fillRect(c.x, c.y, c.w, c.h);
            rCtx.strokeStyle = '#B47644';
            rCtx.lineWidth = 1.5;
            rCtx.strokeRect(c.x + 1, c.y + 1, c.w - 2, c.h - 2);

            rCtx.strokeStyle = 'rgba(255, 220, 180, 0.22)';
            rCtx.beginPath();
            rCtx.moveTo(c.x + 3, c.y + 3);
            rCtx.lineTo(c.x + c.w - 3, c.y + c.h - 3);
            rCtx.stroke();

            if (c.hp === 1) {
              rCtx.strokeStyle = '#111215';
              rCtx.lineWidth = 2;
              rCtx.beginPath();
              rCtx.moveTo(c.x + c.w * 0.35, c.y + 2);
              rCtx.lineTo(c.x + c.w * 0.52, c.y + c.h * 0.55);
              rCtx.lineTo(c.x + c.w * 0.42, c.y + c.h - 2);
              rCtx.stroke();
            }
          });

          bats.forEach(b => {
            b.x += b.vx * dt;
            b.phase += dt * 15;
            b.y = b.baseY + Math.sin(b.phase * 0.35) * 14;
            if (b.vx > 0 && b.x > w + 28) b.x = -28;
            if (b.vx < 0 && b.x < -28) b.x = w + 28;
            drawBat(b);
          });
        } else {
          targets.forEach(t => {
            t.x += t.vx * dt;
            t.y += t.vy * dt;
            if (t.x < t.r + 14 || t.x > w - t.r - 14) t.vx *= -1;
            if (t.y < t.r + 34 || t.y > h - t.r - 46) t.vy *= -1;

            rCtx.fillStyle = '#334155';
            rCtx.fillRect(t.x - 3, t.y + t.r * 0.8, 6, Math.max(0, (h - 42) - (t.y + t.r * 0.8)));

            rCtx.beginPath();
            rCtx.arc(t.x, t.y, t.r, 0, Math.PI * 2);
            rCtx.fillStyle = '#FF5500';
            rCtx.fill();

            rCtx.beginPath();
            rCtx.arc(t.x, t.y, t.r * 0.56, 0, Math.PI * 2);
            rCtx.fillStyle = '#FFFFFF';
            rCtx.fill();

            rCtx.beginPath();
            rCtx.arc(t.x, t.y, t.r * 0.22, 0, Math.PI * 2);
            rCtx.fillStyle = '#FF5500';
            rCtx.fill();
          });
        }

        // Ejected spinning brass casings
        for (let i = casings.length - 1; i >= 0; i--) {
          const cs = casings[i];
          cs.x += cs.vx * dt;
          cs.y += cs.vy * dt;
          cs.vy += 460 * dt;
          cs.rot += cs.vrot * dt;
          cs.life -= dt;
          if (cs.life <= 0) {
            casings.splice(i, 1);
          } else {
            rCtx.save();
            rCtx.translate(cs.x, cs.y);
            rCtx.rotate(cs.rot);
            rCtx.fillStyle = '#FBBF24';
            rCtx.fillRect(-3, -1.5, 6, 3);
            rCtx.restore();
          }
        }

        // Bullet tracers
        for (let i = tracers.length - 1; i >= 0; i--) {
          const tr = tracers[i];
          tr.life -= dt;
          if (tr.life <= 0) {
            tracers.splice(i, 1);
          } else {
            rCtx.strokeStyle = `rgba(255, 200, 90, ${(tr.life / 0.09 * 0.75).toFixed(2)})`;
            rCtx.lineWidth = 2;
            rCtx.beginPath();
            rCtx.moveTo(tr.x1, tr.y1);
            rCtx.lineTo(tr.x2, tr.y2);
            rCtx.stroke();
          }
        }

        // Particles
        for (let i = particles.length - 1; i >= 0; i--) {
          const p = particles[i];
          p.x += p.vx * dt;
          p.y += p.vy * dt;
          p.life -= dt;
          if (p.life <= 0) {
            particles.splice(i, 1);
          } else {
            rCtx.fillStyle = p.color;
            rCtx.fillRect(p.x - 2, p.y - 2, 4, 4);
          }
        }

        // Floating score popups
        rCtx.font = '700 12px "JetBrains Mono", monospace';
        for (let i = popups.length - 1; i >= 0; i--) {
          const pop = popups[i];
          pop.y -= 28 * dt;
          pop.life -= dt;
          if (pop.life <= 0) {
            popups.splice(i, 1);
          } else {
            rCtx.fillStyle = pop.color;
            rCtx.fillText(pop.text, pop.x - 12, pop.y);
          }
        }

        drawWeaponAndAmmoHud(w, h);
        rCtx.restore();
      }

      /* =========================================
         7. WALKING PIXEL DUCK PET + MAIN LOOP
         ========================================= */
      const duckLane = document.getElementById('duckLane');
      const duckPet = document.getElementById('duckPet');
      const duckBubble = document.getElementById('duckBubble');
      let duckX = 12, duckDir = 1, duckBob = 0, bubbleTimer = null;

      duckPet.addEventListener('click', () => {
        duckDir *= -1;
        duckPet.classList.toggle('flip', duckDir < 0);
        duckBubble.classList.add('show');
        playTone(620, 0.06, 'sawtooth', 0.04);
        clearTimeout(bubbleTimer);
        bubbleTimer = setTimeout(() => duckBubble.classList.remove('show'), 1300);
      });

      let lastTime = performance.now();
      function loop(now) {
        const dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;

        renderDots(now);
        updateAndRenderRange(dt, now);

        const laneW = duckLane.clientWidth || window.innerWidth;
        const duckW = duckPet.offsetWidth || 34;
        const minX = 12;
        const maxX = Math.max(minX + 20, laneW - duckW - 12);

        duckX += duckDir * 36 * dt;
        duckBob += dt * 10;
        if (duckX >= maxX) {
          duckX = maxX;
          duckDir = -1;
          duckPet.classList.add('flip');
        } else if (duckX <= minX) {
          duckX = minX;
          duckDir = 1;
          duckPet.classList.remove('flip');
        }

        const hop = Math.abs(Math.sin(duckBob)) * 2.5;
        duckPet.style.transform = `translate3d(${duckX.toFixed(1)}px, ${(-hop).toFixed(1)}px, 0)`;

        requestAnimationFrame(loop);
      }

      requestAnimationFrame(loop);
    })();
  </script>
</body>
</html>