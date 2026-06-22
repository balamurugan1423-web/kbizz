<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>KBizz — Login & Register</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>

  <style>
    :root {
      --brand:        #c8890a;
      --brand-dark:   #9a6500;
      --brand-light:  #fdf3dc;
      --brand-glow:   rgba(200,137,10,0.18);
      --bg:           #0d0f14;
      --bg2:          #13161e;
      --bg3:          #1a1e29;
      --border:       rgba(255,255,255,0.07);
      --text:         #e8e6e1;
      --muted:        #7a7870;
      --success:      #2ecc71;
      --danger:       #e74c3c;
      --radius:       14px;
      --font-head:    'Baloo 2', cursive;
      --font-body:    'DM Sans', sans-serif;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow-x: hidden;
    }

    /* ── Decorative background grid ── */
    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background-image:
        linear-gradient(rgba(200,137,10,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(200,137,10,0.04) 1px, transparent 1px);
      background-size: 48px 48px;
      pointer-events: none;
      z-index: 0;
    }

    /* ── Glow blob ── */
    .glow-blob {
      position: fixed;
      width: 600px; height: 600px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(200,137,10,0.10) 0%, transparent 70%);
      top: -150px; left: -150px;
      pointer-events: none;
      z-index: 0;
      animation: blobmove 12s ease-in-out infinite alternate;
    }
    @keyframes blobmove {
      from { transform: translate(0, 0); }
      to   { transform: translate(120px, 80px); }
    }

    /* ── Page layout ── */
    .auth-wrapper {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 980px;
      margin: 2rem auto;
      padding: 0 1rem;
    }

    /* ── Card ── */
    .auth-card {
      background: var(--bg2);
      border: 1px solid var(--border);
      border-radius: 24px;
      overflow: hidden;
      display: flex;
      min-height: 600px;
      box-shadow: 0 32px 80px rgba(0,0,0,0.5);
    }

    /* ── Left panel (branding) ── */
    .brand-panel {
      width: 340px;
      flex-shrink: 0;
      background: var(--bg3);
      border-right: 1px solid var(--border);
      padding: 3rem 2.5rem;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      overflow: hidden;
    }

    .brand-panel::after {
      content: '';
      position: absolute;
      bottom: -80px; right: -80px;
      width: 260px; height: 260px;
      border-radius: 50%;
      background: radial-gradient(circle, var(--brand-glow) 0%, transparent 70%);
    }

    .logo-mark {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .logo-icon {
      width: 48px; height: 48px;
      background: var(--brand);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      color: #fff;
      flex-shrink: 0;
      box-shadow: 0 0 24px var(--brand-glow);
    }

    .logo-text {
      font-family: var(--font-head);
      font-size: 28px;
      font-weight: 800;
      color: #fff;
      letter-spacing: -0.5px;
    }

    .logo-text span { color: var(--brand); }

    .tagline {
      font-size: 12px;
      color: var(--muted);
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-top: 2px;
    }

    .brand-features {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 18px;
    }

    .brand-features li {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      font-size: 13.5px;
      color: var(--muted);
      line-height: 1.5;
    }

    .feat-icon {
      width: 32px; height: 32px;
      border-radius: 8px;
      background: rgba(200,137,10,0.12);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--brand);
      font-size: 16px;
      flex-shrink: 0;
      margin-top: 1px;
    }

    .feat-text strong {
      display: block;
      color: var(--text);
      font-size: 14px;
      font-weight: 500;
      margin-bottom: 2px;
    }

    .trial-badge {
      background: rgba(200,137,10,0.12);
      border: 1px solid rgba(200,137,10,0.3);
      border-radius: 10px;
      padding: 14px 16px;
      font-size: 13px;
      color: var(--brand);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .trial-badge i { font-size: 20px; }

    /* ── Right panel (form) ── */
    .form-panel {
      flex: 1;
      padding: 3rem 2.8rem;
      display: flex;
      flex-direction: column;
    }

    /* ── Tabs ── */
    .auth-tabs {
      display: flex;
      gap: 6px;
      background: var(--bg3);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 5px;
      margin-bottom: 2rem;
    }

    .auth-tab {
      flex: 1;
      padding: 9px;
      border: none;
      background: transparent;
      color: var(--muted);
      font-family: var(--font-body);
      font-size: 14px;
      font-weight: 500;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.2s;
    }

    .auth-tab.active {
      background: var(--brand);
      color: #fff;
      box-shadow: 0 4px 14px var(--brand-glow);
    }

    /* ── Section header ── */
    .form-title {
      font-family: var(--font-head);
      font-size: 24px;
      font-weight: 700;
      color: #fff;
      margin-bottom: 4px;
    }

    .form-subtitle {
      font-size: 13.5px;
      color: var(--muted);
      margin-bottom: 1.8rem;
    }

    /* ── Section divider ── */
    .section-label {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--brand);
      margin: 1.4rem 0 0.8rem;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .section-label::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--border);
    }

    /* ── Form controls ── */
    .field-group {
      position: relative;
      margin-bottom: 14px;
    }

    .field-group label {
      font-size: 12px;
      font-weight: 500;
      color: var(--muted);
      letter-spacing: 0.03em;
      display: block;
      margin-bottom: 6px;
    }

    .field-icon {
      position: absolute;
      left: 13px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--muted);
      font-size: 16px;
      pointer-events: none;
      /* shift down when there's a label above */
    }

    .has-label .field-icon {
      top: calc(50% + 11px);
    }

    .form-control {
      background: var(--bg3) !important;
      border: 1px solid var(--border) !important;
      color: var(--text) !important;
      border-radius: 10px !important;
      padding: 10px 14px 10px 40px !important;
      font-size: 14px !important;
      font-family: var(--font-body) !important;
      transition: border-color 0.2s, box-shadow 0.2s !important;
      width: 100%;
    }

    .form-control:focus {
      border-color: var(--brand) !important;
      box-shadow: 0 0 0 3px var(--brand-glow) !important;
      outline: none !important;
    }

    .form-control::placeholder { color: #3d3c3a !important; }

    .form-control.is-invalid {
      border-color: var(--danger) !important;
    }

    .invalid-feedback {
      font-size: 11.5px !important;
      color: var(--danger) !important;
      margin-top: 4px !important;
    }

    /* ── Password toggle ── */
    .pw-toggle {
      position: absolute;
      right: 13px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--muted);
      cursor: pointer;
      font-size: 16px;
      padding: 0;
      line-height: 1;
    }

    .has-label .pw-toggle { top: calc(50% + 11px); }

    /* ── Select styling ── */
    select.form-control {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%237a7870' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
      background-repeat: no-repeat !important;
      background-position: right 13px center !important;
    }

    select.form-control option {
      background: var(--bg2);
      color: var(--text);
    }

    /* ── Submit button ── */
    .btn-submit {
      width: 100%;
      padding: 12px;
      background: var(--brand);
      border: none;
      border-radius: 10px;
      color: #fff;
      font-family: var(--font-body);
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 1.2rem;
      transition: background 0.2s, box-shadow 0.2s, transform 0.1s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      box-shadow: 0 6px 20px var(--brand-glow);
    }

    .btn-submit:hover {
      background: var(--brand-dark);
      transform: translateY(-1px);
      box-shadow: 0 10px 28px var(--brand-glow);
    }

    .btn-submit:active { transform: translateY(0); }

    .btn-submit:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none;
    }

    /* ── Alert messages ── */
    .auth-alert {
      border-radius: 10px;
      padding: 12px 16px;
      font-size: 13.5px;
      margin-bottom: 1rem;
      display: flex;
      align-items: flex-start;
      gap: 10px;
      animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }

    .auth-alert.success {
      background: rgba(46,204,113,0.1);
      border: 1px solid rgba(46,204,113,0.3);
      color: #2ecc71;
    }

    .auth-alert.error {
      background: rgba(231,76,60,0.1);
      border: 1px solid rgba(231,76,60,0.3);
      color: #e74c3c;
    }

    .auth-alert i { font-size: 18px; flex-shrink: 0; margin-top: 1px; }

    /* ── Spinner ── */
    .spinner-sm {
      width: 16px; height: 16px;
      border: 2px solid rgba(255,255,255,0.3);
      border-top-color: #fff;
      border-radius: 50%;
      animation: spin 0.6s linear infinite;
    }

    @keyframes spin { to { transform: rotate(360deg); } }

    /* ── Two-column grid for register ── */
    .fields-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0 14px;
    }

    .fields-grid .full { grid-column: 1 / -1; }

    /* ── Forgot password link ── */
    .forgot-link {
      font-size: 12.5px;
      color: var(--brand);
      text-decoration: none;
      display: inline-block;
      margin-top: 8px;
      transition: color 0.2s;
    }

    .forgot-link:hover { color: #fff; }

    /* ── Scrollable register form ── */
    #registerPanel {
      max-height: 480px;
      overflow-y: auto;
      overflow-x: hidden;
      padding-right: 4px;
      scrollbar-width: thin;
      scrollbar-color: var(--border) transparent;
    }

    /* ── Responsive ── */
    @media (max-width: 768px) {
      .brand-panel { display: none; }
      .form-panel { padding: 2rem 1.5rem; }
      .fields-grid { grid-template-columns: 1fr; }
      .fields-grid .full { grid-column: 1; }
      .auth-card { border-radius: 16px; }
    }

    @media (max-width: 480px) {
      .auth-wrapper { margin: 0; padding: 0; }
      .auth-card { border-radius: 0; min-height: 100vh; }
    }
  </style>
