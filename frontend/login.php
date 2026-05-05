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
    <title>Login — Autonova</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
    <style>
        /* Login Page Specific Styles */
        .auth-split {
            display: flex;
            min-height: 100vh;
        }

        .auth-split-left {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem;
            background: linear-gradient(135deg, #1e3a5f 0%, #0d2137 50%, #1a365d 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }

        .auth-split-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .auth-split-right {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem;
            background: var(--bg-primary);
        }

        .auth-brand-large {
            font-family: 'Cormorant Garamond', serif;
            font-size: 4rem;
            font-weight: 300;
            letter-spacing: 0.15em;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
        }

        .auth-brand-large span {
            color: #d4a574;
        }

        .auth-tagline {
            font-size: 1rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .auth-features {
            margin-top: 4rem;
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 400px;
        }

        .auth-feature {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1rem;
            background: var(--border-subtle);
            border-radius: 12px;
            border: 1px solid var(--border-medium);
        }

        .auth-feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(212, 165, 116, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .auth-feature-text h3 {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
        }

        .auth-feature-text p {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        /* Right side form styles */
        .auth-card {
            width: 100%;
            max-width: 440px;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .auth-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.25rem;
            font-weight: 400;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .auth-subtitle {
            font-size: 1rem;
            color: var(--text-secondary);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            font-size: 1rem;
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        .form-input::placeholder {
            color: var(--text-muted);
        }

        .input-wrap {
            position: relative;
        }

        .eye-btn {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            padding: 0.25rem;
            transition: color 0.2s;
        }

        .eye-btn:hover {
            color: var(--text-secondary);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: var(--text-secondary);
            cursor: pointer;
        }

        .remember-me input[type="checkbox"] {
            width: 1rem;
            height: 1rem;
            accent-color: #3b82f6;
        }

        .forgot-link {
            font-size: 0.875rem;
            color: #3b82f6;
            font-weight: 500;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: #2563eb;
            text-decoration: underline;
        }

        .btn-primary {
            width: 100%;
            padding: 1rem;
            font-size: 1rem;
            font-weight: 500;
            color: white;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 12px -2px rgba(59, 130, 246, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-primary .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            margin-right: 0.5rem;
            vertical-align: middle;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 1.5rem 0;
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border-subtle);
        }

        .divider span {
            padding: 0 1rem;
        }

        .auth-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-subtle);
        }

        .auth-footer p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .auth-footer a {
            color: #3b82f6;
            font-weight: 600;
            transition: color 0.2s;
        }

        .auth-footer a:hover {
            color: #2563eb;
            text-decoration: underline;
        }

        /* Alert styles */
        .alert {
            padding: 1rem;
            border-radius: 10px;
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
            display: none;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .auth-split {
                flex-direction: column;
            }

            .auth-split-left {
                min-height: 280px;
                padding: 2rem;
            }

            .auth-split-right {
                padding: 2rem 1.5rem;
            }

            .auth-brand-large {
                font-size: 2.5rem;
            }

            .auth-features {
                display: none;
            }
        }

        @media (max-width: 640px) {
            .auth-title {
                font-size: 1.75rem;
            }

            .auth-card {
                padding: 0 0.5rem;
            }
        }
    </style>
</head>
<body>

<div class="auth-split">
    <!-- Left Panel -->
    <div class="auth-split-left">
        <div class="auth-brand-large">AUTO<span>NOVA</span></div>
        <p class="auth-tagline">Precision Vehicle Services</p>

        <div class="auth-features">
            <div class="auth-feature">
                <div class="auth-feature-icon">⚡</div>
                <div class="auth-feature-text">
                    <h3>Quick & Easy Booking</h3>
                    <p>Book your service in under 2 minutes</p>
                </div>
            </div>
            <div class="auth-feature">
                <div class="auth-feature-icon">🔒</div>
                <div class="auth-feature-text">
                    <h3>Secure Payments</h3>
                    <p>Your data is always protected</p>
                </div>
            </div>
            <div class="auth-feature">
                <div class="auth-feature-icon">📱</div>
                <div class="auth-feature-text">
                    <h3>Live Tracking</h3>
                    <p>Monitor your vehicle's progress</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel -->
    <div class="auth-split-right">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in to access your account</p>
            </div>

            <div class="alert alert-error" id="alertError"></div>
            <div class="alert alert-success" id="alertSuccess"></div>

            <form id="loginForm" onsubmit="event.preventDefault(); handleLogin();">
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input class="form-input" type="email" id="email" placeholder="you@example.com" autocomplete="email" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrap">
                        <input class="form-input" type="password" id="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button type="button" class="eye-btn" onclick="togglePassword()" aria-label="Toggle password visibility">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" id="remember">
                        Remember me
                    </label>
                    <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="btn-primary" id="btnLogin">
                    Sign In
                </button>
            </form>

            <div class="divider">
                <span>or</span>
            </div>

            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php">Create one</a></p>
            </div>
        </div>
    </div>
</div>

<script>
async function handleLogin() {
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const btn      = document.getElementById('btnLogin');

    hideAlerts();

    if (!email || !password) {
        showAlert('error', 'Please enter your email and password.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Signing in...';

    const formData = new FormData();
    formData.append('action',   'login');
    formData.append('email',    email);
    formData.append('password', password);

    try {
        const res  = await fetch('../backend/auth.php', { method: 'POST', body: formData });
        const text = await res.text();
        let data;
        try {
            const j = text.indexOf('{');
            data = JSON.parse(j >= 0 ? text.slice(j) : '{}');
        } catch (_) {
            data = { success: false, message: 'Something went wrong. Please try again.' };
        }

        if (data.success) {
            showAlert('success', 'Login successful! Redirecting...');
            setTimeout(() => window.location.href = data.redirect, 800);
        } else {
            showAlert('error', data.message || 'Invalid email or password.');
            btn.disabled = false;
            btn.innerHTML = 'Sign In';
        }
    } catch (err) {
        showAlert('error', 'Network error. Please try again.');
        btn.disabled = false;
        btn.innerHTML = 'Sign In';
    }
}

function togglePassword() {
    const input  = document.getElementById('password');
    const type   = input.type === 'password' ? 'text' : 'password';
    input.type   = type;
}

function showAlert(type, msg) {
    const el = document.getElementById(type === 'error' ? 'alertError' : 'alertSuccess');
    el.textContent = msg;
    el.style.display = 'block';
}

function hideAlerts() {
    document.getElementById('alertError').style.display   = 'none';
    document.getElementById('alertSuccess').style.display = 'none';
}
</script>
<script src="assets/js/theme.js"></script>
</body>
</html>
