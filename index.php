<?php
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: https:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inquiry_submit'])) {
    header('Content-Type: application/json; charset=utf-8');

    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    if ($origin !== '' && $host !== '') {
        $originHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
        $plainHost = preg_replace('/:\d+$/', '', $host);
        if ($originHost !== '' && $originHost !== $plainHost) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid request origin']);
            exit;
        }
    }

    $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
    if ($contentLength > 4096) {
        http_response_code(413);
        echo json_encode(['ok' => false, 'error' => 'Payload too large']);
        exit;
    }

    if (trim((string)($_POST['website'] ?? '')) !== '') {
        echo json_encode(['ok' => true]);
        exit;
    }

    $clientIp = '';
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP)) {
        $clientIp = (string)$_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (!empty($_SERVER['REMOTE_ADDR']) && filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP)) {
        $clientIp = (string)$_SERVER['REMOTE_ADDR'];
    } else {
        $clientIp = 'unknown';
    }

    $ipHash = hash('sha256', $clientIp);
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

    $privateDir = dirname(__DIR__) . '/onlyven_private';
    if (!is_dir($privateDir)) {
        @mkdir($privateDir, 0750, true);
    }
    if (!is_dir($privateDir) || !is_writable($privateDir)) {
        $privateDir = __DIR__ . '/.onlyven_private';
        if (!is_dir($privateDir)) {
            @mkdir($privateDir, 0750, true);
        }
    }

    if (is_dir($privateDir)) {
        $htaccess = $privateDir . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents(
                $htaccess,
                "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
                LOCK_EX
            );
        }
        $guardIndex = $privateDir . '/index.php';
        if (!is_file($guardIndex)) {
            @file_put_contents($guardIndex, "<?php http_response_code(403); exit;\n", LOCK_EX);
        }
    }

    $file = $privateDir . '/messages.json';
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
  <meta name="description" content="Apps & utilities by Treven (@trvn___). Hobby: Pup, PDF-GW, LariGW, MemoGW, Minigame, CourtGW (Beta), PakaianGW (Beta), GateGW. Work: StockGW, ResiGW, and custom utilities." />
  <meta property="og:title" content="ONLYVEN // APPS & UTILITIES" />
  <meta property="og:description" content="Free personal web apps & browser mini-games alongside commercial software and custom utilities." />
  <meta property="og:url" content="https://onlyven.click/" />
  <meta property="og:type" content="website" />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230B0C0E'/%3E%3Ccircle cx='11' cy='16' r='4' fill='%2310B981'/%3E%3Ccircle cx='21' cy='16' r='4' fill='%23FF4D00'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root {
      --bg: #F6F6F3;
      --surface: rgba(255, 255, 255, 0.92);
      --surface-solid: #FFFFFF;
      --surface-sub: #F0EFEA;
      --ink: #111215;
      --ink-muted: #5C606A;
      --border: #DCDAD2;
      --border-strong: #B8B5AA;
      --hobby: #0D9488;
      --work: #EA580C;
      --beta: #D97706;
      --dot-rgb: 17, 18, 21;
      --dot-active-rgb: 234, 88, 12;
      --radius: 10px;
      --font-sans: 'Space Grotesk', -apple-system, BlinkMacSystemFont, sans-serif;
      --font-mono: 'JetBrains Mono', monospace;
    }

    [data-theme="dark"] {
      --bg: #0B0C0E;
      --surface: rgba(18, 20, 24, 0.9);
      --surface-solid: #121418;
      --surface-sub: #181B20;
      --ink: #F1F2F4;
      --ink-muted: #8E94A0;
      --border: #232730;
      --border-strong: #343A46;
      --hobby: #10B981;
      --work: #FF5500;
      --beta: #F59E0B;
      --dot-rgb: 241, 242, 244;
      --dot-active-rgb: 255, 85, 0;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    html, body {
      width: 100%;
      max-width: 100%;
      min-height: 100vh;
      background-color: var(--bg);
      color: var(--ink);
      font-family: var(--font-sans);
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
      transition: background-color 0.2s ease, color 0.2s ease;
    }

    button { touch-action: manipulation; }

    #dotCanvas {
      position: fixed;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      pointer-events: none;
    }

    .app-shell { position: relative; z-index: 1; width: 100%; max-width: 100%; }

    .wrap {
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      padding-left: 14px;
      padding-right: 14px;
    }
    @media (min-width: 768px) {
      .wrap { padding-left: 32px; padding-right: 32px; }
    }

    /* Topbar */
    .topbar {
      position: sticky;
      top: 0;
      z-index: 50;
      background: color-mix(in srgb, var(--bg) 86%, transparent);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }
    .topbar-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 54px;
      gap: 8px;
      min-width: 0;
    }
    .brand {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      min-width: 0;
      text-decoration: none;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.05em;
      white-space: nowrap;
    }
    .brand-dot {
      width: 8px;
      height: 8px;
      flex-shrink: 0;
      border-radius: 50%;
      background: var(--hobby);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--hobby) 22%, transparent);
    }
    .brand-long { display: none; }
    @media (min-width: 560px) { .brand-long { display: inline; } }

    .nav-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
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
    .pill-btn:hover { border-color: var(--border-strong); }
    .support-pill {
      border-color: color-mix(in srgb, var(--hobby) 45%, var(--border));
      color: var(--hobby);
    }
    .ig-link { display: none; }
    @media (min-width: 720px) { .ig-link { display: inline-flex; } }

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
    .lang-btn.active { background: var(--ink); color: var(--bg); }

    /* Hero & Filters */
    .hero { padding: 18px 0 14px; }
    @media (min-width: 768px) { .hero { padding: 26px 0 18px; } }
    .hero-top { display: flex; flex-direction: column; gap: 12px; }
    @media (min-width: 920px) {
      .hero-top { flex-direction: row; align-items: flex-end; justify-content: space-between; }
    }
    .eyebrow {
      font-family: var(--font-mono);
      font-size: 10.5px;
      font-weight: 700;
      letter-spacing: 0.06em;
      color: var(--ink-muted);
      margin-bottom: 4px;
    }
    .hero-title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .hero-title {
      font-size: clamp(1.45rem, 4vw, 2rem);
      font-weight: 700;
      letter-spacing: -0.03em;
      line-height: 1.15;
    }
    .vm-toggle-btn {
      height: 28px;
      padding: 0 9px;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: var(--surface-solid);
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      cursor: pointer;
    }
    .vm-toggle-btn:hover, .vm-toggle-btn[aria-expanded="true"] {
      color: var(--ink);
      border-color: var(--border-strong);
    }
    .hero-sub {
      margin-top: 6px;
      font-size: 13.5px;
      line-height: 1.5;
      color: var(--ink-muted);
      max-width: 560px;
    }

    .controls-bar { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
    @media (min-width: 680px) { .controls-bar { flex-direction: row; align-items: center; } }

    .search-box { position: relative; display: flex; align-items: center; width: 100%; min-width: 0; }
    @media (min-width: 680px) { .search-box { width: 220px; } }
    .search-input {
      width: 100%;
      height: 36px;
      padding: 0 36px 0 11px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 7px;
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      outline: none;
      transition: border-color 0.15s ease;
    }
    .search-input:focus { border-color: var(--border-strong); }
    .search-kbd { display: none; }
    @media (min-width: 920px) {
      .search-kbd {
        display: inline-block;
        position: absolute;
        right: 8px;
        padding: 1px 5px;
        border-radius: 3px;
        border: 1px solid var(--border);
        background: var(--surface-sub);
        color: var(--ink-muted);
        font-family: var(--font-mono);
        font-size: 9.5px;
        pointer-events: none;
      }
    }
    .search-clear {
      position: absolute;
      right: 6px;
      width: 24px;
      height: 24px;
      border: none;
      border-radius: 4px;
      background: transparent;
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      display: none;
      align-items: center;
      justify-content: center;
    }
    .search-clear.visible { display: inline-flex; }
    .search-clear.visible + .search-kbd { display: none; }

    .filter-strip {
      display: flex;
      align-items: center;
      gap: 6px;
      overflow-x: auto;
      scrollbar-width: none;
      -ms-overflow-style: none;
    }
    .filter-strip::-webkit-scrollbar { display: none; }
    .filter-tab, .live-chip {
      height: 34px;
      padding: 0 11px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 7px;
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      white-space: nowrap;
      flex-shrink: 0;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    @media (max-width: 399px) {
      .filter-tab, .live-chip {
        padding: 0 8px;
        font-size: 10px;
      }
    }
    .filter-tab:hover, .live-chip:hover { color: var(--ink); border-color: var(--border-strong); }
    .filter-tab.active { background: var(--ink); border-color: var(--ink); color: var(--bg); }
    .filter-tab[data-view="hobby"].active { background: var(--hobby); border-color: var(--hobby); color: #FFFFFF; }
    .filter-tab[data-view="work"].active { background: var(--work); border-color: var(--work); color: #FFFFFF; }
    .live-chip { display: inline-flex; align-items: center; gap: 6px; margin-left: auto; }
    .live-chip-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--ink-muted); }
    .live-chip.active { border-color: color-mix(in srgb, var(--hobby) 55%, var(--border)); color: var(--ink); }
    .live-chip.active .live-chip-dot { background: var(--hobby); }

    /* Vision & Mission Drawer */
    .vm-drawer {
      display: none;
      margin-top: 12px;
      grid-template-columns: minmax(0, 1fr);
      gap: 10px;
    }
    .vm-drawer.open { display: grid; }
    @media (min-width: 768px) {
      .vm-drawer.open { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .vm-card {
      min-width: 0;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 12px 14px;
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
    .vm-text { font-size: 13px; line-height: 1.48; color: var(--ink); }

    /* Empty Search Notice */
    .empty-search {
      display: none;
      margin-bottom: 16px;
      padding: 12px 14px;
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
    .empty-search.show { display: flex; }

    /* Two-Sided Grid */
    .split-section { padding: 4px 0 36px; }
    .split-grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 24px;
      align-items: start;
    }
    @media (min-width: 920px) {
      .split-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
      .split-grid.single { grid-template-columns: minmax(0, 1fr); }
    }

    .col-panel { min-width: 0; max-width: 100%; display: flex; flex-direction: column; gap: 12px; }
    @media (min-width: 768px) {
      .col-panel {
        background: var(--surface);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 20px;
      }
    }
    .col-panel.hidden { display: none; }

    .col-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
      padding-bottom: 10px;
      border-bottom: 1px solid var(--border);
      min-width: 0;
    }
    .col-head > div { min-width: 0; }
    .col-kicker {
      font-family: var(--font-mono);
      font-size: 10.5px;
      font-weight: 700;
      letter-spacing: 0.06em;
      margin-bottom: 2px;
    }
    .hobby-panel .col-kicker { color: var(--hobby); }
    .work-panel .col-kicker { color: var(--work); }
    .col-title { font-size: 1.2rem; font-weight: 700; letter-spacing: -0.02em; }
    .col-sub { font-size: 13px; color: var(--ink-muted); margin-top: 2px; line-height: 1.45; }
    .col-badge {
      padding: 4px 8px;
      border-radius: 5px;
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      white-space: nowrap;
      flex-shrink: 0;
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

    /* Cards */
    .cards { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; min-width: 0; align-items: stretch; }
    @media (min-width: 640px) and (max-width: 919px) {
      .cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 920px) {
      .split-grid.single .cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    .app-card {
      min-width: 0;
      max-width: 100%;
      height: 100%;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 14px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 10px;
      transition: border-color 0.15s ease;
    }
    .app-card.filter-hidden { display: none; }
    .hobby-panel .app-card:hover { border-color: color-mix(in srgb, var(--hobby) 55%, var(--border)); }
    .work-panel .app-card:hover { border-color: color-mix(in srgb, var(--work) 55%, var(--border)); }

    .card-body { display: flex; flex-direction: column; gap: 7px; min-width: 0; }
    .card-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; min-width: 0; }
    .card-name-group { display: inline-flex; align-items: center; gap: 8px; min-width: 0; }
    .status-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; background: var(--hobby); }
    .status-dot.work-dot { background: var(--work); }
    .status-dot.beta-dot { background: var(--beta); }
    .status-dot.soon-dot { background: transparent; border: 1.5px solid var(--hobby); }
    .card-name { font-size: 15px; font-weight: 700; color: var(--ink); overflow-wrap: anywhere; }
    .card-tag {
      font-family: var(--font-mono);
      font-size: 9.5px;
      font-weight: 700;
      padding: 2px 6px;
      border-radius: 4px;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      color: var(--ink-muted);
      white-space: nowrap;
      flex-shrink: 0;
    }
    .card-tag.beta-tag {
      background: color-mix(in srgb, var(--beta) 12%, var(--surface-sub));
      border-color: color-mix(in srgb, var(--beta) 45%, var(--border));
      color: var(--beta);
    }
    .card-tag.soon-tag { border-color: color-mix(in srgb, var(--hobby) 45%, var(--border)); color: var(--hobby); }
    .card-desc { font-size: 13px; line-height: 1.5; color: var(--ink-muted); overflow-wrap: break-word; }
    .card-stack { font-family: var(--font-mono); font-size: 9.5px; color: var(--ink-muted); letter-spacing: 0.02em; overflow-wrap: break-word; }

    /* Collapsible Preview Drawer */
    .preview-drawer { display: none; margin-top: 2px; min-width: 0; }
    .preview-drawer.open { display: block; }

    .tester-box {
      min-width: 0;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      border-radius: 7px;
      padding: 10px 11px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      font-family: var(--font-mono);
      font-size: 11px;
    }
    .tester-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
      color: var(--ink-muted);
      font-size: 9.5px;
    }
    .tester-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; min-width: 0; }
    .tester-readout { color: var(--ink); font-weight: 600; font-size: 11px; overflow-wrap: break-word; }
    .tester-subdivider { border-top: 1px dashed var(--border); padding-top: 8px; margin-top: 2px; display: flex; flex-direction: column; gap: 6px; }
    .gear-explain { font-family: var(--font-sans); font-size: 12px; line-height: 1.45; color: var(--ink); }
    .mini-btn {
      height: 30px;
      padding: 0 9px;
      border-radius: 5px;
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
    .mini-btn.hobby-accent { background: var(--hobby); border-color: var(--hobby); color: #FFFFFF; }
    .mini-btn.work-accent { background: var(--work); border-color: var(--work); color: #FFFFFF; }
    .mini-btn.chip-on { background: var(--ink); border-color: var(--ink); color: var(--bg); }

    /* Minigame Showcase */
    .showcase-box {
      min-width: 0;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      border-radius: 7px;
      padding: 10px 11px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      user-select: none;
    }
    .showcase-list { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; }
    @media (min-width: 520px) { .showcase-list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .showcase-item {
      min-width: 0;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 8px 9px;
      display: flex;
      flex-direction: column;
      gap: 5px;
    }
    .showcase-head { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
    .showcase-name { font-family: var(--font-mono); font-size: 10.5px; font-weight: 700; color: var(--ink); }
    .showcase-genre { font-family: var(--font-mono); font-size: 9px; font-weight: 700; color: var(--hobby); }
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
      height: 17px;
      border-radius: 2px;
      background: var(--surface-sub);
      border: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: var(--font-mono);
      font-size: 8.5px;
      font-weight: 700;
      color: var(--ink-muted);
    }
    .snap-tile.rev { background: var(--surface-solid); color: var(--ink); }
    .snap-tile.flag { border-color: color-mix(in srgb, var(--hobby) 55%, var(--border)); color: var(--hobby); }
    .snap-range {
      height: 43px;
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
      width: 22px;
      height: 22px;
      border-radius: 50%;
      border: 2px solid var(--work);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .snap-target::after { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--work); }
    .showcase-caption { font-size: 11px; line-height: 1.4; color: var(--ink-muted); }

    /* Card Footer */
    .card-foot {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding-top: 10px;
      border-top: 1px dashed var(--border);
      min-width: 0;
    }
    .card-right-btns { display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .preview-toggle {
      height: 34px;
      padding: 0 11px;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: var(--surface-sub);
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
    }
    .preview-toggle:hover, .preview-toggle[aria-expanded="true"] { color: var(--ink); border-color: var(--border-strong); }
    .copy-link-btn {
      width: 34px;
      height: 34px;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: var(--surface-sub);
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .copy-link-btn:hover { color: var(--ink); border-color: var(--border-strong); }
    .card-cta {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
      height: 34px;
      padding: 0 13px;
      border-radius: 6px;
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      text-decoration: none;
      white-space: nowrap;
    }
    .cta-hobby { background: var(--hobby); color: #FFFFFF; }
    .cta-beta {
      background: color-mix(in srgb, var(--beta) 15%, var(--surface-solid));
      border: 1px solid color-mix(in srgb, var(--beta) 55%, var(--border));
      color: var(--ink);
    }
    .cta-beta:hover { border-color: var(--beta); }
    .cta-work { background: var(--work); color: #FFFFFF; }
    .cta-neutral { background: var(--surface-sub); border: 1px solid var(--border); color: var(--ink); }
    .cta-soon {
      background: var(--surface-sub);
      border: 1px dashed var(--border-strong);
      color: var(--ink-muted);
      cursor: default;
      user-select: none;
    }

    /* Direct Line / Inquiry Form */
    .inquiry-section { padding-bottom: 34px; }
    .inquiry-box {
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 16px;
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 14px;
    }
    @media (min-width: 820px) {
      .inquiry-box { grid-template-columns: 0.85fr 1.15fr; align-items: center; padding: 22px; }
    }
    .inquiry-form { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
    .form-row { display: grid; grid-template-columns: 108px minmax(0, 1fr); gap: 8px; }
    @media (max-width: 399px) {
      .form-row { grid-template-columns: 94px minmax(0, 1fr); }
    }
    .field-input, .field-select {
      min-width: 0;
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
    .field-input:focus, .field-select:focus { border-color: var(--border-strong); }
    .hp-field { position: absolute; left: -9999px; opacity: 0; pointer-events: none; }
    .send-row { display: flex; gap: 8px; min-width: 0; }
    .send-btn {
      height: 38px;
      padding: 0 15px;
      background: var(--ink);
      border: 1px solid var(--ink);
      border-radius: 6px;
      color: var(--bg);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
      flex-shrink: 0;
    }
    .form-status { font-family: var(--font-mono); font-size: 11px; color: var(--hobby); min-height: 15px; }

    /* Pixel Duck Patrol Lane */
    .duck-lane {
      position: relative;
      width: 100%;
      height: 62px;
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
    .duck-pet svg { width: 100%; height: 100%; display: block; }
    .duck-pet.flip svg { transform: scaleX(-1); }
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

    /* Footer */
    .footer { padding: 20px 0 30px; font-family: var(--font-mono); font-size: 12px; color: var(--ink-muted); }
    .footer-inner { display: flex; flex-direction: column; gap: 10px; }
    @media (min-width: 640px) {
      .footer-inner { flex-direction: row; align-items: center; justify-content: space-between; }
    }
    .footer-links { display: flex; flex-wrap: wrap; gap: 14px; }
    .footer-links a { color: var(--ink); text-decoration: none; font-weight: 700; }
    .footer-links a:hover { color: var(--work); }
  </style>
</head>
<body>
  <canvas id="dotCanvas" aria-hidden="true"></canvas>

  <div class="app-shell">
    <header class="topbar">
      <div class="wrap topbar-inner">
        <a href="./" class="brand">
          <span class="brand-dot"></span>
          <span>ONLYVEN<span class="brand-long"> // APPS &amp; UTILITIES</span></span>
        </a>

        <div class="nav-actions">
          <a href="support.php" class="pill-btn support-pill" data-i18n="nav.support">SUPPORT</a>
          <a href="https://instagram.com/trvn___" target="_blank" rel="noopener noreferrer" class="pill-btn ig-link">@trvn___ ↗</a>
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
        <div class="wrap">
          <div class="hero-top">
            <div>
              <div class="eyebrow" data-i18n="hero.eyebrow">TREVEN // WORKBENCH</div>
              <div class="hero-title-row">
                <h1 class="hero-title" data-i18n="hero.title">Hobby &amp; Work</h1>
                <button type="button" class="vm-toggle-btn" id="vmToggle" aria-expanded="false" data-i18n="vm.toggle">Vision &amp; Mission ▾</button>
              </div>
              <p class="hero-sub" data-i18n="hero.sub">
                Free personal web apps &amp; browser mini-games alongside commercial software and custom utilities.
              </p>
            </div>

            <div class="controls-bar">
              <div class="search-box">
                <input type="search" class="search-input" id="searchInput" placeholder="Search apps, PDF, POS..." aria-label="Search apps and utilities" />
                <button type="button" class="search-clear" id="searchClear" aria-label="Clear search">×</button>
                <span class="search-kbd" aria-hidden="true">/</span>
              </div>

              <div class="filter-strip" role="tablist" aria-label="Filter Apps">
                <button type="button" class="filter-tab active" data-view="all" data-i18n="filter.all">ALL</button>
                <button type="button" class="filter-tab" data-view="hobby" data-i18n="filter.hobby">HOBBY</button>
                <button type="button" class="filter-tab" data-view="work" data-i18n="filter.work">WORK</button>
                <button type="button" class="live-chip" id="liveOnlyBtn" aria-pressed="false">
                  <span class="live-chip-dot"></span>
                  <span data-i18n="status.liveOnly">LIVE ONLY</span>
                </button>
              </div>
            </div>
          </div>

          <div class="vm-drawer" id="vmDrawer">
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
            <span data-i18n="search.empty">No apps matched your filters.</span>
            <button type="button" class="mini-btn" id="emptyResetBtn" data-i18n="search.clear">Reset</button>
          </div>

          <div class="split-grid" id="splitGrid">
            <!-- HOBBY (8 Apps: 5 Live, 2 Beta, 1 Coming Soon) -->
            <div class="col-panel hobby-panel" id="colHobby">
              <div class="col-head">
                <div>
                  <div class="col-kicker" data-i18n="hobby.kicker">01 // HOBBY</div>
                  <h2 class="col-title" data-i18n="hobby.title">Free Apps &amp; Web</h2>
                  <p class="col-sub" data-i18n="hobby.desc">Personal web apps, Android tools, and browser mini-games.</p>
                </div>
                <span class="col-badge badge-hobby" id="hobbyBadge">FREE (8)</span>
              </div>

              <div class="cards" id="hobbyCards">
                <!-- 1. Pup (LIVE) -->
                <article class="app-card" data-status="live" data-search="pup poopals health habit tracking daily log map chat minigames sudoku 2048 sweeper trophy pwa android apk free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot" title="Live"></span>
                        <h3 class="card-name">Pup</h3>
                      </div>
                      <span class="card-tag">LIVE · PWA</span>
                    </div>
                    <p class="card-desc" data-i18n="pup.desc">
                      Daily health &amp; habit tracking PWA with a private log map, global &amp; direct chat, built-in mini-games (Sweeper, Sudoku, 2048), and a Trophy Room.
                    </p>
                    <div class="card-stack">REACT · FIREBASE · VERCEL</div>
                    <div class="preview-drawer" id="prev-pup">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // QUICK LOG</span>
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
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-pup" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://pup-brown.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://pup-brown.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-hobby" data-i18n="cta.openApp">Open ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 2. PDF-GW (LIVE) -->
                <article class="app-card" data-status="live" data-search="pdf gw pdf-gw pdfgw crop sign signature edit document client side offline privacy browser tool free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot" title="Live"></span>
                        <h3 class="card-name">PDF-GW</h3>
                      </div>
                      <span class="card-tag">LIVE · WEB</span>
                    </div>
                    <p class="card-desc" data-i18n="pdfgw.desc">
                      Client-side PDF cropper (auto &amp; manual), e-signature pad, and quick document editor. Runs 100% in your browser—files never touch a server.
                    </p>
                    <div class="card-stack">REACT · VITE · CLIENT-SIDE PDF</div>
                    <div class="preview-drawer" id="prev-pdfgw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // 100% LOCAL</span>
                          <span>0 KB UPLOADED</span>
                        </div>
                        <div class="tester-row" style="justify-content:flex-start;">
                          <button type="button" class="mini-btn hobby-accent" data-pdfmode="crop" id="pdfCropBtn">Crop</button>
                          <button type="button" class="mini-btn" data-pdfmode="sign" id="pdfSignBtn">E-Sign</button>
                          <button type="button" class="mini-btn" data-pdfmode="privacy" id="pdfPrivacyBtn">Privacy</button>
                        </div>
                        <div class="gear-explain" id="pdfExplain">
                          <strong>Crop Mode:</strong> Trim shipping labels or A4 margins automatically or drag custom crop boxes per page.
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-pdfgw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://pdfgw.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://pdfgw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-hobby" data-i18n="cta.openApp">Open ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 3. LariGW (LIVE) -->
                <article class="app-card" data-status="live" data-search="larigw run jog walk route generator map hazard pins photo spots group run outdoor free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot" title="Live"></span>
                        <h3 class="card-name">LariGW</h3>
                      </div>
                      <span class="card-tag">LIVE · WEB</span>
                    </div>
                    <p class="card-desc" data-i18n="larigw.desc">
                      Auto-generated &amp; custom-drawn run, jog, and walk routes (1 km to 10 km, 1-way or 2-way), community hazard pins, photo spot tips, and Run Together meetups.
                    </p>
                    <div class="card-stack">MAPS · ROUTING · FIRESTORE</div>
                    <div class="preview-drawer" id="prev-larigw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // ROUTE GENERATOR</span>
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
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-larigw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://larigw.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://larigw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-hobby" data-i18n="cta.openApp">Open ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 4. MemoGW (LIVE) -->
                <article class="app-card" data-status="live" data-search="memogw reminder alarm escalating full volume follow up check offline pwa android apk calendar free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot" title="Live"></span>
                        <h3 class="card-name">MemoGW</h3>
                      </div>
                      <span class="card-tag">LIVE · PWA</span>
                    </div>
                    <p class="card-desc" data-i18n="memogw.desc">
                      Offline-first reminder app with escalating full-volume alarms, post-completion follow-up checks (1 hr &amp; next day), and calendar views.
                    </p>
                    <div class="card-stack">OFFLINE PWA · ALARMS · VERCEL</div>
                    <div class="preview-drawer" id="prev-memogw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // FORCE REMINDER</span>
                          <span id="memoStageTag">OFFLINE PWA</span>
                        </div>
                        <div class="tester-row">
                          <span class="tester-readout" id="memoReadout">Alarm: Escalating Volume Armed</span>
                          <div style="display:flex; gap:6px;">
                            <button type="button" class="mini-btn hobby-accent" id="memoDoneBtn">Complete Task</button>
                            <button type="button" class="mini-btn" id="memoResetBtn">Reset</button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-memogw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://memogw.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://memogw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-hobby" data-i18n="cta.openApp">Open ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 5. Minigame (LIVE) -->
                <article class="app-card" data-status="live" data-search="minigame arcade sawit sweeper minesweeper ballistic range shooting lmg stress puzzle game free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot" title="Live"></span>
                        <h3 class="card-name">Minigame</h3>
                      </div>
                      <span class="card-tag">LIVE · ARCADE</span>
                    </div>
                    <p class="card-desc" data-i18n="minigame.desc">
                      Browser arcade hub featuring two original mini-games (Sawit Sweeper &amp; Ballistic Range) with Web Audio sound effects and live leaderboards.
                    </p>
                    <div class="card-stack">HTML5 CANVAS · WEB AUDIO · PHP</div>
                    <div class="preview-drawer" id="prev-minigame">
                      <div class="showcase-box">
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
                              <span class="showcase-genre">ARCADE</span>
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
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-minigame" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://onlyven.click/minigame/" title="Copy Link">⧉</button>
                      <a href="minigame/" class="card-cta cta-hobby" data-i18n="cta.launchGame">Play →</a>
                    </div>
                  </div>
                </article>

                <!-- 6. CourtGW (BETA) -->
                <article class="app-card" data-status="beta" data-search="courtgw badminton match point counter 2v2 rotation racket 3u 4u head heavy all rounder beta testing free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot beta-dot" title="Beta Testing"></span>
                        <h3 class="card-name">CourtGW</h3>
                      </div>
                      <span class="card-tag beta-tag">BETA · WEB / APK</span>
                    </div>
                    <p class="card-desc" data-i18n="courtgw.desc">
                      Badminton match point counter, skill-balanced multi-court 2v2 rotation generator (3–6 courts), and beginner racket weight (3U/4U) &amp; head-balance guide.
                    </p>
                    <div class="card-stack">BADMINTON · SCOREBOARD · 2V2</div>
                    <div class="preview-drawer" id="prev-courtgw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // COURT 01</span>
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
                            <button type="button" class="mini-btn" data-gear="balance" id="gearBalanceBtn">Head-Heavy vs Even</button>
                          </div>
                          <div class="gear-explain" id="gearExplain">
                            <strong>3U (85–89g):</strong> Heavier frame with more smash momentum, slightly slower swing. <strong>4U (80–84g):</strong> Lighter and quicker for fast defense, net play, and doubles rallies.
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-courtgw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://courtgw.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://courtgw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-beta" data-i18n="cta.openBeta">Try Beta ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 7. PakaianGW (BETA) -->
                <article class="app-card" data-status="beta" data-search="pakaiangw virtual changing fitting room webcam shirt pants overlay hand gesture recording beta testing free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot beta-dot" title="Beta Testing"></span>
                        <h3 class="card-name">PakaianGW</h3>
                      </div>
                      <span class="card-tag beta-tag">BETA · WEB</span>
                    </div>
                    <p class="card-desc" data-i18n="pakaiangw.desc">
                      Webcam-based virtual changing room for shirts and pants with live outfit overlays, hand-gesture triggers, and instant video recording.
                    </p>
                    <div class="card-stack">WEBCAM · POSE · GESTURE RECORD</div>
                    <div class="preview-drawer" id="prev-pakaiangw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // VIRTUAL TRY-ON</span>
                          <span id="pakaianGestureTag">GESTURE READY</span>
                        </div>
                        <div class="tester-row">
                          <span class="tester-readout" id="pakaianReadout">Top: Boxy Tee · Bottom: Relaxed Shorts</span>
                          <div style="display:flex; gap:6px;">
                            <button type="button" class="mini-btn hobby-accent" id="pakaianOutfitBtn">Swap Outfit ↻</button>
                            <button type="button" class="mini-btn" id="pakaianRecBtn">✋ Trigger Clip</button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-pakaiangw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://pakaiangw.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://pakaiangw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-beta" data-i18n="cta.openBeta">Try Beta ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 8. GateGW (COMING SOON) -->
                <article class="app-card" data-status="upcoming" data-search="gategw proximity alert arrival check in door claim chat 24h expiry bilingual coming soon free">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot soon-dot" title="Coming Soon"></span>
                        <h3 class="card-name">GateGW</h3>
                      </div>
                      <span class="card-tag soon-tag" data-i18n="tag.comingSoon">COMING SOON</span>
                    </div>
                    <p class="card-desc" data-i18n="gategw.desc">
                      Dual-stage proximity arrival alert &amp; gate-access map app with 24-hour auto-expiring group rooms and door-opening status claims.
                    </p>
                    <div class="card-stack">PROXIMITY · BILINGUAL · 24H ROOMS</div>
                    <div class="preview-drawer" id="prev-gategw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // PROXIMITY ALERT</span>
                          <span>24H AUTO-EXPIRY</span>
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
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-gategw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <span class="card-cta cta-soon" data-i18n="cta.comingSoon">Coming Soon</span>
                    </div>
                  </div>
                </article>
              </div>
            </div>

            <!-- WORK (3 Offerings) -->
            <div class="col-panel work-panel" id="colWork">
              <div class="col-head">
                <div>
                  <div class="col-kicker" data-i18n="work.kicker">02 // WORK</div>
                  <h2 class="col-title" data-i18n="work.title">Paid Apps &amp; Utilities</h2>
                  <p class="col-sub" data-i18n="work.desc">Commercial software and custom browser or Android tools.</p>
                </div>
                <span class="col-badge badge-work" id="workBadge">PAID (3)</span>
              </div>

              <div class="cards" id="workCards">
                <!-- 1. StockGW -->
                <article class="app-card" data-status="live" data-search="stockgw pos inventory hpp margin calculator recipe stock opname qr table order offline sync retail f&b coffee paid">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot work-dot" title="Live"></span>
                        <h3 class="card-name">StockGW</h3>
                      </div>
                      <span class="card-tag">LIVE · POS</span>
                    </div>
                    <p class="card-desc" data-i18n="stockgw.desc">
                      Inventory, POS, and HPP/margin calculator with recipe auto-deduction (g/kg &amp; ml/L), QR table ordering, role accounts, offline sync, stock opname, and monthly P&amp;L.
                    </p>
                    <div class="card-stack">POS · HPP · QR ORDER · OFFLINE SYNC</div>
                    <div class="preview-drawer" id="prev-stockgw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // RECIPE AUTO-DEDUCT</span>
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
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-stockgw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://stockgw.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://stockgw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-work" data-i18n="cta.openApp">Open ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 2. ResiGW -->
                <article class="app-card" data-status="live" data-search="resigw packing return unboxing video recorder barcode gesture qr login cloud sync 30 60 day retention android apk ecommerce paid">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot work-dot" title="Live"></span>
                        <h3 class="card-name">ResiGW</h3>
                      </div>
                      <span class="card-tag">LIVE · WEB / APK</span>
                    </div>
                    <p class="card-desc" data-i18n="resigw.desc">
                      Hands-free packing &amp; return-unboxing video recorder triggered by barcode scans and thumbs-up gestures, with QR cross-device login, cloud sync, and 30/60-day retention.
                    </p>
                    <div class="card-stack">BARCODE · QR AUTH · CLOUD SYNC · APK</div>
                    <div class="preview-drawer" id="prev-resigw">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>PREVIEW // BARCODE + GESTURE</span>
                          <span id="resiState">IDLE // 30D AUTO-RETENTION</span>
                        </div>
                        <div class="tester-row">
                          <span class="tester-readout" id="resiLog">Ready to scan shipping resi</span>
                          <div style="display:flex; gap:6px;">
                            <button type="button" class="mini-btn work-accent" id="resiScanBtn">Scan Resi</button>
                            <button type="button" class="mini-btn" id="resiStopBtn">👍 Stop</button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-resigw" aria-expanded="false">Preview ▾</button>
                    <div class="card-right-btns">
                      <button type="button" class="copy-link-btn" data-url="https://resigw.vercel.app/" title="Copy Link">⧉</button>
                      <a href="https://resigw.vercel.app/" target="_blank" rel="noopener noreferrer" class="card-cta cta-work" data-i18n="cta.openApp">Open ↗</a>
                    </div>
                  </div>
                </article>

                <!-- 3. Custom App / Utility -->
                <article class="app-card" data-status="live" data-search="custom app utility pos stock barcode qr pwa android apk cloud business paid">
                  <div class="card-body">
                    <div class="card-top">
                      <div class="card-name-group">
                        <span class="status-dot work-dot" title="Available"></span>
                        <h3 class="card-name" data-i18n="custom.title">Custom App / Utility</h3>
                      </div>
                      <span class="card-tag">CUSTOM</span>
                    </div>
                    <p class="card-desc" data-i18n="custom.desc">
                      Need a lightweight offline POS, stock tracker, barcode workflow, or Android/browser utility tailored to your business? Configure modules below to send a spec.
                    </p>
                    <div class="card-stack">REACT · VITE · PHP · FIREBASE · APK</div>
                    <div class="preview-drawer" id="prev-custom">
                      <div class="tester-box">
                        <div class="tester-bar">
                          <span>SPEC BUILDER // SELECT MODULES</span>
                          <span id="customCount">2 SELECTED</span>
                        </div>
                        <div class="tester-row" id="customChips" style="justify-content:flex-start;">
                          <button type="button" class="mini-btn chip-on" data-mod="Offline PWA">Offline PWA</button>
                          <button type="button" class="mini-btn chip-on" data-mod="EN / ID">EN / ID</button>
                          <button type="button" class="mini-btn" data-mod="Android .apk">Android .apk</button>
                          <button type="button" class="mini-btn" data-mod="Barcode / QR">Barcode / QR</button>
                          <button type="button" class="mini-btn" data-mod="Cloud Sync">Cloud Sync</button>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="card-foot">
                    <button type="button" class="preview-toggle" data-preview="prev-custom" aria-expanded="false">Configure ▾</button>
                    <div class="card-right-btns">
                      <a href="#feedback" class="card-cta cta-neutral" id="customInquireBtn" data-i18n="cta.inquire">Send Spec →</a>
                    </div>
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
              <p class="col-sub" style="margin-top:5px;" data-i18n="contact.sub">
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
      window.addEventListener('mousemove', (e) => { mouse.tx = e.clientX; mouse.ty = e.clientY; }, { passive: true });
      window.addEventListener('touchmove', (e) => {
        if (e.touches && e.touches[0]) { mouse.tx = e.touches[0].clientX; mouse.ty = e.touches[0].clientY; }
      }, { passive: true });
      window.addEventListener('mouseleave', () => { mouse.tx = -9999; mouse.ty = -9999; });
      window.addEventListener('pointerdown', (e) => {
        if (ripples.length >= 6) ripples.shift();
        ripples.push({ x: e.clientX, y: e.clientY, start: performance.now(), maxRadius: 290, duration: 780 });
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
            activeRipples.push({ x: rp.x, y: rp.y, radius: eased * rp.maxRadius, band: 48, fade });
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
            let offsetX = 0, offsetY = 0, boost = 0;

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
          'vm.toggle': 'Vision & Mission ▾',
          'vm.toggleOpen': 'Vision & Mission ▴',
          'hero.sub': 'Free personal web apps & browser mini-games alongside commercial software and custom utilities.',
          'filter.all': 'ALL',
          'filter.hobby': 'HOBBY',
          'filter.work': 'WORK',
          'status.liveOnly': 'LIVE ONLY',
          'vm.visionLabel': 'VISION',
          'vm.visionText': 'Build simple, fast, and practical browser tools that solve everyday problems without bloat.',
          'vm.missionLabel': 'MISSION',
          'vm.missionText': 'Keep personal apps and mini-games free to use, while offering affordable, reliable software for small businesses.',
          'search.empty': 'No apps matched your filters.',
          'search.clear': 'Reset',
          'hobby.kicker': '01 // HOBBY',
          'hobby.title': 'Free Apps & Web',
          'hobby.desc': 'Personal web apps, Android tools, and browser mini-games.',
          'tag.comingSoon': 'COMING SOON',
          'pup.desc': 'Daily health & habit tracking PWA with a private log map, global & direct chat, built-in mini-games (Sweeper, Sudoku, 2048), and a Trophy Room.',
          'pdfgw.desc': 'Client-side PDF cropper (auto & manual), e-signature pad, and quick document editor. Runs 100% in your browser—files never touch a server.',
          'larigw.desc': 'Auto-generated & custom-drawn run, jog, and walk routes (1 km to 10 km, 1-way or 2-way), community hazard pins, photo spot tips, and Run Together meetups.',
          'memogw.desc': 'Offline-first reminder app with escalating full-volume alarms, post-completion follow-up checks (1 hr & next day), and calendar views.',
          'minigame.desc': 'Browser arcade hub featuring two original mini-games (Sawit Sweeper & Ballistic Range) with Web Audio sound effects and live leaderboards.',
          'mg.showcaseLabel': 'GAME SHOWCASE // /MINIGAME',
          'mg.game1Sub': 'Oil-palm minesweeper with Seedling, Plantation, Estate & Custom grid tiers.',
          'mg.game2Sub': 'Shooting range with Timed, Precision, Endless & destructible LMG Stress modes.',
          'courtgw.desc': 'Badminton match point counter, skill-balanced multi-court 2v2 rotation generator (3–6 courts), and beginner racket weight (3U/4U) & head-balance guide.',
          'pakaiangw.desc': 'Webcam-based virtual changing room for shirts and pants with live outfit overlays, hand-gesture triggers, and instant video recording.',
          'gategw.desc': 'Dual-stage proximity arrival alert & gate-access map app with 24-hour auto-expiring group rooms and door-opening status claims.',
          'work.kicker': '02 // WORK',
          'work.title': 'Paid Apps & Utilities',
          'work.desc': 'Commercial software and custom browser or Android tools.',
          'stockgw.desc': 'Inventory, POS, and HPP/margin calculator with recipe auto-deduction (g/kg & ml/L), QR table ordering, role accounts, offline sync, stock opname, and monthly P&L.',
          'resigw.desc': 'Hands-free packing & return-unboxing video recorder triggered by barcode scans and thumbs-up gestures, with QR cross-device login, cloud sync, and 30/60-day retention.',
          'custom.title': 'Custom App / Utility',
          'custom.desc': 'Need a lightweight offline POS, stock tracker, barcode workflow, or Android/browser utility tailored to your business? Configure modules below to send a spec.',
          'cta.openApp': 'Open ↗',
          'cta.openBeta': 'Try Beta ↗',
          'cta.launchGame': 'Play →',
          'cta.comingSoon': 'Coming Soon',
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
          'vm.toggle': 'Visi & Misi ▾',
          'vm.toggleOpen': 'Visi & Misi ▴',
          'hero.sub': 'Aplikasi web & mini-game browser personal gratis bersama software komersial dan utilitas kustom.',
          'filter.all': 'SEMUA',
          'filter.hobby': 'HOBBY',
          'filter.work': 'WORK',
          'status.liveOnly': 'AKTIF SAJA',
          'vm.visionLabel': 'VISI',
          'vm.visionText': 'Membuat alat browser yang simpel, cepat, dan praktis untuk menyelesaikan masalah harian tanpa fitur berlebihan.',
          'vm.missionLabel': 'MISI',
          'vm.missionText': 'Menjaga aplikasi personal dan mini-game tetap gratis digunakan, sambil menyediakan software terjangkau dan andal untuk UMKM.',
          'search.empty': 'Tidak ada aplikasi yang cocok dengan filter Anda.',
          'search.clear': 'Reset',
          'hobby.kicker': '01 // HOBBY',
          'hobby.title': 'Aplikasi & Web Gratis',
          'hobby.desc': 'Aplikasi web personal, alat Android, dan mini-game browser.',
          'tag.comingSoon': 'SEGERA HADIR',
          'pup.desc': 'PWA pelacakan kesehatan harian dengan peta log pribadi, global & direct chat, mini-game bawaan (Sweeper, Sudoku, 2048), dan Trophy Room.',
          'pdfgw.desc': 'Pemotong PDF client-side (otomatis & manual), tanda tangan digital, dan editor dokumen cepat. Berjalan 100% di browser—file tidak pernah diunggah ke server.',
          'larigw.desc': 'Pembuat rute lari, joging, dan jalan otomatis maupun gambar bebas (1 km – 10 km, 1-arah atau 2-arah), pin bahaya komunitas, spot foto, dan Run Together.',
          'memogw.desc': 'Aplikasi pengingat offline-first dengan alarm volume penuh bertahap, cek tindak lanjut (1 jam & besok), dan tampilan kalender.',
          'minigame.desc': 'Hub arcade browser berisi dua mini-game orisinal (Sawit Sweeper & Ballistic Range) dengan efek suara Web Audio dan papan peringkat.',
          'mg.showcaseLabel': 'ETALASE GAME // /MINIGAME',
          'mg.game1Sub': 'Minesweeper sawit dengan tingkat kesulitan Seedling, Plantation, Estate & Custom.',
          'mg.game2Sub': 'Arena tembak dengan mode Timed, Precision, Endless & LMG Stress Wall.',
          'courtgw.desc': 'Penghitung skor badminton, pembagi rotasi 2v2 multi-lapangan seimbang (3–6 lapangan), dan panduan berat raket (3U/4U) serta titik berat kepala.',
          'pakaiangw.desc': 'Kamar pas virtual berbasis webcam untuk baju dan celana dengan overlay langsung, pemicu gestur tangan, dan perekam video instan.',
          'gategw.desc': 'Aplikasi notifikasi kedatangan berbasis jarak dua tahap dengan ruang grup otomatis terhapus 24 jam dan klaim status buka pintu.',
          'work.kicker': '02 // WORK',
          'work.title': 'Aplikasi & Utilitas Berbayar',
          'work.desc': 'Software komersial dan aplikasi browser atau Android kustom.',
          'stockgw.desc': 'Sistem stok, POS, dan kalkulator HPP/margin dengan potong resep otomatis (g/kg & ml/L), pesan meja QR, akun peran, sinkronisasi offline, opname, dan laba rugi.',
          'resigw.desc': 'Perekam video packing & unboxing retur otomatis lewat scan barcode resi dan gestur jempol, dengan login QR lintas perangkat, sinkronisasi cloud, dan retensi 30/60 hari.',
          'custom.title': 'Custom App / Utility',
          'custom.desc': 'Butuh POS offline ringan, pencatat stok, alur barcode, atau utilitas Android/browser kustom untuk bisnis Anda? Pilih modul di bawah untuk mengirim spesifikasi.',
          'cta.openApp': 'Buka ↗',
          'cta.openBeta': 'Coba Beta ↗',
          'cta.launchGame': 'Main →',
          'cta.comingSoon': 'Segera Hadir',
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

      const pakaianOutfits = [
        { en: 'Top: Boxy Tee · Bottom: Relaxed Shorts', id: 'Atasan: Boxy Tee · Bawahan: Celana Pendek Santai' },
        { en: 'Top: Oversized Hoodie · Bottom: Cargo Pants', id: 'Atasan: Hoodie Oversized · Bawahan: Celana Cargo' },
        { en: 'Top: Kids Graphic Tee · Bottom: Terry Shorts', id: 'Atasan: Kaos Anak · Bawahan: Celana Pendek Terry' }
      ];
      let pakaianIdx = 0;

      let gateStage = 0;
      const gateStages = {
        en: ['Stage 1: Approaching (500m)', 'Stage 2: At Gate — Door Claimed ✓', 'Alert Downgraded · Normal Volume'],
        id: ['Tahap 1: Mendekat (500m)', 'Tahap 2: Di Gerbang — Pintu Diklaim ✓', 'Alarm Turun · Volume Normal']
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
        if (tagEl) tagEl.textContent = lariTwoWay ? (lang === 'en' ? '2-WAY LOOP' : 'RUTE 2-ARAH') : (lang === 'en' ? '1-WAY ROUTE' : 'RUTE 1-ARAH');
        if (readEl) readEl.textContent = lang === 'en' ? `${dist} Route · Hazard-free path` : `Rute ${dist} · Jalur aman`;
      }

      function renderPakaianPreview() {
        const readEl = document.getElementById('pakaianReadout');
        if (readEl) readEl.textContent = pakaianOutfits[pakaianIdx][lang];
      }

      function renderGatePreview() {
        const readEl = document.getElementById('gateReadout');
        if (readEl) readEl.textContent = gateStages[lang][gateStage];
      }

      function syncDrawerLabels() {
        const vmBtn = document.getElementById('vmToggle');
        const vmDrawer = document.getElementById('vmDrawer');
        if (vmBtn && vmDrawer) {
          const isOpen = vmDrawer.classList.contains('open');
          vmBtn.textContent = dict[lang][isOpen ? 'vm.toggleOpen' : 'vm.toggle'];
        }

        document.querySelectorAll('.preview-toggle').forEach(btn => {
          const isOpen = btn.getAttribute('aria-expanded') === 'true';
          const isCustom = btn.dataset.preview === 'prev-custom';
          if (lang === 'en') {
            btn.textContent = isCustom ? (isOpen ? 'Close ▴' : 'Configure ▾') : (isOpen ? 'Close ▴' : 'Preview ▾');
          } else {
            btn.textContent = isCustom ? (isOpen ? 'Tutup ▴' : 'Atur ▾') : (isOpen ? 'Tutup ▴' : 'Pratinjau ▾');
          }
        });
      }

      const vmToggle = document.getElementById('vmToggle');
      const vmDrawer = document.getElementById('vmDrawer');
      vmToggle.addEventListener('click', () => {
        const open = vmDrawer.classList.toggle('open');
        vmToggle.setAttribute('aria-expanded', String(open));
        syncDrawerLabels();
      });

      document.querySelectorAll('.preview-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
          const target = document.getElementById(btn.dataset.preview);
          if (!target) return;
          const open = target.classList.toggle('open');
          btn.setAttribute('aria-expanded', String(open));
          syncDrawerLabels();
        });
      });

      document.querySelectorAll('.copy-link-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
          const url = btn.dataset.url;
          if (!url) return;
          try {
            await navigator.clipboard.writeText(url);
            const orig = btn.textContent;
            btn.textContent = '✓';
            setTimeout(() => { btn.textContent = orig; }, 1300);
          } catch (_) {
            window.prompt('Copy app URL:', url);
          }
        });
      });

      const searchInput = document.getElementById('searchInput');
      const searchClear = document.getElementById('searchClear');
      const emptySearch = document.getElementById('emptySearch');
      const emptyResetBtn = document.getElementById('emptyResetBtn');
      const splitGrid = document.getElementById('splitGrid');
      const colHobby = document.getElementById('colHobby');
      const colWork = document.getElementById('colWork');
      const hobbyBadge = document.getElementById('hobbyBadge');
      const workBadge = document.getElementById('workBadge');
      const liveOnlyBtn = document.getElementById('liveOnlyBtn');

      let activeView = 'all';
      let liveOnly = false;

      function applyFilters() {
        const q = searchInput.value.trim().toLowerCase();
        searchClear.classList.toggle('visible', q.length > 0);

        const filterColumn = (colEl) => {
          let visibleCount = 0;
          colEl.querySelectorAll('.app-card').forEach(card => {
            const cardStatus = card.dataset.status || 'live';
            const statusOk = !liveOnly || cardStatus === 'live';
            const hay = ((card.dataset.search || '') + ' ' + card.textContent).toLowerCase();
            const textOk = !q || hay.includes(q);
            const match = statusOk && textOk;
            card.classList.toggle('filter-hidden', !match);
            if (match) visibleCount++;
          });
          return visibleCount;
        };

        const hobbyMatches = filterColumn(colHobby);
        const workMatches = filterColumn(colWork);

        hobbyBadge.textContent = `${lang === 'en' ? 'FREE' : 'GRATIS'} (${hobbyMatches})`;
        workBadge.textContent = `${lang === 'en' ? 'PAID' : 'BERBAYAR'} (${workMatches})`;

        const hasFilter = q.length > 0 || liveOnly;
        const showHobby = (activeView === 'all' || activeView === 'hobby') && (!hasFilter || hobbyMatches > 0);
        const showWork = (activeView === 'all' || activeView === 'work') && (!hasFilter || workMatches > 0);

        colHobby.classList.toggle('hidden', !showHobby);
        colWork.classList.toggle('hidden', !showWork);
        splitGrid.classList.toggle('single', (showHobby && !showWork) || (!showHobby && showWork));

        const totalVisible = (showHobby ? hobbyMatches : 0) + (showWork ? workMatches : 0);
        emptySearch.classList.toggle('show', hasFilter && totalVisible === 0);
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
          searchInput.placeholder = lang === 'en' ? 'Search apps, PDF, POS...' : 'Cari aplikasi, PDF, POS...';
          renderGearExplain();
          renderPdfExplain();
          renderLariPreview();
          renderPakaianPreview();
          renderGatePreview();
          syncDrawerLabels();
          applyFilters();
        });
      });

      document.querySelectorAll('.filter-tab').forEach(tab => {
        tab.addEventListener('click', () => {
          activeView = tab.dataset.view;
          document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
          tab.classList.add('active');
          applyFilters();
        });
      });

      liveOnlyBtn.addEventListener('click', () => {
        liveOnly = !liveOnly;
        liveOnlyBtn.classList.toggle('active', liveOnly);
        liveOnlyBtn.setAttribute('aria-pressed', String(liveOnly));
        applyFilters();
      });

      searchInput.addEventListener('input', applyFilters);

      const resetAllFilters = () => {
        searchInput.value = '';
        activeView = 'all';
        liveOnly = false;
        document.querySelectorAll('.filter-tab').forEach(t => t.classList.toggle('active', t.dataset.view === 'all'));
        liveOnlyBtn.classList.remove('active');
        liveOnlyBtn.setAttribute('aria-pressed', 'false');
        applyFilters();
      };

      searchClear.addEventListener('click', () => {
        searchInput.value = '';
        applyFilters();
        searchInput.focus();
      });
      emptyResetBtn.addEventListener('click', resetAllFilters);

      window.addEventListener('keydown', (e) => {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select';
        if (e.key === '/' && !isTyping) {
          e.preventDefault();
          searchInput.focus();
        } else if (e.key === 'Escape' && document.activeElement === searchInput) {
          searchInput.value = '';
          applyFilters();
          searchInput.blur();
        }
      });

      // Card Mini-Testers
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

      const pdfBtns = [document.getElementById('pdfCropBtn'), document.getElementById('pdfSignBtn'), document.getElementById('pdfPrivacyBtn')];
      pdfBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          currentPdfTab = btn.dataset.pdfmode;
          pdfBtns.forEach(b => b.classList.toggle('hobby-accent', b === btn));
          renderPdfExplain();
        });
      });

      document.getElementById('lariDistBtn').addEventListener('click', () => {
        lariDistIdx = (lariDistIdx + 1) % lariDistances.length;
        renderLariPreview();
      });
      document.getElementById('lariLoopBtn').addEventListener('click', () => {
        lariTwoWay = !lariTwoWay;
        renderLariPreview();
      });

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

      let pakaianTimer = null;
      document.getElementById('pakaianOutfitBtn').addEventListener('click', () => {
        pakaianIdx = (pakaianIdx + 1) % pakaianOutfits.length;
        renderPakaianPreview();
      });
      document.getElementById('pakaianRecBtn').addEventListener('click', () => {
        clearTimeout(pakaianTimer);
        const tagEl = document.getElementById('pakaianGestureTag');
        tagEl.textContent = '👌 REC 3S...';
        pakaianTimer = setTimeout(() => { tagEl.textContent = 'CLIP SAVED ✓'; }, 1400);
      });

      document.getElementById('memoDoneBtn').addEventListener('click', () => {
        document.getElementById('memoStageTag').textContent = 'FOLLOW-UP ARMED';
        document.getElementById('memoReadout').textContent = 'Checked ✓ (+1 hr & Tomorrow 09:00)';
      });
      document.getElementById('memoResetBtn').addEventListener('click', () => {
        document.getElementById('memoStageTag').textContent = 'OFFLINE PWA';
        document.getElementById('memoReadout').textContent = 'Alarm: Escalating Volume Armed';
      });

      document.getElementById('gateStepBtn').addEventListener('click', () => {
        gateStage = (gateStage + 1) % gateStages.en.length;
        renderGatePreview();
      });
      document.getElementById('gateResetBtn').addEventListener('click', () => {
        gateStage = 0;
        renderGatePreview();
      });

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
        document.getElementById('resiState').textContent = `SYNCED TO CLOUD ✓`;
        document.getElementById('resiLog').textContent = `Clip (${resiSec}s) saved · 30d retention`;
      });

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

      const duckLane = document.getElementById('duckLane');
      const duckPet = document.getElementById('duckPet');
      const duckBubble = document.getElementById('duckBubble');
      let duckX = 12, duckDir = 1, duckBob = 0, bubbleTimer = null;

      duckPet.addEventListener('click', () => {
        duckDir *= -1;
        duckPet.classList.toggle('flip', duckDir < 0);
        duckBubble.classList.add('show');
        clearTimeout(bubbleTimer);
        bubbleTimer = setTimeout(() => duckBubble.classList.remove('show'), 1300);
      });

      window.addEventListener('pagehide', () => {
        clearInterval(resiTimer);
        clearTimeout(pakaianTimer);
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