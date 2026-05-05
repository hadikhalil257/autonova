@<?php ob_start();

require_once __DIR__ . '/config.php';

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'register':       handleRegister();        break;
    case 'login':          handleLogin();           break;
    case 'logout':         handleLogout();          break;
    case 'verify_email':   handleVerifyEmail();     break;
    case 'reset_password': handleResetPassword();   break;
    case 'activate':       handleToggleUser(true);  break;
    case 'deactivate':     handleToggleUser(false); break;
    case 'update_profile': handleUpdateProfile();   break;
    case 'upload_avatar':   handleUploadAvatar();    break;
    case 'delete_avatar':   handleDeleteAvatar();    break;
    case 'change_password':  handleChangePassword();   break;
    default:               jsonResponse(false, 'Invalid action.');
}

function handleRegister() {
    $db       = getDB();
    $fullName = preg_replace('/\s+/', ' ', strip_tags(trim($_POST['full_name'] ?? '')));
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $phone    = trim($_POST['phone']            ?? '');
    $password = $_POST['password']              ?? '';
    $confirm  = $_POST['confirm_password']      ?? '';

    if (empty($fullName) || empty($email) || empty($password))
        jsonResponse(false, 'Full name, email, and password are required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        jsonResponse(false, 'Please enter a valid email address.');
    if (strlen($password) < 8)
        jsonResponse(false, 'Password must be at least 8 characters.');
    if ($password !== $confirm)
        jsonResponse(false, 'Passwords do not match.');

    $stmt = $db->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) jsonResponse(false, 'An account with that email already exists.');

    $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->prepare('INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, "customer")')
       ->execute([$fullName, $email, $phone, $hashed]);
    $userId = (int)$db->lastInsertId();
    logAuth($db, $userId, 'REGISTER', "New customer: {$email}");
    jsonResponse(true, 'Account created successfully.', ['redirect' => FRONTEND_URL . '/login.php']);
}

function handleLogin() {
    $db       = getDB();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password))
        jsonResponse(false, 'Email and password are required.');

    $stmt = $db->prepare('SELECT user_id, full_name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        logAuth($db, null, 'LOGIN_FAILED', "Failed login: {$email}");
        jsonResponse(false, 'Invalid email or password.');
    }
    if (!(int)$user['is_active'])
        jsonResponse(false, 'Your account has been deactivated. Contact support.');

    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];

    logAuth($db, (int)$user['user_id'], 'LOGIN', "Logged in: {$email}");

    $redirect = $user['role'] === 'admin'
        ? FRONTEND_URL . '/admin/dashboard.php'
        : FRONTEND_URL . '/customer/dashboard.php';

    jsonResponse(true, 'Login successful.', ['redirect' => $redirect]);
}

