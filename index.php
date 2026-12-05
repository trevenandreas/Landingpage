<?php
declare(strict_types=1);

$messagesFile = __DIR__ . '/messages.json';
$formStatus = null;
$formError = null;

function cleanInput(string $value, int $maxLen): string {
    $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', strip_tags(trim($value)));
    if ($cleaned === null) {
        $cleaned = '';
    }
    return function_exists('mb_substr')
        ? mb_substr($cleaned, 0, $maxLen, 'UTF-8')
        : substr($cleaned, 0, $maxLen);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'fetch';
    $honeypot = trim((string)($_POST['website'] ?? ''));

    if ($honeypot !== '') {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true]);
            exit;
        }
        $formStatus = 'ok';
    } else {
        $name    = cleanInput((string)($_POST['name'] ?? ''), 60);
        $contact = cleanInput((string)($_POST['contact'] ?? ''), 100);
        $topic   = cleanInput((string)($_POST['topic'] ?? 'General'), 40);
        $message = cleanInput((string)($_POST['message'] ?? ''), 1000);

        if ($name === '' || $contact === '' || $message === '') {
            $formError = 'Please fill in your name, contact handle, and message.';
            if ($isAjax) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => $formError]);
                exit;
            }
        } else {
            $existing = [];
            if (file_exists($messagesFile)) {
                $raw = @file_get_contents($messagesFile);
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                if (is_array($decoded)) {
                    $existing = $decoded;
                }
            }

            $existing[] = [
                'time'    => gmdate('Y-m-d H:i:s') . ' UTC',
                'name'    => $name,
                'contact' => $contact,
                'topic'   => $topic,
                'message' => $message,
            ];

            @file_put_contents(
                $messagesFile,
                json_encode(array_slice($existing, -200), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => true]);
                exit;
            }
            $formStatus = 'ok';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ONLYVEN // APPS &amp; UTILITIES</title>
  <style>
    :root {
      --bg: #0b0d10;
      --surface: #13171d;
      --surface-hover: #191f27;
      --border: #232a34;
      --text: #eef2f6;
      --muted: #93a0b0;
      --accent-hobby: #38bdf8;
      --accent-work: #34d399;
      --badge-bg: #1c222b;
      --shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
    }

    [data-theme="light"] {
      --bg: #f6f8fa;
      --surface: #ffffff;
      --surface-hover: #f0f4f8;
      --border: #d8e0e8;
      --text: #111827;
      --muted: #526071;
      --accent-hobby: #0284c7;
      --accent-work: #059669;
      --badge-bg: #eef2f6;
      --shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
      background: var(--bg);
      color: var(--text);
      line-height: 1.6;
      padding-bottom: 72px;
      transition: background 0.2s ease, color 0.2s ease;
    }

    a { color: inherit; text-decoration: none; }

    .wrap {
      max-width: 1080px;
      margin: 0 auto;
      padding: 28px 20px;
    }

    header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      padding-bottom: 22px;
      border-bottom: 1px solid var(--border);
    }

    .brand {
      font-size: 1rem;
      font-weight: 700;
      letter-spacing: 0.06em;
    }

    .controls {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .btn-pill {
      background: var(--surface);
      color: var(--text);
      border: 1px solid var(--border);
      padding: 6px 12px;
      border-radius: 6px;
      font-family: inherit;
      font-size: 0.78rem;
      cursor: pointer;
      transition: background 0.15s ease, border-color 0.15s ease;
    }

    .btn-pill:hover {
      background: var(--surface-hover);
      border-color: var(--muted);
    }

    .hero {
      padding: 32px 0 26px;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: flex-end;
      gap: 16px;
    }

    .hero p {
      max-width: 640px;
      color: var(--muted);
      font-size: 0.92rem;
    }

    .social-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 0.82rem;
      padding: 7px 12px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: var(--surface);
    }

    .social-link:hover {
      border-color: var(--text);
    }

    .split-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
      margin-top: 8px;
    }

    @media (max-width: 820px) {
      .split-grid { grid-template-columns: 1fr; }
    }

    .column {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 20px;
      box-shadow: var(--shadow);
    }

    .col-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding-bottom: 14px;
      margin-bottom: 16px;
      border-bottom: 1px solid var(--border);
    }

    .col-title {
      font-size: 0.9rem;
      font-weight: 700;
      letter-spacing: 0.05em;
    }

    .tag {
      font-size: 0.72rem;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 4px;
      background: var(--badge-bg);
    }

    .tag-hobby { color: var(--accent-hobby); }
    .tag-work { color: var(--accent-work); }

    .card-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .card {
      display: block;
      padding: 14px 16px;
      border: 1px solid var(--border);
      border-radius: 8px;
      background: var(--bg);
      transition: transform 0.15s ease, border-color 0.15s ease, background 0.15s ease;
    }

    .card:hover {
      transform: translateY(-2px);
      background: var(--surface-hover);
      border-color: var(--muted);
    }

    .card-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 6px;
    }

    .card-name {
      font-weight: 700;
      font-size: 0.94rem;
    }

    .card-meta {
      font-size: 0.72rem;
      color: var(--muted);
    }

    .card-desc {
      font-size: 0.82rem;
      color: var(--muted);
    }

    .contact-box {
      margin-top: 28px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 22px;
      box-shadow: var(--shadow);
    }

    .contact-box h2 {
      font-size: 0.95rem;
      margin-bottom: 4px;
    }

    .contact-sub {
      font-size: 0.82rem;
      color: var(--muted);
      margin-bottom: 16px;
    }

    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 12px;
      margin-bottom: 12px;
    }

    @media (max-width: 720px) {
      .form-grid { grid-template-columns: 1fr; }
    }

    input, select, textarea {
      width: 100%;
      background: var(--bg);
      color: var(--text);
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 10px 12px;
      font-family: inherit;
      font-size: 0.82rem;
    }

    input:focus, select:focus, textarea:focus {
      outline: none;
      border-color: var(--accent-hobby);
    }

    textarea {
      min-height: 92px;
      resize: vertical;
      margin-bottom: 12px;
    }

    .hp-field {
      position: absolute;
      left: -9999px;
      opacity: 0;
      pointer-events: none;
    }

    .submit-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .btn-submit {
      background: var(--text);
      color: var(--bg);
      border: none;
      border-radius: 6px;
      padding: 10px 18px;
      font-family: inherit;
      font-size: 0.82rem;
      font-weight: 700;
      cursor: pointer;
    }

    .btn-submit:hover { opacity: 0.9; }

    .status-msg {
      font-size: 0.8rem;
      color: var(--accent-work);
    }

    .status-err {
      font-size: 0.8rem;
      color: #f87171;
    }

    /* Walking Duck Pet */
    #duck-stage {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 6px;
      height: 36px;
      pointer-events: none;
      z-index: 50;
      overflow: hidden;
    }

    #duck-pet {
      position: absolute;
      bottom: 0;
      left: 16px;
      width: 34px;
      height: 34px;
      will-change: transform;
    }

    @keyframes waddle {
      0%, 100% { transform: translateY(0px) rotate(0deg); }
      25% { transform: translateY(-2px) rotate(-4deg); }
      75% { transform: translateY(-2px) rotate(4deg); }
    }

    .duck-body {
      animation: waddle 0.45s infinite ease-in-out;
      transform-origin: center bottom;
    }
  </style>
