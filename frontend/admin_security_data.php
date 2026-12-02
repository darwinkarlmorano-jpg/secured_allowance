<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['user_id'])) {
    http_response_code(403);
    exit;
}
$adminCheck = $conn->prepare('SELECT role FROM users WHERE id=? AND is_active=1');
$adminCheck->bind_param('i', $_SESSION['user_id']);
$adminCheck->execute();
$admin = $adminCheck->get_result()->fetch_assoc();
if (!$admin || $admin['role'] !== 'admin') {
    audit($conn, 'ADMIN_ACCESS_DENIED', null, $_SESSION['user_id'], 'Non-admin requested admin JSON endpoint');
    http_response_code(403);
    exit;
}

$summary = $conn->query(
    "SELECT
        COALESCE(SUM(event_type = 'LOGIN_SUCCESS' OR event_type = 'login_success'), 0) AS successful_logins,
        COALESCE(SUM(event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed')), 0) AS failed_logins,
        COALESCE(SUM(event_type IN ('LOCKOUT_TIER_1','LOCKOUT_TIER_2','LOCKOUT_TIER_3','account_locked')), 0) AS lockouts,
        COALESCE(SUM(event_type IN ('IP_BLOCKED','ip_blocked')), 0) AS ip_blocks,
        COALESCE(SUM(event_type IN ('OTP_SENT','login_otp_sent','registration_otp_sent')), 0) AS otp_sent,
        COALESCE(SUM(event_type IN ('OTP_FAILED','otp_failed')), 0) AS otp_failed,
        COALESCE(SUM(event_type = 'ALERT_EMAIL_SENT'), 0) AS alerts_sent
     FROM security_events
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
)->fetch_assoc();

$top = $conn->query(
    "SELECT ip_address, COUNT(*) AS failures,
        MAX(CASE WHEN event_type IN ('IP_BLOCKED','ip_blocked') THEN 1 ELSE 0 END) AS was_blocked
     FROM security_events
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
       AND event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed')
     GROUP BY ip_address ORDER BY failures DESC LIMIT 5"
);
$topIps = [];
while ($row = $top->fetch_assoc()) $topIps[] = $row;

$hourly = array_fill(0, 24, 0);
$hourQuery = $conn->query(
    "SELECT HOUR(created_at) AS hour_number, COUNT(*) AS failures
     FROM security_events
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
       AND event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed')
     GROUP BY HOUR(created_at)"
);
while ($row = $hourQuery->fetch_assoc()) { $hour = (int)$row['hour_number']; $hourly[$hour] = (int)$row['failures']; }

$flags = [];
$flagQuery = $conn->query("SELECT pattern,target,severity,details,created_at FROM security_flags ORDER BY id DESC LIMIT 20");
while ($row = $flagQuery->fetch_assoc()) $flags[] = $row;

echo json_encode([
    'generated_at' => date('c'),
    'summary' => $summary ?: [],
    'top_ips' => $topIps,
    'hourly_failures' => $hourly,
    'flags' => $flags,
], JSON_UNESCAPED_SLASHES);
?>
