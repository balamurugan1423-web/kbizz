<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>KBizz — Smart Business, Simple Software</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

  <style>
    :root {
      --brand:       #d4860a;
      --brand-dark:  #a8670a;
      --brand-light: #fff8ee;
      --brand-mid:   #fdeecf;
      --ink:         #1a1612;
      --ink2:        #3d3628;
      --muted:       #8a7f6e;
      --border:      #e8e0d0;
      --bg:          #fdfaf5;
      --white:       #ffffff;
      --radius:      16px;
      --shadow:      0 4px 32px rgba(26,22,18,0.08);
      --shadow-lg:   0 16px 64px rgba(26,22,18,0.12);
      --font-head:   'Playfair Display', Georgia, serif;
      --font-body:   'Plus Jakarta Sans', sans-serif;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }

    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--ink);
      overflow-x: hidden;
      line-height: 1.7;
    }

    /* ─── NAVBAR ─── */
    .navbar {
      background: rgba(253,250,245,0.92) !important;
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
      padding: 14px 0;
      position: sticky;
      top: 0;
      z-index: 1000;
      transition: box-shadow 0.3s;
    }

    .navbar.scrolled { box-shadow: var(--shadow); }

    .nav-logo {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
    }

    .nav-logo-icon {
      width: 40px; height: 40px;
      background: var(--brand);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 18px;
      box-shadow: 0 4px 12px rgba(212,134,10,0.3);
    }

    .nav-logo-text {
      font-family: var(--font-head);
      font-size: 24px;
      font-weight: 800;
      color: var(--ink);
    }

    .nav-logo-text span { color: var(--brand); }

    .navbar-nav .nav-link {
      font-size: 14px;
      font-weight: 500;
      color: var(--ink2) !important;
      padding: 6px 14px !important;
      border-radius: 8px;
      transition: background 0.2s, color 0.2s;
    }

    .navbar-nav .nav-link:hover {
      background: var(--brand-light);
      color: var(--brand) !important;
    }

    .btn-nav-cta {
      background: var(--brand);
      color: #fff !important;
      border-radius: 8px;
      padding: 8px 20px !important;
      font-weight: 600 !important;
      font-size: 14px !important;
      box-shadow: 0 4px 12px rgba(212,134,10,0.25);
      transition: background 0.2s, transform 0.2s, box-shadow 0.2s !important;
    }

    .btn-nav-cta:hover {
      background: var(--brand-dark) !important;
      transform: translateY(-1px);
      box-shadow: 0 8px 20px rgba(212,134,10,0.3) !important;
    }

    /* ─── HERO ─── */
    .hero {
      padding: 100px 0 80px;
      position: relative;
      overflow: hidden;
    }

    /* Geometric background pattern */
    .hero::before {
      content: '';
      position: absolute;
      inset: 0;
      background-image:
        radial-gradient(circle at 20% 50%, rgba(212,134,10,0.06) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(212,134,10,0.04) 0%, transparent 40%);
      pointer-events: none;
    }

    .hero-dot-grid {
      position: absolute;
      inset: 0;
      background-image: radial-gradient(circle, rgba(212,134,10,0.15) 1px, transparent 1px);
      background-size: 32px 32px;
      opacity: 0.4;
      pointer-events: none;
    }

    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: var(--brand-mid);
      border: 1px solid rgba(212,134,10,0.25);
      border-radius: 100px;
      padding: 6px 16px;
      font-size: 13px;
      font-weight: 600;
      color: var(--brand-dark);
      margin-bottom: 24px;
      animation: fadeUp 0.6s ease both;
    }

    .hero-badge .dot {
      width: 7px; height: 7px;
      border-radius: 50%;
      background: var(--brand);
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50%       { opacity: 0.5; transform: scale(1.4); }
    }

    .hero h1 {
      font-family: var(--font-head);
      font-size: clamp(38px, 6vw, 68px);
      font-weight: 900;
      line-height: 1.1;
      color: var(--ink);
      margin-bottom: 24px;
      animation: fadeUp 0.6s 0.1s ease both;
    }

    .hero h1 .highlight {
      color: var(--brand);
      position: relative;
      display: inline-block;
    }

    .hero h1 .highlight::after {
      content: '';
      position: absolute;
      bottom: 4px; left: 0; right: 0;
      height: 6px;
      background: rgba(212,134,10,0.2);
      border-radius: 3px;
      z-index: -1;
    }

    .hero-desc {
      font-size: 17px;
      color: var(--muted);
      max-width: 520px;
      margin-bottom: 36px;
      font-weight: 400;
      animation: fadeUp 0.6s 0.2s ease both;
    }

    .hero-cta-row {
      display: flex;
      gap: 14px;
      flex-wrap: wrap;
      animation: fadeUp 0.6s 0.3s ease both;
    }

    .btn-primary-cta {
      background: var(--brand);
      color: #fff;
      border: none;
      border-radius: 12px;
      padding: 14px 32px;
      font-family: var(--font-body);
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 8px 24px rgba(212,134,10,0.3);
      transition: all 0.2s;
    }

    .btn-primary-cta:hover {
      background: var(--brand-dark);
      transform: translateY(-2px);
      box-shadow: 0 12px 32px rgba(212,134,10,0.4);
      color: #fff;
    }

    .btn-outline-cta {
      background: transparent;
      color: var(--ink);
      border: 1.5px solid var(--border);
      border-radius: 12px;
      padding: 14px 28px;
      font-family: var(--font-body);
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s;
    }

    .btn-outline-cta:hover {
      border-color: var(--brand);
      color: var(--brand);
      background: var(--brand-light);
    }

    .hero-trust {
      margin-top: 48px;
      display: flex;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      animation: fadeUp 0.6s 0.4s ease both;
    }

    .trust-avatars {
      display: flex;
    }

    .trust-avatars span {
      width: 34px; height: 34px;
      border-radius: 50%;
      border: 2px solid #fff;
      background: var(--brand-mid);
      display: flex; align-items: center; justify-content: center;
      font-size: 14px;
      margin-left: -8px;
      color: var(--brand-dark);
      font-weight: 700;
    }

    .trust-avatars span:first-child { margin-left: 0; }

    .trust-text { font-size: 13px; color: var(--muted); }
    .trust-text strong { color: var(--ink); }

    /* Hero visual card */
    .hero-visual {
      position: relative;
      animation: fadeUp 0.7s 0.2s ease both;
    }

    .dashboard-mockup {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 20px;
      box-shadow: var(--shadow-lg);
      position: relative;
    }

    .mockup-bar {
      display: flex;
      align-items: center;
      gap: 6px;
      margin-bottom: 16px;
    }

    .mockup-dot {
      width: 10px; height: 10px;
      border-radius: 50%;
    }

    .mockup-dot:nth-child(1) { background: #ff5f57; }
    .mockup-dot:nth-child(2) { background: #febc2e; }
    .mockup-dot:nth-child(3) { background: #28c840; }

    .mockup-title {
      margin-left: 8px;
      font-size: 12px;
      color: var(--muted);
      font-weight: 500;
    }

    .mockup-stats {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 14px;
    }

    .stat-card {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 12px 14px;
    }

    .stat-label { font-size: 11px; color: var(--muted); font-weight: 500; }
    .stat-val   { font-size: 20px; font-weight: 700; color: var(--ink); font-family: var(--font-head); }
    .stat-up    { font-size: 11px; color: #2ecc71; font-weight: 600; }

    .mockup-chart {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 14px;
      margin-bottom: 14px;
    }

    .chart-label { font-size: 11px; color: var(--muted); margin-bottom: 10px; font-weight: 500; }

    .chart-bars {
      display: flex;
      align-items: flex-end;
      gap: 6px;
      height: 60px;
    }

    .bar {
      flex: 1;
      border-radius: 5px 5px 0 0;
      background: var(--brand-mid);
      transition: height 0.5s ease;
    }

    .bar.active { background: var(--brand); }

    .mockup-list { display: flex; flex-direction: column; gap: 8px; }

    .list-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 9px 12px;
    }

    .list-name { font-size: 12px; font-weight: 600; color: var(--ink2); }
    .list-sub  { font-size: 11px; color: var(--muted); }

    .badge-paid {
      background: rgba(46,204,113,0.12);
      color: #1a9e52;
      border-radius: 6px;
      padding: 3px 9px;
      font-size: 11px;
      font-weight: 600;
    }

    .badge-due {
      background: rgba(212,134,10,0.12);
      color: var(--brand-dark);
      border-radius: 6px;
      padding: 3px 9px;
      font-size: 11px;
      font-weight: 600;
    }

    /* Float decorations */
    .float-chip {
      position: absolute;
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 10px 14px;
      box-shadow: var(--shadow);
      font-size: 12px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
      animation: float 3s ease-in-out infinite alternate;
      white-space: nowrap;
    }

    .float-chip.chip1 { top: -18px; right: -20px; animation-delay: 0s; }
    .float-chip.chip2 { bottom: 30px; left: -24px; animation-delay: 1s; }

    @keyframes float {
      from { transform: translateY(0); }
      to   { transform: translateY(-8px); }
    }

    /* ─── SECTION COMMONS ─── */
    section { padding: 90px 0; }

    .section-eyebrow {
      display: inline-block;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--brand);
      background: var(--brand-light);
      border: 1px solid rgba(212,134,10,0.2);
      border-radius: 100px;
      padding: 4px 14px;
      margin-bottom: 14px;
    }

    .section-title {
      font-family: var(--font-head);
      font-size: clamp(28px, 4vw, 44px);
      font-weight: 800;
      line-height: 1.2;
      color: var(--ink);
      margin-bottom: 16px;
    }

    .section-sub {
      font-size: 16px;
      color: var(--muted);
      max-width: 540px;
      margin: 0 auto 56px;
    }

    /* ─── BUSINESS TYPES TICKER ─── */
    .ticker-section {
      background: var(--brand);
      padding: 18px 0;
      overflow: hidden;
    }

    .ticker-track {
      display: flex;
      gap: 48px;
      animation: ticker 20s linear infinite;
      width: max-content;
    }

    .ticker-item {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 14px;
      font-weight: 600;
      color: rgba(255,255,255,0.9);
      white-space: nowrap;
    }

    .ticker-item i { font-size: 18px; color: rgba(255,255,255,0.7); }

    .ticker-dot {
      width: 5px; height: 5px;
      border-radius: 50%;
      background: rgba(255,255,255,0.4);
    }

    @keyframes ticker {
      from { transform: translateX(0); }
      to   { transform: translateX(-50%); }
    }

    /* ─── FEATURES ─── */
    #features { background: var(--white); }

    .feature-card {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 28px;
      height: 100%;
      transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
      position: relative;
      overflow: hidden;
    }

    .feature-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: var(--brand);
      transform: scaleX(0);
      transform-origin: left;
      transition: transform 0.3s;
      border-radius: 3px 3px 0 0;
    }

    .feature-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
      border-color: rgba(212,134,10,0.2);
    }

    .feature-card:hover::before { transform: scaleX(1); }

    .feat-icon-wrap {
      width: 52px; height: 52px;
      border-radius: 14px;
      background: var(--brand-mid);
      display: flex; align-items: center; justify-content: center;
      font-size: 24px;
      color: var(--brand);
      margin-bottom: 18px;
    }

    .feat-title {
      font-size: 16px;
      font-weight: 700;
      color: var(--ink);
      margin-bottom: 8px;
    }

    .feat-desc {
      font-size: 13.5px;
      color: var(--muted);
      line-height: 1.65;
    }

    /* ─── HOW IT WORKS ─── */
    #how { background: var(--bg); }

    .step-item {
      display: flex;
      gap: 20px;
      align-items: flex-start;
      margin-bottom: 40px;
      opacity: 0;
      transform: translateX(-20px);
      transition: opacity 0.5s, transform 0.5s;
    }

    .step-item.visible { opacity: 1; transform: none; }

    .step-num {
      width: 48px; height: 48px;
      border-radius: 14px;
      background: var(--brand);
      color: #fff;
      font-family: var(--font-head);
      font-size: 20px;
      font-weight: 800;
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
      box-shadow: 0 6px 16px rgba(212,134,10,0.25);
    }

    .step-content h4 {
      font-size: 17px;
      font-weight: 700;
      color: var(--ink);
      margin-bottom: 6px;
    }

    .step-content p {
      font-size: 14px;
      color: var(--muted);
    }

    .how-visual {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 28px;
      box-shadow: var(--shadow);
    }

    /* ─── PRICING ─── */
    #pricing { background: var(--white); }

    .pricing-card {
      background: var(--bg);
      border: 1.5px solid var(--border);
      border-radius: 20px;
      padding: 32px 28px;
      height: 100%;
      position: relative;
      transition: transform 0.2s, box-shadow 0.2s;
    }

    .pricing-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
    }

    .pricing-card.featured {
      background: var(--ink);
      border-color: var(--brand);
      color: #fff;
    }

    .pricing-card.featured .pricing-desc,
    .pricing-card.featured .plan-feature { color: rgba(255,255,255,0.6); }
    .pricing-card.featured .plan-feature i { color: rgba(212,134,10,0.8); }
    .pricing-card.featured .plan-name     { color: rgba(255,255,255,0.7); }
    .pricing-card.featured .plan-price    { color: #fff; }
    .pricing-card.featured .divider-line  { border-color: rgba(255,255,255,0.1); }

    .popular-badge {
      position: absolute;
      top: -14px;
      left: 50%;
      transform: translateX(-50%);
      background: var(--brand);
      color: #fff;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.05em;
      text-transform: uppercase;
      border-radius: 100px;
      padding: 4px 16px;
      white-space: nowrap;
    }

    .plan-name {
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 8px;
    }

    .plan-price {
      font-family: var(--font-head);
      font-size: 42px;
      font-weight: 800;
      color: var(--ink);
      line-height: 1;
    }

    .plan-price sup { font-size: 20px; vertical-align: super; }
    .plan-price span { font-size: 14px; font-weight: 400; color: var(--muted); }
    .pricing-desc { font-size: 13px; color: var(--muted); margin: 10px 0 20px; }

    .divider-line { border: none; border-top: 1px solid var(--border); margin: 20px 0; }

    .plan-feature {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 13.5px;
      color: var(--ink2);
      margin-bottom: 10px;
    }

    .plan-feature i { color: var(--brand); font-size: 16px; }
    .plan-feature.dim { color: var(--muted); text-decoration: line-through; }
    .plan-feature.dim i { color: var(--border); }

    .btn-plan {
      width: 100%;
      padding: 12px;
      border-radius: 10px;
      font-family: var(--font-body);
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: block;
      text-align: center;
      margin-top: 24px;
      transition: all 0.2s;
      border: none;
    }

    .btn-plan-outline {
      background: transparent;
      border: 1.5px solid var(--border) !important;
      color: var(--ink);
    }

    .btn-plan-outline:hover { border-color: var(--brand) !important; color: var(--brand); background: var(--brand-light); }

    .btn-plan-brand {
      background: var(--brand);
      color: #fff;
      box-shadow: 0 6px 20px rgba(212,134,10,0.3);
    }

    .btn-plan-brand:hover { background: var(--brand-dark); transform: translateY(-1px); color: #fff; }

    /* ─── TESTIMONIALS ─── */
    #testimonials { background: var(--bg); }

    .testi-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 28px;
      height: 100%;
      transition: box-shadow 0.2s;
    }

    .testi-card:hover { box-shadow: var(--shadow-lg); }

    .testi-stars { color: var(--brand); font-size: 14px; margin-bottom: 14px; }

    .testi-text {
      font-size: 14.5px;
      color: var(--ink2);
      line-height: 1.7;
      margin-bottom: 20px;
      font-style: italic;
    }

    .testi-author {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .testi-avatar {
      width: 42px; height: 42px;
      border-radius: 50%;
      background: var(--brand-mid);
      display: flex; align-items: center; justify-content: center;
      font-size: 16px;
      font-weight: 800;
      color: var(--brand-dark);
      font-family: var(--font-head);
      flex-shrink: 0;
    }

    .testi-name  { font-size: 14px; font-weight: 700; color: var(--ink); }
    .testi-biz   { font-size: 12px; color: var(--muted); }

    /* ─── FAQ ─── */
    #faq { background: var(--white); }

    .faq-item {
      border: 1px solid var(--border);
      border-radius: 12px;
      margin-bottom: 10px;
      overflow: hidden;
      transition: border-color 0.2s;
    }

    .faq-item.open { border-color: rgba(212,134,10,0.3); }

    .faq-q {
      padding: 18px 22px;
      font-size: 15px;
      font-weight: 600;
      color: var(--ink);
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      user-select: none;
    }

    .faq-q:hover { background: var(--brand-light); }
    .faq-item.open .faq-q { background: var(--brand-light); color: var(--brand-dark); }

    .faq-icon {
      width: 28px; height: 28px;
      border-radius: 8px;
      background: var(--border);
      display: flex; align-items: center; justify-content: center;
      font-size: 16px;
      flex-shrink: 0;
      transition: background 0.2s, transform 0.3s;
    }

    .faq-item.open .faq-icon {
      background: var(--brand);
      color: #fff;
      transform: rotate(45deg);
    }

    .faq-a {
      display: none;
      padding: 0 22px 18px;
      font-size: 14px;
      color: var(--muted);
      line-height: 1.7;
    }

    .faq-item.open .faq-a { display: block; }

    /* ─── CTA BANNER ─── */
    .cta-banner {
      background: var(--ink);
      padding: 90px 0;
      position: relative;
      overflow: hidden;
    }

    .cta-banner::before {
      content: '';
      position: absolute;
      inset: 0;
      background-image: radial-gradient(circle at 30% 50%, rgba(212,134,10,0.15) 0%, transparent 50%),
                        radial-gradient(circle at 80% 30%, rgba(212,134,10,0.08) 0%, transparent 40%);
    }

    .cta-banner h2 {
      font-family: var(--font-head);
      font-size: clamp(30px, 4vw, 50px);
      font-weight: 900;
      color: #fff;
      margin-bottom: 16px;
    }

    .cta-banner p {
      font-size: 16px;
      color: rgba(255,255,255,0.6);
      margin-bottom: 36px;
    }

    /* ─── FOOTER ─── */
    footer {
      background: var(--ink);
      border-top: 1px solid rgba(255,255,255,0.06);
      padding: 60px 0 30px;
    }

    .footer-logo-text {
      font-family: var(--font-head);
      font-size: 26px;
      font-weight: 800;
      color: #fff;
    }

    .footer-logo-text span { color: var(--brand); }
    .footer-tagline { font-size: 13px; color: rgba(255,255,255,0.4); margin-top: 4px; }

    .footer-heading {
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: rgba(255,255,255,0.4);
      margin-bottom: 16px;
    }

    .footer-links { list-style: none; }

    .footer-links li { margin-bottom: 10px; }

    .footer-links a {
      text-decoration: none;
      font-size: 14px;
      color: rgba(255,255,255,0.55);
      transition: color 0.2s;
    }

    .footer-links a:hover { color: var(--brand); }

    .footer-bottom {
      border-top: 1px solid rgba(255,255,255,0.07);
      margin-top: 48px;
      padding-top: 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
      font-size: 13px;
      color: rgba(255,255,255,0.3);
    }

    .social-links { display: flex; gap: 10px; }

    .social-btn {
      width: 36px; height: 36px;
      border-radius: 9px;
      background: rgba(255,255,255,0.06);
      border: 1px solid rgba(255,255,255,0.08);
      display: flex; align-items: center; justify-content: center;
      color: rgba(255,255,255,0.5);
      font-size: 15px;
      text-decoration: none;
      transition: background 0.2s, color 0.2s;
    }

    .social-btn:hover { background: var(--brand); color: #fff; border-color: var(--brand); }

    /* ─── STATS BAR ─── */
    .stats-bar {
      background: var(--white);
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
      padding: 40px 0;
    }

    .stat-item { text-align: center; }
    .stat-number {
      font-family: var(--font-head);
      font-size: 36px;
      font-weight: 800;
      color: var(--brand);
      display: block;
    }
    .stat-desc { font-size: 13px; color: var(--muted); }

    /* ─── ANIMATIONS ─── */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(24px); }
      to   { opacity: 1; transform: none; }
    }

    .reveal {
      opacity: 0;
      transform: translateY(24px);
      transition: opacity 0.6s ease, transform 0.6s ease;
    }

    .reveal.visible { opacity: 1; transform: none; }

    /* ─── RESPONSIVE ─── */
    @media (max-width: 991px) {
      .hero { padding: 60px 0 40px; }
      .hero-visual { margin-top: 48px; }
      .float-chip.chip1, .float-chip.chip2 { display: none; }
    }

    @media (max-width: 576px) {
      .hero-cta-row { flex-direction: column; }
      .btn-primary-cta, .btn-outline-cta { width: 100%; justify-content: center; }
    }
  </style>
</head>
<body>

<!-- ═══════════════════════════════════════
     NAVBAR
═══════════════════════════════════════ -->
<nav class="navbar navbar-expand-lg" id="mainNav">
  <div class="container">
    <a class="nav-logo" href="#">
      <div class="nav-logo-icon"><i class="bi bi-briefcase-fill"></i></div>
      <span class="nav-logo-text">K<span>Bizz</span></span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <i class="bi bi-list" style="font-size:24px;color:var(--ink)"></i>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav mx-auto gap-1">
        <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
        <li class="nav-item"><a class="nav-link" href="#how">How it works</a></li>
        <li class="nav-item"><a class="nav-link" href="#pricing">Pricing</a></li>
        <li class="nav-item"><a class="nav-link" href="#testimonials">Reviews</a></li>
        <li class="nav-item"><a class="nav-link" href="#faq">FAQ</a></li>
      </ul>
      <div class="d-flex gap-2 mt-2 mt-lg-0">
        <a href="/login" class="nav-link" style="font-size:14px;font-weight:600;color:var(--ink2);padding:8px 16px">Login</a>
        <a href="{{ route('register') }}" class="nav-link btn-nav-cta">Start Free Trial</a>
      </div>
    </div>
  </div>
</nav>

<!-- ═══════════════════════════════════════
     HERO
═══════════════════════════════════════ -->
<section class="hero">
  <div class="hero-dot-grid"></div>
  <div class="container">
    <div class="row align-items-center gy-5">

      <div class="col-lg-6">
        <div class="hero-badge">
          <span class="dot"></span>
          Tamil Nadu's #1 Business Software
        </div>

        <h1>
          Manage your<br/>
          <span class="highlight">business</span> the<br/>
          smart way
        </h1>

        <p class="hero-desc">
          Gold loans, invoices, stock, chit funds — எல்லாமே ஒரே app-ல்.
          Designed for Tamil Nadu's small businesses.
        </p>

        <div class="hero-cta-row">
          <a href="{{ route('register') }}" class="btn-primary-cta">
            <i class="bi bi-rocket-takeoff-fill"></i>
            Start Free Trial
          </a>
          <a href="#how" class="btn-outline-cta">
            <i class="bi bi-play-circle"></i>
            See how it works
          </a>
        </div>

        <div class="hero-trust">
          <div class="trust-avatars">
            <span>ம</span><span>வ</span><span>க</span><span>ர</span><span>+</span>
          </div>
          <div class="trust-text">
            <strong>500+ businesses</strong> trust KBizz across Tamil Nadu
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="hero-visual">
          <!-- Floating chips -->
          <div class="float-chip chip1">
            <i class="bi bi-check-circle-fill" style="color:#2ecc71"></i>
            Invoice sent ✓
          </div>
          <div class="float-chip chip2">
            <i class="bi bi-bell-fill" style="color:var(--brand)"></i>
            3 low stock alerts
          </div>

          <!-- Dashboard mockup -->
          <div class="dashboard-mockup">
            <div class="mockup-bar">
              <div class="mockup-dot"></div>
              <div class="mockup-dot"></div>
              <div class="mockup-dot"></div>
              <span class="mockup-title">KBizz Dashboard — Sri Murugan Stores</span>
            </div>

            <div class="mockup-stats">
              <div class="stat-card">
                <div class="stat-label">Today's Sales</div>
                <div class="stat-val">₹18,450</div>
                <div class="stat-up">↑ 12% vs yesterday</div>
              </div>
              <div class="stat-card">
                <div class="stat-label">Pending Dues</div>
                <div class="stat-val">₹6,200</div>
                <div style="font-size:11px;color:var(--brand);font-weight:600">3 invoices</div>
              </div>
            </div>

            <div class="mockup-chart">
              <div class="chart-label">Weekly Revenue</div>
              <div class="chart-bars">
                <div class="bar" style="height:40%"></div>
                <div class="bar" style="height:65%"></div>
                <div class="bar" style="height:50%"></div>
                <div class="bar" style="height:80%"></div>
                <div class="bar" style="height:60%"></div>
                <div class="bar active" style="height:100%"></div>
                <div class="bar" style="height:70%"></div>
              </div>
            </div>

            <div class="mockup-list">
              <div class="list-row">
                <div>
                  <div class="list-name">Rajan Medical Store</div>
                  <div class="list-sub">Invoice #INV-0241</div>
                </div>
                <span class="badge-paid">Paid</span>
              </div>
              <div class="list-row">
                <div>
                  <div class="list-name">Meenakshi Textiles</div>
                  <div class="list-sub">Invoice #INV-0242</div>
                </div>
                <span class="badge-due">Due ₹3,200</span>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════
     BUSINESS TYPE TICKER
═══════════════════════════════════════ -->
<div class="ticker-section">
  <div class="ticker-track">
    <!-- duplicated for seamless loop -->
    <div class="ticker-item"><i class="bi bi-gem"></i> Gold Loan Shops</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-bag-fill"></i> Textile Shops</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-capsule"></i> Medical Shops</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-cup-hot-fill"></i> Restaurants</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-basket3-fill"></i> Grocery Stores</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-people-fill"></i> Chit Funds</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-gear-fill"></i> Auto Spare Parts</div>
    <div class="ticker-dot"></div>

    <!-- Duplicate -->
    <div class="ticker-item"><i class="bi bi-gem"></i> Gold Loan Shops</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-bag-fill"></i> Textile Shops</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-capsule"></i> Medical Shops</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-cup-hot-fill"></i> Restaurants</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-basket3-fill"></i> Grocery Stores</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-people-fill"></i> Chit Funds</div>
    <div class="ticker-dot"></div>
    <div class="ticker-item"><i class="bi bi-gear-fill"></i> Auto Spare Parts</div>
    <div class="ticker-dot"></div>
  </div>
</div>

<!-- ═══════════════════════════════════════
     STATS BAR
═══════════════════════════════════════ -->
<div class="stats-bar reveal">
  <div class="container">
    <div class="row gy-4 text-center">
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <span class="stat-number">500+</span>
          <span class="stat-desc">Businesses registered</span>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <span class="stat-number">₹2Cr+</span>
          <span class="stat-desc">Invoices generated</span>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <span class="stat-number">14</span>
          <span class="stat-desc">Day free trial</span>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <span class="stat-number">4.9★</span>
          <span class="stat-desc">Average rating</span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════
     FEATURES
═══════════════════════════════════════ -->
<section id="features">
  <div class="container">
    <div class="text-center reveal">
      <span class="section-eyebrow">Features</span>
      <h2 class="section-title">Everything your business needs</h2>
      <p class="section-sub">உங்கள் shop-க்கு தேவையான எல்லாமே ஒரே இடத்தில் — simple-ஆ, fast-ஆ.</p>
    </div>

    <div class="row g-4">
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-receipt-cutoff"></i></div>
          <div class="feat-title">GST Invoice Generator</div>
          <div class="feat-desc">Professional GST bills in seconds. Auto-calculate CGST/SGST, add your logo, download PDF. Tamil Nadu style receipts.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-gem"></i></div>
          <div class="feat-title">Gold Loan Manager</div>
          <div class="feat-desc">Track pledges, weight, purity, and interest. Auto-calculate due amounts. Get alerts before loans expire. Auction management too.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-people-fill"></i></div>
          <div class="feat-title">Chit Fund Module</div>
          <div class="feat-desc">Manage multiple chit groups, members, and monthly collections. Track late payments and auction winners easily.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-boxes"></i></div>
          <div class="feat-title">Stock Management</div>
          <div class="feat-desc">Real-time stock tracking with low-stock alerts. Know when to reorder before you run out. Works for any product type.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-bar-chart-fill"></i></div>
          <div class="feat-title">Business Reports</div>
          <div class="feat-desc">Daily, monthly, yearly reports at a glance. See profit, expenses, top customers. Export to Excel or PDF anytime.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-phone-fill"></i></div>
          <div class="feat-title">SMS Notifications</div>
          <div class="feat-desc">Auto-send payment reminders and receipts to customers via SMS. Works with MSG91. Tamil language support available.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-cup-hot-fill"></i></div>
          <div class="feat-title">Restaurant Module</div>
          <div class="feat-desc">Table management, KOT printing, order tracking from pending to billed. Perfect for small restaurants and hotels.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-person-badge-fill"></i></div>
          <div class="feat-title">Staff Management</div>
          <div class="feat-desc">Add multiple staff logins with different access levels. Track who did what with full audit logs. Admin stays in control.</div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4 reveal">
        <div class="feature-card">
          <div class="feat-icon-wrap"><i class="bi bi-shield-lock-fill"></i></div>
          <div class="feat-title">Secure & Private</div>
          <div class="feat-desc">Your data is 100% isolated from other businesses. Role-based access, encryption, and daily backups. Sleep peacefully.</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════
     HOW IT WORKS
═══════════════════════════════════════ -->
<section id="how">
  <div class="container">
    <div class="text-center reveal">
      <span class="section-eyebrow">How it works</span>
      <h2 class="section-title">Up and running in 3 steps</h2>
      <p class="section-sub">No installation. No technical knowledge needed. Just open browser and start.</p>
    </div>

    <div class="row align-items-center gy-5">
      <div class="col-lg-6">
        <div class="step-item">
          <div class="step-num">1</div>
          <div class="step-content">
            <h4>Register your business</h4>
            <p>Business name, type, GST number — 2 minutes-ல் account ready. 14-day free trial automatically starts.</p>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">2</div>
          <div class="step-content">
            <h4>Add your products & customers</h4>
            <p>Import or manually add your product list and customer database. Stock quantities auto-tracked from day one.</p>
          </div>
        </div>
        <div class="step-item">
          <div class="step-num">3</div>
          <div class="step-content">
            <h4>Start billing & managing</h4>
            <p>Create invoices, record payments, track loans, manage chits — everything flows automatically. Reports generate themselves.</p>
          </div>
        </div>
      </div>

      <div class="col-lg-6 reveal">
        <div class="how-visual">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:18px">
            <div style="width:36px;height:36px;background:var(--brand-mid);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--brand);font-size:18px">
              <i class="bi bi-plus-circle-fill"></i>
            </div>
            <div>
              <div style="font-size:14px;font-weight:700;color:var(--ink)">New Invoice</div>
              <div style="font-size:12px;color:var(--muted)">INV-0243 · Today</div>
            </div>
            <span class="badge-paid ms-auto">Draft</span>
          </div>

          <div style="background:var(--bg);border-radius:10px;padding:14px;margin-bottom:12px">
            <div style="font-size:11px;color:var(--muted);margin-bottom:10px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em">Customer</div>
            <div style="display:flex;align-items:center;gap:10px">
              <div style="width:38px;height:38px;border-radius:50%;background:var(--brand-mid);display:flex;align-items:center;justify-content:center;font-weight:800;color:var(--brand-dark);font-family:var(--font-head)">க</div>
              <div>
                <div style="font-size:13px;font-weight:600">Kannan Hardware</div>
                <div style="font-size:11px;color:var(--muted)">9876543210 · Madurai</div>
              </div>
            </div>
          </div>

          <div style="background:var(--bg);border-radius:10px;padding:14px;margin-bottom:12px">
            <div style="font-size:11px;color:var(--muted);margin-bottom:10px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em">Items</div>
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ink2);padding:6px 0;border-bottom:1px solid var(--border)">
              <span>M-Seal Epoxy (5 nos)</span><span style="font-weight:600">₹750</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ink2);padding:6px 0">
              <span>Teflon Tape (10 nos)</span><span style="font-weight:600">₹200</span>
            </div>
          </div>

          <div style="background:var(--ink);border-radius:10px;padding:14px;display:flex;justify-content:space-between;align-items:center">
            <div>
              <div style="font-size:11px;color:rgba(255,255,255,0.5);margin-bottom:2px">Total incl. GST (18%)</div>
              <div style="font-family:var(--font-head);font-size:24px;font-weight:800;color:#fff">₹1,121</div>
            </div>
            <div style="background:var(--brand);color:#fff;padding:10px 18px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer">
              Generate PDF <i class="bi bi-arrow-right"></i>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════
     PRICING
