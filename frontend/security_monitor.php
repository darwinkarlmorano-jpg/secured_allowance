<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

requireLogin();

$uid = (int) $_SESSION['user_id'];

$q = $conn->prepare(
    'SELECT event_type, email, ip_address, details, created_at
     FROM security_events
     WHERE user_id = ?
        OR (
            user_id IS NULL
            AND email = (SELECT email FROM users WHERE id = ?)
        )
     ORDER BY id DESC
     LIMIT 100'
);

$q->bind_param('ii', $uid, $uid);
$q->execute();

$events = $q->get_result();
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AMS - Security Monitor</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand">
                <div class="logo">AMS</div>

                <div>
                    <strong>Allowance</strong>
                    <span>Monitoring System</span>
                </div>
            </div>

            <nav>
                <a href="dashboard.php">
                    ▦ <span>Dashboard</span>
                </a>

                <a class="active" href="security_monitor.php">
                    ◉ <span>Security monitor</span>
                </a>

                <a href="change_password.php">
                    🔒 <span>Change password</span>
                </a>

                <a href="../backend/auth_action.php?logout=1">
                    ↪ <span>Logout</span>
                </a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <p class="eyebrow">Read-only audit trail</p>
                    <h1>Security monitoring</h1>
                </div>
            </header>

            <section class="panel">
                <p class="muted">
                    This dashboard is read-only. Events are recorded for OTP,
                    login, lockout, password, and session activity.
                </p>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Event</th>
                                <th>Email</th>
                                <th>IP</th>
                                <th>Details</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php while ($e = $events->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php echo h($e['created_at']); ?>
                                    </td>

                                    <td>
                                        <?php echo h($e['event_type']); ?>
                                    </td>

                                    <td>
                                        <?php echo h($e['email'] ?? '—'); ?>
                                    </td>

                                    <td>
                                        <?php echo h($e['ip_address'] ?? '—'); ?>
                                    </td>

                                    <td>
                                        <?php echo h($e['details'] ?? ''); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>