function handleLogout() {
    if (isLoggedIn()) {
        $db = getDB();
        logAuth($db, (int)$_SESSION['user_id'], 'LOGOUT', "Logged out: {$_SESSION['email']}");
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    jsonResponse(true, 'Logged out.', ['redirect' => FRONTEND_URL . '/login.php']);
}

function handleVerifyEmail() {
    $db    = getDB();
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
        jsonResponse(false, 'Please enter a valid email address.');
    $stmt = $db->prepare('SELECT user_id, full_name, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(false, 'No account found with that email address.');
    if (!(int)$user['is_active']) jsonResponse(false, 'Account deactivated. Contact support.');
    $_SESSION['reset_email']       = $email;
    $_SESSION['reset_verified_at'] = time();
    logAuth($db, (int)$user['user_id'], 'PASSWORD_RESET_REQUEST', "Reset requested: {$email}");
    jsonResponse(true, 'Email verified.', ['full_name' => $user['full_name']]);
}

function handleResetPassword() {
    $db          = getDB();
    $email       = strtolower(trim($_POST['email']        ?? ''));
    $newPassword = $_POST['new_password'] ?? '';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
        jsonResponse(false, 'Invalid email address.');
    if (strlen($newPassword) < 8)
        jsonResponse(false, 'Password must be at least 8 characters.');
    $stmt = $db->prepare('SELECT user_id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(false, 'Account not found or deactivated.');
    $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->prepare('UPDATE users SET password_hash = ? WHERE email = ?')->execute([$hashed, $email]);
    unset($_SESSION['reset_email'], $_SESSION['reset_verified_at']);
    logAuth($db, (int)$user['user_id'], 'PASSWORD_RESET', "Password reset: {$email}");
    jsonResponse(true, 'Password updated successfully.');
}

function handleToggleUser($activate) {
    if (!isAdmin()) jsonResponse(false, 'Unauthorised.');
    $db     = getDB();
    $userId = (int)($_POST['user_id'] ?? 0);
    if (!$userId) jsonResponse(false, 'Invalid user ID.');
    $val = $activate ? 1 : 0;
    $db->prepare('UPDATE users SET is_active = ? WHERE user_id = ?')->execute([$val, $userId]);
    $word = $activate ? 'activated' : 'deactivated';
    logAuth($db, (int)$_SESSION['user_id'], 'USER_' . strtoupper($word), "Admin {$word} user #{$userId}");
    jsonResponse(true, "Account {$word}.");
}

function logAuth($db, $userId, $action, $desc) {
    try {
        $db->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)')
           ->execute([$userId, $action, $desc, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    } catch (Exception $e) {
        error_log('logAuth: ' . $e->getMessage());
    }
}


//  UPDATE PROFILE  (customer updates their own phone number)

function handleUpdateProfile() {
    if (!isLoggedIn()) {
        jsonResponse(false, 'Not logged in.');
    }
    $db      = getDB();
    $userId  = (int)$_SESSION['user_id'];
    $phone   = trim($_POST['phone'] ?? '');
    $name    = preg_replace('/\s+/', ' ', strip_tags(trim($_POST['full_name'] ?? '')));

    if (!$name) {
        jsonResponse(false, 'Full name cannot be empty.');
    }

    try {
        $db->prepare(
            'UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?'
        )->execute([$name, $phone ?: null, $userId]);

        // Refresh session name in case it changed
        $_SESSION['full_name'] = $name;

        logAuth($db, $userId, 'PROFILE_UPDATED', "Profile updated for user #{$userId}.");
        jsonResponse(true, 'Profile updated successfully.', ['full_name' => $name, 'phone' => $phone]);
    } catch (PDOException $e) {
        error_log('handleUpdateProfile: ' . $e->getMessage());
        jsonResponse(false, 'Failed to update profile.');
    }
}


//  UPLOAD AVATAR  (customer uploads profile picture)

function handleUploadAvatar() {
    if (!isLoggedIn()) jsonResponse(false, 'Not logged in.');

    if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(false, 'No file uploaded or upload error.');
    }

    $file     = $_FILES['avatar'];
    $userId   = (int)$_SESSION['user_id'];
    $maxSize  = 2 * 1024 * 1024; // 2MB

    // Validate size
    if ($file['size'] > $maxSize) {
        jsonResponse(false, 'Image must be under 2MB.');
    }

    // Validate type using mime (not just extension)
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mimeType, $allowed, true)) {
        jsonResponse(false, 'Only JPG, PNG, GIF, or WEBP images are allowed.');
    }

    // Build save path
    $ext      = match($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        default      => 'jpg'
    };
    $uploadDir = __DIR__ . '/../uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename  = 'avatar_' . $userId . '_' . time() . '.' . $ext;
    $savePath  = $uploadDir . $filename;
    $publicUrl = BASE_URL . '/uploads/avatars/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $savePath)) {
        jsonResponse(false, 'Failed to save image. Check folder permissions.');
    }

    // Delete old avatar file if exists
    $db   = getDB();
    $stmt = $db->prepare('SELECT profile_picture FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $old  = $stmt->fetchColumn();
    if ($old) {
        $oldPath = __DIR__ . '/../uploads/avatars/' . basename($old);
        if (file_exists($oldPath)) @unlink($oldPath);
    }

    // Save to DB
    $db->prepare('UPDATE users SET profile_picture = ? WHERE user_id = ?')
       ->execute([$publicUrl, $userId]);

    $_SESSION['profile_picture'] = $publicUrl;

    logAuth($db, $userId, 'AVATAR_UPLOADED', "Avatar updated for user #{$userId}.");
    jsonResponse(true, 'Profile picture updated.', ['url' => $publicUrl]);
}


//  DELETE AVATAR

function handleDeleteAvatar() {
    if (!isLoggedIn()) jsonResponse(false, 'Not logged in.');
    $db     = getDB();
    $userId = (int)$_SESSION['user_id'];

    $stmt = $db->prepare('SELECT profile_picture FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $old = $stmt->fetchColumn();
    if ($old) {
        $oldPath = __DIR__ . '/../uploads/avatars/' . basename($old);
        if (file_exists($oldPath)) @unlink($oldPath);
    }

    $db->prepare('UPDATE users SET profile_picture = NULL WHERE user_id = ?')->execute([$userId]);
    unset($_SESSION['profile_picture']);
    jsonResponse(true, 'Profile picture removed.');
}


//  CHANGE PASSWORD (secure update via current password)

function handleChangePassword() {
    if (!isLoggedIn()) jsonResponse(false, 'Not logged in.');
    $db          = getDB();
    $userId      = (int)$_SESSION['user_id'];
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password']     ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (empty($currentPass) || empty($newPass)) {
        jsonResponse(false, 'Please fill in all fields.');
    }
    if ($newPass !== $confirmPass) {
        jsonResponse(false, 'New passwords do not match.');
    }
    if (strlen($newPass) < 8) {
        jsonResponse(false, 'Password must be at least 8 characters.');
    }

    $stmt = $db->prepare('SELECT password_hash FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($currentPass, $user['password_hash'])) {
        logAuth($db, $userId, 'PASSWORD_CHANGE_FAILED', 'Invalid current password attempt');
        jsonResponse(false, 'Incorrect current password.');
    }

    $hashed = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([$hashed, $userId]);
    
    logAuth($db, $userId, 'PASSWORD_CHANGED', "Secure password update for user #{$userId}");
    jsonResponse(true, 'Password updated successfully.');
}
