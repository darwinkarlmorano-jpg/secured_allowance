<?php
require_once 'db_connect.php';
require_once 'functions.php';

if (isset($_GET['logout'])) {
    audit($conn, 'logout', null, $_SESSION['user_id'] ?? null);
    session_unset();
    session_destroy();
    redirectTo('../frontend/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !checkCsrf()) {
    flash('Invalid security token.', 'error');
    redirectTo('../frontend/index.php');
}

if (isIpBlocked($conn)) {
    audit($conn, 'ip_blocked', null, null, 'IP threshold reached');
    flash('This IP address is temporarily blocked because of repeated failed log-ins. Try again later.', 'error');
    redirectTo('../frontend/index.php');
}

$identifier = strtolower(trim($_POST['identifier'] ?? $_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$captchaValid = checkCaptcha();

if ($identifier === '' || $password === '' || !$captchaValid) {
    $ipAttempts = recordIpFailure($conn);
    audit($conn, 'CAPTCHA_FAILED', $identifier, null, "IP attempt {$ipAttempts}");
    if ($ipAttempts >= IP_BLOCK_THRESHOLD) {
        blockIp($conn);
        audit($conn, 'ip_blocked', $identifier, null, '10 failures in 10 minutes');
    }
    flash('Invalid CAPTCHA or login details.', 'error');
    redirectTo('../frontend/index.php');
}

$lookup = $identifier;
$statement = $conn->prepare('SELECT id,full_name,username,email,password,role,email_verified,is_active FROM users WHERE email=? OR username=? LIMIT 1');
$statement->bind_param('ss', $lookup, $lookup);
$statement->execute();
$user = $statement->get_result()->fetch_assoc();
$email = $user['email'] ?? $identifier;
$security = getAccountSecurity($conn, $email);

if ($security && !empty($security['locked_until']) && (int)$security['lockout_remaining'] > 0) {
    // Calculate the remaining time in MySQL to avoid PHP/MySQL timezone differences.
    $seconds = (int)$security['lockout_remaining'];
    $_SESSION['lockout_until'] = time() + $seconds;
    // The login page displays the dedicated lockout alert; do not add a duplicate flash alert.
    redirectTo('../frontend/index.php');
}

if (!$user || !password_verify($password, $user['password']) || !(int)$user['is_active']) {
    $attempts = recordFailedLogin($conn, $email);
    $ipAttempts = recordIpFailure($conn);
    audit($conn, 'LOGIN_FAILED', $email, $user['id'] ?? null, "account attempt {$attempts}; IP attempt {$ipAttempts}");

    if ($ipAttempts >= IP_BLOCK_THRESHOLD) {
        blockIp($conn);
        audit($conn, 'ip_blocked', $email, $user['id'] ?? null, '10 failures in 10 minutes');
    }
    if ($attempts >= FAILED_BEFORE_FORGOT) {
        $_SESSION['show_forgot'] = true;
    }
    if (shouldLockout($attempts)) {
        $lockSeconds = lockoutSeconds($attempts);
        lockAccount($conn, $email, $lockSeconds);
        $_SESSION['lockout_until'] = time() + $lockSeconds;
        securityAlertEmail($conn, $email, 'Failed sign-in attempts on your account', $attempts, "Account reached lockout tier {$lockSeconds} seconds");
        audit($conn, 'LOCKOUT_TIER_' . (int)min(3, ceil($attempts / 3)), $email, $user['id'] ?? null, "tier lock {$lockSeconds} seconds");
        // The lockout countdown on the login page is the single lockout message.
    } elseif ($attempts < FAILED_BEFORE_FORGOT) {
        $remaining = FAILED_BEFORE_FORGOT - $attempts;
        flash("Incorrect username/email or password. {$remaining} failed log-in(s) before Forgot Password becomes available.", 'error');
    } else {
        flash("Incorrect username/email or password. Account attempt {$attempts}.", 'error');
    }
    redirectTo('../frontend/index.php');
}

if (!(int)$user['email_verified']) {
    $_SESSION['pending_email'] = $user['email'];
    flash('Please verify your email before logging in.', 'error');
    redirectTo('../frontend/verify.php?purpose=registration');
}

clearAccountSecurity($conn, $user['email']);
unset($_SESSION['lockout_until']);
$code = issueOtp($conn, $user['email'], 'login');
$emailSent = sendSecurityEmail($user['email'], 'AMS login verification code', 'Your AMS login code is '.$code.'. It expires in '.OTP_MINUTES.' minutes. If you did not request this code, ignore this email and consider changing your password.');
audit($conn, 'OTP_SENT', $user['email'], (int)$user['id']);
$_SESSION['pending_login_email'] = $user['email'];
$_SESSION['pending_login_id'] = (int)$user['id'];
$_SESSION['pending_login_name'] = $user['full_name'];
$_SESSION['pending_login_role'] = $user['role'];
if (!$emailSent) {
    flash('Password accepted, but the login OTP email could not be delivered. Check Gmail SMTP settings, then resend.', 'error');
}
redirectTo('../frontend/verify.php?purpose=login');
?>
