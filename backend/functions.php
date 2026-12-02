<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
require_once __DIR__ . '/idle_timeout.php';
if (is_file(__DIR__ . '/config_local.php')) require_once __DIR__ . '/config_local.php';
require_once __DIR__ . '/mailpit_mailer.php';
const FAILED_BEFORE_FORGOT = 2;
const LOCKOUT_TIER1_SECONDS = 15;
const LOCKOUT_TIER2_SECONDS = 30;
const LOCKOUT_TIER3_SECONDS = 60;
const OTP_MINUTES = 5;
const OTP_MAX_ATTEMPTS = 3;
const MIN_USERNAME_LENGTH = 6;
const MAX_USERNAME_LENGTH = 20;
const MIN_PASSWORD_LENGTH = 8;
const MAX_NAME_LENGTH = 50;
const IP_BLOCK_THRESHOLD = 10;
const IP_WINDOW_MINUTES = 10;
const IP_BLOCK_SECONDS = 60;
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirectTo(string $url): never { header("Location: {$url}"); exit(); }
function requireLogin(): void { if (empty($_SESSION['user_id'])) redirectTo('index.php'); }
function requireAdmin(mysqli $db): void {
    requireLogin();
    $s = $db->prepare('SELECT role FROM users WHERE id=? AND is_active=1');
    $s->bind_param('i', $_SESSION['user_id']);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row || $row['role'] !== 'admin') {
        audit($db, 'ADMIN_ACCESS_DENIED', null, $_SESSION['user_id'] ?? null, 'Non-admin attempted to open admin dashboard');
        flash('Access denied. Administrator access is required.', 'error');
        redirectTo('dashboard.php');
    }
}
function csrfToken(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.h(csrfToken()).'">'; }
function checkCsrf(): bool { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }
function flash(string $m, string $t = 'info'): void { $_SESSION['flash'] = ['message' => $m, 'type' => $t]; }
function getFlash(): ?array { $x = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $x; }
function clientIp(): string { return substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45); }
function audit(mysqli $db, string $event, ?string $email = null, ?int $userId = null, string $details = ''): void { $s = $db->prepare('INSERT INTO security_events(user_id,email,event_type,ip_address,user_agent,details) VALUES(?,?,?,?,?,?)'); $ip = clientIp(); $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255); $s->bind_param('isssss', $userId, $email, $event, $ip, $ua, $details); $s->execute(); }
function sendSecurityEmail(string $to, string $subject, string $body): bool {
    $safe = filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : 'invalid';
    $sent = sendSmtpMessage($safe, $subject, $body);

    // Avoid saving OTPs/reset links in plaintext by default. Enable only for local debugging.
    if (filter_var(getenv('MAIL_LOG_ENABLED') ?: '0', FILTER_VALIDATE_BOOLEAN)) {
        $dir = __DIR__ . '/logs';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        @file_put_contents($dir . '/mail.log', date('c') . " | TO: {$safe} | {$subject} | " . ($sent ? 'SENT' : 'FAILED') . "\n{$body}\n---\n", FILE_APPEND | LOCK_EX);
    }

    if (!$sent) {
        error_log('AMS security email could not be sent. Check Gmail SMTP settings, App Password, and MAIL_HOST/MAIL_PORT.');
    }
    return $sent;
}
function getAccountSecurity(mysqli $db, string $email): ?array { $s = $db->prepare('SELECT failed_attempts, locked_until, GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), locked_until)) AS lockout_remaining FROM account_security WHERE email=?'); $s->bind_param('s', $email); $s->execute(); $r = $s->get_result(); return $r->num_rows ? $r->fetch_assoc() : null; }
function clearAccountSecurity(mysqli $db, string $email): void { $s = $db->prepare('DELETE FROM account_security WHERE email=?'); $s->bind_param('s', $email); $s->execute(); }
function recordFailedLogin(mysqli $db, string $email): int { $s = $db->prepare('INSERT INTO account_security(email,failed_attempts,last_failed_at) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE failed_attempts=failed_attempts+1,last_failed_at=NOW()'); $s->bind_param('s', $email); $s->execute(); $x = getAccountSecurity($db, $email); return (int)($x['failed_attempts'] ?? 1); }
function shouldLockout(int $attempts): bool { return $attempts >= 3 && $attempts % 3 === 0; }
function lockoutSeconds(int $attempts): int { if ($attempts >= 9) return LOCKOUT_TIER3_SECONDS; if ($attempts >= 6) return LOCKOUT_TIER2_SECONDS; return LOCKOUT_TIER1_SECONDS; }
function lockAccount(mysqli $db, string $email, int $seconds): void { $s = $db->prepare('UPDATE account_security SET locked_until=DATE_ADD(NOW(),INTERVAL ? SECOND) WHERE email=?'); $s->bind_param('is', $seconds, $email); $s->execute(); }