</head>
<body>
  <div class="wrap">
    <header>
      <div class="brand">ONLYVEN // APPS &amp; UTILITIES</div>
      <div class="controls">
        <a class="btn-pill" href="#contact" data-i18n="nav_contact">CONTACT</a>
        <button class="btn-pill" id="langToggle" type="button">ID / EN</button>
        <button class="btn-pill" id="themeToggle" type="button">LIGHT</button>
      </div>
    </header>

    <section class="hero">
      <p data-i18n="hero_desc">
        Free browser utilities and mini-games on one side. Practical commercial web apps for merchants and sellers on the other.
      </p>
      <a class="social-link" href="https://instagram.com/trvn___" target="_blank" rel="noopener noreferrer">
        <span>IG @trvn___</span>
        <span>&#8599;</span>
      </a>
    </section>

    <main class="split-grid">
      <!-- HOBBY SIDE -->
      <section class="column">
        <div class="col-header">
          <span class="col-title" data-i18n="hobby_title">01 // HOBBY</span>
          <span class="tag tag-hobby" data-i18n="hobby_tag">FREE APPS &amp; WEB</span>
        </div>

        <div class="card-list">
          <a class="card" href="/minigame">
            <div class="card-top">
              <span class="card-name">Sawit Sweeper</span>
              <span class="card-meta">/minigame &#8599;</span>
            </div>
            <p class="card-desc" data-i18n="desc_sawit">
              Grid deduction minesweeper mini-game with Seedling, Plantation, and Estate boards plus synced leaderboard.
            </p>
          </a>

          <a class="card" href="/minigame">
            <div class="card-top">
              <span class="card-name">Ballistic Range</span>
              <span class="card-meta">/minigame &#8599;</span>
            </div>
            <p class="card-desc" data-i18n="desc_range">
              Browser target range with 8-round reload mode, Precision mode, and unlimited-ammo LMG Stress Mode.
            </p>
          </a>

          <a class="card" href="https://pup-brown.vercel.app/" target="_blank" rel="noopener noreferrer">
            <div class="card-top">
              <span class="card-name">Pup</span>
              <span class="card-meta">pup-brown.vercel.app &#8599;</span>
            </div>
            <p class="card-desc" data-i18n="desc_pup">
              Social tracking progressive web app with Google sign-in, achievements, direct messaging, and global chat.
            </p>
          </a>

          <a class="card" href="#contact">
            <div class="card-top">
              <span class="card-name">Smash Kuy</span>
              <span class="card-meta" data-i18n="meta_smash">WEB UTILITY</span>
            </div>
            <p class="card-desc" data-i18n="desc_smash">
              Badminton match scorekeeper, balanced multi-court team picker, and beginner racket spec guide (3U/4U, balance, tension).
            </p>
          </a>
        </div>
      </section>

      <!-- WORK SIDE -->
      <section class="column">
        <div class="col-header">
          <span class="col-title" data-i18n="work_title">02 // WORK</span>
          <span class="tag tag-work" data-i18n="work_tag">PAID COMMERCIAL APPS</span>
        </div>

        <div class="card-list">
          <a class="card" href="https://stockgw.vercel.app/" target="_blank" rel="noopener noreferrer">
            <div class="card-top">
              <span class="card-name">StockGW</span>
              <span class="card-meta">stockgw.vercel.app &#8599;</span>
            </div>
            <p class="card-desc" data-i18n="desc_stockgw">
              Cloud-synced inventory, stock opname, and POS app with F&amp;B and Regular modes, expiration tracking, recipe auto-deduction, barcode/QR, and offline sync.
            </p>
          </a>

          <a class="card" href="https://resigw.vercel.app/" target="_blank" rel="noopener noreferrer">
            <div class="card-top">
              <span class="card-name">ResiGW</span>
              <span class="card-meta">resigw.vercel.app &#8599;</span>
            </div>
            <p class="card-desc" data-i18n="desc_resigw">
              Packing and return unboxing video recorder for e-commerce sellers via barcode scanning, gesture stop triggers, offline queue, and Google Drive upload.
            </p>
          </a>

          <a class="card" href="#contact">
            <div class="card-top">
              <span class="card-name" data-i18n="custom_name">Custom Web App / Utility</span>
              <span class="card-meta" data-i18n="custom_meta">INQUIRE &#8595;</span>
            </div>
            <p class="card-desc" data-i18n="desc_custom">
              Need a lightweight POS, stock tracker, or internal browser tool tailored to your workflow? Send a direct inquiry below.
            </p>
          </a>
        </div>
      </section>
    </main>

    <section class="contact-box" id="contact">
      <h2 data-i18n="contact_title">DIRECT MESSAGE &amp; INQUIRY</h2>
      <p class="contact-sub" data-i18n="contact_sub">
        Questions about StockGW, ResiGW, custom tools, or bug reports—drop a note here or DM @trvn___.
      </p>

      <form id="contactForm" method="POST" action="#contact">
        <input class="hp-field" type="text" name="website" tabindex="-1" autocomplete="off">
        <div class="form-grid">
          <input type="text" name="name" maxlength="60" required placeholder="Your name" data-i18n-ph="ph_name">
          <input type="text" name="contact" maxlength="100" required placeholder="Instagram / WhatsApp / Email" data-i18n-ph="ph_contact">
          <select name="topic">
            <option value="StockGW / ResiGW">StockGW / ResiGW</option>
            <option value="Custom Web App">Custom Web App</option>
            <option value="Hobby / Feedback">Hobby / Feedback</option>
          </select>
        </div>
        <textarea name="message" maxlength="1000" required placeholder="Write your message..." data-i18n-ph="ph_msg"></textarea>
        <div class="submit-row">
          <button class="btn-submit" type="submit" data-i18n="btn_send">SEND MESSAGE</button>
          <span id="formFeedback" class="<?= $formError ? 'status-err' : 'status-msg' ?>">
            <?php if ($formStatus === 'ok'): ?>
              Message received.
            <?php elseif ($formError): ?>
              <?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
          </span>
        </div>
      </form>
    </section>
  </div>

  <!-- Walking Duck Pet -->
  <div id="duck-stage" aria-hidden="true">
    <div id="duck-pet">
      <svg class="duck-body" viewBox="0 0 32 32" width="34" height="34" fill="none">
        <!-- Body -->
        <rect x="7" y="15" width="16" height="9" rx="4" fill="#FACC15"/>
        <!-- Wing -->
        <rect x="10" y="17" width="8" height="4" rx="2" fill="#EAB308"/>
        <!-- Head -->
        <rect x="16" y="7" width="9" height="9" rx="4" fill="#FACC15"/>
        <!-- Beak -->
        <rect x="24" y="11" width="6" height="3" rx="1.5" fill="#F97316"/>
        <!-- Eye -->
        <circle cx="21.5" cy="10.5" r="1.3" fill="#0F172A"/>
        <!-- Feet -->
        <rect x="11" y="24" width="3" height="4" rx="1" fill="#F97316"/>
        <rect x="17" y="24" width="3" height="4" rx="1" fill="#F97316"/>
      </svg>
    </div>
  </div>

  <script>
    (function () {
      const dict = {
        en: {
          nav_contact: "CONTACT",
          hero_desc: "Free browser utilities and mini-games on one side. Practical commercial web apps for merchants and sellers on the other.",
          hobby_title: "01 // HOBBY",
          hobby_tag: "FREE APPS & WEB",
          work_title: "02 // WORK",
          work_tag: "PAID COMMERCIAL APPS",
          desc_sawit: "Grid deduction minesweeper mini-game with Seedling, Plantation, and Estate boards plus synced leaderboard.",
          desc_range: "Browser target range with 8-round reload mode, Precision mode, and unlimited-ammo LMG Stress Mode.",
          desc_pup: "Social tracking progressive web app with Google sign-in, achievements, direct messaging, and global chat.",
          meta_smash: "WEB UTILITY",
          desc_smash: "Badminton match scorekeeper, balanced multi-court team picker, and beginner racket spec guide (3U/4U, balance, tension).",
          desc_stockgw: "Cloud-synced inventory, stock opname, and POS app with F&B and Regular modes, expiration tracking, recipe auto-deduction, barcode/QR, and offline sync.",
          desc_resigw: "Packing and return unboxing video recorder for e-commerce sellers via barcode scanning, gesture stop triggers, offline queue, and Google Drive upload.",
          custom_name: "Custom Web App / Utility",
          custom_meta: "INQUIRE ↓",
          desc_custom: "Need a lightweight POS, stock tracker, or internal browser tool tailored to your workflow? Send a direct inquiry below.",
          contact_title: "DIRECT MESSAGE & INQUIRY",
          contact_sub: "Questions about StockGW, ResiGW, custom tools, or bug reports—drop a note here or DM @trvn___.",
          ph_name: "Your name",
          ph_contact: "Instagram / WhatsApp / Email",
          ph_msg: "Write your message...",
          btn_send: "SEND MESSAGE",
          sent_ok: "Message received.",
          sent_err: "Failed to send. Please try again."
        },
        id: {
          nav_contact: "KONTAK",
          hero_desc: "Utilitas browser dan mini-game gratis di satu sisi. Aplikasi web komersial praktis untuk merchant dan seller di sisi lainnya.",
          hobby_title: "01 // HOBBY",
          hobby_tag: "APLIKASI & WEB GRATIS",
          work_title: "02 // WORK",
          work_tag: "APLIKASI KOMERSIAL BERBAYAR",
          desc_sawit: "Mini-game minesweeper dengan mode Seedling, Plantation, dan Estate serta papan skor tersinkronisasi.",
          desc_range: "Game tembak target browser dengan mode 8 peluru, Precision, dan LMG Stress Mode peluru tak terbatas.",
          desc_pup: "Aplikasi web progresif pelacakan sosial dengan login Google, achievement, pesan langsung, dan global chat.",
          meta_smash: "UTILITAS WEB",
          desc_smash: "Pencatat skor badminton, pembagi tim multi-lapangan otomatis, dan panduan spek raket pemula (3U/4U, balance, tarikan senar).",
          desc_stockgw: "Aplikasi stok opname, inventaris cloud, dan POS dengan mode F&B & Regular, tanggal kedaluwarsa, potong resep otomatis, barcode/QR, dan mode offline.",
          desc_resigw: "Perekam video packing dan unboxing retur untuk seller e-commerce dengan scan resi, gesture stop, antrean offline, dan upload Google Drive.",
          custom_name: "Pembuatan Web App / Utilitas",
          custom_meta: "TANYA ↓",
          desc_custom: "Butuh POS ringan, pencatat stok, atau alat browser khusus untuk operasional Anda? Kirim pesan di bawah.",
          contact_title: "PESAN LANGSUNG & PERTANYAAN",
          contact_sub: "Pertanyaan seputar StockGW, ResiGW, pembuatan web, atau laporan bug—tulis di sini atau DM @trvn___.",
          ph_name: "Nama Anda",
          ph_contact: "Instagram / WhatsApp / Email",
          ph_msg: "Tulis pesan Anda...",
          btn_send: "KIRIM PESAN",
          sent_ok: "Pesan terkirim.",
          sent_err: "Gagal mengirim. Silakan coba lagi."
        }
      };

      let lang = localStorage.getItem("onlyven_lang") || "en";
      let theme = localStorage.getItem("onlyven_theme") || "dark";

      const themeBtn = document.getElementById("themeToggle");
      const langBtn = document.getElementById("langToggle");

      function applyTheme(t) {
        document.documentElement.setAttribute("data-theme", t);
        themeBtn.textContent = t === "dark" ? "LIGHT" : "DARK";
        localStorage.setItem("onlyven_theme", t);
      }

      function applyLang(l) {
        const copy = dict[l] || dict.en;
        document.querySelectorAll("[data-i18n]").forEach((el) => {
          const key = el.getAttribute("data-i18n");
          if (copy[key]) el.textContent = copy[key];
        });
        document.querySelectorAll("[data-i18n-ph]").forEach((el) => {
          const key = el.getAttribute("data-i18n-ph");
          if (copy[key]) el.setAttribute("placeholder", copy[key]);
        });
        langBtn.textContent = l === "en" ? "BAHASA ID" : "ENGLISH";
        localStorage.setItem("onlyven_lang", l);
      }

      themeBtn.addEventListener("click", () => {
        theme = theme === "dark" ? "light" : "dark";
        applyTheme(theme);
      });

      langBtn.addEventListener("click", () => {
        lang = lang === "en" ? "id" : "en";
        applyLang(lang);
      });

      applyTheme(theme);
      applyLang(lang);

      // Async contact submit
      const form = document.getElementById("contactForm");
      const feedback = document.getElementById("formFeedback");

      form.addEventListener("submit", async (e) => {
        e.preventDefault();
        feedback.textContent = "...";
        feedback.className = "status-msg";
        try {
          const res = await fetch(window.location.pathname, {
            method: "POST",
            headers: { "X-Requested-With": "fetch" },
            body: new FormData(form)
          });
          const data = await res.json();
          if (res.ok && data.ok) {
            form.reset();
            feedback.textContent = (dict[lang] || dict.en).sent_ok;
            feedback.className = "status-msg";
          } else {
            feedback.textContent = data.error || (dict[lang] || dict.en).sent_err;
            feedback.className = "status-err";
          }
        } catch (_) {
          feedback.textContent = (dict[lang] || dict.en).sent_err;
          feedback.className = "status-err";
        }
      });

      // Walking duck pet bounded inside viewport
      const duck = document.getElementById("duck-pet");
      let x = 20;
      let dir = 1;
      const speed = 0.75;

      function walkDuck() {
        const maxX = Math.max(20, window.innerWidth - 48);
        x += speed * dir;
        if (x >= maxX) {
          x = maxX;
          dir = -1;
        } else if (x <= 12) {
          x = 12;
          dir = 1;
        }
        duck.style.transform = `translateX(${x}px) scaleX(${dir})`;
        requestAnimationFrame(walkDuck);
      }
      requestAnimationFrame(walkDuck);
    })();
  </script>
</body>
</html>