═══════════════════════════════════════ -->
<section id="pricing">
  <div class="container">
    <div class="text-center reveal">
      <span class="section-eyebrow">Pricing</span>
      <h2 class="section-title">Simple, honest pricing</h2>
      <p class="section-sub">எந்த hidden charge-உம் இல்லை. உங்கள் business-க்கு right plan தேர்ந்தெடுங்கள்.</p>
    </div>

    <div class="row g-4 justify-content-center">

      <!-- Basic -->
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card">
          <div class="plan-name">Basic</div>
          <div class="plan-price"><sup>₹</sup>199<span>/month</span></div>
          <div class="pricing-desc">Perfect to get started. Invoicing + customers.</div>
          <hr class="divider-line"/>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Customer management</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> GST Invoice &amp; PDF</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Payment tracking</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Basic dashboard</div>
          <div class="plan-feature dim"><i class="bi bi-x-circle"></i> Stock management</div>
          <div class="plan-feature dim"><i class="bi bi-x-circle"></i> Reports &amp; Export</div>
          <div class="plan-feature dim"><i class="bi bi-x-circle"></i> Gold Loan / Chit</div>
          <a href="{{ route('register') }}" class="btn-plan btn-plan-outline">Get started free</a>
        </div>
      </div>

      <!-- Standard (featured) -->
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card featured">
          <div class="popular-badge">Most Popular</div>
          <div class="plan-name">Standard</div>
          <div class="plan-price"><sup>₹</sup>499<span>/month</span></div>
          <div class="pricing-desc">Full stock & reports. Best for most shops.</div>
          <hr class="divider-line"/>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Everything in Basic</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Stock / Inventory</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Expense tracking</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Daily / Monthly reports</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Low stock alerts</div>
          <div class="plan-feature dim"><i class="bi bi-x-circle"></i> Gold Loan / Chit</div>
          <div class="plan-feature dim"><i class="bi bi-x-circle"></i> SMS notifications</div>
          <a href="{{ route('register') }}" class="btn-plan btn-plan-brand">Start free trial</a>
        </div>
      </div>

      <!-- Premium -->
      <div class="col-md-6 col-lg-4 reveal">
        <div class="pricing-card">
          <div class="plan-name">Premium</div>
          <div class="plan-price"><sup>₹</sup>999<span>/month</span></div>
          <div class="pricing-desc">Gold loans, chit funds, SMS — complete package.</div>
          <hr class="divider-line"/>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Everything in Standard</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Gold Loan module</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Chit Fund module</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> SMS notifications</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Multiple staff login</div>
          <div class="plan-feature"><i class="bi bi-check2-circle"></i> Excel / PDF export</div>
          <a href="{{ route('register') }}" class="btn-plan btn-plan-outline">Start free trial</a>
        </div>
      </div>

    </div>

    <div class="text-center mt-4 reveal">
      <p style="font-size:13.5px;color:var(--muted)">
        <i class="bi bi-shield-check" style="color:var(--brand)"></i>
        All plans include 14-day free trial &nbsp;·&nbsp; Cancel anytime &nbsp;·&nbsp; Razorpay secure payments
      </p>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════
     TESTIMONIALS
