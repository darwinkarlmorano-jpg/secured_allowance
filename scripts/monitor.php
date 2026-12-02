
<?php
// Security Monitoring Script
// Run: php scripts/monitor.php

date_default_timezone_set('Asia/Manila');

$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$database = getenv('DB_NAME') ?: 'secured_allowance';
$port = (int)(getenv('DB_PORT') ?: 3307);

mysqli_report(MYSQLI_REPORT_OFF);

$db = new mysqli($host, $user, $password, $database, $port);

if ($db->connect_error) {
    fwrite(STDERR, "Database connection failed.\n");
    exit(1);
}

$db->set_charset('utf8mb4');

$threshold = isset($argv[1]) ? max(1, (int)$argv[1]) : 10;
$flags = 0;
$existing = 0;

function addFlag(
    mysqli $db,
    string $pattern,
    string $target,
    string $severity,
    string $details,
    int &$flags,
    int &$existing
): void {
    $sql = 'INSERT IGNORE INTO security_flags
            (pattern, target, severity, details, flag_date)
            VALUES (?, ?, ?, ?, CURDATE())';

    $stmt = $db->prepare($sql);

    if (!$stmt) {
        fwrite(STDERR, "Unable to prepare security flag query.\n");
        return;
    }

    $stmt->bind_param('ssss', $pattern, $target, $severity, $details);

    if (!$stmt->execute()) {
        fwrite(STDERR, "Unable to save security flag.\n");
    } elseif ($stmt->affected_rows === 1) {
        $flags++;
    } else {
        $existing++;
    }

    $stmt->close();
}

$failureEvents = "'LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed'";

$ip = $db->query(
    "SELECT ip_address, COUNT(*) AS failures,
            COUNT(DISTINCT email) AS accounts
     FROM security_events
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
       AND event_type IN ($failureEvents)
     GROUP BY ip_address
     HAVING failures >= $threshold
     ORDER BY failures DESC"
);

if ($ip) {
    while ($row = $ip->fetch_assoc()) {
        addFlag(
            $db,
            'IP_OVER_THRESHOLD',
            (string)$row['ip_address'],
            'HIGH',
            "{$row['failures']} failures across {$row['accounts']} account(s) in 24 hours",
            $flags,
            $existing
        );
    }
} else {
    fwrite(STDERR, "IP monitoring query failed.\n");
    exit(1);
}

$targeted = $db->query(
    "SELECT email, COUNT(DISTINCT ip_address) AS ip_count,
            COUNT(*) AS failures
     FROM security_events
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
       AND event_type IN ($failureEvents)
     GROUP BY email
     HAVING ip_count >= 3"
);

if ($targeted) {
    while ($row = $targeted->fetch_assoc()) {
        addFlag(
            $db,
            'ACCOUNT_TARGETED',
            (string)$row['email'],
            'MED',
            "{$row['failures']} failures from {$row['ip_count']} IP addresses",
            $flags,
            $existing
        );
    }
} else {
    fwrite(STDERR, "Account monitoring query failed.\n");
    exit(1);
}

$otp = $db->query(
    "SELECT email, COUNT(*) AS failures
     FROM security_events
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
       AND event_type IN ('OTP_FAILED','otp_failed')
     GROUP BY email
     HAVING failures >= 5"
);

if ($otp) {
    while ($row = $otp->fetch_assoc()) {
        addFlag(
            $db,
            'OTP_GUESSING',
            (string)$row['email'],
            'MED',
            "{$row['failures']} OTP failures in 10 minutes",
            $flags,
            $existing
        );
    }
} else {
    fwrite(STDERR, "OTP monitoring query failed.\n");
    exit(1);
}

$offHours = $db->query(
    "SELECT email, ip_address, created_at
     FROM security_events
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
       AND event_type IN ('LOGIN_SUCCESS','login_success')
       AND HOUR(created_at) BETWEEN 0 AND 4"
);

if ($offHours) {
    while ($row = $offHours->fetch_assoc()) {
        addFlag(
            $db,
            'OFF_HOURS_LOGIN',
            (string)$row['email'],
            'LOW',
            "Successful login from {$row['ip_address']} at {$row['created_at']}",
            $flags,
            $existing
        );
    }
} else {
    fwrite(STDERR, "Off-hours monitoring query failed.\n");
    exit(1);
}

echo "IT 107 Monitoring Report - " . date('Y-m-d H:i:s T') . "\n";
echo "Scanned the last 24 hours of the activity log.\n";
echo "Failure threshold: {$threshold}\n";
echo "New flags written: {$flags}\n";
echo "Already flagged today: {$existing}\n";

$db->close();
?>
