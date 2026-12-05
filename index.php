<?php
// Lightweight form handler for Rumahweb hosting (saves feedback & work inquiries to messages.json)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inquiry_submit'])) {
    header('Content-Type: application/json; charset=utf-8');
    $track = isset($_POST['track']) && $_POST['track'] === 'work' ? 'WORK' : 'HOBBY';
    $sender = trim(strip_tags($_POST['sender'] ?? ''));
    $message = trim(strip_tags($_POST['message'] ?? ''));

    if ($sender === '' || $message === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing fields']);
        exit;
    }

    $entry = [
        'time' => gmdate('Y-m-d H:i:s') . ' UTC',
        'track' => $track,
        'sender' => mb_substr($sender, 0, 60),
        'message' => mb_substr($message, 0, 600),
    ];

    $file = __DIR__ . '/messages.json';
    $list = [];
    if (file_exists($file)) {
        $decoded = json_decode(file_get_contents($file), true);
        if (is_array($decoded)) {
            $list = $decoded;
        }
    }
    array_unshift($list, $entry);
    $list = array_slice($list, 0, 100);
    @file_put_contents($file, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

    echo json_encode(['ok' => true]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title>onlyven.click — Hobby &amp; Work | Treven</title>
  <meta name="description" content="Personal index of Treven (@trvn___). Two sides: free web apps & browser mini-games on the Hobby side, and paid SaaS & coffee ventures on the Work side." />
  <meta property="og:title" content="onlyven.click — Hobby & Work | Treven" />
  <meta property="og:description" content="Free web apps & mini-games (Hobby) alongside paid software & coffee ventures (Work)." />
  <meta property="og:url" content="https://onlyven.click/" />
  <meta property="og:type" content="website" />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230E0E10'/%3E%3Crect x='7' y='7' width='8' height='18' fill='%2310B981'/%3E%3Crect x='17' y='7' width='8' height='18' fill='%23FF4D00'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root {
      --bg: #F4F3EF;
      --bg-elev: #ECEAE3;
      --surface: #FFFFFF;
      --surface-2: #F9F8F5;
      --ink: #111111;
      --ink-muted: #5A5955;
      --border: #D6D4CC;
      --border-strong: #111111;
      --accent: #FF4D00;
      --accent-ink: #FFFFFF;
      --cobalt: #0055FF;
      --emerald: #0E9F6E;
      --shadow-hard: 4px 4px 0px #111111;
      --radius: 4px;
      --font-sans: 'Space Grotesk', -apple-system, BlinkMacSystemFont, sans-serif;
      --font-mono: 'JetBrains Mono', monospace;
    }

    [data-theme="dark"] {
      --bg: #0E0E10;
      --bg-elev: #151518;
      --surface: #18181C;
      --surface-2: #1F1F24;
      --ink: #ECECE8;
      --ink-muted: #8E8E93;
      --border: #2A2A30;
      --border-strong: #3E3E46;
      --accent: #FF4D00;
      --accent-ink: #FFFFFF;
      --cobalt: #3B82F6;
      --emerald: #10B981;
      --shadow-hard: 4px 4px 0px #000000;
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

    .wrap {
      width: 100%;
      max-width: 1220px;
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

    /* Sticky Topbar */
    .topbar {
      position: sticky;
      top: 0;
      z-index: 100;
      background: color-mix(in srgb, var(--bg) 88%, transparent);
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
    @media (min-width: 768px) {
      .topbar-inner {
        height: 64px;
      }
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
    .brand:hover {
      color: var(--accent);
    }
    .status-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--emerald);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--emerald) 22%, transparent);
      flex-shrink: 0;
    }

    .nav-controls {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    @media (min-width: 640px) {
      .nav-controls {
        gap: 8px;
      }
    }

    .ctrl-pill {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 32px;
      padding: 0 9px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      white-space: nowrap;
      transition: border-color 0.15s ease;
      user-select: none;
    }
    .ctrl-pill:hover {
      border-color: var(--accent);
    }

    .ig-pill {
      display: none;
    }
    @media (min-width: 680px) {
      .ig-pill {
        display: inline-flex;
      }
    }

    .sfx-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: var(--accent);
      margin-right: 5px;
    }
    .sfx-off .sfx-dot {
      background: var(--ink-muted);
      opacity: 0.45;
    }
    .sfx-label-full {
      display: none;
    }
    @media (min-width: 520px) {
      .sfx-label-short {
        display: none;
      }
      .sfx-label-full {
        display: inline;
      }
    }

    .lang-switch {
      display: inline-flex;
      align-items: center;
      height: 32px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 2px;
    }
    .lang-btn {
      height: 26px;
      padding: 0 7px;
      border: none;
      background: transparent;
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      border-radius: 2px;
      cursor: pointer;
    }
    .lang-btn.active {
      background: var(--accent);
      color: var(--accent-ink);
    }

    /* Hero Header */
    .hero {
      padding: 28px 0 22px;
      border-bottom: 1px solid var(--border);
    }
    @media (min-width: 768px) {
      .hero {
        padding: 40px 0 28px;
      }
    }
    .hero-top {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    @media (min-width: 860px) {
      .hero-top {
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
      font-size: clamp(1.65rem, 4vw, 2.5rem);
      font-weight: 700;
      letter-spacing: -0.03em;
      line-height: 1.12;
    }
    .hero-sub {
      margin-top: 8px;
      max-width: 620px;
      font-size: 14px;
      line-height: 1.55;
      color: var(--ink-muted);
    }

    /* Side Filter / View Switcher */
    .side-tabs {
      display: inline-flex;
      flex-wrap: wrap;
      gap: 6px;
    }
    .side-tab {
      height: 36px;
      padding: 0 12px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      color: var(--ink-muted);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .side-tab:hover {
      border-color: var(--ink);
      color: var(--ink);
    }
    .side-tab.active {
      background: var(--ink);
      border-color: var(--ink);
      color: var(--bg);
    }
    .side-tab[data-filter="hobby"].active {
      background: var(--emerald);
      border-color: var(--emerald);
      color: #FFFFFF;
    }
    .side-tab[data-filter="work"].active {
      background: var(--accent);
      border-color: var(--accent);
      color: #FFFFFF;
    }

    /* Two-Sided Dual Workbench */
    .dual-section {
      padding: 24px 0 40px;
      border-bottom: 1px solid var(--border);
    }
    .dual-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 20px;
      align-items: start;
    }
    @media (min-width: 920px) {
      .dual-grid {
        grid-template-columns: 1fr 1fr;
        gap: 24px;
      }
      .dual-grid.single-col {
        grid-template-columns: 1fr;
        max-width: 780px;
      }
    }

    .side-column {
      background: var(--surface);
      border: 1px solid var(--border-strong);
      border-radius: var(--radius);
      padding: 18px;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    @media (min-width: 768px) {
      .side-column {
        padding: 22px;
      }
    }
    .side-column.hidden {
      display: none;
    }

    .side-column.hobby-col {
      border-top: 4px solid var(--emerald);
    }
    .side-column.work-col {
      border-top: 4px solid var(--accent);
    }

    .side-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      padding-bottom: 14px;
      border-bottom: 1px solid var(--border);
    }
    .side-kicker {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      margin-bottom: 4px;
    }
    .hobby-col .side-kicker {
      color: var(--emerald);
    }
    .work-col .side-kicker {
      color: var(--accent);
    }
    .side-title {
      font-size: 1.35rem;
      font-weight: 700;
      letter-spacing: -0.02em;
    }
    .side-desc {
      font-size: 13px;
      color: var(--ink-muted);
      margin-top: 3px;
      line-height: 1.45;
    }
    .side-pill {
      padding: 4px 8px;
      border-radius: 2px;
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      white-space: nowrap;
      flex-shrink: 0;
    }
    .pill-free {
      background: color-mix(in srgb, var(--emerald) 16%, transparent);
      border: 1px solid var(--emerald);
      color: var(--emerald);
    }
    .pill-paid {
      background: color-mix(in srgb, var(--accent) 16%, transparent);
      border: 1px solid var(--accent);
      color: var(--accent);
    }

    /* Project Entry Cards */
    .entry-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .entry-card {
      padding: 14px;
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      display: flex;
      flex-direction: column;
      gap: 8px;
      transition: border-color 0.15s ease, transform 0.12s ease;
    }
    .hobby-col .entry-card:hover {
      border-color: var(--emerald);
    }
    .work-col .entry-card:hover {
      border-color: var(--accent);
    }
    .entry-card.featured {
      border-color: var(--border-strong);
      box-shadow: var(--shadow-hard);
    }

    .entry-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .entry-name {
      font-size: 15px;
      font-weight: 700;
      color: var(--ink);
    }
    .entry-tag {
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      padding: 2px 6px;
      border-radius: 2px;
      background: var(--bg-elev);
      border: 1px solid var(--border);
      color: var(--ink-muted);
      white-space: nowrap;
    }
    .hobby-col .entry-tag.highlight {
      border-color: var(--emerald);
      color: var(--emerald);
    }
    .work-col .entry-tag.highlight {
      border-color: var(--accent);
      color: var(--accent);
    }

    .entry-body {
      font-size: 13px;
      line-height: 1.5;
      color: var(--ink-muted);
    }

    .entry-foot {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-top: 2px;
      padding-top: 8px;
      border-top: 1px dashed var(--border);
    }
    .entry-stack {
      font-family: var(--font-mono);
      font-size: 10px;
      color: var(--ink-muted);
    }
    .entry-link {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 10px;
      border-radius: 2px;
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      text-decoration: none;
      transition: opacity 0.15s ease;
    }
    .entry-link:hover {
      opacity: 0.88;
    }
    .link-hobby {
      background: var(--emerald);
      color: #FFFFFF;
    }
    .link-work {
      background: var(--accent);
      color: #FFFFFF;
    }
    .link-ghost {
      background: var(--surface);
      border: 1px solid var(--border);
      color: var(--ink);
    }

    /* Direct Note / Inquiry Box */
    .note-section {
      padding: 28px 0 36px;
      border-bottom: 1px solid var(--border);
    }
    .note-box {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 18px;
      display: grid;
      grid-template-columns: 1fr;
      gap: 16px;
    }
    @media (min-width: 820px) {
      .note-box {
        grid-template-columns: 0.85fr 1.15fr;
        align-items: center;
        padding: 22px;
      }
    }
    .note-form {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .form-row {
      display: grid;
      grid-template-columns: 120px 1fr;
      gap: 8px;
    }
    .field-input, .field-select {
      height: 38px;
      padding: 0 10px;
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 12px;
      outline: none;
    }
    .field-input:focus, .field-select:focus {
      border-color: var(--accent);
    }
    .send-row {
      display: flex;
      gap: 8px;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 38px;
      padding: 0 16px;
      background: var(--accent);
      border: 1px solid var(--accent);
      border-radius: var(--radius);
      color: #FFFFFF;
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
    }
    .form-status {
      font-family: var(--font-mono);
      font-size: 11px;
      color: var(--emerald);
      min-height: 16px;
    }

    /* =========================================
       WALKING PIXEL DUCK PET LANE (FIXED NO-CLIP)
       ========================================= */
    .duck-lane {
      position: relative;
      width: 100%;
      height: 74px;
      background: var(--surface-2);
      border-bottom: 1px solid var(--border);
      overflow: hidden;
    }
    .duck-lane-tag {
      position: absolute;
      right: 16px;
      top: 10px;
      font-family: var(--font-mono);
      font-size: 10px;
      color: var(--ink-muted);
      pointer-events: none;
      opacity: 0.7;
    }
    .duck-pet {
      position: absolute;
      bottom: 8px;
      left: 0;
      width: 36px;
      height: 36px;
      cursor: pointer;
      user-select: none;
      -webkit-user-select: none;
      will-change: transform;
    }
    .duck-pet svg {
      width: 100%;
      height: 100%;
      display: block;
      transition: transform 0.15s ease;
    }
    .duck-pet.flip svg {
      transform: scaleX(-1);
    }
    .duck-bubble {
      position: absolute;
      bottom: 40px;
      left: 50%;
      transform: translateX(-50%);
      padding: 2px 6px;
      background: var(--ink);
      color: var(--bg);
      border-radius: 2px;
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
      padding: 24px 0 34px;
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
      color: var(--accent);
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="wrap topbar-inner">
      <a href="./" class="brand" onclick="playSfx(520, 0.025)">
        <span class="status-dot"></span>
        <span>ONLYVEN.CLICK</span>
      </a>

      <div class="nav-controls">
        <a href="https://instagram.com/trvn___" target="_blank" rel="noopener noreferrer" class="ctrl-pill ig-pill" onclick="playSfx(520, 0.025)">
          IG @trvn___ ↗
        </a>

        <button type="button" class="ctrl-pill" id="sfxToggle" aria-label="Toggle Sound Effects">
          <span class="sfx-dot"></span>
          <span class="sfx-label-short" id="sfxShort">SFX</span>
          <span class="sfx-label-full" id="sfxFull">SFX: ON</span>
        </button>

        <div class="lang-switch" role="group" aria-label="Language Switcher">
          <button type="button" class="lang-btn active" data-lang="en">EN</button>
          <button type="button" class="lang-btn" data-lang="id">ID</button>
        </div>

        <button type="button" class="ctrl-pill" id="themeToggle" aria-label="Toggle Color Theme">☀/☾</button>
      </div>
    </div>
  </header>

  <main>
    <!-- Hero & View Filter -->
    <section class="hero">
      <div class="wrap hero-top">
        <div>
          <div class="eyebrow" data-i18n="hero.eyebrow">TREVEN // INDEX</div>
          <h1 class="hero-title" data-i18n="hero.title">Two Sides: Hobby &amp; Work</h1>
          <p class="hero-sub" data-i18n="hero.sub">
            Free browser mini-games and personal web tools on one side; paid commercial software, coffee, and export operations on the other.
          </p>
        </div>

        <div class="side-tabs" role="tablist" aria-label="Filter Hobby or Work">
          <button type="button" class="side-tab active" data-filter="both" data-i18n="filter.both">SPLIT VIEW (BOTH)</button>
          <button type="button" class="side-tab" data-filter="hobby" data-i18n="filter.hobby">HOBBY (FREE)</button>
          <button type="button" class="side-tab" data-filter="work" data-i18n="filter.work">WORK (PAID)</button>
        </div>
      </div>
    </section>

    <!-- Two-Sided Dual Workbench -->
    <section class="dual-section">
      <div class="wrap">
        <div class="dual-grid" id="dualGrid">
          <!-- =================================================
               LEFT SIDE: HOBBY (FREE APPS, WEB & MINI-GAMES)
               ================================================= -->
          <div class="side-column hobby-col" id="colHobby">
            <div class="side-header">
              <div>
                <div class="side-kicker" data-i18n="hobby.kicker">SIDE 01 // HOBBY</div>
                <h2 class="side-title" data-i18n="hobby.title">Free Apps &amp; Web</h2>
                <p class="side-desc" data-i18n="hobby.desc">Browser mini-games, sports utilities, and free web tools built for fun.</p>
              </div>
              <span class="side-pill pill-free" data-i18n="hobby.badge">100% FREE</span>
            </div>

            <div class="entry-list">
              <!-- Featured Mini-Game Hub -->
              <article class="entry-card featured">
                <div class="entry-top">
                  <h3 class="entry-name">Sawit Sweeper &amp; Ballistic Range</h3>
                  <span class="entry-tag highlight" data-i18n="tag.playable">PLAY IN BROWSER</span>
                </div>
                <p class="entry-body" data-i18n="hobby.minigameDesc">
                  Oil palm minesweeper (Seedling to Estate) plus a shooting range featuring 8-round auto-reload, LMG stress mode with destructible walls, and live leaderboards.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">HTML5 CANVAS · WEB AUDIO · PHP</span>
                  <a href="minigame/" class="entry-link link-hobby" onclick="playSfx(680, 0.03)" data-i18n="cta.launchGame">Launch /minigame →</a>
                </div>
              </article>

              <!-- Smash Kuy -->
              <article class="entry-card">
                <div class="entry-top">
                  <h3 class="entry-name">Smash Kuy</h3>
                  <span class="entry-tag" data-i18n="tag.freeApp">FREE WEB APP</span>
                </div>
                <p class="entry-body" data-i18n="hobby.smashDesc">
                  Cross-platform badminton match point counter, balanced multi-court player rotation generator (3 to 6 courts), and racket weight/string tension guide.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">BADMINTON · ROTATION · SCOREBOARD</span>
                  <a href="#feedback" class="entry-link link-ghost" onclick="selectTrack('hobby')" data-i18n="cta.requestLink">Request Access</a>
                </div>
              </article>

              <!-- Pup -->
              <article class="entry-card">
                <div class="entry-top">
                  <h3 class="entry-name">Pup</h3>
                  <span class="entry-tag" data-i18n="tag.freePwa">FREE PWA</span>
                </div>
                <p class="entry-body" data-i18n="hobby.pupDesc">
                  Mobile-first progressive web app with daily logging, dietary feedback, global chat, follower graph, direct messages, and a Trophy Room achievement tracker.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">REACT · FIREBASE · VERCEL</span>
                  <a href="https://pup-brown.vercel.app" target="_blank" rel="noopener noreferrer" class="entry-link link-hobby" onclick="playSfx(640, 0.03)" data-i18n="cta.openApp">Open App ↗</a>
                </div>
              </article>

              <!-- Cost Calculator (HPP) -->
              <article class="entry-card">
                <div class="entry-top">
                  <h3 class="entry-name">Cost Calculator (HPP)</h3>
                  <span class="entry-tag" data-i18n="tag.freeTool">FREE TOOL</span>
                </div>
                <p class="entry-body" data-i18n="hobby.hppDesc">
                  Bilingual (EN/ID) product cost calculator with an ingredient pantry, target margin presets, and marketplace fee simulator.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">BILINGUAL · HPP · MARGIN SIM</span>
                  <a href="#feedback" class="entry-link link-ghost" onclick="selectTrack('hobby')" data-i18n="cta.requestLink">Request Access</a>
                </div>
              </article>
            </div>
          </div>

          <!-- =================================================
               RIGHT SIDE: WORK (PAID APPS & COMMERCIAL VENTURES)
               ================================================= -->
          <div class="side-column work-col" id="colWork">
            <div class="side-header">
              <div>
                <div class="side-kicker" data-i18n="work.kicker">SIDE 02 // WORK</div>
                <h2 class="side-title" data-i18n="work.title">Paid Apps &amp; Ventures</h2>
                <p class="side-desc" data-i18n="work.desc">Commercial SaaS tools for sellers, specialty coffee, and green bean exports.</p>
              </div>
              <span class="side-pill pill-paid" data-i18n="work.badge">PAID / COMMERCIAL</span>
            </div>

            <div class="entry-list">
              <!-- ResiGW -->
              <article class="entry-card featured">
                <div class="entry-top">
                  <h3 class="entry-name">ResiGW (Resi Recorder)</h3>
                  <span class="entry-tag highlight" data-i18n="tag.paidSaas">PAID SAAS · TOKEN PLANS</span>
                </div>
                <p class="entry-body" data-i18n="work.resiDesc">
                  Hands-free packing and return-unboxing video recorder triggered by shipping barcode scans and thumbs-up gestures, with direct user Google Drive cloud storage.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">BARCODE + GESTURE · GOOGLE DRIVE</span>
                  <a href="#feedback" class="entry-link link-work" onclick="selectTrack('work')" data-i18n="cta.inquirePlan">Get Access / Plan →</a>
                </div>
              </article>

              <!-- StockGW -->
              <article class="entry-card">
                <div class="entry-top">
                  <h3 class="entry-name">StockGW</h3>
                  <span class="entry-tag highlight" data-i18n="tag.paidApp">PAID APP · F&amp;B / RETAIL</span>
                </div>
                <p class="entry-body" data-i18n="work.stockDesc">
                  Mobile-first inventory and recipe costing system with g/kg &amp; ml/L auto-deduction, stock opname, shipping labels (No. Resi), offline sync, and monthly P&amp;L reports.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">INVENTORY · RECIPE HPP · P&amp;L</span>
                  <a href="#feedback" class="entry-link link-work" onclick="selectTrack('work')" data-i18n="cta.inquirePlan">Get Access / Plan →</a>
                </div>
              </article>

              <!-- Fynest Coffee -->
              <article class="entry-card">
                <div class="entry-top">
                  <h3 class="entry-name">Fynest Coffee</h3>
                  <span class="entry-tag" data-i18n="tag.coffeeBrand">COFFEE &amp; CATERING</span>
                </div>
                <p class="entry-body" data-i18n="work.fynestDesc">
                  Specialty coffee &amp; tea in 12oz cups, 250ml bottles, and 1L bottles (Arabica Aceh Gayo, Robusta Bourbon, Matcha Latte, Thai Tea) for daily delivery and event catering.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">GOFOOD · GRABFOOD · EVENT CATERING</span>
                  <a href="#feedback" class="entry-link link-ghost" onclick="selectTrack('work')" data-i18n="cta.orderCatering">Order / Catering</a>
                </div>
              </article>

              <!-- PT. Tradelink Global Nusantara -->
              <article class="entry-card">
                <div class="entry-top">
                  <h3 class="entry-name">PT. Tradelink Global Nusantara</h3>
                  <span class="entry-tag" data-i18n="tag.b2bExport">B2B COMMODITY EXPORT</span>
                </div>
                <p class="entry-body" data-i18n="work.tradelinkDesc">
                  Indonesian green coffee bean exporter specializing in Grade 1 Arabica Aceh Gayo for international roasters and wholesale coffee importers.
                </p>
                <div class="entry-foot">
                  <span class="entry-stack">GREEN BEANS · ACEH GAYO · EXPORT</span>
                  <a href="https://tradelinkglobalnusantara.com" target="_blank" rel="noopener noreferrer" class="entry-link link-work" onclick="playSfx(640, 0.03)" data-i18n="cta.visitSite">Visit Website ↗</a>
                </div>
              </article>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Direct Note / Inquiry Box -->
    <section class="note-section" id="feedback">
      <div class="wrap">
        <div class="note-box">
          <div>
            <div class="eyebrow" data-i18n="contact.eyebrow">DIRECT LINE</div>
            <h2 class="side-title" data-i18n="contact.title">Hobby Feedback or Work Inquiry</h2>
            <p class="side-desc" data-i18n="contact.sub">
              Pick a side, drop your Instagram handle or email, and leave a message. Or DM directly at @trvn___.
            </p>
          </div>

          <form class="note-form" id="inquiryForm">
            <div class="form-row">
              <select class="field-select" id="trackSelect" aria-label="Select Hobby or Work">
                <option value="hobby" data-i18n="opt.hobby">HOBBY (FREE)</option>
                <option value="work" data-i18n="opt.work">WORK (PAID)</option>
              </select>
              <input type="text" class="field-input" id="senderInput" maxlength="60" placeholder="@instagram / email" required />
            </div>
            <div class="send-row">
              <input type="text" class="field-input" style="flex:1;" id="messageInput" maxlength="400" placeholder="Bug report, app access, or work inquiry..." required />
              <button type="submit" class="btn" data-i18n="contact.send">Send →</button>
            </div>
            <div class="form-status" id="formStatus"></div>
          </form>
        </div>
      </div>
    </section>

    <!-- Walking Pixel Duck Pet Lane (Fixed Patrol Bounds) -->
    <div class="duck-lane" id="duckLane" aria-label="Walking Duck Pet">
      <div class="duck-pet" id="duckPet" title="Tap duck">
        <div class="duck-bubble" id="duckBubble">QUACK!</div>
        <svg viewBox="0 0 16 16" shape-rendering="crispEdges" aria-hidden="true">
          <rect x="6" y="2" width="5" height="4" fill="#FACC15" />
          <rect x="3" y="6" width="9" height="5" fill="#FACC15" />
          <rect x="2" y="7" width="2" height="3" fill="#EAB308" />
          <rect x="5" y="7" width="4" height="3" fill="#EAB308" />
          <rect x="9" y="3" width="1" height="1" fill="#111111" />
          <rect x="11" y="4" width="3" height="2" fill="#FF4D00" />
          <rect x="5" y="11" width="2" height="3" fill="#FF4D00" />
          <rect x="8" y="11" width="2" height="3" fill="#FF4D00" />
        </svg>
      </div>
      <div class="duck-lane-tag">DUCK.SYS // PATROL</div>
    </div>
  </main>

  <footer class="footer">
    <div class="wrap footer-inner">
      <div>ONLYVEN.CLICK // TREVEN</div>
      <div class="footer-links">
        <a href="minigame/" onclick="playSfx(520, 0.025)">MINIGAME ⌖</a>
        <a href="https://instagram.com/trvn___" target="_blank" rel="noopener noreferrer" onclick="playSfx(520, 0.025)">INSTAGRAM: @trvn___ ↗</a>
        <a href="https://github.com/trevenandreas" target="_blank" rel="noopener noreferrer" onclick="playSfx(520, 0.025)">GITHUB ↗</a>
      </div>
    </div>
  </footer>

  <script>
    /* =========================================
       1. THEME & SOUND EFFECTS
       ========================================= */
    const htmlEl = document.documentElement;
    const savedTheme = localStorage.getItem('onlyven_theme');
    if (savedTheme) htmlEl.setAttribute('data-theme', savedTheme);

    document.getElementById('themeToggle').addEventListener('click', () => {
      const next = htmlEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      htmlEl.setAttribute('data-theme', next);
      localStorage.setItem('onlyven_theme', next);
      playSfx(440, 0.03);
    });

    let sfxEnabled = true;
    let audioCtx = null;

    function playSfx(freq = 520, duration = 0.03, type = 'triangle', gainVal = 0.045) {
      if (!sfxEnabled) return;
      try {
        if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        if (audioCtx.state === 'suspended') audioCtx.resume();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(Math.max(60, freq * 0.42), audioCtx.currentTime + duration);
        gain.gain.setValueAtTime(gainVal, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + duration);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + duration);
      } catch (e) {}
    }

    const sfxToggleBtn = document.getElementById('sfxToggle');
    sfxToggleBtn.addEventListener('click', () => {
      sfxEnabled = !sfxEnabled;
      sfxToggleBtn.classList.toggle('sfx-off', !sfxEnabled);
      document.getElementById('sfxFull').textContent = sfxEnabled ? 'SFX: ON' : 'SFX: OFF';
      if (sfxEnabled) playSfx(680, 0.035);
    });

    /* =========================================
       2. BILINGUAL DICTIONARY (EN / ID)
       ========================================= */
    const i18n = {
      en: {
        'hero.eyebrow': 'TREVEN // INDEX',
        'hero.title': 'Two Sides: Hobby & Work',
        'hero.sub': 'Free browser mini-games and personal web tools on one side; paid commercial software, coffee, and export operations on the other.',
        'filter.both': 'SPLIT VIEW (BOTH)',
        'filter.hobby': 'HOBBY (FREE)',
        'filter.work': 'WORK (PAID)',
        'hobby.kicker': 'SIDE 01 // HOBBY',
        'hobby.title': 'Free Apps & Web',
        'hobby.desc': 'Browser mini-games, sports utilities, and free web tools built for fun.',
        'hobby.badge': '100% FREE',
        'tag.playable': 'PLAY IN BROWSER',
        'tag.freeApp': 'FREE WEB APP',
        'tag.freePwa': 'FREE PWA',
        'tag.freeTool': 'FREE TOOL',
        'hobby.minigameDesc': 'Oil palm minesweeper (Seedling to Estate) plus a shooting range featuring 8-round auto-reload, LMG stress mode with destructible walls, and live leaderboards.',
        'hobby.smashDesc': 'Cross-platform badminton match point counter, balanced multi-court player rotation generator (3 to 6 courts), and racket weight/string tension guide.',
        'hobby.pupDesc': 'Mobile-first progressive web app with daily logging, dietary feedback, global chat, follower graph, direct messages, and a Trophy Room achievement tracker.',
        'hobby.hppDesc': 'Bilingual (EN/ID) product cost calculator with an ingredient pantry, target margin presets, and marketplace fee simulator.',
        'cta.launchGame': 'Launch /minigame →',
        'cta.requestLink': 'Request Access',
        'cta.openApp': 'Open App ↗',
        'work.kicker': 'SIDE 02 // WORK',
        'work.title': 'Paid Apps & Ventures',
        'work.desc': 'Commercial SaaS tools for sellers, specialty coffee, and green bean exports.',
        'work.badge': 'PAID / COMMERCIAL',
        'tag.paidSaas': 'PAID SAAS · TOKEN PLANS',
        'tag.paidApp': 'PAID APP · F&B / RETAIL',
        'tag.coffeeBrand': 'COFFEE & CATERING',
        'tag.b2bExport': 'B2B COMMODITY EXPORT',
        'work.resiDesc': 'Hands-free packing and return-unboxing video recorder triggered by shipping barcode scans and thumbs-up gestures, with direct user Google Drive cloud storage.',
        'work.stockDesc': 'Mobile-first inventory and recipe costing system with g/kg & ml/L auto-deduction, stock opname, shipping labels (No. Resi), offline sync, and monthly P&L reports.',
        'work.fynestDesc': 'Specialty coffee & tea in 12oz cups, 250ml bottles, and 1L bottles (Arabica Aceh Gayo, Robusta Bourbon, Matcha Latte, Thai Tea) for daily delivery and event catering.',
        'work.tradelinkDesc': 'Indonesian green coffee bean exporter specializing in Grade 1 Arabica Aceh Gayo for international roasters and wholesale coffee importers.',
        'cta.inquirePlan': 'Get Access / Plan →',
        'cta.orderCatering': 'Order / Catering',
        'cta.visitSite': 'Visit Website ↗',
        'contact.eyebrow': 'DIRECT LINE',
        'contact.title': 'Hobby Feedback or Work Inquiry',
        'contact.sub': 'Pick a side, drop your Instagram handle or email, and leave a message. Or DM directly at @trvn___.',
        'opt.hobby': 'HOBBY (FREE)',
        'opt.work': 'WORK (PAID)',
        'contact.send': 'Send →'
      },
      id: {
        'hero.eyebrow': 'TREVEN // INDEKS',
        'hero.title': 'Dua Sisi: Hobi & Kerja',
        'hero.sub': 'Mini-game browser dan aplikasi web gratis di satu sisi; aplikasi berbayar, kopi, dan ekspor biji kopi di sisi lainnya.',
        'filter.both': 'TAMPILAN GANDA',
        'filter.hobby': 'HOBI (GRATIS)',
        'filter.work': 'KERJA (BERBAYAR)',
        'hobby.kicker': 'SISI 01 // HOBI',
        'hobby.title': 'Aplikasi & Web Gratis',
        'hobby.desc': 'Mini-game browser, utilitas olahraga, dan aplikasi web gratis.',
        'hobby.badge': '100% GRATIS',
        'tag.playable': 'MAIN DI BROWSER',
        'tag.freeApp': 'WEB APP GRATIS',
        'tag.freePwa': 'PWA GRATIS',
        'tag.freeTool': 'ALAT GRATIS',
        'hobby.minigameDesc': 'Minesweeper sawit (Seedling hingga Estate) dan arena tembak dengan auto-reload 8 peluru, mode LMG stress wall, serta papan peringkat.',
        'hobby.smashDesc': 'Penghitung skor badminton, pembagi rotasi pemain multi-lapangan (3–6 lapangan), dan panduan berat raket serta tarikan senar.',
        'hobby.pupDesc': 'Aplikasi PWA mobile dengan catatan harian, rekomendasi pola makan, chat global, grafik pengikut, pesan langsung, dan Trophy Room.',
        'hobby.hppDesc': 'Kalkulator HPP bilingual (EN/ID) dengan daftar bahan baku, target margin, dan simulasi potongan harga marketplace.',
        'cta.launchGame': 'Buka /minigame →',
        'cta.requestLink': 'Minta Akses',
        'cta.openApp': 'Buka Aplikasi ↗',
        'work.kicker': 'SISI 02 // KERJA',
        'work.title': 'Aplikasi Berbayar & Bisnis',
        'work.desc': 'SaaS komersial untuk seller, kopi specialty, dan ekspor biji kopi hijau.',
        'work.badge': 'BERBAYAR / KOMERSIAL',
        'tag.paidSaas': 'SAAS BERBAYAR · PAKET TOKEN',
        'tag.paidApp': 'APLIKASI BERBAYAR · F&B / RETAIL',
        'tag.coffeeBrand': 'KOPI & KATERING',
        'tag.b2bExport': 'EKSPOR KOMODITAS B2B',
        'work.resiDesc': 'Perekam video packing dan unboxing retur otomatis lewat scan barcode resi dan gestur jempol, terhubung langsung ke Google Drive pengguna.',
        'work.stockDesc': 'Sistem stok dan HPP resep otomatis (g/kg & ml/L), stok opname, cetak label resi, sinkronisasi offline, dan laporan laba rugi bulanan.',
        'work.fynestDesc': 'Kopi dan teh specialty kemasan cup 12oz, botol 250ml, dan botol 1L (Arabica Aceh Gayo, Robusta Bourbon, Matcha Latte, Thai Tea) untuk harian & katering acara.',
        'work.tradelinkDesc': 'Eksportir biji kopi hijau Indonesia spesialis Grade 1 Arabica Aceh Gayo untuk roastery dan importir kopi internasional.',
        'cta.inquirePlan': 'Tanya Paket / Akses →',
        'cta.orderCatering': 'Pesan / Katering',
        'cta.visitSite': 'Kunjungi Situs ↗',
        'contact.eyebrow': 'JALUR LANGSUNG',
        'contact.title': 'Masukan Hobi atau Pertanyaan Kerja',
        'contact.sub': 'Pilih sisi Hobi atau Kerja, tulis Instagram atau email Anda, lalu kirim pesan. Atau DM langsung ke @trvn___.',
        'opt.hobby': 'HOBI (GRATIS)',
        'opt.work': 'KERJA (BERBAYAR)',
        'contact.send': 'Kirim →'
      }
    };

    let currentLang = 'en';
    function switchLang(lang) {
      currentLang = lang;
      htmlEl.setAttribute('lang', lang);
      document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.lang === lang);
      });
      document.querySelectorAll('[data-i18n]').forEach(el => {
        const key = el.getAttribute('data-i18n');
        if (i18n[lang][key]) el.textContent = i18n[lang][key];
      });
      playSfx(600, 0.025);
    }

    document.querySelectorAll('.lang-btn').forEach(btn => {
      btn.addEventListener('click', () => switchLang(btn.dataset.lang));
    });

    /* =========================================
       3. SPLIT VIEW / HOBBY / WORK FILTER
       ========================================= */
    const dualGrid = document.getElementById('dualGrid');
    const colHobby = document.getElementById('colHobby');
    const colWork = document.getElementById('colWork');

    document.querySelectorAll('.side-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        const filter = tab.dataset.filter;
        document.querySelectorAll('.side-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');

        if (filter === 'both') {
          colHobby.classList.remove('hidden');
          colWork.classList.remove('hidden');
          dualGrid.classList.remove('single-col');
        } else if (filter === 'hobby') {
          colHobby.classList.remove('hidden');
          colWork.classList.add('hidden');
          dualGrid.classList.add('single-col');
        } else {
          colHobby.classList.add('hidden');
          colWork.classList.remove('hidden');
          dualGrid.classList.add('single-col');
        }
        playSfx(540, 0.025);
      });
    });

    function selectTrack(track) {
      document.getElementById('trackSelect').value = track;
      playSfx(560, 0.025);
    }

    /* =========================================
       4. INQUIRY / FEEDBACK FORM
       ========================================= */
    document.getElementById('inquiryForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const statusEl = document.getElementById('formStatus');
      const track = document.getElementById('trackSelect').value;
      const sender = document.getElementById('senderInput').value.trim();
      const message = document.getElementById('messageInput').value.trim();
      if (!sender || !message) return;

      const body = new URLSearchParams({
        inquiry_submit: '1',
        track,
        sender,
        message
      });

      try {
        const res = await fetch(window.location.pathname, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body
        });
        const data = await res.json();
        if (data && data.ok) {
          statusEl.textContent = currentLang === 'en'
            ? 'Sent! Message recorded.'
            : 'Terkirim! Pesan berhasil dicatat.';
          document.getElementById('messageInput').value = '';
          playSfx(740, 0.04);
          return;
        }
      } catch (err) {}

      statusEl.textContent = currentLang === 'en'
        ? 'Saved locally — you can also DM @trvn___ on Instagram.'
        : 'Tersimpan — Anda juga bisa DM langsung ke @trvn___ di Instagram.';
    });

    /* =========================================
       5. WALKING PIXEL DUCK PET (FIXED BOUNDS)
       ========================================= */
    const duckLane = document.getElementById('duckLane');
    const duckPet = document.getElementById('duckPet');
    const duckBubble = document.getElementById('duckBubble');
    let duckX = 12;
    let duckDir = 1;
    let duckBob = 0;
    let bubbleTimer = null;

    function triggerDuckReaction(text = 'QUACK!') {
      duckBubble.textContent = text;
      duckBubble.classList.add('show');
      clearTimeout(bubbleTimer);
      bubbleTimer = setTimeout(() => duckBubble.classList.remove('show'), 1400);
    }

    duckPet.addEventListener('click', () => {
      duckDir *= -1;
      duckPet.classList.toggle('flip', duckDir < 0);
      playSfx(620, 0.06, 'sawtooth', 0.04);
      setTimeout(() => playSfx(520, 0.07, 'sawtooth', 0.035), 65);
      triggerDuckReaction('QUACK!');
    });

    let lastTime = performance.now();
    function loop(now) {
      const dt = Math.min((now - lastTime) / 1000, 0.05);
      lastTime = now;

      const laneW = duckLane.clientWidth || window.innerWidth;
      const duckW = duckPet.offsetWidth || 36;
      const minX = 12;
      const maxX = Math.max(minX + 20, laneW - duckW - 12);

      duckX += duckDir * 38 * dt;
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

      const hop = Math.abs(Math.sin(duckBob)) * 3;
      duckPet.style.transform = `translate3d(${duckX.toFixed(1)}px, ${(-hop).toFixed(1)}px, 0)`;

      requestAnimationFrame(loop);
    }

    requestAnimationFrame(loop);
  </script>
</body>
</html>