</head>
<body>

<div class="glow-blob"></div>

<div class="auth-wrapper">
  <div class="auth-card">

    <!-- ── Left: Branding ── -->
    <div class="brand-panel">
      <div>
        <div class="logo-mark mb-3">
          <div class="logo-icon"><i class="bi bi-briefcase-fill"></i></div>
          <div>
            <div class="logo-text">K<span>Bizz</span></div>
            <div class="tagline">Smart Business, Simple Software</div>
          </div>
        </div>

        <ul class="brand-features mt-4">
          <li>
            <div class="feat-icon"><i class="bi bi-receipt-cutoff"></i></div>
            <div class="feat-text">
              <strong>GST Invoicing</strong>
              Generate professional bills instantly
            </div>
          </li>
          <li>
            <div class="feat-icon"><i class="bi bi-gem"></i></div>
            <div class="feat-text">
              <strong>Gold Loan Manager</strong>
              Track pledges, interest &amp; closures
            </div>
          </li>
          <li>
            <div class="feat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="feat-text">
              <strong>Chit Fund Module</strong>
              Members, collections &amp; auctions
            </div>
          </li>
          <li>
            <div class="feat-icon"><i class="bi bi-bar-chart-fill"></i></div>
            <div class="feat-text">
              <strong>Business Reports</strong>
              Daily, monthly &amp; yearly insights
            </div>
          </li>
        </ul>
      </div>

      <div class="trial-badge">
        <i class="bi bi-gift-fill"></i>
        <div>
          <strong style="display:block;margin-bottom:2px;color:#fff">14-Day Free Trial</strong>
          No credit card required
        </div>
      </div>
    </div>

    <!-- ── Right: Form ── -->
    <div class="form-panel">

      <!-- Tabs -->
      <div class="auth-tabs">
        <button class="auth-tab active" id="tabLogin" onclick="switchTab('login')">
          <i class="bi bi-box-arrow-in-right me-1"></i> Login
        </button>
        <button class="auth-tab" id="tabRegister" onclick="switchTab('register')">
          <i class="bi bi-person-plus me-1"></i> Free Trial
        </button>
      </div>

      <!-- Alert box -->
      <div id="alertBox" style="display:none"></div>

      <!-- ─────────── LOGIN FORM ─────────── -->
      <div id="loginPanel">
        <div class="form-title">Welcome back 👋</div>
        <div class="form-subtitle">Sign in to manage your business</div>

        <form id="loginForm" novalidate>

          <div class="field-group has-label">
            <label>Email address</label>
            <i class="bi bi-envelope field-icon"></i>
            <input type="email" id="loginEmail" class="form-control"
                   placeholder="you@example.com" autocomplete="email"/>
            <div class="invalid-feedback" id="loginEmailErr"></div>
          </div>

          <div class="field-group has-label">
            <label>Password</label>
            <i class="bi bi-lock field-icon"></i>
            <input type="password" id="loginPassword" class="form-control"
                   placeholder="Enter your password" autocomplete="current-password"/>
            <button type="button" class="pw-toggle" onclick="togglePw('loginPassword', this)">
              <i class="bi bi-eye"></i>
            </button>
            <div class="invalid-feedback" id="loginPasswordErr"></div>
          </div>

          <a href="#" class="forgot-link">Forgot password?</a>

          <button type="submit" class="btn-submit" id="loginBtn">
            <i class="bi bi-box-arrow-in-right"></i> Sign In
          </button>
        </form>
      </div>

      <!-- ─────────── REGISTER FORM ─────────── -->
      <div id="registerPanel" style="display:none">
        <div class="form-title">Start your free trial ✨</div>
        <div class="form-subtitle">Set up your business in under 2 minutes</div>

        <form id="registerForm" novalidate>

          <!-- Business info -->
          <div class="section-label"><i class="bi bi-shop"></i> Business details</div>

          <div class="fields-grid">
            <div class="field-group has-label full">
              <label>Business name</label>
              <i class="bi bi-shop field-icon"></i>
              <input type="text" id="companyName" class="form-control"
                     placeholder="Sri Murugan Stores"/>
              <div class="invalid-feedback" id="companyNameErr"></div>
            </div>

            <div class="field-group has-label">
              <label>Business type</label>
              <i class="bi bi-grid field-icon"></i>
              <select id="companyType" class="form-control">
                <option value="">Select type…</option>
                <option value="gold_loan">Gold Loan</option>
                <option value="textile">Textile Shop</option>
                <option value="medical">Medical Shop</option>
                <option value="restaurant">Restaurant</option>
                <option value="grocery">Grocery Store</option>
                <option value="chit">Chit Fund</option>
                <option value="auto">Auto Spare Parts</option>
              </select>
              <div class="invalid-feedback" id="companyTypeErr"></div>
            </div>

            <div class="field-group has-label">
              <label>Business phone</label>
              <i class="bi bi-telephone field-icon"></i>
              <input type="tel" id="companyPhone" class="form-control"
                     placeholder="9876543210" maxlength="10"/>
              <div class="invalid-feedback" id="companyPhoneErr"></div>
            </div>

            <div class="field-group has-label full">
              <label>Business email</label>
              <i class="bi bi-envelope field-icon"></i>
              <input type="email" id="companyEmail" class="form-control"
                     placeholder="business@example.com"/>
              <div class="invalid-feedback" id="companyEmailErr"></div>
            </div>

            <div class="field-group has-label full">
              <label>GST number <span style="color:var(--muted);font-size:11px">(optional)</span></label>
              <i class="bi bi-file-earmark-text field-icon"></i>
              <input type="text" id="gstNo" class="form-control"
                     placeholder="33ABCDE1234F1Z5" maxlength="20"
                     style="text-transform:uppercase"/>
            </div>
          </div>

          <!-- Admin info -->
          <div class="section-label"><i class="bi bi-person-badge"></i> Your account</div>

          <div class="fields-grid">
            <div class="field-group has-label">
              <label>Your name</label>
              <i class="bi bi-person field-icon"></i>
              <input type="text" id="regName" class="form-control"
                     placeholder="Murugan K"/>
              <div class="invalid-feedback" id="regNameErr"></div>
            </div>

            <div class="field-group has-label">
              <label>Your phone</label>
              <i class="bi bi-phone field-icon"></i>
              <input type="tel" id="regPhone" class="form-control"
                     placeholder="9876543210" maxlength="10"/>
              <div class="invalid-feedback" id="regPhoneErr"></div>
            </div>

            <div class="field-group has-label full">
              <label>Login email</label>
              <i class="bi bi-envelope field-icon"></i>
              <input type="email" id="regEmail" class="form-control"
                     placeholder="you@example.com"/>
              <div class="invalid-feedback" id="regEmailErr"></div>
            </div>

            <div class="field-group has-label">
              <label>Password</label>
              <i class="bi bi-lock field-icon"></i>
              <input type="password" id="regPassword" class="form-control"
                     placeholder="Min. 8 characters"/>
              <button type="button" class="pw-toggle" onclick="togglePw('regPassword', this)">
                <i class="bi bi-eye"></i>
              </button>
              <div class="invalid-feedback" id="regPasswordErr"></div>
            </div>

            <div class="field-group has-label">
              <label>Confirm password</label>
              <i class="bi bi-lock-fill field-icon"></i>
              <input type="password" id="regConfirm" class="form-control"
                     placeholder="Repeat password"/>
              <button type="button" class="pw-toggle" onclick="togglePw('regConfirm', this)">
                <i class="bi bi-eye"></i>
              </button>
              <div class="invalid-feedback" id="regConfirmErr"></div>
            </div>
          </div>

          <button type="submit" class="btn-submit" id="registerBtn">
            <i class="bi bi-rocket-takeoff"></i> Start Free Trial
          </button>

        </form>
      </div><!-- /registerPanel -->

    </div><!-- /form-panel -->
  </div><!-- /auth-card -->

  <p style="text-align:center;font-size:12px;color:var(--muted);margin-top:1.2rem">
    © 2025 KBizz &nbsp;·&nbsp; kbizz.in &nbsp;·&nbsp; support@kbizz.in
  </p>