function isIpBlocked(mysqli $db): bool {
    $ip = clientIp();

    $s = $db->prepare(
        'SELECT (blocked_until IS NOT NULL AND blocked_until > NOW()) AS is_blocked
         FROM ip_security
         WHERE ip_address = ?'
    );

    $s->bind_param('s', $ip);
    $s->execute();

    $result = $s->get_result();

    if (!$result || !$result->num_rows) {
        return false;
    }

    return (bool)$result->fetch_assoc()['is_blocked'];
}

function recordIpFailure(mysqli $db): int {
    $ip = clientIp();

    $windowMinutes = IP_WINDOW_MINUTES;

    $sql = "INSERT INTO ip_security
                (ip_address, failed_attempts, window_started_at, blocked_until)
            VALUES (?, 1, NOW(), NULL)
            ON DUPLICATE KEY UPDATE
                blocked_until = IF(
                    window_started_at <= DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE),
                    NULL,
                    blocked_until
                ),
                failed_attempts = IF(
                    window_started_at <= DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE),
                    1,
                    failed_attempts + 1
                ),
                window_started_at = IF(
                    window_started_at <= DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE),
                    NOW(),
                    window_started_at
                )";

    $s = $db->prepare($sql);
    $s->bind_param('s', $ip);
    $s->execute();

    $check = $db->prepare(
        'SELECT failed_attempts FROM ip_security WHERE ip_address = ?'
    );

    $check->bind_param('s', $ip);
    $check->execute();

    return (int)$check->get_result()->fetch_assoc()['failed_attempts'];
}