═══════════════════════════════════════ -->
<section id="testimonials">
  <div class="container">
    <div class="text-center reveal">
      <span class="section-eyebrow">Reviews</span>
      <h2 class="section-title">Businesses love KBizz</h2>
      <p class="section-sub">Real shop owners, real results — Tamil Nadu முழுவதும் இருந்து.</p>
    </div>

    <div class="row g-4">
      <div class="col-md-6 col-lg-4 reveal">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <div class="testi-text">"Gold loan tracking-க்கு முன்னாடி notebook வச்சிருந்தோம். KBizz-ல start பண்ணிட்டோம், interest calculation automatic-ஆ வருது. Time மிச்சமாகுது."</div>
          <div class="testi-author">
            <div class="testi-avatar">ர</div>
            <div>
              <div class="testi-name">Rajan Subramanian</div>
              <div class="testi-biz">Sri Lakshmi Gold Finance, Madurai</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 reveal">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <div class="testi-text">"Grocery shop stock management-க்கு perfect. Low stock alert வருது, customer-கிட்ட bill PDF அனுப்புறோம். ₹499 worth it."</div>
          <div class="testi-author">
            <div class="testi-avatar">க</div>
            <div>
              <div class="testi-name">Kavitha Muthusamy</div>
              <div class="testi-biz">Kavitha Super Market, Coimbatore</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 reveal">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <div class="testi-text">"Chit fund 20 members-கிட்ட monthly collection track பண்றது சும்மா easy ஆயிடுச்சு. WhatsApp-ல receipt அனுப்பலாம்னு சொன்னாங்க, அதுவும் வருது."</div>
          <div class="testi-author">
            <div class="testi-avatar">மு</div>
            <div>
              <div class="testi-name">Murugesan Palani</div>
              <div class="testi-biz">Murugan Chit Fund, Salem</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 reveal">
        <div class="testi-card">
          <div class="testi-stars">★★★★☆</div>
          <div class="testi-text">"Restaurant table management feature super. Order எடுத்ததும் kitchen-க்கு print ஆகுது. Staff-கும் use பண்ண easy."</div>
          <div class="testi-author">
            <div class="testi-avatar">வ</div>
            <div>
              <div class="testi-name">Vignesh Kumar</div>
              <div class="testi-biz">Vignesh Mess, Trichy</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 reveal">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <div class="testi-text">"GST return file பண்றதுக்கு monthly report download பண்றோம். Accountant-கிட்ட எடுத்துக்கிட்டு போகலாம். Very useful."</div>
          <div class="testi-author">
            <div class="testi-avatar">சு</div>
            <div>
              <div class="testi-name">Suresh Babu</div>
              <div class="testi-biz">Suresh Medical, Tirunelveli</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 reveal">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <div class="testi-text">"Auto spare parts inventory ரொம்ப complex-ஆ இருக்கும். KBizz-ல barcode scan பண்ணி stock update ஆகுது. Awesome."</div>
          <div class="testi-author">
            <div class="testi-avatar">கி</div>
            <div>
              <div class="testi-name">Kiran Arumugam</div>
              <div class="testi-biz">KA Auto Parts, Chennai</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════
     FAQ