</div>

<!-- Bootstrap JS + jQuery -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>

<script>
// ──────────────────────────────────────────────
// CONFIG — change this to your Laravel API URL
// ──────────────────────────────────────────────
const API_BASE = '{{ url("/api") }}';  // or http://localhost:8000/api

// ──────────────────────────────────────────────
// TAB SWITCHING
// ──────────────────────────────────────────────
function switchTab(tab) {
  if (tab === 'login') {
    $('#loginPanel').show();
    $('#registerPanel').hide();
    $('#tabLogin').addClass('active');
    $('#tabRegister').removeClass('active');
  } else {
    $('#loginPanel').hide();
    $('#registerPanel').show();
    $('#tabRegister').addClass('active');
    $('#tabLogin').removeClass('active');
  }
  clearAlert();
  clearErrors();
}

// ──────────────────────────────────────────────
// PASSWORD TOGGLE
// ──────────────────────────────────────────────
function togglePw(inputId, btn) {
  const inp = document.getElementById(inputId);
  const icon = btn.querySelector('i');
  if (inp.type === 'password') {
    inp.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    inp.type = 'password';
    icon.className = 'bi bi-eye';
  }
}

// ──────────────────────────────────────────────
// ALERT HELPERS
// ──────────────────────────────────────────────
function showAlert(type, message) {
  const icon = type === 'success'
    ? '<i class="bi bi-check-circle-fill"></i>'
    : '<i class="bi bi-exclamation-triangle-fill"></i>';
  $('#alertBox')
    .html(`<div class="auth-alert ${type}">${icon}<div>${message}</div></div>`)
    .show();
}

