<?php

// CLI monitor: php security_monitor.php [minutes]
// Prints recent security events.

require_once __DIR__ . '/db_connect.php';

// Get the number of minutes from the command line
$minutes = (int) ($argv[1] ?? 60);

if ($minutes < 1) {
    $minutes = 60;
}


// Fetch recent security events
$s = $conn->prepare(
    "SELECT
        created_at,
        event_type,
        email,
        ip_address,
        details
    FROM security_events
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
    ORDER BY id DESC"
);

$s->bind_param('i', $minutes);
$s->execute();

$r = $s->get_result();


// Display monitoring results
echo "AMS security events from last {$minutes} minute(s)\n";

while ($x = $r->fetch_assoc()) {

    echo sprintf(
        "%s | %-24s | %-30s | %s | %s\n",
        $x['created_at'],
        $x['event_type'],
        $x['email'] ?? '-',
        $x['ip_address'] ?? '-',
        $x['details'] ?? ''
    );

}

?>