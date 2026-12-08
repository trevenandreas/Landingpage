<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inquiry_submit'])) {
    header('Content-Type: application/json; charset=utf-8');

    // Reject oversized payloads
    $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
    if ($contentLength > 4096) {
        http_response_code(413);
        echo json_encode(['ok' => false, 'error' => 'Payload too large']);
        exit;
    }

    // Silent honeypot trap for automated spam bots
    if (trim((string)($_POST['website'] ?? '')) !== '') {
        echo json_encode(['ok' => true]);
        exit;
    }

    // Lightweight per-IP cooldown (5s) to prevent POST spam floods
    $ipHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $rateFile = rtrim(sys_get_temp_dir(), '/\\') . '/onlyven_rl_' . substr($ipHash, 0, 24) . '.txt';
    $now = time();
    if (is_file($rateFile)) {
        $lastTs = (int)@file_get_contents($rateFile);
        if ($lastTs > 0 && ($now - $lastTs) < 5) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Please wait a few seconds before sending again.']);
            exit;
        }
    }
    @file_put_contents($rateFile, (string)$now, LOCK_EX);

    $clean = static function (string $val, int $max): string {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', strip_tags(trim($val)));
        if ($s === null) {
            $s = '';
        }
        return function_exists('mb_substr')
            ? mb_substr($s, 0, $max, 'UTF-8')
            : substr($s, 0, $max);
    };

    $track = (isset($_POST['track']) && $_POST['track'] === 'work') ? 'WORK' : 'HOBBY';
    $sender = $clean((string)($_POST['sender'] ?? ''), 60);
    $message = $clean((string)($_POST['message'] ?? ''), 600);

    if ($sender === '' || $message === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please enter your contact and message.']);
        exit;
    }

    $file = __DIR__ . '/messages.json';
    $list = [];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $list = $decoded;
        }
    }

    array_unshift($list, [
        'time'    => gmdate('Y-m-d H:i:s') . ' UTC',
        'track'   => $track,
        'sender'  => $sender,
        'message' => $message,
    ]);

    $list = array_slice($list, 0, 100);
    $written = @file_put_contents(
        $file,
        json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
        LOCK_EX
    );

    if ($written === false) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Storage write failed']);
        exit;
    }

    echo json_encode(['ok' => true]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title>ONLYVEN // APPS &amp; UTILITIES — Treven</title>
  <meta name="description" content="Apps & utilities by Treven (@trvn___). Hobby: Pup, PDF-GW, LariGW, CourtGW, GateGW, and Minigame. Work: StockGW, ResiGW, and custom web utilities." />
  <meta property="og:title" content="ONLYVEN // APPS & UTILITIES" />
  <meta property="og:description" content="Hobby web apps & browser mini-games on the left; paid commercial software & custom utilities on the right." />
  <meta property="og:url" content="https://onlyven.click/" />
  <meta property="og:type" content="website" />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230B0C0E'/%3E%3Ccircle cx='11' cy='16' r='4' fill='%2310B981'/%3E%3Ccircle cx='21' cy='16' r='4' fill='%23FF4D00'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root {
      --bg: #F6F6F3;
      --surface: rgba(255, 255, 255, 0.88);
      --surface-solid: #FFFFFF;
      --surface-sub: #F0EFEA;
      --ink: #111215;
      --ink-muted: #5C606A;
      --border: #DCDAD2;
      --border-strong: #B8B5AA;
      --hobby: #0D9488;
      --work: #EA580C;
      --dot-rgb: 17, 18, 21;
      --dot-active-rgb: 234, 88, 12;
      --radius: 8px;
      --font-sans: 'Space Grotesk', -apple-system, BlinkMacSystemFont, sans-serif;
      --font-mono: 'JetBrains Mono', monospace;
    }

    [data-theme="dark"] {
      --bg: #0B0C0E;
      --surface: rgba(18, 20, 24, 0.86);
      --surface-solid: #121418;
      --surface-sub: #181B20;
      --ink: #F1F2F4;
      --ink-muted: #8E94A0;
      --border: #232730;
      --border-strong: #343A46;
      --hobby: #10B981;
      --work: #FF5500;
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

    /* Interactive Cursor & Click-Ripple Dotted Background */
    #dotCanvas {
      position: fixed;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      pointer-events: none;
    }

    .app-shell {
      position: relative;
      z-index: 1;
    }

    .wrap {
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      padding-left: 16px;
      padding-right: 16px;
    }
    @media (min-width: 768px) {
      .wrap {
        padding-left: 32px;
        padding-right: 32px;
      }
    }

    /* Top Navigation */
    .topbar {
      position: sticky;
      top: 0;
      z-index: 50;
      background: color-mix(in srgb, var(--bg) 82%, transparent);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 58px;
      gap: 8px;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 9px;
      text-decoration: none;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.05em;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .brand-dot {
      width: 8px;
      height: 8px;
      flex-shrink: 0;
      border-radius: 50%;
      background: var(--hobby);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--hobby) 22%, transparent);
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 6px;
      flex-shrink: 0;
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
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      white-space: nowrap;
      transition: border-color 0.15s ease;
    }
    .pill-btn:hover {
      border-color: var(--border-strong);
    }
    .support-pill {
      border-color: color-mix(in srgb, var(--hobby) 45%, var(--border));
      color: var(--hobby);
    }
    .ig-link {
      display: none;
    }
    @media (min-width: 680px) {
      .ig-link {
        display: inline-flex;
      }
    }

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

    /* Header / Filter & Search Bar */
    .hero {
      padding: 28px 0 18px;
    }
    @media (min-width: 768px) {
      .hero {
        padding: 36px 0 22px;
      }
    }
    .hero-row {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    @media (min-width: 880px) {
      .hero-row {
        flex-direction: row;
        align-items: flex-end;
        justify-content: space-between;
      }
    }
    .eyebrow {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      color: var(--ink-muted);
      margin-bottom: 6px;
    }
    .hero-title {
      font-size: clamp(1.6rem, 3.6vw, 2.3rem);
      font-weight: 700;
      letter-spacing: -0.03em;
      line-height: 1.15;
    }
    .hero-sub {
      margin-top: 8px;
      max-width: 580px;
      font-size: 14px;
      line-height: 1.55;
      color: var(--ink-muted);
    }

    .controls-cluster {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    @media (min-width: 560px) {
      .controls-cluster {
        flex-direction: row;
        align-items: center;
      }
    }

    .search-box {
      position: relative;
      display: flex;
      align-items: center;
      min-width: 220px;
    }
    .search-input {
      width: 100%;
      height: 34px;
      padding: 0 28px 0 10px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 11px;
      outline: none;
      transition: border-color 0.15s ease;
    }
    .search-input:focus {
      border-color: var(--border-strong);
    }
    .search-clear {
      position: absolute;
      right: 6px;
      width: 20px;
      height: 20px;
      border: none;
      border-radius: 4px;
      background: transparent;
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      display: none;
      align-items: center;
      justify-content: center;
    }
    .search-clear.visible {
      display: inline-flex;
    }

    .filter-tabs {
      display: inline-flex;
      flex-wrap: wrap;
      gap: 6px;
    }
    .filter-tab {
      height: 34px;
      padding: 0 12px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .filter-tab:hover {
      color: var(--ink);
      border-color: var(--border-strong);
    }
    .filter-tab.active {
      background: var(--ink);
      border-color: var(--ink);
      color: var(--bg);
    }
    .filter-tab[data-view="hobby"].active {
      background: var(--hobby);
      border-color: var(--hobby);
      color: #FFFFFF;
    }
    .filter-tab[data-view="work"].active {
      background: var(--work);
      border-color: var(--work);
      color: #FFFFFF;
    }

    /* Simple Vision & Mission Strip */
    .vm-section {
      padding: 0 0 18px;
    }
    .vm-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 10px;
    }
    @media (min-width: 768px) {
      .vm-grid {
        grid-template-columns: 1fr 1fr;
        gap: 14px;
      }
    }
    .vm-card {
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 12px 15px;
      display: flex;
      flex-direction: column;
      gap: 4px;
    }
    .vm-label {
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.06em;
      color: var(--ink-muted);
    }
    .vm-text {
      font-size: 13px;
      line-height: 1.48;
      color: var(--ink);
    }

    /* Empty Search Notice */
    .empty-search {
      display: none;
      margin-bottom: 16px;
      padding: 14px 16px;
      background: var(--surface);
      border: 1px dashed var(--border-strong);
      border-radius: var(--radius);
      font-family: var(--font-mono);
      font-size: 12px;
      color: var(--ink-muted);
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }
    .empty-search.show {
      display: flex;
    }

    /* Two-Sided Grid (Left: Hobby, Right: Work) */
    .split-section {
      padding: 4px 0 40px;
    }
    .split-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 20px;
      align-items: start;
    }
    @media (min-width: 920px) {
      .split-grid {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 24px;
      }
      .split-grid.single {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    .col-panel {
      min-width: 0;
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 18px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    @media (min-width: 768px) {
      .col-panel {
        padding: 22px;
      }
    }
    .col-panel.hidden {
      display: none;
    }

    .col-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--border);
    }
    .col-kicker {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      margin-bottom: 3px;
    }
    .hobby-panel .col-kicker { color: var(--hobby); }
    .work-panel .col-kicker { color: var(--work); }

    .col-title {
      font-size: 1.3rem;
      font-weight: 700;
      letter-spacing: -0.02em;
    }
    .col-sub {
      font-size: 13px;
      color: var(--ink-muted);
      margin-top: 2px;
    }
    .col-badge {
      padding: 4px 8px;
      border-radius: 4px;
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      white-space: nowrap;
    }
    .badge-hobby {
      background: color-mix(in srgb, var(--hobby) 14%, transparent);
      border: 1px solid color-mix(in srgb, var(--hobby) 45%, transparent);
      color: var(--hobby);
    }
    .badge-work {
      background: color-mix(in srgb, var(--work) 14%, transparent);
      border: 1px solid color-mix(in srgb, var(--work) 45%, transparent);
      color: var(--work);
    }

    /* Quick-Jump App Pills & Horizontal Swipe Controls */
    .rail-controls {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .jump-pills {
      display: flex;
      align-items: center;
      gap: 6px;
      overflow-x: auto;
      scrollbar-width: none;
      -ms-overflow-style: none;
      padding: 2px 0;
    }
    .jump-pills::-webkit-scrollbar {
      display: none;
    }
    .jump-pill {
      height: 26px;
      padding: 0 9px;
      border-radius: 5px;
      border: 1px solid var(--border);
      background: var(--surface-solid);
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      white-space: nowrap;
      cursor: pointer;
      flex-shrink: 0;
      transition: all 0.15s ease;
    }
    .jump-pill:hover {
      color: var(--ink);
      border-color: var(--border-strong);
    }
    .jump-pill.search-hidden {
      display: none;
    }
    .hobby-panel .jump-pill.active {
      background: var(--hobby);
      border-color: var(--hobby);
      color: #FFFFFF;
    }
    .work-panel .jump-pill.active {
      background: var(--work);
      border-color: var(--work);
      color: #FFFFFF;
    }

    .rail-arrows {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      flex-shrink: 0;
    }
    .rail-nav-btn {
      width: 26px;
      height: 26px;
      border-radius: 5px;
      border: 1px solid var(--border);
      background: var(--surface-solid);
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .rail-nav-btn:hover {
      border-color: var(--border-strong);
    }

    /* Horizontal Touch-Swipe App Rail */
    .cards {
      display: flex;
      flex-direction: row;
      gap: 12px;
      overflow-x: auto;
      scroll-snap-type: x mandatory;
      scroll-behavior: smooth;
      -webkit-overflow-scrolling: touch;
      padding-bottom: 6px;
      scrollbar-width: thin;
      scrollbar-color: var(--border-strong) transparent;
    }
    .cards::-webkit-scrollbar {
      height: 5px;
    }
    .cards::-webkit-scrollbar-track {
      background: transparent;
    }
    .cards::-webkit-scrollbar-thumb {
      background: var(--border-strong);
      border-radius: 999px;
    }

    .app-card {
      flex: 0 0 88%;
      min-width: 0;
      scroll-snap-align: start;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 15px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 10px;
      transition: border-color 0.15s ease;
    }
    @media (min-width: 560px) {
      .app-card {
        flex: 0 0 84%;
      }
    }
    @media (min-width: 820px) {
      .split-grid.single .app-card {
        flex: 0 0 calc(50% - 6px);
      }
    }
    .cards.one-visible .app-card:not(.search-hidden) {
      flex: 0 0 100%;
    }
    .app-card.search-hidden {
      display: none;
    }
    .hobby-panel .app-card:hover { border-color: color-mix(in srgb, var(--hobby) 55%, var(--border)); }
    .work-panel .app-card:hover { border-color: color-mix(in srgb, var(--work) 55%, var(--border)); }

    .card-body {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .card-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .card-name {
      font-size: 15px;
      font-weight: 700;
      color: var(--ink);
    }
    .card-tag {
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 600;
      padding: 2px 7px;
      border-radius: 4px;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      color: var(--ink-muted);
      white-space: nowrap;
    }
    .card-tag.soon-tag {
      border-color: color-mix(in srgb, var(--hobby) 45%, var(--border));
      color: var(--hobby);
    }
    .card-desc {
      font-size: 13px;
      line-height: 1.5;
      color: var(--ink-muted);
    }

    /* Interactive Mini Tester Box inside Cards */
    .tester-box {
      background: var(--surface-sub);
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 10px 12px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      font-family: var(--font-mono);
      font-size: 11px;
    }
    .tester-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      color: var(--ink-muted);
      font-size: 10px;
    }
    .tester-row {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .tester-readout {
      color: var(--ink);
      font-weight: 600;
    }
    .tester-subdivider {
      border-top: 1px dashed var(--border);
      padding-top: 8px;
      margin-top: 2px;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    .gear-explain {
      font-family: var(--font-sans);
      font-size: 12px;
      line-height: 1.45;
      color: var(--ink);
    }
    .mini-btn {
      height: 28px;
      padding: 0 9px;
      border-radius: 4px;
      border: 1px solid var(--border-strong);
      background: var(--surface-solid);
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      cursor: pointer;
      transition: opacity 0.15s ease;
    }
    .mini-btn:hover { opacity: 0.85; }
    .mini-btn.hobby-accent {
      background: var(--hobby);
      border-color: var(--hobby);
      color: #FFFFFF;
    }
    .mini-btn.work-accent {
      background: var(--work);
      border-color: var(--work);
      color: #FFFFFF;
    }
    .mini-btn.chip-on {
      background: var(--ink);
      border-color: var(--ink);
      color: var(--bg);
    }

    /* Non-Interactive Minigame Showcase */
    .showcase-box {
      background: var(--surface-sub);
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 10px 12px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      user-select: none;
    }
    .showcase-list {
      display: grid;
      grid-template-columns: 1fr;
      gap: 8px;
    }
    @media (min-width: 520px) {
      .showcase-list {
        grid-template-columns: 1fr 1fr;
      }
    }
    .showcase-item {
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 5px;
      padding: 9px 10px;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    .showcase-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
    }
    .showcase-name {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      color: var(--ink);
    }
    .showcase-genre {
      font-family: var(--font-mono);
      font-size: 9px;
      font-weight: 700;
      color: var(--hobby);
    }
    .snap-board {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 3px;
      padding: 4px;
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 4px;
    }
    .snap-tile {
      height: 18px;
      border-radius: 2px;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: var(--font-mono);
      font-size: 9px;
      font-weight: 700;
      color: var(--ink-muted);
    }
    .snap-tile.rev {
      background: var(--surface-solid);
      color: var(--ink);
    }
    .snap-tile.flag {
      border-color: color-mix(in srgb, var(--hobby) 55%, var(--border));
      color: var(--hobby);
    }
    .snap-range {
      height: 45px;
      padding: 4px 8px;
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 4px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-family: var(--font-mono);
      font-size: 9px;
      color: var(--ink-muted);
    }
    .snap-target {
      width: 24px;
      height: 24px;
      border-radius: 50%;
      border: 2px solid var(--work);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .snap-target::after {
      content: '';
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--work);
    }
    .showcase-caption {
      font-size: 11.5px;
      line-height: 1.4;
      color: var(--ink-muted);
    }

    /* Card Footer */
    .card-foot {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding-top: 8px;
      border-top: 1px dashed var(--border);
    }
    .card-stack {
      font-family: var(--font-mono);
      font-size: 10px;
      color: var(--ink-muted);
    }
    .card-cta {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 10px;
      border-radius: 5px;
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      text-decoration: none;
      white-space: nowrap;
    }
    .cta-hobby {
      background: var(--hobby);
      color: #FFFFFF;
    }
    .cta-work {
      background: var(--work);
      color: #FFFFFF;
    }
    .cta-neutral {
      background: var(--surface-sub);
      border: 1px solid var(--border);
      color: var(--ink);
    }
    .cta-soon {
      background: var(--surface-sub);
      border: 1px dashed var(--border-strong);
      color: var(--ink-muted);
      cursor: default;
      user-select: none;
    }

    /* Direct Note / Inquiry Box */
    .inquiry-section {
      padding-bottom: 38px;
    }
    .inquiry-box {
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 20px;
      display: grid;
      grid-template-columns: 1fr;
      gap: 16px;
    }
    @media (min-width: 820px) {
      .inquiry-box {
        grid-template-columns: 0.85fr 1.15fr;
        align-items: center;
        padding: 24px;
      }
    }
    .inquiry-form {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .form-row {
      display: grid;
      grid-template-columns: 124px 1fr;
      gap: 8px;
    }
    .field-input, .field-select {
      height: 38px;
      padding: 0 10px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      outline: none;
    }
    .field-input:focus, .field-select:focus {
      border-color: var(--border-strong);
    }
    .hp-field {
      position: absolute;
      left: -9999px;
      opacity: 0;
      pointer-events: none;
    }
    .send-row {
      display: flex;
      gap: 8px;
    }
    .send-btn {
      height: 38px;
      padding: 0 16px;
      background: var(--ink);
      border: 1px solid var(--ink);
      border-radius: 6px;
      color: var(--bg);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
    }
    .form-status {
      font-family: var(--font-mono);
      font-size: 11px;
      color: var(--hobby);
      min-height: 16px;
    }

    /* Walking Pixel Duck Pet Patrol Lane (No Cutoff) */
    .duck-lane {
      position: relative;
      width: 100%;
      height: 68px;
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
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
      -webkit-user-select: none;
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
    .duck-bubble.show {
      opacity: 1;
    }

    /* Footer */
    .footer {
      padding: 22px 0 32px;
      font-family: var(--font-mono);
      font-size: 12px;
      color: var(--ink-muted);
    }
    .footer-inner {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    @media (min-width: 640px) {
      .footer-inner {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
      }
    }
    .footer-links {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
    }
    .footer-links a {
      color: var(--ink);
      text-decoration: none;
      font-weight: 700;
    }
    .footer-links a:hover {
      color: var(--work);
    }
  </style>
</head>
<body>
  <canvas id="dotCanvas" aria-hidden="true"></canvas>

  <div class="app-shell">
    <header class="topbar">
      <div class="wrap topbar-inner">
        <a href="./" class="brand">
          <span class="brand-dot"></span>
          <span>ONLYVEN // APPS &amp; UTILITIES</span>
        </a>

        <div class="nav-actions">
          <a href="support.php" class="pill-btn support-pill" data-i18n="nav.support">SUPPORT</a>

          <a href="https://instagram.com/trvn___" target="_blank" rel="noopener noreferrer" class="pill-btn ig-link">
            @trvn___ ↗
          </a>

          <div class="lang-group" role="group" aria-label="Language">
            <button type="button" class="lang-btn active" data-lang="en">EN</button>
            <button type="button" class="lang-btn" data-lang="id">ID</button>
          </div>

          <button type="button" class="pill-btn" id="themeToggle" aria-label="Toggle Theme">☀ / ☾</button>
        </div>
      </div>
    </header>

    <main>
      <section class="hero">
        <div class="wrap hero-row">
          <div>
            <div class="eyebrow" data-i18n="hero.eyebrow">TREVEN // WORKBENCH</div>
            <h1 class="hero-title" data-i18n="hero.title">Hobby &amp; Work</h1>
            <p class="hero-sub" data-i18n="hero.sub">
              Free web apps and browser mini-games on the left; paid commercial software and custom utilities on the right.
            </p>
          </div>

          <div class="controls-cluster">
            <div class="search-box">
              <input
                type="search"
                class="search-input"
                id="searchInput"
                placeholder="Search apps, PDF, POS..."
                aria-label="Search apps and utilities"
              />
              <button type="button" class="search-clear" id="searchClear" aria-label="Clear search">×</button>
            </div>

            <div class="filter-tabs" role="tablist">
              <button type="button" class="filter-tab active" data-view="all" data-i18n="filter.all">ALL (BOTH)</button>
              <button type="button" class="filter-tab" data-view="hobby" data-i18n="filter.hobby">HOBBY</button>
              <button type="button" class="filter-tab" data-view="work" data-i18n="filter.work">WORK</button>
            </div>
          </div>
        </div>
      </section>

      <!-- Simple Vision & Mission -->
      <section class="vm-section" aria-label="Vision and Mission">
        <div class="wrap">
          <div class="vm-grid">
            <div class="vm-card">
              <span class="vm-label" data-i18n="vm.visionLabel">VISION</span>
              <p class="vm-text" data-i18n="vm.visionText">
                Build simple, fast, and practical browser tools that solve everyday problems without bloat.
              </p>
            </div>
            <div class="vm-card">
              <span class="vm-label" data-i18n="vm.missionLabel">MISSION</span>
              <p class="vm-text" data-i18n="vm.missionText">
                Keep personal apps and mini-games free to use, while offering affordable, reliable software for small businesses.
              </p>
            </div>
          </div>
        </div>
      </section>

      <section class="split-section">
        <div class="wrap">
          <div class="empty-search" id="emptySearch">
            <span data-i18n="search.empty">No apps matched your search.</span>
            <button type="button" class="mini-btn" id="emptyResetBtn" data-i18n="search.clear">Clear Search</button>
          </div>

          <div class="split-grid" id="splitGrid">
            <!-- =========================================
                 LEFT SIDE: HOBBY (Pup, PDF-GW, LariGW, CourtGW, GateGW, Minigame)
                 ========================================= -->
            <div class="col-panel hobby-panel" id="colHobby">
              <div class="col-head">
                <div>
                  <div class="col-kicker" data-i18n="hobby.kicker">01 // HOBBY</div>
                  <h2 class="col-title" data-i18n="hobby.title">Free Apps &amp; Web</h2>
                  <p class="col-sub" data-i18n="hobby.desc">Personal web apps and browser mini-games.</p>
                </div>
                <span class="col-badge badge-hobby" data-i18n="hobby.badge">FREE</span>
              </div>

              <div class="rail-controls" data-rail="hobby">
                <div class="jump-pills">
                  <button type="button" class="jump-pill active" data-target="card-pup">Pup</button>
                  <button type="button" class="jump-pill" data-target="card-pdfgw">PDF-GW</button>
                  <button type="button" class="jump-pill" data-target="card-larigw">LariGW</button>
                  <button type="button" class="jump-pill" data-target="card-courtgw">CourtGW</button>
                  <button type="button" class="jump-pill" data-target="card-gategw">GateGW</button>
                  <button type="button" class="jump-pill" data-target="card-minigame">Minigame</button>
                </div>
                <div class="rail-arrows">
                  <button type="button" class="rail-nav-btn" data-rail-target="hobbyCards" data-dir="-1" aria-label="Previous Hobby App">‹</button>
                  <button type="button" class="rail-nav-btn" data-rail-target="hobbyCards" data-dir="1" aria-label="Next Hobby App">›</button>
                </div>
              </div>

              <div class="cards" id="hobbyCards">
                <!-- 1. Pup -->
                <article class="app-card" id="card-pup" data-search="pup health habit tracking daily log dietary chat trophy pwa free">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">Pup</h3>
                      <span class="card-tag">FREE PWA</span>
                    </div>
                    <p class="card-desc" data-i18n="pup.desc">
                      Daily health &amp; habit tracking PWA with dietary feedback, global chat, direct messages, follower graph, and a Trophy Room achievement system.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE PREVIEW // QUICK LOG</span>
                        <span id="pupStreak">STREAK: 6 DAYS</span>
                      </div>
                      <div class="tester-row">
                        <span class="tester-readout" id="pupReadout">Status: Ready to log today</span>
                        <div style="display:flex; gap:6px;">
                          <button type="button" class="mini-btn hobby-accent" id="pupLogBtn">+ Log Entry</button>
                          <button type="button" class="mini-btn" id="pupResetBtn">Reset</button>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">REACT · FIREBASE · VERCEL</span>
                    <a href="https://pup-brown.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-hobby" data-i18n="cta.openApp">Open App ↗</a>
                  </div>
                </article>

                <!-- 2. PDF-GW -->
                <article class="app-card" id="card-pdfgw" data-search="pdf gw pdf-gw pdfgw crop sign signature edit document client side offline privacy browser tool free">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">PDF-GW</h3>
                      <span class="card-tag">FREE WEB TOOL</span>
                    </div>
                    <p class="card-desc" data-i18n="pdfgw.desc">
                      Client-side PDF cropper (auto &amp; manual), e-signature pad, and quick document editor. Runs 100% in your browser—files never touch a server.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE PREVIEW // CLIENT-SIDE</span>
                        <span>0 KB UPLOADED</span>
                      </div>
                      <div class="tester-row" style="justify-content:flex-start;">
                        <button type="button" class="mini-btn hobby-accent" data-pdfmode="crop" id="pdfCropBtn">Auto / Manual Crop</button>
                        <button type="button" class="mini-btn" data-pdfmode="sign" id="pdfSignBtn">E-Signature</button>
                        <button type="button" class="mini-btn" data-pdfmode="privacy" id="pdfPrivacyBtn">100% Local</button>
                      </div>
                      <div class="gear-explain" id="pdfExplain">
                        <strong>Crop Mode:</strong> Trim shipping labels or A4 margins automatically or drag custom crop boxes per page.
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">REACT · VITE · CLIENT-SIDE PDF</span>
                    <a href="https://pdfgw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-hobby" data-i18n="cta.openApp">Open App ↗</a>
                  </div>
                </article>

                <!-- 3. LariGW -->
                <article class="app-card" id="card-larigw" data-search="larigw run jog walk route generator map hazard pins group run outdoor free">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">LariGW</h3>
                      <span class="card-tag">FREE WEB APP</span>
                    </div>
                    <p class="card-desc" data-i18n="larigw.desc">
                      Auto-generated &amp; custom-drawn run, jog, and walk routes (1 km to 10 km, 1-way or 2-way), community hazard pins, photo spot tips, and Run Together meetups.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE PREVIEW // ROUTE GEN</span>
                        <span id="lariModeTag">2-WAY LOOP</span>
                      </div>
                      <div class="tester-row">
                        <span class="tester-readout" id="lariReadout">5 km Route · Hazard-free path</span>
                        <div style="display:flex; gap:6px;">
                          <button type="button" class="mini-btn hobby-accent" id="lariDistBtn">Distance ↻</button>
                          <button type="button" class="mini-btn" id="lariLoopBtn">1-Way / 2-Way</button>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">MAPS · ROUTING · FIRESTORE · VERCEL</span>
                    <a href="https://larigw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-hobby" data-i18n="cta.openApp">Open App ↗</a>
                  </div>
                </article>

                <!-- 4. CourtGW -->
                <article class="app-card" id="card-courtgw" data-search="courtgw badminton match point counter 2v2 rotation racket 3u 4u head heavy all rounder free">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">CourtGW</h3>
                      <span class="card-tag soon-tag" data-i18n="tag.comingSoon">COMING SOON</span>
                    </div>
                    <p class="card-desc" data-i18n="courtgw.desc">
                      Badminton match point counter, skill-balanced multi-court 2v2 rotation generator (3–6 courts), and beginner racket weight (3U/4U) &amp; head-balance guide.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE TESTER // COURT 01</span>
                        <span id="courtScore">A: 14 — B: 12</span>
                      </div>
                      <div class="tester-row">
                        <span class="tester-readout" id="courtPair">Treven &amp; Alvin vs Raka &amp; Kevin</span>
                        <div style="display:flex; gap:6px;">
                          <button type="button" class="mini-btn hobby-accent" id="courtPtBtn">+1 Pt A</button>
                          <button type="button" class="mini-btn" id="courtShuffleBtn">Shuffle 2v2</button>
                        </div>
                      </div>

                      <div class="tester-subdivider">
                        <div class="tester-row" style="justify-content:flex-start;">
                          <button type="button" class="mini-btn hobby-accent" data-gear="weight" id="gearWeightBtn">3U vs 4U</button>
                          <button type="button" class="mini-btn" data-gear="balance" id="gearBalanceBtn">Head-Heavy vs All-Rounder</button>
                        </div>
                        <div class="gear-explain" id="gearExplain">
                          <strong>3U (85–89g):</strong> Heavier frame with more smash momentum, slightly slower swing. <strong>4U (80–84g):</strong> Lighter and quicker for fast defense, net play, and doubles rallies.
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">BADMINTON · SCOREBOARD · 2V2</span>
                    <span class="card-cta cta-soon" data-i18n="cta.comingSoon">Coming Soon</span>
                  </div>
                </article>

                <!-- 5. GateGW -->
                <article class="app-card" id="card-gategw" data-search="gategw proximity alert arrival check in door claim chat 24h expiry bilingual free">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">GateGW</h3>
                      <span class="card-tag soon-tag" data-i18n="tag.comingSoon">COMING SOON</span>
                    </div>
                    <p class="card-desc" data-i18n="gategw.desc">
                      Bilingual proximity check-in &amp; arrival alert app with dual-stage volume control, 24-hour auto-expiring group/direct chat, and door-opening status claims.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE PREVIEW // PROXIMITY</span>
                        <span id="gateTtlTag">24H AUTO-EXPIRY</span>
                      </div>
                      <div class="tester-row">
                        <span class="tester-readout" id="gateReadout">Stage 1: Approaching (500m)</span>
                        <div style="display:flex; gap:6px;">
                          <button type="button" class="mini-btn hobby-accent" id="gateStepBtn">Simulate Arrival</button>
                          <button type="button" class="mini-btn" id="gateResetBtn">Reset</button>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">PROXIMITY · BILINGUAL · REALTIME</span>
                    <span class="card-cta cta-soon" data-i18n="cta.comingSoon">Coming Soon</span>
                  </div>
                </article>

                <!-- 6. Minigame -->
                <article class="app-card" id="card-minigame" data-search="minigame arcade sawit sweeper minesweeper ballistic range shooting lmg stress puzzle game free">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">Minigame</h3>
                      <span class="card-tag">PLAY IN BROWSER</span>
                    </div>
                    <p class="card-desc" data-i18n="minigame.desc">
                      Browser arcade hub featuring two original mini-games with sound effects and live leaderboards.
                    </p>

                    <div class="showcase-box" aria-label="Included Mini-Games Showcase">
                      <div class="tester-bar">
                        <span data-i18n="mg.showcaseLabel">GAME SHOWCASE // /MINIGAME</span>
                        <span>2 GAMES</span>
                      </div>

                      <div class="showcase-list">
                        <div class="showcase-item">
                          <div class="showcase-head">
                            <span class="showcase-name">01. Sawit Sweeper</span>
                            <span class="showcase-genre">PUZZLE</span>
                          </div>
                          <div class="snap-board" aria-hidden="true">
                            <div class="snap-tile rev">1</div>
                            <div class="snap-tile flag">🚩</div>
                            <div class="snap-tile rev">2</div>
                            <div class="snap-tile"></div>
                            <div class="snap-tile rev">1</div>
                            <div class="snap-tile rev">2</div>
                            <div class="snap-tile flag">🌴</div>
                            <div class="snap-tile"></div>
                          </div>
                          <p class="showcase-caption" data-i18n="mg.game1Sub">
                            Oil-palm minesweeper with Seedling, Plantation, Estate &amp; Custom grid tiers.
                          </p>
                        </div>

                        <div class="showcase-item">
                          <div class="showcase-head">
                            <span class="showcase-name">02. Ballistic Range</span>
                            <span class="showcase-genre">AIM / ARCADE</span>
                          </div>
                          <div class="snap-range" aria-hidden="true">
                            <div>
                              <div>8-RND · AUTO-RELOAD</div>
                              <div style="margin-top:3px; color:var(--ink); font-weight:700;">LMG STRESS WALL</div>
                            </div>
                            <div class="snap-target"></div>
                          </div>
                          <p class="showcase-caption" data-i18n="mg.game2Sub">
                            Shooting range with Timed, Precision, Endless &amp; destructible LMG Stress modes.
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="card-foot">
                    <span class="card-stack">HTML5 CANVAS · WEB AUDIO · PHP</span>
                    <a href="minigame/" class="card-cta cta-hobby" data-i18n="cta.launchGame">Play /minigame →</a>
                  </div>
                </article>
              </div>
            </div>

            <!-- =========================================
                 RIGHT SIDE: WORK (StockGW, ResiGW, Custom)
                 ========================================= -->
            <div class="col-panel work-panel" id="colWork">
              <div class="col-head">
                <div>
                  <div class="col-kicker" data-i18n="work.kicker">02 // WORK</div>
                  <h2 class="col-title" data-i18n="work.title">Paid Apps &amp; Utilities</h2>
                  <p class="col-sub" data-i18n="work.desc">Commercial software and custom browser tools.</p>
                </div>
                <span class="col-badge badge-work" data-i18n="work.badge">PAID</span>
              </div>

              <div class="rail-controls" data-rail="work">
                <div class="jump-pills">
                  <button type="button" class="jump-pill active" data-target="card-stockgw">StockGW</button>
                  <button type="button" class="jump-pill" data-target="card-resigw">ResiGW</button>
                  <button type="button" class="jump-pill" data-target="card-custom" data-i18n="custom.pill">Custom</button>
                </div>
                <div class="rail-arrows">
                  <button type="button" class="rail-nav-btn" data-rail-target="workCards" data-dir="-1" aria-label="Previous Work App">‹</button>
                  <button type="button" class="rail-nav-btn" data-rail-target="workCards" data-dir="1" aria-label="Next Work App">›</button>
                </div>
              </div>

              <div class="cards" id="workCards">
                <!-- 1. StockGW -->
                <article class="app-card" id="card-stockgw" data-search="stockgw pos inventory hpp margin calculator recipe stock opname expiration retail f&b coffee paid">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">StockGW</h3>
                      <span class="card-tag">PAID APP · F&amp;B / RETAIL</span>
                    </div>
                    <p class="card-desc" data-i18n="stockgw.desc">
                      Inventory, POS, and HPP cost/margin calculator with recipe auto-deduction (g/kg &amp; ml/L), expiration date tracking, stock opname, offline sync, and monthly P&amp;L reports.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE TESTER // RECIPE + HPP</span>
                        <span id="stockMargin">HPP Rp 6.800 · MARGIN 62%</span>
                      </div>
                      <div class="tester-row">
                        <span class="tester-readout" id="stockLevel">Beans: 1,000g · Milk: 1,000ml</span>
                        <div style="display:flex; gap:6px;">
                          <button type="button" class="mini-btn work-accent" id="stockSellBtn">Sell 1 Cup</button>
                          <button type="button" class="mini-btn" id="stockRestockBtn">Restock</button>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">POS · INVENTORY · HPP · P&amp;L</span>
                    <a href="https://stockgw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-work" data-i18n="cta.openApp">Open App ↗</a>
                  </div>
                </article>

                <!-- 2. ResiGW -->
                <article class="app-card" id="card-resigw" data-search="resigw packing return unboxing video recorder barcode gesture google drive ecommerce paid">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name">ResiGW</h3>
                      <span class="card-tag">PAID SAAS · TOKEN PLANS</span>
                    </div>
                    <p class="card-desc" data-i18n="resigw.desc">
                      Hands-free packing and return-unboxing video recorder triggered by shipping barcode scans and thumbs-up gestures, with offline queuing and Google Drive storage.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE TESTER // PACKING FLOW</span>
                        <span id="resiState">IDLE // READY TO SCAN</span>
                      </div>
                      <div class="tester-row">
                        <span class="tester-readout" id="resiLog">No active recording</span>
                        <div style="display:flex; gap:6px;">
                          <button type="button" class="mini-btn work-accent" id="resiScanBtn">Scan Resi</button>
                          <button type="button" class="mini-btn" id="resiStopBtn">👍 Stop</button>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">BARCODE + GESTURE · GOOGLE DRIVE</span>
                    <a href="https://resigw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-work" data-i18n="cta.openApp">Open App ↗</a>
                  </div>
                </article>

                <!-- 3. Custom App / Utility -->
                <article class="app-card" id="card-custom" data-search="custom app utility pos stock barcode qr pwa google drive business paid">
                  <div class="card-body">
                    <div class="card-top">
                      <h3 class="card-name" data-i18n="custom.title">Custom App / Utility</h3>
                      <span class="card-tag">BUILT TO SPEC</span>
                    </div>
                    <p class="card-desc" data-i18n="custom.desc">
                      Need a lightweight POS, stock tracker, barcode workflow, or internal browser tool tailored to your business? Toggle your modules below to draft a spec.
                    </p>
                    <div class="tester-box">
                      <div class="tester-bar">
                        <span>INTERACTIVE BUILDER // SELECT MODULES</span>
                        <span id="customCount">2 SELECTED</span>
                      </div>
                      <div class="tester-row" id="customChips" style="justify-content:flex-start;">
                        <button type="button" class="mini-btn chip-on" data-mod="Offline PWA">Offline PWA</button>
                        <button type="button" class="mini-btn chip-on" data-mod="EN / ID">EN / ID</button>
                        <button type="button" class="mini-btn" data-mod="Google Drive">Google Drive</button>
                        <button type="button" class="mini-btn" data-mod="Barcode / QR">Barcode / QR</button>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <span class="card-stack">REACT · VITE · PHP · FIREBASE</span>
                    <a href="#feedback" class="card-cta cta-neutral" id="customInquireBtn" data-i18n="cta.inquire">Send Spec →</a>
                  </div>
                </article>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Direct Inquiry / Feedback Section -->
      <section class="inquiry-section" id="feedback">
        <div class="wrap">
          <div class="inquiry-box">
            <div>
              <div class="eyebrow" data-i18n="contact.eyebrow">DIRECT LINE</div>
              <h2 class="col-title" data-i18n="contact.title">Hobby Feedback or Work Inquiry</h2>
              <p class="col-sub" style="margin-top:6px;" data-i18n="contact.sub">
                Choose Hobby or Work, enter your Instagram handle or email, and leave a message. Or DM @trvn___.
              </p>
            </div>

            <form class="inquiry-form" id="inquiryForm">
              <input type="text" class="hp-field" id="websiteInput" name="website" tabindex="-1" autocomplete="off" />
              <div class="form-row">
                <select class="field-select" id="trackSelect" aria-label="Hobby or Work">
                  <option value="hobby" data-i18n="opt.hobby">HOBBY</option>
                  <option value="work" data-i18n="opt.work">WORK</option>
                </select>
                <input type="text" class="field-input" id="senderInput" maxlength="60" placeholder="@instagram / email" required />
              </div>
              <div class="send-row">
                <input type="text" class="field-input" style="flex:1;" id="messageInput" maxlength="600" placeholder="Write your message..." required />
                <button type="submit" class="send-btn" data-i18n="contact.send">Send →</button>
              </div>
              <div class="form-status" id="formStatus"></div>
            </form>
          </div>
        </div>
      </section>

      <!-- Walking Pixel Duck Pet Patrol Lane -->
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
    </main>

    <footer class="footer">
      <div class="wrap footer-inner">
        <div>ONLYVEN // APPS &amp; UTILITIES — TREVEN</div>
        <div class="footer-links">
          <a href="support.php" data-i18n="footer.support">SUPPORT</a>
          <a href="minigame/">MINIGAME ⌖</a>
          <a href="https://instagram.com/trvn___" target="_blank" rel="noopener noreferrer">INSTAGRAM: @trvn___ ↗</a>
        </div>
      </div>
    </footer>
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
      window.addEventListener('mouseleave', () => {
        mouse.tx = -9999;
        mouse.ty = -9999;
      });
      window.addEventListener('pointerdown', (e) => {
        if (ripples.length >= 6) ripples.shift();
        ripples.push({
          x: e.clientX,
          y: e.clientY,
          start: performance.now(),
          maxRadius: 290,
          duration: 780
        });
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
            const eased = 1 - Math.pow(1 - p, 3);
            const fade = (1 - p) * (1 - p);
            activeRipples.push({
              x: rp.x,
              y: rp.y,
              radius: eased * rp.maxRadius,
              band: 48,
              fade
            });
          }
        }

        dCtx.clearRect(0, 0, cw, ch);

        const styles = getComputedStyle(document.documentElement);
        const dotRgb = styles.getPropertyValue('--dot-rgb').trim() || '241, 242, 244';
        const activeRgb = styles.getPropertyValue('--dot-active-rgb').trim() || '255, 85, 0';

        const spacing = 28;
        const hoverRadius = 140;
        const hoverRadiusSq = hoverRadius * hoverRadius;
        const startX = (parallax.x % spacing) - spacing;
        const startY = (parallax.y % spacing) - spacing;

        for (let gx = startX; gx < cw + spacing; gx += spacing) {
          for (let gy = startY; gy < ch + spacing; gy += spacing) {
            let offsetX = 0;
            let offsetY = 0;
            let boost = 0;

            const dx = gx - mouse.x;
            const dy = gy - mouse.y;
            const distSq = dx * dx + dy * dy;
            if (distSq < hoverRadiusSq && distSq > 0.001) {
              const dist = Math.sqrt(distSq);
              const t = 1 - dist / hoverRadius;
              const push = t * 7;
              offsetX += (dx / dist) * push;
              offsetY += (dy / dist) * push;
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
                const push = wave * 7.5;
                offsetX += (rdx / rDist) * push;
                offsetY += (rdy / rDist) * push;
                boost = Math.max(boost, wave);
              }
            }

            if (boost > 0.01) {
              const r = 1.15 + boost * 1.4;
              const alpha = Math.min(0.85, 0.18 + boost * 0.6);
              dCtx.fillStyle = `rgba(${activeRgb}, ${alpha.toFixed(3)})`;
              dCtx.beginPath();
              dCtx.arc(gx + offsetX, gy + offsetY, r, 0, Math.PI * 2);
              dCtx.fill();
            } else {
              dCtx.fillStyle = `rgba(${dotRgb}, 0.14)`;
              dCtx.fillRect(gx - 0.8, gy - 0.8, 1.6, 1.6);
            }
          }
        }
      }

      /* =========================================
         2. THEME & BILINGUAL (EN / ID)
         ========================================= */
      const htmlEl = document.documentElement;
      const savedTheme = localStorage.getItem('onlyven_theme');
      if (savedTheme) htmlEl.setAttribute('data-theme', savedTheme);

      document.getElementById('themeToggle').addEventListener('click', () => {
        const next = htmlEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        htmlEl.setAttribute('data-theme', next);
        localStorage.setItem('onlyven_theme', next);
      });

      const dict = {
        en: {
          'nav.support': 'SUPPORT',
          'hero.eyebrow': 'TREVEN // WORKBENCH',
          'hero.title': 'Hobby & Work',
          'hero.sub': 'Free web apps and browser mini-games on the left; paid commercial software and custom utilities on the right.',
          'filter.all': 'ALL (BOTH)',
          'filter.hobby': 'HOBBY',
          'filter.work': 'WORK',
          'vm.visionLabel': 'VISION',
          'vm.visionText': 'Build simple, fast, and practical browser tools that solve everyday problems without bloat.',
          'vm.missionLabel': 'MISSION',
          'vm.missionText': 'Keep personal apps and mini-games free to use, while offering affordable, reliable software for small businesses.',
          'search.empty': 'No apps matched your search.',
          'search.clear': 'Clear Search',
          'hobby.kicker': '01 // HOBBY',
          'hobby.title': 'Free Apps & Web',
          'hobby.desc': 'Personal web apps and browser mini-games.',
          'hobby.badge': 'FREE',
          'tag.comingSoon': 'COMING SOON',
          'pup.desc': 'Daily health & habit tracking PWA with dietary feedback, global chat, direct messages, follower graph, and a Trophy Room achievement system.',
          'pdfgw.desc': 'Client-side PDF cropper (auto & manual), e-signature pad, and quick document editor. Runs 100% in your browser—files never touch a server.',
          'larigw.desc': 'Auto-generated & custom-drawn run, jog, and walk routes (1 km to 10 km, 1-way or 2-way), community hazard pins, photo spot tips, and Run Together meetups.',
          'courtgw.desc': 'Badminton match point counter, skill-balanced multi-court 2v2 rotation generator (3–6 courts), and beginner racket weight (3U/4U) & head-balance guide.',
          'gategw.desc': 'Bilingual proximity check-in & arrival alert app with dual-stage volume control, 24-hour auto-expiring group/direct chat, and door-opening status claims.',
          'minigame.desc': 'Browser arcade hub featuring two original mini-games with sound effects and live leaderboards.',
          'mg.showcaseLabel': 'GAME SHOWCASE // /MINIGAME',
          'mg.game1Sub': 'Oil-palm minesweeper with Seedling, Plantation, Estate & Custom grid tiers.',
          'mg.game2Sub': 'Shooting range with Timed, Precision, Endless & destructible LMG Stress modes.',
          'work.kicker': '02 // WORK',
          'work.title': 'Paid Apps & Utilities',
          'work.desc': 'Commercial software and custom browser tools.',
          'work.badge': 'PAID',
          'custom.pill': 'Custom',
          'stockgw.desc': 'Inventory, POS, and HPP cost/margin calculator with recipe auto-deduction (g/kg & ml/L), expiration date tracking, stock opname, offline sync, and monthly P&L reports.',
          'resigw.desc': 'Hands-free packing and return-unboxing video recorder triggered by shipping barcode scans and thumbs-up gestures, with offline queuing and Google Drive storage.',
          'custom.title': 'Custom App / Utility',
          'custom.desc': 'Need a lightweight POS, stock tracker, barcode workflow, or internal browser tool tailored to your business? Toggle your modules below to draft a spec.',
          'cta.openApp': 'Open App ↗',
          'cta.comingSoon': 'Coming Soon',
          'cta.launchGame': 'Play /minigame →',
          'cta.inquire': 'Send Spec →',
          'contact.eyebrow': 'DIRECT LINE',
          'contact.title': 'Hobby Feedback or Work Inquiry',
          'contact.sub': 'Choose Hobby or Work, enter your Instagram handle or email, and leave a message. Or DM @trvn___.',
          'opt.hobby': 'HOBBY',
          'opt.work': 'WORK',
          'contact.send': 'Send →',
          'footer.support': 'SUPPORT'
        },
        id: {
          'nav.support': 'DUKUNG',
          'hero.eyebrow': 'TREVEN // WORKBENCH',
          'hero.title': 'Hobby & Work',
          'hero.sub': 'Aplikasi web dan mini-game browser gratis di sisi kiri; software komersial berbayar dan utilitas kustom di sisi kanan.',
          'filter.all': 'SEMUA (KEDUANYA)',
          'filter.hobby': 'HOBBY',
          'filter.work': 'WORK',
          'vm.visionLabel': 'VISI',
          'vm.visionText': 'Membuat alat browser yang simpel, cepat, dan praktis untuk menyelesaikan masalah harian tanpa fitur berlebihan.',
          'vm.missionLabel': 'MISI',
          'vm.missionText': 'Menjaga aplikasi personal dan mini-game tetap gratis digunakan, sambil menyediakan software terjangkau dan andal untuk UMKM.',
          'search.empty': 'Tidak ada aplikasi yang cocok dengan pencarian Anda.',
          'search.clear': 'Hapus Pencarian',
          'hobby.kicker': '01 // HOBBY',
          'hobby.title': 'Aplikasi & Web Gratis',
          'hobby.desc': 'Aplikasi web personal dan mini-game browser.',
          'hobby.badge': 'GRATIS',
          'tag.comingSoon': 'SEGERA HADIR',
          'pup.desc': 'PWA pelacakan kesehatan harian dengan rekomendasi pola makan, global chat, pesan langsung, pengikut, dan Trophy Room.',
          'pdfgw.desc': 'Pemotong PDF client-side (otomatis & manual), tanda tangan digital, dan editor dokumen cepat. Berjalan 100% di browser—file tidak pernah diunggah ke server.',
          'larigw.desc': 'Pembuat rute lari, joging, dan jalan otomatis maupun gambar bebas (1 km – 10 km, 1-arah atau 2-arah), pin bahaya komunitas, spot foto, dan Run Together.',
          'courtgw.desc': 'Penghitung skor badminton, pembagi rotasi 2v2 multi-lapangan seimbang (3–6 lapangan), dan panduan berat raket (3U/4U) serta titik berat kepala.',
          'gategw.desc': 'Aplikasi notifikasi kedatangan berbasis jarak dwibahasa dengan volume dua tahap, chat grup/langsung otomatis terhapus 24 jam, dan klaim buka pintu.',
          'minigame.desc': 'Hub game browser berisi dua mini-game orisinal lengkap dengan efek suara dan papan peringkat.',
          'mg.showcaseLabel': 'ETALASE GAME // /MINIGAME',
          'mg.game1Sub': 'Minesweeper sawit dengan tingkat kesulitan Seedling, Plantation, Estate & Custom.',
          'mg.game2Sub': 'Arena tembak dengan mode Timed, Precision, Endless & LMG Stress Wall.',
          'work.kicker': '02 // WORK',
          'work.title': 'Aplikasi & Utilitas Berbayar',
          'work.desc': 'Software komersial dan aplikasi browser kustom.',
          'work.badge': 'BERBAYAR',
          'custom.pill': 'Kustom',
          'stockgw.desc': 'Sistem stok, POS, dan kalkulator HPP/margin dengan potong resep otomatis (g/kg & ml/L), tanggal kedaluwarsa, stok opname, sinkronisasi offline, dan laporan laba rugi.',
          'resigw.desc': 'Perekam video packing dan unboxing retur otomatis lewat scan barcode resi dan gestur jempol, lengkap dengan antrean offline dan Google Drive.',
          'custom.title': 'Custom App / Utility',
          'custom.desc': 'Butuh POS ringan, pencatat stok, alur barcode, atau alat browser kustom untuk bisnis Anda? Pilih modul di bawah untuk mengirim spesifikasi.',
          'cta.openApp': 'Buka Aplikasi ↗',
          'cta.comingSoon': 'Segera Hadir',
          'cta.launchGame': 'Main /minigame →',
          'cta.inquire': 'Kirim Spek →',
          'contact.eyebrow': 'JALUR LANGSUNG',
          'contact.title': 'Masukan Hobby atau Pertanyaan Work',
          'contact.sub': 'Pilih Hobby atau Work, tulis Instagram atau email Anda, lalu kirim pesan. Atau DM ke @trvn___.',
          'opt.hobby': 'HOBBY',
          'opt.work': 'WORK',
          'contact.send': 'Kirim →',
          'footer.support': 'DUKUNG'
        }
      };

      const gearCopy = {
        en: {
          weight: '<strong>3U (85–89g):</strong> Heavier frame with more smash momentum, slightly slower swing. <strong>4U (80–84g):</strong> Lighter and quicker for fast defense, net play, and doubles rallies.',
          balance: '<strong>Head-Heavy:</strong> Extra weight in the frame top for steep smashes and rear-court power. <strong>All-Rounder (Even):</strong> Balanced weight for easy control, defense, and fast transitions.'
        },
        id: {
          weight: '<strong>3U (85–89g):</strong> Frame lebih berat dengan tenaga smash lebih besar, ayunan sedikit lebih lambat. <strong>4U (80–84g):</strong> Lebih ringan dan lincah untuk defense cepat, main net, dan reli ganda.',
          balance: '<strong>Head-Heavy:</strong> Berat condong ke kepala raket untuk smash tajam & power dari belakang. <strong>All-Rounder (Even):</strong> Titik berat seimbang agar mudah dikontrol, bertahan, dan transisi cepat.'
        }
      };

      const pdfCopy = {
        en: {
          crop: '<strong>Crop Mode:</strong> Trim shipping labels or A4 margins automatically or drag custom crop boxes per page.',
          sign: '<strong>E-Signature:</strong> Draw or upload a signature, place it on any PDF page, and export immediately.',
          privacy: '<strong>100% Local:</strong> All rendering and edits happen inside browser memory—zero server uploads.'
        },
        id: {
          crop: '<strong>Mode Potong:</strong> Potong resi pengiriman atau margin A4 secara otomatis maupun manual per halaman.',
          sign: '<strong>Tanda Tangan:</strong> Gambar atau unggah tanda tangan, tempel di halaman PDF mana pun, lalu ekspor langsung.',
          privacy: '<strong>100% Lokal:</strong> Semua pemrosesan berjalan di memori browser—tanpa unggah file ke server.'
        }
      };

      let lang = 'en';
      let currentGearTab = 'weight';
      let currentPdfTab = 'crop';

      const lariDistances = ['1 km', '2.5 km', '5 km', '10 km'];
      let lariDistIdx = 2;
      let lariTwoWay = true;

      let gateStage = 0;
      const gateStages = {
        en: [
          'Stage 1: Approaching (500m)',
          'Stage 2: At Gate — Door Claimed ✓',
          'Alert Downgraded · Normal Volume'
        ],
        id: [
          'Tahap 1: Mendekat (500m)',
          'Tahap 2: Di Gerbang — Pintu Diklaim ✓',
          'Alarm Turun · Volume Normal'
        ]
      };

      function renderGearExplain() {
        const el = document.getElementById('gearExplain');
        if (el) el.innerHTML = gearCopy[lang][currentGearTab];
      }

      function renderPdfExplain() {
        const el = document.getElementById('pdfExplain');
        if (el) el.innerHTML = pdfCopy[lang][currentPdfTab];
      }

      function renderLariPreview() {
        const tagEl = document.getElementById('lariModeTag');
        const readEl = document.getElementById('lariReadout');
        const dist = lariDistances[lariDistIdx];
        if (tagEl) {
          tagEl.textContent = lariTwoWay
            ? (lang === 'en' ? '2-WAY LOOP' : 'RUTE 2-ARAH')
            : (lang === 'en' ? '1-WAY ROUTE' : 'RUTE 1-ARAH');
        }
        if (readEl) {
          readEl.textContent = lang === 'en'
            ? `${dist} Route · Hazard-free path`
            : `Rute ${dist} · Jalur aman`;
        }
      }

      function renderGatePreview() {
        const readEl = document.getElementById('gateReadout');
        if (readEl) {
          readEl.textContent = gateStages[lang][gateStage];
        }
      }

      const searchInput = document.getElementById('searchInput');
      const searchClear = document.getElementById('searchClear');
      const emptySearch = document.getElementById('emptySearch');
      const emptyResetBtn = document.getElementById('emptyResetBtn');

      document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          lang = btn.dataset.lang;
          htmlEl.setAttribute('lang', lang);
          document.querySelectorAll('.lang-btn').forEach(b => b.classList.toggle('active', b.dataset.lang === lang));
          document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (dict[lang][key]) el.textContent = dict[lang][key];
          });
          searchInput.placeholder = lang === 'en' ? 'Search apps, PDF, POS...' : 'Cari aplikasi, PDF, POS...';
          renderGearExplain();
          renderPdfExplain();
          renderLariPreview();
          renderGatePreview();
        });
      });

      /* =========================================
         3. HORIZONTAL SWIPE RAIL + JUMP PILLS
         ========================================= */
      function setActivePillForPanel(colEl, targetId) {
        const pillsWrap = colEl.querySelector('.jump-pills');
        if (!pillsWrap) return;
        let activePill = null;
        pillsWrap.querySelectorAll('.jump-pill').forEach(pill => {
          const isMatch = pill.dataset.target === targetId;
          pill.classList.toggle('active', isMatch);
          if (isMatch) activePill = pill;
        });
        if (activePill) {
          const leftTarget = Math.max(0, activePill.offsetLeft - pillsWrap.offsetLeft - 12);
          pillsWrap.scrollTo({ left: leftTarget, behavior: 'smooth' });
        }
      }

      function scrollToCard(colEl, cardEl, smooth = true) {
        const rail = colEl.querySelector('.cards');
        if (!rail || !cardEl) return;
        const leftPos = Math.max(0, cardEl.offsetLeft - rail.offsetLeft);
        rail.scrollTo({ left: leftPos, behavior: smooth ? 'smooth' : 'auto' });
        setActivePillForPanel(colEl, cardEl.id);
      }

      document.querySelectorAll('.col-panel').forEach(colEl => {
        const rail = colEl.querySelector('.cards');
        const pillsWrap = colEl.querySelector('.jump-pills');
        if (!rail || !pillsWrap) return;

        pillsWrap.querySelectorAll('.jump-pill').forEach(pill => {
          pill.addEventListener('click', () => {
            const cardEl = document.getElementById(pill.dataset.target);
            if (cardEl && !cardEl.classList.contains('search-hidden')) {
              scrollToCard(colEl, cardEl, true);
            }
          });
        });

        let scrollTicking = false;
        rail.addEventListener('scroll', () => {
          if (scrollTicking) return;
          scrollTicking = true;
          requestAnimationFrame(() => {
            scrollTicking = false;
            const visibleCards = Array.from(rail.querySelectorAll('.app-card:not(.search-hidden)'));
            if (!visibleCards.length) return;
            const currentLeft = rail.scrollLeft + rail.offsetLeft;
            let closest = visibleCards[0];
            let minDelta = Math.abs(closest.offsetLeft - currentLeft);
            for (let i = 1; i < visibleCards.length; i++) {
              const delta = Math.abs(visibleCards[i].offsetLeft - currentLeft);
              if (delta < minDelta) {
                minDelta = delta;
                closest = visibleCards[i];
              }
            }
            setActivePillForPanel(colEl, closest.id);
          });
        }, { passive: true });
      });

      document.querySelectorAll('.rail-nav-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          const rail = document.getElementById(btn.dataset.railTarget);
          if (!rail) return;
          const colEl = rail.closest('.col-panel');
          if (!colEl) return;
          const visibleCards = Array.from(rail.querySelectorAll('.app-card:not(.search-hidden)'));
          if (visibleCards.length <= 1) return;

          const dir = Number(btn.dataset.dir) || 1;
          const activePill = colEl.querySelector('.jump-pill.active');
          let idx = activePill
            ? visibleCards.findIndex(c => c.id === activePill.dataset.target)
            : 0;
          if (idx < 0) idx = 0;

          const nextIdx = (idx + dir + visibleCards.length) % visibleCards.length;
          scrollToCard(colEl, visibleCards[nextIdx], true);
        });
      });

      /* =========================================
         4. VIEW FILTER + LIVE SEARCH
         ========================================= */
      const splitGrid = document.getElementById('splitGrid');
      const colHobby = document.getElementById('colHobby');
      const colWork = document.getElementById('colWork');
      let activeView = 'all';

      function applyFilters() {
        const q = searchInput.value.trim().toLowerCase();
        searchClear.classList.toggle('visible', q.length > 0);

        const filterColumn = (colEl) => {
          const rail = colEl.querySelector('.cards');
          const visibleCards = [];

          colEl.querySelectorAll('.app-card').forEach(card => {
            const hay = ((card.dataset.search || '') + ' ' + card.textContent).toLowerCase();
            const match = !q || hay.includes(q);
            card.classList.toggle('search-hidden', !match);

            const pill = colEl.querySelector(`.jump-pill[data-target="${card.id}"]`);
            if (pill) pill.classList.toggle('search-hidden', !match);

            if (match) visibleCards.push(card);
          });

          if (rail) {
            rail.classList.toggle('one-visible', visibleCards.length === 1);
            if (visibleCards.length > 0) {
              const activePill = colEl.querySelector('.jump-pill.active:not(.search-hidden)');
              if (!activePill) {
                scrollToCard(colEl, visibleCards[0], false);
              }
            }
          }

          return visibleCards.length;
        };

        const hobbyMatches = filterColumn(colHobby);
        const workMatches = filterColumn(colWork);

        const showHobby = (activeView === 'all' || activeView === 'hobby') && (!q || hobbyMatches > 0);
        const showWork = (activeView === 'all' || activeView === 'work') && (!q || workMatches > 0);

        colHobby.classList.toggle('hidden', !showHobby);
        colWork.classList.toggle('hidden', !showWork);
        splitGrid.classList.toggle('single', (showHobby && !showWork) || (!showHobby && showWork));

        const totalVisible = (showHobby ? hobbyMatches : 0) + (showWork ? workMatches : 0);
        emptySearch.classList.toggle('show', q.length > 0 && totalVisible === 0);
      }

      document.querySelectorAll('.filter-tab').forEach(tab => {
        tab.addEventListener('click', () => {
          activeView = tab.dataset.view;
          document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
          tab.classList.add('active');
          applyFilters();
        });
      });

      searchInput.addEventListener('input', applyFilters);
      const clearSearch = () => {
        searchInput.value = '';
        applyFilters();
        searchInput.focus();
      };
      searchClear.addEventListener('click', clearSearch);
      emptyResetBtn.addEventListener('click', clearSearch);

      /* =========================================
         5. CARD MINI-TESTERS
         ========================================= */
      // 5A. Pup Tester
      let streak = 6;
      document.getElementById('pupLogBtn').addEventListener('click', () => {
        streak += 1;
        document.getElementById('pupStreak').textContent = `STREAK: ${streak} DAYS`;
        document.getElementById('pupReadout').textContent = `Logged ✓ (+10 Trophy XP)`;
      });
      document.getElementById('pupResetBtn').addEventListener('click', () => {
        streak = 6;
        document.getElementById('pupStreak').textContent = `STREAK: 6 DAYS`;
        document.getElementById('pupReadout').textContent = `Status: Ready to log today`;
      });

      // 5B. PDF-GW Tester
      const pdfBtns = [
        document.getElementById('pdfCropBtn'),
        document.getElementById('pdfSignBtn'),
        document.getElementById('pdfPrivacyBtn')
      ];
      pdfBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          currentPdfTab = btn.dataset.pdfmode;
          pdfBtns.forEach(b => b.classList.toggle('hobby-accent', b === btn));
          renderPdfExplain();
        });
      });

      // 5C. LariGW Tester
      document.getElementById('lariDistBtn').addEventListener('click', () => {
        lariDistIdx = (lariDistIdx + 1) % lariDistances.length;
        renderLariPreview();
      });
      document.getElementById('lariLoopBtn').addEventListener('click', () => {
        lariTwoWay = !lariTwoWay;
        renderLariPreview();
      });

      // 5D. CourtGW Tester
      let scoreA = 14, scoreB = 12;
      const players = ['Treven', 'Alvin', 'Raka', 'Kevin', 'Dimas', 'Bima'];
      document.getElementById('courtPtBtn').addEventListener('click', () => {
        scoreA = scoreA >= 21 ? 0 : scoreA + 1;
        document.getElementById('courtScore').textContent = `A: ${scoreA} — B: ${scoreB}`;
      });
      document.getElementById('courtShuffleBtn').addEventListener('click', () => {
        const pool = [...players].sort(() => Math.random() - 0.5);
        document.getElementById('courtPair').textContent = `${pool[0]} & ${pool[1]} vs ${pool[2]} & ${pool[3]}`;
      });

      const gearWeightBtn = document.getElementById('gearWeightBtn');
      const gearBalanceBtn = document.getElementById('gearBalanceBtn');
      function setGearTab(tab) {
        currentGearTab = tab;
        gearWeightBtn.classList.toggle('hobby-accent', tab === 'weight');
        gearBalanceBtn.classList.toggle('hobby-accent', tab === 'balance');
        renderGearExplain();
      }
      gearWeightBtn.addEventListener('click', () => setGearTab('weight'));
      gearBalanceBtn.addEventListener('click', () => setGearTab('balance'));

      // 5E. GateGW Tester
      document.getElementById('gateStepBtn').addEventListener('click', () => {
        gateStage = (gateStage + 1) % gateStages.en.length;
        renderGatePreview();
      });
      document.getElementById('gateResetBtn').addEventListener('click', () => {
        gateStage = 0;
        renderGatePreview();
      });

      // 5F. StockGW Tester
      let beans = 1000, milk = 1000;
      document.getElementById('stockSellBtn').addEventListener('click', () => {
        if (beans >= 18 && milk >= 150) {
          beans -= 18;
          milk -= 150;
          document.getElementById('stockLevel').textContent = `Beans: ${beans.toLocaleString()}g · Milk: ${milk.toLocaleString()}ml`;
        } else {
          document.getElementById('stockLevel').textContent = `LOW STOCK — Restock needed`;
        }
      });
      document.getElementById('stockRestockBtn').addEventListener('click', () => {
        beans = 1000;
        milk = 1000;
        document.getElementById('stockLevel').textContent = `Beans: 1,000g · Milk: 1,000ml`;
      });

      // 5G. ResiGW Tester
      let resiTimer = null;
      let resiSec = 0;
      document.getElementById('resiScanBtn').addEventListener('click', () => {
        clearInterval(resiTimer);
        resiSec = 1;
        const code = 'JX' + Math.floor(1000 + Math.random() * 9000);
        document.getElementById('resiState').textContent = `REC ● 00:01`;
        document.getElementById('resiLog').textContent = `Recording #${code}...`;
        resiTimer = setInterval(() => {
          resiSec += 1;
          document.getElementById('resiState').textContent = `REC ● 00:${String(resiSec).padStart(2, '0')}`;
        }, 1000);
      });
      document.getElementById('resiStopBtn').addEventListener('click', () => {
        if (!resiTimer) return;
        clearInterval(resiTimer);
        resiTimer = null;
        document.getElementById('resiState').textContent = `SAVED TO DRIVE ✓`;
        document.getElementById('resiLog').textContent = `Clip (${resiSec}s) synced to Google Drive`;
      });

      // 5H. Custom App / Utility Builder
      const customChips = document.getElementById('customChips');
      const customCount = document.getElementById('customCount');
      function updateCustomCount() {
        const selected = customChips.querySelectorAll('.chip-on').length;
        customCount.textContent = `${selected} SELECTED`;
      }
      customChips.querySelectorAll('button').forEach(chip => {
        chip.addEventListener('click', () => {
          chip.classList.toggle('chip-on');
          updateCustomCount();
        });
      });
      document.getElementById('customInquireBtn').addEventListener('click', () => {
        const mods = Array.from(customChips.querySelectorAll('.chip-on')).map(c => c.dataset.mod);
        document.getElementById('trackSelect').value = 'work';
        document.getElementById('messageInput').value = mods.length
          ? `Custom utility inquiry (${mods.join(', ')}): `
          : `Custom utility inquiry: `;
      });

      /* =========================================
         6. INQUIRY FORM SUBMIT
         ========================================= */
      document.getElementById('inquiryForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const statusEl = document.getElementById('formStatus');
        const body = new URLSearchParams({
          inquiry_submit: '1',
          website: document.getElementById('websiteInput').value,
          track: document.getElementById('trackSelect').value,
          sender: document.getElementById('senderInput').value.trim(),
          message: document.getElementById('messageInput').value.trim()
        });

        try {
          const res = await fetch(window.location.pathname, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body
          });
          const data = await res.json();
          if (res.ok && data && data.ok) {
            statusEl.textContent = lang === 'en' ? 'Sent! Message recorded.' : 'Terkirim! Pesan berhasil dicatat.';
            document.getElementById('messageInput').value = '';
            return;
          }
          if (data && data.error) {
            statusEl.textContent = data.error;
            return;
          }
        } catch (_) {}

        statusEl.textContent = lang === 'en'
          ? 'Could not reach server — DM @trvn___ on Instagram.'
          : 'Gagal terhubung ke server — silakan DM @trvn___ di Instagram.';
      });

      /* =========================================
         7. WALKING PIXEL DUCK PET + MAIN LOOP
         ========================================= */
      const duckLane = document.getElementById('duckLane');
      const duckPet = document.getElementById('duckPet');
      const duckBubble = document.getElementById('duckBubble');
      let duckX = 12;
      let duckDir = 1;
      let duckBob = 0;
      let bubbleTimer = null;

      duckPet.addEventListener('click', () => {
        duckDir *= -1;
        duckPet.classList.toggle('flip', duckDir < 0);
        duckBubble.classList.add('show');
        clearTimeout(bubbleTimer);
        bubbleTimer = setTimeout(() => duckBubble.classList.remove('show'), 1300);
      });

      window.addEventListener('pagehide', () => {
        clearInterval(resiTimer);
        clearTimeout(bubbleTimer);
      });

      let lastTime = performance.now();
      function frame(now) {
        const dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;

        renderDots(now);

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

        requestAnimationFrame(frame);
      }

      requestAnimationFrame(frame);
    })();
  </script>
</body>
</html>