function blockIp(mysqli $db): void { $ip = clientIp(); $s = $db->prepare('UPDATE ip_security SET blocked_until=DATE_ADD(NOW(),INTERVAL ? SECOND) WHERE ip_address=?'); $sec = IP_BLOCK_SECONDS; $s->bind_param('is', $sec, $ip); $s->execute(); }
function captcha(string $scope = 'login'): string {
    $key = 'captcha_' . $scope;
    if (empty($_SESSION[$key])) {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $value = '';
        for ($i = 0; $i < 6; $i++) {
            $value .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $_SESSION[$key] = $value;
    }
    return $_SESSION[$key];
}

function checkCaptcha(string $scope = 'login'): bool {
    $allowedScopes = ['login', 'register', 'forgot'];

    if (!in_array($scope, $allowedScopes, true)) {
        return false;
    }

    $key = 'captcha_' . $scope;

    $expected = (string)($_SESSION[$key] ?? '');
    $submitted = strtoupper(trim((string)($_POST['captcha'] ?? '')));

    // Remove the challenge after every verification attempt.
    unset($_SESSION[$key]);

    // Accept exactly six characters from the CAPTCHA alphabet.
    $pattern = '/\A[A-HJ-NP-Z2-9]{6}\z/';

    if (preg_match($pattern, $expected) !== 1 ||
        preg_match($pattern, $submitted) !== 1) {
        return false;
    }

    return hash_equals($expected, $submitted);
}

function captchaSvg(string $scope = 'login'): string {
    $code = captcha($scope);
    $colors = ['#243b7a', '#3157a6', '#7c3aed', '#0f766e', '#b45309'];
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 210 58" width="210" height="58" focusable="false" aria-hidden="true">';
    $svg .= '<rect width="210" height="58" rx="12" fill="#eef2ff"/>';
    for ($i = 0; $i < 7; $i++) {
        $x1 = random_int(4, 205); $y1 = random_int(5, 53);
        $x2 = random_int(4, 205); $y2 = random_int(5, 53);
        $svg .= '<path d="M'.$x1.' '.$y1.' L'.$x2.' '.$y2.'" stroke="#8b9be8" stroke-width="'.random_int(1, 2).'" opacity=".55"/>';
    }
    for ($i = 0; $i < strlen($code); $i++) {
        $x = 20 + ($i * 29) + random_int(-2, 2);
        $y = random_int(38, 45);
        $rotation = random_int(-13, 13);
        $color = $colors[$i % count($colors)];
        $char = h($code[$i]);
        $svg .= '<text x="'.$x.'" y="'.$y.'" transform="rotate('.$rotation.' '.$x.' '.$y.')" font-family="Arial,sans-serif" font-size="27" font-weight="700" fill="'.$color.'">'.$char.'</text>';
    }
    return $svg . '</svg>';
}

function securityAlertEmail(mysqli $db, string $email, string $subject, int $attempts, string $reason): void {
    $when = date('Y-m-d H:i:s T');

    // Remove control characters and limit externally supplied text.
    $reason = trim(preg_replace('/[\r\n\t]+/', ' ', $reason) ?? '');
    $reason = substr($reason, 0, 200);
    $userAgent = substr(
        preg_replace('/[\r\n\t]+/', ' ', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown') ?? 'unknown',
        0,
        255
    );

    $body = "AMS security alert\n\n"
        . "Reason: {$reason}\n"
        . "Failed attempts: {$attempts}\n"
        . "Date and time: {$when}\n"
        . "IP address: " . clientIp() . "\n"
        . "Browser/device: {$userAgent}\n\n"
        . "If this was not you, reset your password using the official application.\n"
        . "If you did not request this message, consider changing your password.";

    $sent = sendSecurityEmail($email, $subject, $body);

    // Record the actual delivery result instead of assuming it was sent.
    audit(
        $db,
        $sent ? 'ALERT_EMAIL_SENT' : 'ALERT_EMAIL_FAILED',
        $email,
        null,
        $reason
    );
}

function issueOtp(mysqli $db, string $email, string $purpose, bool $isResend = false): string { $code = (string)random_int(100000, 999999); $hash = password_hash($code, PASSWORD_DEFAULT); $s = $db->prepare('UPDATE otp_codes SET used_at=NOW() WHERE email=? AND purpose=? AND used_at IS NULL'); $s->bind_param('ss', $email, $purpose); $s->execute(); $s = $db->prepare('INSERT INTO otp_codes(email,purpose,code_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL ? MINUTE))'); $m = OTP_MINUTES; $s->bind_param('sssi', $email, $purpose, $hash, $m); $s->execute();
    $now = time();
    if (!$isResend || empty($_SESSION['otp_meta'][$purpose]) || ($now - (int)$_SESSION['otp_meta'][$purpose]['window_start']) >= 900) {
        $_SESSION['otp_meta'][$purpose] = ['window_start' => $now, 'last_sent' => $now, 'resends' => 0];
    } else {
        $_SESSION['otp_meta'][$purpose]['last_sent'] = $now;
        $_SESSION['otp_meta'][$purpose]['resends']++;
    }
    return $code; }

function otpResendStatus(string $purpose): array {
    $meta = $_SESSION['otp_meta'][$purpose] ?? null;
    if (!$meta) return ['allowed' => false, 'wait' => 0, 'reason' => 'Verification has not started.'];
    $now = time();
    if (($now - (int)$meta['window_start']) >= 900) {
        $_SESSION['otp_meta'][$purpose] = ['window_start' => $now, 'last_sent' => (int)$meta['last_sent'], 'resends' => 0];
        $meta = $_SESSION['otp_meta'][$purpose];
    }
    $wait = max(0, 60 - ($now - (int)$meta['last_sent']));
    if ($wait > 0) return ['allowed' => false, 'wait' => $wait, 'reason' => "Please wait {$wait} seconds before requesting another code."];
    if ((int)$meta['resends'] >= 3) return ['allowed' => false, 'wait' => 0, 'reason' => 'The resend limit has been reached. Request a new verification flow.'];
    return ['allowed' => true, 'wait' => 0, 'reason' => ''];
}

function verifyOtp(mysqli $db, string $email, string $purpose, string $code): bool {
    // OTP must contain exactly six digits.
    if (!preg_match('/\A[0-9]{6}\z/', $code)) {
        return false;
    }

    // Retrieve the latest valid, unused OTP.
    $s = $db->prepare(
        'SELECT id, code_hash
         FROM otp_codes
         WHERE email = ?
           AND purpose = ?
           AND used_at IS NULL
           AND expires_at > NOW()
           AND attempts < ?
         ORDER BY id DESC
         LIMIT 1'
    );

    $maxAttempts = OTP_MAX_ATTEMPTS;
    $s->bind_param('ssi', $email, $purpose, $maxAttempts);
    $s->execute();

    $result = $s->get_result();

    if (!$result || !$result->num_rows) {
        return false;
    }

    $otp = $result->fetch_assoc();
    $otpId = (int)$otp['id'];

    // Record an incorrect attempt without exceeding the limit.
    if (!password_verify($code, $otp['code_hash'])) {
        $update = $db->prepare(
            'UPDATE otp_codes
             SET attempts = attempts + 1
             WHERE id = ?
               AND used_at IS NULL
               AND expires_at > NOW()
               AND attempts < ?'
        );

        $update->bind_param('ii', $otpId, $maxAttempts);
        $update->execute();

        return false;
    }

    // Atomically consume the OTP so it cannot be reused.
    $consume = $db->prepare(
        'UPDATE otp_codes
         SET used_at = NOW()
         WHERE id = ?
           AND used_at IS NULL
           AND expires_at > NOW()
           AND attempts < ?'
    );

    $consume->bind_param('ii', $otpId, $maxAttempts);
    $consume->execute();

    // Only one request can successfully consume this OTP.
    return $consume->affected_rows === 1;
}


function passwordWasRecentlyUsed(mysqli $db, int $userId, string $candidate): bool {
    $current = $db->prepare('SELECT password FROM users WHERE id=?');
    $current->bind_param('i', $userId); $current->execute();
    $row = $current->get_result()->fetch_assoc();
    if ($row && password_verify($candidate, $row['password'])) return true;
    $history = $db->prepare('SELECT password_hash FROM password_history WHERE user_id=? ORDER BY id DESC LIMIT 3');
    $history->bind_param('i', $userId); $history->execute();
    $historyRows = $history->get_result();
    while ($old = $historyRows->fetch_assoc()) if (password_verify($candidate, $old['password_hash'])) return true;
    return false;
}
function rememberPassword(mysqli $db, int $userId, string $hash): void {
    $s = $db->prepare('INSERT INTO password_history(user_id,password_hash) VALUES(?,?)');
    $s->bind_param('is', $userId, $hash); $s->execute();
    $cleanup = $db->prepare('DELETE FROM password_history WHERE user_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM password_history WHERE user_id=? ORDER BY id DESC LIMIT 3) AS recent)');
    $cleanup->bind_param('ii', $userId, $userId); $cleanup->execute();
}
function currentUser(mysqli $db): ?array { if (empty($_SESSION['user_id'])) return null; $s = $db->prepare('SELECT id,full_name,email,role FROM users WHERE id=? AND is_active=1'); $s->bind_param('i', $_SESSION['user_id']); $s->execute(); return $s->get_result()->fetch_assoc() ?: null; }
?>