function clearAlert() {
  $('#alertBox').hide().html('');
}

// ──────────────────────────────────────────────
// FIELD ERROR HELPERS
// ──────────────────────────────────────────────
function setError(fieldId, errId, message) {
  $('#' + fieldId).addClass('is-invalid');
  $('#' + errId).text(message).show();
}

function clearErrors() {
  $('.form-control').removeClass('is-invalid');
  $('.invalid-feedback').text('').hide();
}

// Show Laravel validation errors (422 response)
function showValidationErrors(errors) {
  // Map API field names → our input/error IDs
  const map = {
    'email':          ['loginEmail', 'loginEmailErr'],
    'password':       ['loginPassword', 'loginPasswordErr'],
    'company_name':   ['companyName', 'companyNameErr'],
    'company_type':   ['companyType', 'companyTypeErr'],
    'company_phone':  ['companyPhone', 'companyPhoneErr'],
    'company_email':  ['companyEmail', 'companyEmailErr'],
    'name':           ['regName', 'regNameErr'],
    'phone':          ['regPhone', 'regPhoneErr'],
    'reg_email':      ['regEmail', 'regEmailErr'],
    'reg_password':   ['regPassword', 'regPasswordErr'],
  };

  $.each(errors, function(field, messages) {
    if (map[field]) {
      setError(map[field][0], map[field][1], messages[0]);
    }
  });
}