═══════════════════════════════════════ -->
<section id="faq">
  <div class="container">
    <div class="text-center reveal">
      <span class="section-eyebrow">FAQ</span>
      <h2 class="section-title">Common questions</h2>
      <p class="section-sub">உங்களுக்கு doubt இருந்தா இங்க பாருங்கள். இல்லன்னா support@kbizz.in-க்கு mail பண்ணுங்க.</p>
    </div>

    <div class="row justify-content-center">
      <div class="col-lg-8">

        <div class="faq-item reveal" onclick="toggleFaq(this)">
          <div class="faq-q">
            Free trial-ல credit card வேணுமா?
            <div class="faq-icon"><i class="bi bi-plus"></i></div>
          </div>
          <div class="faq-a">இல்லை. 14-day free trial-க்கு credit card தேவையில்லை. Email + business name மட்டும் போதும். Trial end ஆனா மட்டும் payment பண்ணா போதும்.</div>
        </div>

        <div class="faq-item reveal" onclick="toggleFaq(this)">
          <div class="faq-q">
            Data எங்க store ஆகுது? Safe-ஆ இருக்கா?
            <div class="faq-icon"><i class="bi bi-plus"></i></div>
          </div>
          <div class="faq-a">உங்கள் data India-வுல (DigitalOcean Mumbai server) store ஆகுது. Every company-யோட data முழுசா separate ஆ இருக்கும் — வேற business-கோட data பார்க்கவே முடியாது. Daily backup எடுக்கிறோம்.</div>
        </div>

        <div class="faq-item reveal" onclick="toggleFaq(this)">
          <div class="faq-q">
            Gold loan shop மட்டும் use பண்ண முடியுமா, மத்தவங்களுக்கும் வருமா?
            <div class="faq-icon"><i class="bi bi-plus"></i></div>
          </div>
          <div class="faq-a">KBizz 7 types of businesses support பண்றது — Gold loan, Textile, Medical, Restaurant, Grocery, Chit Fund, Auto Spare Parts. Register பண்ணும்போது உங்கள் business type select பண்ணுங்க, அந்த features automatically enable ஆகும்.</div>
        </div>

        <div class="faq-item reveal" onclick="toggleFaq(this)">
          <div class="faq-q">
            Mobile-ல use பண்ண முடியுமா?
            <div class="faq-icon"><i class="bi bi-plus"></i></div>
          </div>
          <div class="faq-a">ஆமா! KBizz mobile-first design. Phone browser-லயே நல்லா work ஆகும். Android/iOS app Phase 2-ல வருது. இப்போ Chrome/Safari-ல open பண்ணி use பண்ணலாம்.</div>
        </div>

        <div class="faq-item reveal" onclick="toggleFaq(this)">
          <div class="faq-q">
            Plan upgrade / downgrade பண்ணலாமா?
            <div class="faq-icon"><i class="bi bi-plus"></i></div>
          </div>
          <div class="faq-a">எப்போ வேணும்னாலும் upgrade பண்ணலாம். Downgrade பண்ணினா premium features disable ஆகும், ஆனால் data safe-ஆ இருக்கும். Cancel பண்ணினாலும் 30 days data export பண்ண option இருக்கும்.</div>
        </div>

        <div class="faq-item reveal" onclick="toggleFaq(this)">
          <div class="faq-q">
            Multiple branches இருந்தா?
            <div class="faq-icon"><i class="bi bi-plus"></i></div>
          </div>
          <div class="faq-a">இப்போ ஒவ்வொரு branch-க்கும் separate account create பண்ணணும். Phase 2-ல multi-branch support வருது. Same owner-ஆ இருந்தாலும் separate plan தேவைப்படும் — ஒவ்வொரு branch-க்கும் independent data கிடைக்கும்.</div>
        </div>

      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════
     CTA BANNER
