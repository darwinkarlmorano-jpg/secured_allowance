<?php

require_once 'db_connect.php';
require_once 'functions.php';

// Validate request and CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !checkCsrf()) {
    flash('Invalid security token.', 'error');
    redirectTo('../frontend/index.php');
}

// Get OTP details
$purpose = $_POST['purpose'] ?? '';

if (($_POST['action'] ?? '') === 'resend') {
    if (!in_array($purpose, ['login', 'registration'], true)) {
        flash('Invalid verification request.', 'error');
        redirectTo('../frontend/index.php');
    }
    $status = otpResendStatus($purpose);
    if (!$status['allowed']) {
        flash($status['reason'], 'error');
        redirectTo('../frontend/verify.php?purpose=' . urlencode($purpose));
    }
    $key = $purpose === 'login' ? 'pending_login_email' : 'pending_email';
    $email = strtolower(trim($_SESSION[$key] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Verification session expired.', 'error');
        redirectTo('../frontend/index.php');
    }
    $code = issueOtp($conn, $email, $purpose, true);
    $subject = $purpose === 'login' ? 'AMS login verification code' : 'AMS email verification';
    sendSecurityEmail($email, $subject, 'Your AMS verification code is '.$code.'. It expires in '.OTP_MINUTES.' minutes. If you did not request this code, ignore this email and consider changing your password.');
    audit($conn, 'OTP_SENT', $email, null, 'resend');
    flash('A new verification code was sent.', 'success');
    redirectTo('../frontend/verify.php?purpose=' . urlencode($purpose));
}
if (!in_array($purpose, ['login', 'registration'], true)) {
    flash('Invalid verification request.', 'error');
    redirectTo('../frontend/index.php');
}

$key = $purpose === 'login'
    ? 'pending_login_email'
    : 'pending_email';

$email = strtolower(trim($_SESSION[$key] ?? ''));
$code = trim($_POST['otp'] ?? '');

// Confirm that the pending login session belongs to the same active account.
if ($purpose === 'login') {
    $pendingUserId = filter_var(
        $_SESSION['pending_login_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$pendingUserId || $pendingUserId < 1) {
        unset(
            $_SESSION['pending_login_email'],
            $_SESSION['pending_login_id'],
            $_SESSION['pending_login_name'],
            $_SESSION['pending_login_role']
        );

        flash('Login verification session expired. Please log in again.', 'error');
        redirectTo('../frontend/index.php');
    }

    $checkUser = $conn->prepare(
        'SELECT id FROM users
         WHERE id = ? AND email = ? AND is_active = 1 AND email_verified = 1
         LIMIT 1'
    );

    $checkUser->bind_param('is', $pendingUserId, $email);
    $checkUser->execute();

    if (!$checkUser->get_result()->fetch_assoc()) {
        unset(
            $_SESSION['pending_login_email'],
            $_SESSION['pending_login_id'],
            $_SESSION['pending_login_name'],
            $_SESSION['pending_login_role']
        );

        flash('Account verification session is invalid. Please log in again.', 'error');
        redirectTo('../frontend/index.php');
    }
}

// Validate email and OTP
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !preg_match('/^\d{6}$/', $code) ||
    !verifyOtp($conn, $email, $purpose, $code)
) {
    audit($conn, 'OTP_FAILED', $email);

    flash('Invalid or expired verification code.', 'error');

    redirectTo(
        '../frontend/verify.php?purpose=' . urlencode($purpose)
    );
}

// Registration verification
if ($purpose === 'registration') {
    $s = $conn->prepare(
        'UPDATE users
        SET email_verified = 1
        WHERE email = ?'
    );

    $s->bind_param('s', $email);
    $s->execute();

    unset($_SESSION['pending_email']);

    audit($conn, 'ACCOUNT_VERIFIED', $email);

    flash('Email verified. You can now log in.', 'success');

    redirectTo('../frontend/index.php');
}

// Login verification
if ($purpose === 'login') {
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $_SESSION['pending_login_id'];
    $_SESSION['full_name'] = $_SESSION['pending_login_name'];
    $_SESSION['role'] = $_SESSION['pending_login_role'] ?? 'user';

    unset(
        $_SESSION['pending_login_email'],
        $_SESSION['pending_login_id'],
        $_SESSION['pending_login_name'],
        $_SESSION['pending_login_role']
    );

    audit(
        $conn,
        'login_success',
        $email,
        $_SESSION['user_id']
    );

    redirectTo($_SESSION['role'] === 'admin' ? '../frontend/admin_security.php' : '../frontend/dashboard.php');
}

redirectTo('../frontend/index.php');

?>