// ──────────────────────────────────────────────
// TOKEN STORAGE
// ──────────────────────────────────────────────
function saveAuth(token, user) {
  localStorage.setItem('kbizz_token', token);
  localStorage.setItem('kbizz_user', JSON.stringify(user));
}

function getToken() {
  return localStorage.getItem('kbizz_token');
}

// ──────────────────────────────────────────────
// LOADING STATE
// ──────────────────────────────────────────────
function setLoading(btnId, loading, originalHtml) {
  const btn = $('#' + btnId);
  if (loading) {
    btn.prop('disabled', true)
       .html('<div class="spinner-sm"></div> Please wait…');
  } else {
    btn.prop('disabled', false).html(originalHtml);
  }
}

// ──────────────────────────────────────────────
// LOGIN HANDLER
// ──────────────────────────────────────────────
$('#loginForm').on('submit', function(e) {
  e.preventDefault();
  clearAlert();
  clearErrors();

  const email    = $('#loginEmail').val().trim();
  const password = $('#loginPassword').val();
  let valid = true;

  if (!email) {
    setError('loginEmail', 'loginEmailErr', 'Email is required.');
    valid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    setError('loginEmail', 'loginEmailErr', 'Enter a valid email address.');
    valid = false;
  }

  if (!password) {
    setError('loginPassword', 'loginPasswordErr', 'Password is required.');
    valid = false;
  }

  if (!valid) return;

  const originalHtml = '<i class="bi bi-box-arrow-in-right"></i> Sign In';
  setLoading('loginBtn', true, originalHtml);

  $.ajax({
    url: API_BASE + '/auth/login',
    method: 'POST',
    contentType: 'application/json',
    headers: { 'Accept': 'application/json' },
    data: JSON.stringify({ email, password }),

    success: function(res) {
      if (res.success) {
        saveAuth(res.token, res.user);
        showAlert('success', 'Login successful! Redirecting…');
        // Redirect based on role
        setTimeout(function() {
          const role = res.user.role;
          if (role === 'super_admin') {
            window.location.href = '/admin/dashboard';
          } else {
            window.location.href = '/dashboard';
          }
        }, 1200);
      }
    },

    error: function(xhr) {
      setLoading('loginBtn', false, originalHtml);
      const res = xhr.responseJSON;

      if (xhr.status === 422) {
        showValidationErrors(res.errors || {});
      } else if (xhr.status === 401) {
        showAlert('error', res.message || 'Invalid email or password.');
      } else if (xhr.status === 403) {
        if (res.code === 'SUBSCRIPTION_EXPIRED') {
          showAlert('error', '⏰ ' + res.message + ' <a href="/pricing" style="color:inherit;text-decoration:underline">View plans →</a>');
        } else if (res.code === 'TRIAL_EXPIRED') {
          showAlert('error', '🎯 ' + res.message + ' <a href="/pricing" style="color:inherit;text-decoration:underline">Subscribe now →</a>');
        } else {
          showAlert('error', res.message || 'Access denied.');
        }
      } else {
        showAlert('error', 'Something went wrong. Please try again.');
      }
    }
  });
});

