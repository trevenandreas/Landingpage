<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title>SUPPORT // ONLYVEN — Treven</title>
  <meta name="description" content="Supporter page (Coming Soon) for ONLYVEN // APPS & UTILITIES by Treven (@trvn___)." />
  <meta property="og:title" content="SUPPORT // ONLYVEN" />
  <meta property="og:description" content="Supporter options coming soon. All Hobby web apps, Android tools, and browser mini-games stay free." />
  <meta property="og:url" content="https://onlyven.click/support.php" />
  <meta property="og:type" content="website" />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230B0C0E'/%3E%3Ccircle cx='11' cy='16' r='4' fill='%2310B981'/%3E%3Ccircle cx='21' cy='16' r='4' fill='%23FF4D00'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root {
      --bg: #F6F6F3;
      --surface: rgba(255, 255, 255, 0.9);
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
      --radius: 10px;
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
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    main {
      flex: 1;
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
      background: color-mix(in srgb, var(--bg) 84%, transparent);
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
      height: 30px;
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

    .lang-group {
      display: inline-flex;
      height: 30px;
      padding: 2px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 6px;
    }
    .lang-btn {
      height: 24px;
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

    /* Support Centerpiece */
    .support-section {
      padding: 34px 0 48px;
    }
    @media (min-width: 768px) {
      .support-section {
        padding: 48px 0 60px;
      }
    }

    .support-card {
      max-width: 780px;
      margin: 0 auto;
      background: var(--surface);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 22px;
      display: grid;
      grid-template-columns: 1fr;
      gap: 24px;
      align-items: center;
    }
    @media (min-width: 720px) {
      .support-card {
        grid-template-columns: 1.15fr 0.85fr;
        padding: 30px;
        gap: 28px;
      }
    }

    .eyebrow {
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      color: var(--hobby);
      margin-bottom: 6px;
    }
    .support-title {
      font-size: clamp(1.5rem, 3.2vw, 2rem);
      font-weight: 700;
      letter-spacing: -0.03em;
      line-height: 1.15;
    }
    .support-body {
      margin-top: 12px;
      font-size: 14px;
      line-height: 1.6;
      color: var(--ink-muted);
    }
    .support-promise {
      margin-top: 14px;
      padding: 12px 14px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-left: 3px solid var(--hobby);
      border-radius: 6px;
      font-size: 13px;
      line-height: 1.5;
      color: var(--ink);
    }

    .support-actions {
      margin-top: 18px;
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .btn-primary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 34px;
      padding: 0 14px;
      border-radius: 6px;
      background: var(--hobby);
      border: 1px solid var(--hobby);
      color: #FFFFFF;
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
    }
    .btn-secondary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 34px;
      padding: 0 14px;
      border-radius: 6px;
      background: var(--surface-solid);
      border: 1px solid var(--border);
      color: var(--ink);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
    }
    .btn-secondary:hover {
      border-color: var(--border-strong);
    }

    /* Coming Soon Status Panel */
    .status-panel {
      background: var(--surface-solid);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 16px;
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      gap: 12px;
    }
    .status-header {
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      color: var(--ink-muted);
    }
    .status-box {
      width: 100%;
      min-height: 176px;
      padding: 20px 16px;
      background: var(--surface-sub);
      border: 1px dashed var(--border-strong);
      border-radius: 8px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 10px;
    }
    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 5px 11px;
      border-radius: 999px;
      background: color-mix(in srgb, var(--hobby) 14%, transparent);
      border: 1px solid color-mix(in srgb, var(--hobby) 45%, transparent);
      color: var(--hobby);
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.05em;
    }
    .status-pulse {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: var(--hobby);
    }
    .status-heading {
      font-size: 15px;
      font-weight: 700;
      color: var(--ink);
    }
    .status-caption {
      font-family: var(--font-mono);
      font-size: 10.5px;
      line-height: 1.5;
      color: var(--ink-muted);
    }

    /* Walking Pixel Duck Pet Patrol Lane */
    .duck-lane {
      position: relative;
      width: 100%;
      height: 64px;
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
      padding: 20px 0 30px;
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
          <a href="./" class="pill-btn" data-i18n="nav.back">← APPS</a>

          <div class="lang-group" role="group" aria-label="Language">
            <button type="button" class="lang-btn active" data-lang="en">EN</button>
            <button type="button" class="lang-btn" data-lang="id">ID</button>
          </div>

          <button type="button" class="pill-btn" id="themeToggle" aria-label="Toggle Theme">☀ / ☾</button>
        </div>
      </div>
    </header>

    <main>
      <section class="support-section">
        <div class="wrap">
          <div class="support-card">
            <div>
              <div class="eyebrow" data-i18n="sup.eyebrow">SUPPORT // COMING SOON</div>
              <h1 class="support-title" data-i18n="sup.title">Supporter Page Coming Soon</h1>
              <p class="support-body" data-i18n="sup.body">
                Enjoying Pup, PDF-GW, LariGW, CourtGW, PakaianGW, MemoGW, GateGW, or the browser mini-games? Direct supporter options are currently being prepared and will be available here soon.
              </p>

              <div class="support-promise" data-i18n="sup.promise">
                100% optional, always. Everything on the Hobby side stays free—using the tools, sharing feedback, or telling a friend already helps a ton.
              </div>

              <div class="support-actions">
                <a href="./" class="btn-primary" data-i18n="sup.backBtn">← Back to Workbench</a>
                <a href="https://instagram.com/trvn___" target="_blank" rel="noopener noreferrer" class="btn-secondary">DM @trvn___ ↗</a>
              </div>
            </div>

            <div class="status-panel">
              <div class="status-header">
                <span>SUPPORTER</span>
                <span data-i18n="sup.statusLabel">STATUS</span>
              </div>

              <div class="status-box">
                <span class="status-pill">
                  <span class="status-pulse"></span>
                  <span data-i18n="sup.badge">COMING SOON</span>
                </span>
                <div class="status-heading" data-i18n="sup.boxTitle">Setting Things Up</div>
                <p class="status-caption" data-i18n="sup.boxCaption">
                  Tip &amp; supporter channels are being prepared. No account or payment is ever required to use the Hobby tools.
                </p>
              </div>
            </div>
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
          <a href="./" data-i18n="footer.home">HOME</a>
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
          'nav.back': '← APPS',
          'sup.eyebrow': 'SUPPORT // COMING SOON',
          'sup.title': 'Supporter Page Coming Soon',
          'sup.body': 'Enjoying Pup, PDF-GW, LariGW, CourtGW, PakaianGW, MemoGW, GateGW, or the browser mini-games? Direct supporter options are currently being prepared and will be available here soon.',
          'sup.promise': '100% optional, always. Everything on the Hobby side stays free—using the tools, sharing feedback, or telling a friend already helps a ton.',
          'sup.backBtn': '← Back to Workbench',
          'sup.statusLabel': 'STATUS',
          'sup.badge': 'COMING SOON',
          'sup.boxTitle': 'Setting Things Up',
          'sup.boxCaption': 'Tip & supporter channels are being prepared. No account or payment is ever required to use the Hobby tools.',
          'footer.home': 'HOME'
        },
        id: {
          'nav.back': '← APLIKASI',
          'sup.eyebrow': 'DUKUNG // SEGERA HADIR',
          'sup.title': 'Halaman Supporter Segera Hadir',
          'sup.body': 'Suka dengan Pup, PDF-GW, LariGW, CourtGW, PakaianGW, MemoGW, GateGW, atau mini-game di sini? Opsi dukungan langsung sedang disiapkan dan akan segera hadir di halaman ini.',
          'sup.promise': '100% opsional, selamanya. Semua aplikasi di sisi Hobby tetap gratis—memakai alatnya, memberi masukan, atau membagikannya ke teman sudah sangat membantu.',
          'sup.backBtn': '← Kembali ke Halaman Utama',
          'sup.statusLabel': 'STATUS',
          'sup.badge': 'SEGERA HADIR',
          'sup.boxTitle': 'Sedang Disiapkan',
          'sup.boxCaption': 'Jalur dukungan & traktiran masih disiapkan. Tidak perlu akun atau pembayaran apa pun untuk memakai aplikasi Hobby.',
          'footer.home': 'BERANDA'
        }
      };

      let lang = 'en';
      document.querySelectorAll('.lang-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          lang = btn.dataset.lang;
          htmlEl.setAttribute('lang', lang);
          document.querySelectorAll('.lang-btn').forEach(b => b.classList.toggle('active', b.dataset.lang === lang));
          document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (dict[lang][key]) el.textContent = dict[lang][key];
          });
        });
      });

      /* =========================================
         3. WALKING PIXEL DUCK PET + MAIN LOOP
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