═══════════════════════════════════════ -->
<div class="cta-banner">
  <div class="container text-center position-relative">
    <div class="reveal">
      <div class="section-eyebrow" style="background:rgba(212,134,10,0.2);border-color:rgba(212,134,10,0.3);color:#f0a830">
        Start today
      </div>
      <h2>உங்கள் business-ஐ digital பண்ண<br/>இன்னும் wait பண்றீங்களா?</h2>
      <p>14 நாட்கள் free. Credit card வேண்டாம். 2 minutes setup.</p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="{{ route('register') }}" class="btn-primary-cta" style="font-size:16px;padding:16px 36px">
          <i class="bi bi-rocket-takeoff-fill"></i>
          Free Trial தொடங்குங்கள்
        </a>
        <a href="tel:+919876543210" class="btn-outline-cta" style="color:#fff;border-color:rgba(255,255,255,0.2)">
          <i class="bi bi-telephone-fill"></i>
          98765 43210
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════
     FOOTER
═══════════════════════════════════════ -->
<footer>
  <div class="container">
    <div class="row gy-4">

      <div class="col-lg-4">
        <div class="footer-logo-text">K<span>Bizz</span></div>
        <div class="footer-tagline">Smart Business, Simple Software</div>
        <p style="font-size:13.5px;color:rgba(255,255,255,0.4);margin-top:16px;line-height:1.7">
          Tamil Nadu-வின் small businesses-க்காக specially designed பண்ணப்பட்ட business management software.
        </p>
        <div class="social-links mt-3">
          <a href="#" class="social-btn"><i class="bi bi-facebook"></i></a>
          <a href="#" class="social-btn"><i class="bi bi-instagram"></i></a>
          <a href="#" class="social-btn"><i class="bi bi-twitter-x"></i></a>
          <a href="#" class="social-btn"><i class="bi bi-whatsapp"></i></a>
        </div>
      </div>

      <div class="col-6 col-lg-2 offset-lg-1">
        <div class="footer-heading">Product</div>
        <ul class="footer-links">
          <li><a href="#features">Features</a></li>
          <li><a href="#pricing">Pricing</a></li>
          <li><a href="#how">How it works</a></li>
          <li><a href="#">Changelog</a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-2">
        <div class="footer-heading">Business types</div>
        <ul class="footer-links">
          <li><a href="#">Gold Loan</a></li>
          <li><a href="#">Textile</a></li>
          <li><a href="#">Medical</a></li>
          <li><a href="#">Restaurant</a></li>
          <li><a href="#">Chit Fund</a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-2">
        <div class="footer-heading">Support</div>
        <ul class="footer-links">
          <li><a href="#">Help Center</a></li>
          <li><a href="#">Contact Us</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Service</a></li>
          <li><a href="#">Refund Policy</a></li>
        </ul>
      </div>

    </div>

    <div class="footer-bottom">
      <span>© 2025 KBizz. All rights reserved. Made with ❤️ in Tamil Nadu.</span>
      <span>kbizz.in &nbsp;·&nbsp; support@kbizz.in &nbsp;·&nbsp; +91 98765 43210</span>
    </div>
  </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // ── Navbar scroll shadow
  window.addEventListener('scroll', () => {
    document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 20);
  });

  // ── FAQ accordion
  function toggleFaq(el) {
    const isOpen = el.classList.contains('open');
    document.querySelectorAll('.faq-item.open').forEach(i => i.classList.remove('open'));
    if (!isOpen) el.classList.add('open');
  }

  // ── Scroll reveal (IntersectionObserver)
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.classList.add('visible');
        // For step items
        if (e.target.classList.contains('step-item')) {
          e.target.classList.add('visible');
        }
      }
    });
  }, { threshold: 0.12 });

  document.querySelectorAll('.reveal, .step-item').forEach(el => observer.observe(el));
</script>
</body>
</html>