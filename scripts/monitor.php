<?php
// Run from the project parent: php scripts/monitor.php
// Keep this script outside the public web root in deployment.
date_default_timezone_set('Asia/Manila');
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$database = getenv('DB_NAME') ?: 'secured_allowance';
$port = (int)(getenv('DB_PORT') ?: 3307);
mysqli_report(MYSQLI_REPORT_OFF);
$db = new mysqli($host, $user, $password, $database, $port);
if ($db->connect_error) { fwrite(STDERR, "Database connection failed.\n"); exit(1); }
$db->set_charset('utf8mb4');
$threshold = 10;
$flags = 0;
$existing = 0;
function addFlag(mysqli $db, string $pattern, string $target, string $severity, string $details, int &$flags, int &$existing): void {
    $sql = 'INSERT IGNORE INTO security_flags(pattern,target,severity,details,flag_date) VALUES(?,?,?,?,CURDATE())';
    $s = $db->prepare($sql);
    $s->bind_param('ssss', $pattern, $target, $severity, $details);
    $s->execute();
    if ($s->affected_rows === 1) $flags++; else $existing++;
}
$ip = $db->query("SELECT ip_address,COUNT(*) AS failures,COUNT(DISTINCT email) AS accounts FROM security_events WHERE created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR) AND event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed') GROUP BY ip_address HAVING failures >= {$threshold} ORDER BY failures DESC");
while ($row = $ip->fetch_assoc()) addFlag($db, 'IP_OVER_THRESHOLD', $row['ip_address'], 'HIGH', "{$row['failures']} failures across {$row['accounts']} account(s) in 24 hours", $flags, $existing);
$targeted = $db->query("SELECT email,COUNT(DISTINCT ip_address) AS ip_count,COUNT(*) AS failures FROM security_events WHERE created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR) AND event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed') GROUP BY email HAVING ip_count >= 3");
while ($row = $targeted->fetch_assoc()) addFlag($db, 'ACCOUNT_TARGETED', (string)$row['email'], 'MED', "{$row['failures']} failures from {$row['ip_count']} IP addresses", $flags, $existing);
$otp = $db->query("SELECT email,COUNT(*) AS failures FROM security_events WHERE created_at >= DATE_SUB(NOW(),INTERVAL 10 MINUTE) AND event_type IN ('OTP_FAILED','otp_failed') GROUP BY email HAVING failures >= 5");
while ($row = $otp->fetch_assoc()) addFlag($db, 'OTP_GUESSING', (string)$row['email'], 'MED', "{$row['failures']} OTP failures in 10 minutes", $flags, $existing);
$offHours = $db->query("SELECT email,ip_address,created_at FROM security_events WHERE created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR) AND event_type IN ('LOGIN_SUCCESS','login_success') AND HOUR(created_at) BETWEEN 0 AND 4");
while ($row = $offHours->fetch_assoc()) addFlag($db, 'OFF_HOURS_LOGIN', (string)$row['email'], 'LOW', "Successful login from {$row['ip_address']} at {$row['created_at']}", $flags, $existing);
echo "IT 107 Monitoring Report - " . date('Y-m-d H:i:s T') . "\n";
echo "Scanned the last 24 hours of the activity log.\n";
echo "New flags written: {$flags}\n";
echo "Already flagged today: {$existing}\n";
?>
