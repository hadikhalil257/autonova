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
    <title>Create Account — Autonova</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/assets/css/style.css">
    <style>
        /* Register Page Specific Styles */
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
            flex: 1.2;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem;
            background: var(--bg-primary);
            overflow-y: auto;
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

        .auth-steps {
            margin-top: 4rem;
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 360px;
        }

        .auth-step {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1.25rem;
            background: var(--border-subtle);
            border-radius: 12px;
            border: 1px solid var(--border-medium);
        }

        .auth-step-num {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(212, 165, 116, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Cormorant Garamond', serif;
            font-size: 1rem;
            font-weight: 500;
            flex-shrink: 0;
        }

        .auth-step-content h3 {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
        }

        .auth-step-content p {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        /* Right side form */
        .auth-card {
            width: 100%;
            max-width: 520px;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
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

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-col-full {
            grid-column: span 2;
        }

        .form-group {
            margin-bottom: 1.25rem;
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

        /* Password strength */
        .password-strength {
            margin-top: 0.5rem;
        }

        .strength-bar {
            height: 4px;
            background: var(--border-subtle);
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            border-radius: 2px;
            transition: all 0.3s;
        }

        .strength-fill.weak { background: #ef4444; width: 33%; }
        .strength-fill.medium { background: #f59e0b; width: 66%; }
        .strength-fill.strong { background: #22c55e; width: 100%; }

        .strength-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        /* Terms checkbox */
        .terms-check {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin: 1.5rem 0;
        }

        .terms-check input[type="checkbox"] {
            width: 1.125rem;
            height: 1.125rem;
            accent-color: #3b82f6;
            margin-top: 0.125rem;
            cursor: pointer;
        }

        .terms-check label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            line-height: 1.5;
            cursor: pointer;
        }

        .terms-check a {
            color: #3b82f6;
            font-weight: 500;
        }

        .terms-check a:hover {
            text-decoration: underline;
        }

        /* Submit button */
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

        /* Footer */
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
                min-height: 240px;
                padding: 2rem;
            }

            .auth-split-right {
                padding: 2rem 1.5rem;
            }

            .auth-brand-large {
                font-size: 2.5rem;
            }

            .auth-steps {
                display: none;
            }
        }

        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-col-full {
                grid-column: span 1;
            }

            .auth-title {
                font-size: 1.75rem;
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

        <div class="auth-steps">
            <div class="auth-step">
                <div class="auth-step-num">1</div>
                <div class="auth-step-content">
                    <h3>Create Your Account</h3>
                    <p>Sign up in just a few simple steps</p>
                </div>
            </div>
            <div class="auth-step">
                <div class="auth-step-num">2</div>
                <div class="auth-step-content">
                    <h3>Book Your Service</h3>
                    <p>Choose from our wide range of services</p>
                </div>
            </div>
            <div class="auth-step">
                <div class="auth-step-num">3</div>
                <div class="auth-step-content">
                    <h3>Track in Real-Time</h3>
                    <p>Monitor your vehicle's progress live</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel -->
    <div class="auth-split-right">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Join thousands of satisfied customers</p>
            </div>

            <div class="alert alert-error" id="alertError"></div>
            <div class="alert alert-success" id="alertSuccess"></div>

            <form id="registerForm" onsubmit="event.preventDefault(); handleRegister();">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="full_name">Full Name</label>
                        <input class="form-input" type="text" id="full_name" placeholder="John Doe" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number</label>
                        <input class="form-input" type="tel" id="phone" placeholder="+1 (555) 000-0000">
                    </div>

                    <div class="form-group form-col-full">
                        <label class="form-label" for="email">Email Address</label>
                        <input class="form-input" type="email" id="email" placeholder="you@example.com" required>
                    </div>

                    <div class="form-group form-col-full">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-wrap">
                            <input class="form-input" type="password" id="password" placeholder="Create a strong password" required>
                            <button type="button" class="eye-btn" onclick="togglePassword('password')" aria-label="Toggle password visibility">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <div class="strength-label" id="strengthLabel"></div>
                        </div>
                    </div>

                    <div class="form-group form-col-full">
                        <label class="form-label" for="confirm_password">Confirm Password</label>
                        <div class="input-wrap">
                            <input class="form-input" type="password" id="confirm_password" placeholder="Confirm your password" required>
                            <button type="button" class="eye-btn" onclick="togglePassword('confirm_password')" aria-label="Toggle password visibility">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="terms-check">
                    <input type="checkbox" id="terms" required>
                    <label for="terms">I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and <a href="privacy.php" target="_blank">Privacy Policy</a></label>
                </div>

                <button type="submit" class="btn-primary" id="btnRegister">
                    Create Account
                </button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Sign in</a></p>
            </div>
        </div>
    </div>
</div>

<script>
// Password strength checker
const passwordInput = document.getElementById('password');
const strengthFill = document.getElementById('strengthFill');
const strengthLabel = document.getElementById('strengthLabel');

passwordInput.addEventListener('input', function() {
    const password = this.value;
    let strength = 0;

    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;

    strengthFill.className = 'strength-fill';

    if (password.length === 0) {
        strengthLabel.textContent = '';
    } else if (strength <= 1) {
        strengthFill.classList.add('weak');
        strengthLabel.textContent = 'Weak password';
        strengthLabel.style.color = '#ef4444';
    } else if (strength === 2) {
        strengthFill.classList.add('medium');
        strengthLabel.textContent = 'Medium strength';
        strengthLabel.style.color = '#f59e0b';
    } else {
        strengthFill.classList.add('strong');
        strengthLabel.textContent = 'Strong password';
        strengthLabel.style.color = '#22c55e';
    }
});

function togglePassword(fieldId) {
    const input = document.getElementById(fieldId);
    input.type = input.type === 'password' ? 'text' : 'password';
}

async function handleRegister() {
    const fullName = document.getElementById('full_name').value.trim();
    const email = document.getElementById('email').value.trim().toLowerCase();
    const phone = document.getElementById('phone').value.trim();
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const btn = document.getElementById('btnRegister');

    hideAlerts();

    // Validation
    if (!fullName || !email || !password) {
        showAlert('error', 'Please fill in all required fields.');
        return;
    }

    if (!email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
        showAlert('error', 'Please enter a valid email address.');
        return;
    }

    if (password.length < 8) {
        showAlert('error', 'Password must be at least 8 characters long.');
        return;
    }

    if (password !== confirm) {
        showAlert('error', 'Passwords do not match.');
        return;
    }

    if (!document.getElementById('terms').checked) {
        showAlert('error', 'Please accept the Terms of Service.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Creating account...';

    const formData = new FormData();
    formData.append('action', 'register');
    formData.append('full_name', fullName);
    formData.append('email', email);
    formData.append('phone', phone);
    formData.append('password', password);
    formData.append('confirm_password', confirm);

    try {
        const res = await fetch('../backend/auth.php', { method: 'POST', body: formData });
        const text = await res.text();
        let data;
        try {
            const j = text.indexOf('{');
            data = JSON.parse(j >= 0 ? text.slice(j) : '{}');
        } catch (_) {
            data = { success: false, message: 'Something went wrong. Please try again.' };
        }

        if (data.success) {
            showAlert('success', 'Account created successfully! Redirecting...');
            setTimeout(() => window.location.href = data.redirect || 'login.php', 1500);
        } else {
            showAlert('error', data.message || 'Registration failed. Please try again.');
            btn.disabled = false;
            btn.innerHTML = 'Create Account';
        }
    } catch (err) {
        showAlert('error', 'Network error. Please try again.');
        btn.disabled = false;
        btn.innerHTML = 'Create Account';
    }
}

function showAlert(type, msg) {
    const el = document.getElementById(type === 'error' ? 'alertError' : 'alertSuccess');
    el.textContent = msg;
    el.style.display = 'block';
}

function hideAlerts() {
    document.getElementById('alertError').style.display = 'none';
    document.getElementById('alertSuccess').style.display = 'none';
}
</script>
<script src="assets/js/theme.js"></script>
</body>
</html>
