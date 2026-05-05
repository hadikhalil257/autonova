<?php
require_once __DIR__ . '/../backend/config.php';

if (isLoggedIn()) {
    redirect(isAdmin()
        ? 'frontend/admin/dashboard.php'
        : 'frontend/customer/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — Autonova</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
    <style>
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg-primary);
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 2rem;
        }

        body::before {
            content: '';
            position: fixed; inset: 0; z-index: 0;
            background:
                radial-gradient(ellipse 70% 60% at 20% 40%, #131d30 0%, transparent 60%),
                radial-gradient(ellipse 50% 70% at 80% 70%, #0e1824 0%, transparent 55%);
        }

        .wave-bg {
            position: fixed; bottom: 0; left: 0; width: 100%; z-index: 0; opacity: .1;
        }

        .card {
            position: relative; z-index: 1;
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: 12px; padding: 2.5rem;
            width: 100%; max-width: 420px;
            box-shadow: 0 30px 80px rgba(0,0,0,.4);
        }

        .steps {
            display: flex; align-items: center; gap: 0;
            margin-bottom: 2.2rem;
        }
        .step-dot {
            width: 28px; height: 28px; border-radius: 50%;
            border: 2px solid var(--border-medium);
            display: flex; align-items: center; justify-content: center;
            font-size: .65rem; color: var(--text-muted);
            transition: all .3s; flex-shrink: 0;
        }
        .step-dot.done   { background: var(--accent); border-color: var(--accent); color: var(--bg-primary); }
        .step-dot.active { border-color: var(--accent); color: var(--accent); }
        .step-line { flex: 1; height: 1px; background: var(--border-light); transition: background .3s; }
        .step-line.done { background: rgba(201,168,76,.35); }
        .step-text {
            font-size: .62rem; color: var(--text-muted); letter-spacing: .08em;
            white-space: nowrap; transition: color .3s;
        }
        .step-text.active { color: var(--accent); }
        .step-wrap { display: flex; flex-direction: column; align-items: center; gap: .4rem; }

        .brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.1rem; font-weight: 300;
            color: rgba(255,255,255,.4); letter-spacing: .14em;
            text-align: center; margin-bottom: 2rem; text-decoration: none;
            display: block;
        }
        .brand:hover { color: rgba(255,255,255,.7); }

        .form-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem; font-weight: 300; color: var(--text-primary);
            letter-spacing: .03em; margin-bottom: .35rem;
        }
        .form-sub {
            font-size: .75rem; color: var(--text-muted); margin-bottom: 2rem; line-height: 1.6;
        }

        .input-group { margin-bottom: 1.2rem; position: relative; }
        .input-label {
            display: block; font-size: .63rem; color: var(--text-muted);
            letter-spacing: .2em; text-transform: uppercase; margin-bottom: .45rem;
        }
        .input-field {
            width: 100%; background: var(--bg-tertiary);
            border: 1px solid var(--border-light);
            color: var(--text-primary); font-family: 'DM Sans', sans-serif;
            font-size: .87rem; padding: .75rem 1rem;
            border-radius: 5px; outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .input-field.has-toggle { padding-right: 3rem; }
        .input-field:focus {
            border-color: rgba(201,168,76,.5);
            box-shadow: 0 0 0 3px rgba(201,168,76,.07);
        }
        .input-field::placeholder { color: #3d4657; }

        .input-wrap { position: relative; display: block; }
        .eye-btn {
            position: absolute;
            right: .85rem;
            top: 50%;
            transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: var(--text-muted); padding: 0; line-height: 1;
            transition: color .2s; z-index: 2;
        }
        .eye-btn:hover { color: var(--accent); }
        .eye-btn svg { width: 18px; height: 18px; display: block; }

        .strength-wrap { margin-top: .4rem; height: 3px; background: var(--border-subtle); border-radius: 2px; overflow: hidden; }
        .strength-bar  { height: 100%; width: 0; border-radius: 2px; transition: width .3s, background .3s; }
        .strength-hint { font-size: .63rem; color: var(--text-muted); margin-top: .3rem; }

        .btn-primary {
            width: 100%; background: linear-gradient(135deg, var(--accent), var(--accent));
            color: var(--bg-primary); font-family: 'DM Sans', sans-serif;
            font-weight: 500; font-size: .78rem; letter-spacing: .18em;
            text-transform: uppercase; padding: .85rem;
            border: none; border-radius: 5px; cursor: pointer;
            margin-top: .4rem; transition: opacity .2s, transform .15s;
        }
        .btn-primary:hover   { opacity: .88; transform: translateY(-1px); }
        .btn-primary:active  { transform: translateY(0); }
        .btn-primary:disabled { opacity: .5; cursor: not-allowed; transform: none; }

        .alert { padding: .7rem 1rem; border-radius: 5px; font-size: .78rem; margin-bottom: 1.1rem; display: none; }
        .alert-error   { background: rgba(220,53,69,.12); border: 1px solid rgba(220,53,69,.3); color: #f08080; }
        .alert-success { background: rgba(201,168,76,.1);  border: 1px solid rgba(201,168,76,.3); color: var(--accent); }

        .gold-line { width: 40px; height: 1px; background: linear-gradient(90deg,var(--accent),transparent); margin: 1.8rem 0; }

        .back-link {
            display: block; text-align: center; margin-top: 1.4rem;
            font-size: .75rem; color: var(--text-muted); text-decoration: none; transition: color .2s;
        }
        .back-link:hover { color: var(--accent); }

        .spinner {
            display: inline-block; width: 13px; height: 13px;
            border: 2px solid rgba(13,17,23,.3); border-top-color: var(--bg-primary);
            border-radius: 50%; animation: spin .6s linear infinite;
            margin-right: .4rem; vertical-align: middle;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .success-screen {
            display: none; text-align: center; padding: 1rem 0;
        }
        .success-icon {
            width: 60px; height: 60px; border-radius: 50%;
            background: rgba(46,204,113,.1); border: 1px solid rgba(46,204,113,.25);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; margin: 0 auto 1.2rem;
        }

        .step-panel { display: none; }
        .step-panel.active { display: block; animation: fadeUp .3s ease; }
        @keyframes fadeUp { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }

        .card { animation: fadeUp .4s ease; }
    </style>
</head>
<body>

<svg class="wave-bg" viewBox="0 0 1440 200" xmlns="http://www.w3.org/2000/svg">
    <path fill="#c9a84c" d="M0,100 C360,160 1080,40 1440,100 L1440,200 L0,200 Z"/>
</svg>

<div class="card">

    <a href="login.php" class="brand">AUTONOVA</a>

    <div class="steps">
        <div class="step-wrap">
            <div class="step-dot active" id="dot1">1</div>
            <div class="step-text active" id="txt1">Verify</div>
        </div>
        <div class="step-line" id="line1"></div>
        <div class="step-wrap">
            <div class="step-dot" id="dot2">2</div>
            <div class="step-text" id="txt2">New Password</div>
        </div>
        <div class="step-line" id="line2"></div>
        <div class="step-wrap">
            <div class="step-dot" id="dot3">3</div>
            <div class="step-text" id="txt3">Done</div>
        </div>
    </div>

    <div class="step-panel active" id="step1">
        <div class="form-title">Forgot password?</div>
        <div class="form-sub">
            Enter the email address linked to your account and we'll verify it.
        </div>

        <div class="alert alert-error" id="s1Error"></div>

        <div class="input-group">
            <label class="input-label" for="resetEmail">Email Address</label>
            <input class="input-field" type="email" id="resetEmail"
                   placeholder="you@example.com" autocomplete="email">
        </div>

        <button class="btn-primary" id="btnStep1" onclick="handleStep1()">
            Verify Email
        </button>

        <a href="login.php" class="back-link">← Back to Sign In</a>
    </div>

    <div class="step-panel" id="step2">
        <div class="form-title">Set new password</div>
        <div class="form-sub" id="s2Sub">
            Choose a strong new password for your account.
        </div>

        <div class="alert alert-error" id="s2Error"></div>

        <div class="input-group">
            <label class="input-label" for="newPass">New Password</label>
            <div class="input-wrap">
                <input class="input-field has-toggle" type="password" id="newPass"
                       placeholder="Min. 8 characters"
                       oninput="checkStrength(this.value)">
                <button class="eye-btn" type="button" onclick="toggleEye('newPass','eyeNew')" id="eyeNew">
                    <?= eyeSvg('open') ?>
                </button>
            </div>
            <div class="strength-wrap"><div class="strength-bar" id="strengthBar"></div></div>
            <div class="strength-hint" id="strengthHint"></div>
        </div>

        <div class="input-group">
            <label class="input-label" for="confirmPass">Confirm Password</label>
            <div class="input-wrap">
                <input class="input-field has-toggle" type="password" id="confirmPass"
                       placeholder="Repeat new password">
                <button class="eye-btn" type="button" onclick="toggleEye('confirmPass','eyeConf')" id="eyeConf">
                    <?= eyeSvg('open') ?>
                </button>
            </div>
        </div>

        <button class="btn-primary" id="btnStep2" onclick="handleStep2()">
            Update Password
        </button>
    </div>

    <div class="step-panel" id="step3">
        <div class="success-screen" id="successScreen" style="display:block;">
            <div class="success-icon">✓</div>
            <div style="font-family:'Cormorant Garamond',serif;font-size:1.7rem;font-weight:300;color:var(--text-primary);margin-bottom:.5rem;">
                Password updated!
            </div>
            <div style="font-size:.78rem;color:var(--text-muted);line-height:1.7;margin-bottom:1.8rem;">
                Your password has been reset successfully.<br>
                You can now sign in with your new password.
            </div>
            <button class="btn-primary" style="max-width:240px;margin:0 auto;"
                    onclick="window.location.href='login.php'">
                Go to Sign In
            </button>
        </div>
    </div>

</div>

<?php
function eyeSvg(string $state): string {
    if ($state === 'open') {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>';
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/>
        <path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/>
        <line x1="1" y1="1" x2="23" y2="23"/>
    </svg>';
}
?>

<script>
let verifiedEmail = '';
let eyeStates = { newPass: 'closed', confirmPass: 'closed' };

const openEye  = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
const closedEye = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;

function toggleEye(inputId, btnId) {
    const input = document.getElementById(inputId);
    const btn   = document.getElementById(btnId);
    const isHidden = input.type === 'password';
    input.type   = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden ? closedEye : openEye;
}

async function handleStep1() {
    const email = document.getElementById('resetEmail').value.trim();
    const btn   = document.getElementById('btnStep1');
    const err   = document.getElementById('s1Error');

    err.style.display = 'none';

    if (!email) { showAlert(err, 'Please enter your email address.'); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showAlert(err, 'Please enter a valid email address.'); return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Verifying...';

    const fd = new FormData();
    fd.append('action', 'verify_email');
    fd.append('email',  email);

    const res  = await fetch('../backend/auth.php', { method:'POST', body:fd });
    const text = await res.text();
    let data;
    try {
        const j = text.indexOf('{');
        data = JSON.parse(j >= 0 ? text.slice(j) : '{}');
    } catch(_) { data = { success: false, message: 'Something went wrong. Please try again.' }; }

    if (data.success) {
        verifiedEmail = email;
        document.getElementById('s2Sub').textContent = `Resetting password for: ${email}`;
        goToStep(2);
    } else {
        showAlert(err, data.message || 'No account found with that email.');
        btn.disabled  = false;
        btn.innerHTML = 'Verify Email';
    }
}

async function handleStep2() {
    const np  = document.getElementById('newPass').value;
    const cp  = document.getElementById('confirmPass').value;
    const btn = document.getElementById('btnStep2');
    const err = document.getElementById('s2Error');

    err.style.display = 'none';

    if (!np || !cp)     { showAlert(err, 'Please fill in both password fields.'); return; }
    if (np.length < 8)  { showAlert(err, 'Password must be at least 8 characters.'); return; }
    if (np !== cp)      { showAlert(err, 'Passwords do not match.'); return; }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Updating...';

    const fd = new FormData();
    fd.append('action',       'reset_password');
    fd.append('email',        verifiedEmail);
    fd.append('new_password', np);

    const res2  = await fetch('../backend/auth.php', { method:'POST', body:fd });
    const text2 = await res2.text();
    let data2;
    try {
        const j = text2.indexOf('{');
        data2 = JSON.parse(j >= 0 ? text2.slice(j) : '{}');
    } catch(_) {
        showAlert(err, 'Unexpected response from server. Check your PHP error log.');
        console.error('Raw response:', text2);
        btn.disabled  = false;
        btn.innerHTML = 'Update Password';
        return;
    }

    if (data2.success) {
        goToStep(3);
    } else {
        showAlert(err, data2.message || 'Could not update password. Please try again.');
        btn.disabled  = false;
        btn.innerHTML = 'Update Password';
    }
}

function checkStrength(pw) {
    let score = 0;
    if (pw.length >= 8)           score++;
    if (/[A-Z]/.test(pw))         score++;
    if (/[0-9]/.test(pw))         score++;
    if (/[^A-Za-z0-9]/.test(pw))  score++;

    const lvl = [
        { pct:'0%',   color:'transparent', text:'' },
        { pct:'25%',  color:'#e74c3c',     text:'Weak' },
        { pct:'50%',  color:'#e67e22',     text:'Fair' },
        { pct:'75%',  color:'#f1c40f',     text:'Good' },
        { pct:'100%', color:'#2ecc71',     text:'Strong' },
    ][score];

    const bar  = document.getElementById('strengthBar');
    const hint = document.getElementById('strengthHint');
    bar.style.width      = lvl.pct;
    bar.style.background = lvl.color;
    hint.textContent     = lvl.text;
    hint.style.color     = lvl.color;
}

function goToStep(n) {
    document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('step' + n).classList.add('active');

    for (let i = 1; i <= 3; i++) {
        const dot  = document.getElementById('dot'  + i);
        const txt  = document.getElementById('txt'  + i);
        if (i < n) {
            dot.className  = 'step-dot done';
            dot.textContent = '✓';
            txt.className  = 'step-text';
        } else if (i === n) {
            dot.className  = 'step-dot active';
            dot.textContent = String(i);
            txt.className  = 'step-text active';
        } else {
            dot.className  = 'step-dot';
            dot.textContent = String(i);
            txt.className  = 'step-text';
        }
    }
    for (let i = 1; i <= 2; i++) {
        document.getElementById('line' + i).className =
            'step-line' + (i < n ? ' done' : '');
    }
}

function showAlert(el, msg) {
    el.textContent   = msg;
    el.style.display = 'block';
}

document.addEventListener('keydown', e => {
    if (e.key !== 'Enter') return;
    const s1 = document.getElementById('step1');
    const s2 = document.getElementById('step2');
    if (s1.classList.contains('active')) handleStep1();
    if (s2.classList.contains('active')) handleStep2();
});
</script>
<script src="assets/js/theme.js"></script>
</body>
</html>