// ──────────────────────────────────────────────
// REGISTER HANDLER
// ──────────────────────────────────────────────
$('#registerForm').on('submit', function(e) {
  e.preventDefault();
  clearAlert();
  clearErrors();

  // Collect values
  const data = {
    company_name:           $('#companyName').val().trim(),
    company_type:           $('#companyType').val(),
    company_phone:          $('#companyPhone').val().trim(),
    company_email:          $('#companyEmail').val().trim(),
    gst_no:                 $('#gstNo').val().trim().toUpperCase() || null,
    name:                   $('#regName').val().trim(),
    phone:                  $('#regPhone').val().trim(),
    email:                  $('#regEmail').val().trim(),
    password:               $('#regPassword').val(),
    password_confirmation:  $('#regConfirm').val(),
  };

  // Client-side validation
  let valid = true;

  if (!data.company_name) {
    setError('companyName', 'companyNameErr', 'Business name is required.'); valid = false;
  }
  if (!data.company_type) {
    setError('companyType', 'companyTypeErr', 'Select a business type.'); valid = false;
  }
  if (!/^\d{10}$/.test(data.company_phone)) {
    setError('companyPhone', 'companyPhoneErr', 'Enter a valid 10-digit phone number.'); valid = false;
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.company_email)) {
    setError('companyEmail', 'companyEmailErr', 'Enter a valid email.'); valid = false;
  }
  if (!data.name) {
    setError('regName', 'regNameErr', 'Your name is required.'); valid = false;
  }
  if (!/^\d{10}$/.test(data.phone)) {
    setError('regPhone', 'regPhoneErr', 'Enter a valid 10-digit phone number.'); valid = false;
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) {
    setError('regEmail', 'regEmailErr', 'Enter a valid email.'); valid = false;
  }
  if (data.password.length < 8) {
    setError('regPassword', 'regPasswordErr', 'Password must be at least 8 characters.'); valid = false;
  }
  if (data.password !== data.password_confirmation) {
    setError('regConfirm', 'regConfirmErr', 'Passwords do not match.'); valid = false;
  }

  if (!valid) return;

  const originalHtml = '<i class="bi bi-rocket-takeoff"></i> Start Free Trial';
  setLoading('registerBtn', true, originalHtml);

  $.ajax({
    url: API_BASE + '/auth/register',
    method: 'POST',
    contentType: 'application/json',
    headers: { 'Accept': 'application/json' },
    data: JSON.stringify(data),

    success: function(res) {
      if (res.success) {
        saveAuth(res.token, res.user);
        showAlert('success',
          '🎉 Welcome to KBizz! Your 14-day trial has started. Redirecting to dashboard…'
        );
        setTimeout(function() {
          window.location.href = '/dashboard';
        }, 1800);
      }
    },

    error: function(xhr) {
      setLoading('registerBtn', false, originalHtml);
      const res = xhr.responseJSON;

      if (xhr.status === 422 && res.errors) {
        // Map errors from API to form fields
        const errMap = {
          'email':          ['regEmail', 'regEmailErr'],
          'company_email':  ['companyEmail', 'companyEmailErr'],
          'company_phone':  ['companyPhone', 'companyPhoneErr'],
          'company_name':   ['companyName', 'companyNameErr'],
          'company_type':   ['companyType', 'companyTypeErr'],
          'name':           ['regName', 'regNameErr'],
          'phone':          ['regPhone', 'regPhoneErr'],
          'password':       ['regPassword', 'regPasswordErr'],
        };
        $.each(res.errors, function(field, messages) {
          if (errMap[field]) {
            setError(errMap[field][0], errMap[field][1], messages[0]);
          }
        });
        showAlert('error', 'Please fix the errors above.');
      } else {
        showAlert('error', res?.message || 'Registration failed. Please try again.');
      }
    }
  });
});

// ──────────────────────────────────────────────
// REDIRECT IF ALREADY LOGGED IN
// ──────────────────────────────────────────────
$(document).ready(function() {
  const token = getToken();
  if (token) {
    // Verify token is still valid
    $.ajax({
      url: API_BASE + '/auth/me',
      method: 'GET',
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer ' + token
      },
      success: function(res) {
        if (res.success) {
          window.location.href = res.user.role === 'super_admin'
            ? '/admin/dashboard'
            : '/dashboard';
        }
      },
      error: function() {
        // Token invalid — clear storage and stay on login page
        localStorage.removeItem('kbizz_token');
        localStorage.removeItem('kbizz_user');
      }
    });
  }
});
</script>
</body>
</html>