<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';
requireAdmin($conn);

$eventFilter = trim($_GET['event'] ?? '');
$ipFilter = trim($_GET['ip'] ?? '');
$emailFilter = trim($_GET['email'] ?? '');
$hours = (int)($_GET['hours'] ?? 24);
$hours = max(1, min(720, $hours));
$cutoff = date('Y-m-d H:i:s', time() - ($hours * 3600));

$stats = ['total'=>0,'successful'=>0,'failed'=>0,'locked'=>0,'blocked'=>0,'otp_sent'=>0,'otp_failed'=>0,'alerts'=>0];
$summary = $conn->prepare("SELECT COUNT(*) AS total,
 COALESCE(SUM(event_type IN ('LOGIN_SUCCESS','login_success')),0) AS successful,
 COALESCE(SUM(event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed')),0) AS failed,
 COALESCE(SUM(event_type IN ('LOCKOUT_TIER_1','LOCKOUT_TIER_2','LOCKOUT_TIER_3','account_locked')),0) AS locked,
 COALESCE(SUM(event_type IN ('IP_BLOCKED','ip_blocked')),0) AS blocked,
 COALESCE(SUM(event_type IN ('OTP_SENT','login_otp_sent','registration_otp_sent')),0) AS otp_sent,
 COALESCE(SUM(event_type IN ('OTP_FAILED','otp_failed')),0) AS otp_failed,
 COALESCE(SUM(event_type='ALERT_EMAIL_SENT'),0) AS alerts
 FROM security_events WHERE created_at >= ?");
$summary->bind_param('s',$cutoff); $summary->execute(); $stats=array_merge($stats,$summary->get_result()->fetch_assoc() ?: []);
$locks=$conn->query("SELECT email,failed_attempts,locked_until FROM account_security WHERE locked_until IS NOT NULL AND locked_until > NOW() ORDER BY locked_until DESC");
$blockedIps=$conn->query("SELECT ip_address,failed_attempts,window_started_at,blocked_until FROM ip_security WHERE blocked_until IS NOT NULL AND blocked_until > NOW() ORDER BY blocked_until DESC");
$topIps=$conn->query("SELECT ip_address,COUNT(*) AS failures,MAX(event_type IN ('IP_BLOCKED','ip_blocked')) AS was_blocked FROM security_events WHERE created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR) AND event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed') GROUP BY ip_address ORDER BY failures DESC LIMIT 5");
$hourly=array_fill(0,24,0); $hourQuery=$conn->query("SELECT HOUR(created_at) AS hour_number,COUNT(*) AS failures FROM security_events WHERE created_at >= DATE_SUB(NOW(),INTERVAL 24 HOUR) AND event_type IN ('LOGIN_FAILED','login_failed','CAPTCHA_FAILED','login_captcha_failed') GROUP BY HOUR(created_at)");
while($row=$hourQuery->fetch_assoc()){ $hour=(int)$row['hour_number']; $hourly[$hour]=(int)$row['failures']; } $maxHourly=max(1,max($hourly));
$flags=$conn->query("SELECT pattern,target,severity,details,created_at FROM security_flags ORDER BY id DESC LIMIT 20");

$events = $conn->prepare(
    "SELECT created_at, event_type, email, ip_address, user_agent, details
     FROM security_events
     WHERE created_at >= ?
       AND (? = '' OR event_type = ?)
       AND (? = '' OR ip_address LIKE CONCAT('%', ?, '%'))
       AND (? = '' OR email LIKE CONCAT('%', ?, '%'))
     ORDER BY id DESC
     LIMIT 50"
);
$events->bind_param(
    'sssssss',
    $cutoff,
    $eventFilter,
    $eventFilter,
    $ipFilter,
    $ipFilter,
    $emailFilter,
    $emailFilter
);
$events->execute();
$eventRows = $events->get_result();

$admin = currentUser($conn);
audit($conn, 'ADMIN_VIEWED_DASHBOARD', $admin['email'] ?? null, (int)$_SESSION['user_id'], "last {$hours} hour(s)");
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AMS - Admin Security Monitoring</title>
    <link rel="stylesheet" href="../css/style.css"><style>.admin-chart{height:150px;display:flex;align-items:flex-end;gap:4px;border-bottom:1px solid #e5e7eb;padding:8px 2px 0}.admin-bar{flex:1;background:#3b82f6;min-height:2px;border-radius:4px 4px 0 0;position:relative}.admin-bar span{position:absolute;bottom:-22px;left:50%;font-size:9px;color:#64748b;transform:translateX(-50%)}.live-note{color:#047857;font-size:12px;font-weight:700}</style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="logo">AMS</div>
            <div><strong>Allowance</strong><span>Monitoring System</span></div>
        </div>
        <div class="user-mini">
            <div class="avatar"><?php echo h(strtoupper(substr($admin['full_name'] ?? 'A', 0, 1))); ?></div>
            <div><strong><?php echo h($admin['full_name'] ?? 'Administrator'); ?></strong><small>Administrator</small></div>
        </div>
        <nav>
            <a class="active" href="admin_security.php">◉ <span>Security monitoring</span></a>
            <a href="dashboard.php">▦ <span>User dashboard</span></a>
            <a href="change_password.php">🔒 <span>Change password</span></a>
            <a href="../backend/auth_action.php?logout=1">↪ <span>Logout</span></a>
        </nav>
        <div class="sidebar-tip">
            <strong>Admin access</strong>
            <p>This page is read-only. Security records cannot be edited from the dashboard.</p>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <p class="eyebrow">Administrator · Read-only audit trail</p>
                <h1>Security monitoring</h1><p class="live-note" id="live-note">Live refresh enabled · last checked <?php echo h(date("H:i:s")); ?></p>
            </div>
            <a class="header-button" href="admin_security.php">Refresh</a>
        </header>

        <section class="stats-grid">
            <div class="stat-card blue"><span>Successful log-ins</span><strong id="successful-logins"><?php echo number_format((int)$stats['successful']); ?></strong><small>Selected period</small></div>
            <div class="stat-card orange"><span>Failed log-ins</span><strong><?php echo number_format((int)$stats['failed']); ?></strong><small>Credential and CAPTCHA failures</small></div>
            <div class="stat-card green"><span>Account locks now</span><strong><?php echo number_format($locks ? $locks->num_rows : 0); ?></strong><small>Currently active</small></div>
        </section>
        <section class="stats-grid">
            <div class="stat-card blue"><span>IP blocks now</span><strong><?php echo number_format($blockedIps ? $blockedIps->num_rows : 0); ?></strong><small>Currently active</small></div>
            <div class="stat-card orange"><span>OTPs sent / failed</span><strong><?php echo number_format((int)$stats['otp_sent']); ?> / <?php echo number_format((int)$stats['otp_failed']); ?></strong><small>Selected period</small></div>
            <div class="stat-card green"><span>Alert emails sent</span><strong><?php echo number_format((int)$stats['alerts']); ?></strong><small>Selected period</small></div>
        </section>
        <section class="content-grid">
            <div class="panel"><div class="section-heading"><h2>Failed log-ins per hour</h2></div><p class="muted">Last 24 hours · credential and CAPTCHA failures</p><div class="admin-chart"><?php foreach($hourly as $hour=>$count): ?><div class="admin-bar" style="height:<?php echo max(2,(int)round(($count/$maxHourly)*100)); ?>%" title="<?php echo $count; ?> failures"><span><?php echo $hour; ?></span></div><?php endforeach; ?></div></div>
            <div class="panel"><div class="section-heading"><h2>Top IP addresses</h2></div><p class="muted">Five IPs with the most failures in the last 24 hours.</p><div class="table-wrap"><table><thead><tr><th>IP</th><th>Failures</th><th>Blocked</th></tr></thead><tbody><?php if(!$topIps || !$topIps->num_rows): ?><tr><td colspan="3">No failures found.</td></tr><?php else: while($top=$topIps->fetch_assoc()): ?><tr><td><?php echo h($top['ip_address'] ?? '—'); ?></td><td><?php echo h($top['failures']); ?></td><td><?php echo (int)$top['was_blocked'] ? 'Yes' : 'No'; ?></td></tr><?php endwhile; endif; ?></tbody></table></div></div>
        </section>
        <section class="panel"><div class="section-heading"><div><h2>Monitoring flags</h2><p class="muted">Findings written by the command-line monitoring script.</p></div></div><div class="table-wrap"><table><thead><tr><th>Severity</th><th>Pattern</th><th>Target</th><th>Details</th><th>Created</th></tr></thead><tbody><?php if(!$flags || !$flags->num_rows): ?><tr><td colspan="5">No flags have been generated.</td></tr><?php else: while($flag=$flags->fetch_assoc()): ?><tr><td><?php echo h($flag['severity']); ?></td><td><?php echo h($flag['pattern']); ?></td><td><?php echo h($flag['target']); ?></td><td><?php echo h($flag['details']); ?></td><td><?php echo h($flag['created_at']); ?></td></tr><?php endwhile; endif; ?></tbody></table></div></section>

        <section class="panel">
            <div class="section-heading">
                <div><h2>Filters</h2><p class="muted">Search the audit trail without modifying security records.</p></div>
            </div>
            <form method="get" class="record-form">
                <label>Event type<input type="text" name="event" value="<?php echo h($eventFilter); ?>" placeholder="e.g. login_failed"></label>
                <label>IP address<input type="text" name="ip" value="<?php echo h($ipFilter); ?>" placeholder="Search IP"></label>
                <label>Email<input type="text" name="email" value="<?php echo h($emailFilter); ?>" placeholder="Search email"></label>
                <label>Period<select name="hours"><option value="24" <?php echo $hours === 24 ? 'selected' : ''; ?>>Last 24 hours</option><option value="168" <?php echo $hours === 168 ? 'selected' : ''; ?>>Last 7 days</option><option value="720" <?php echo $hours === 720 ? 'selected' : ''; ?>>Last 30 days</option></select></label>
                <div class="full-width"><button class="primary-button" type="submit">Apply filters</button> <a class="header-button small-button" href="admin_security.php">Clear</a></div>
            </form>
        </section>

        <section class="content-grid">
            <div class="panel">
                <div class="section-heading"><h2>Active account locks</h2></div>
                <div class="table-wrap"><table><thead><tr><th>Email</th><th>Failures</th><th>Locked until</th></tr></thead><tbody>
                <?php if (!$locks || !$locks->num_rows): ?><tr><td colspan="3">No active account locks.</td></tr><?php else: while ($lock = $locks->fetch_assoc()): ?><tr><td><?php echo h($lock['email']); ?></td><td><?php echo h($lock['failed_attempts']); ?></td><td><?php echo h($lock['locked_until']); ?></td></tr><?php endwhile; endif; ?>
                </tbody></table></div>
            </div>
            <div class="panel">
                <div class="section-heading"><h2>Active IP blocks</h2></div>
                <div class="table-wrap"><table><thead><tr><th>IP address</th><th>Failures</th><th>Blocked until</th></tr></thead><tbody>
                <?php if (!$blockedIps || !$blockedIps->num_rows): ?><tr><td colspan="3">No active IP blocks.</td></tr><?php else: while ($block = $blockedIps->fetch_assoc()): ?><tr><td><?php echo h($block['ip_address']); ?></td><td><?php echo h($block['failed_attempts']); ?></td><td><?php echo h($block['blocked_until']); ?></td></tr><?php endwhile; endif; ?>
                </tbody></table></div>
            </div>
        </section>

        <section class="panel">
            <div class="section-heading"><div><h2>Security event log</h2><p class="muted">Showing the latest 50 events from the selected period.</p></div></div>
            <div class="table-wrap"><table><thead><tr><th>Time</th><th>Event</th><th>Email</th><th>IP</th><th>Details</th><th>User agent</th></tr></thead><tbody>
            <?php if (!$eventRows->num_rows): ?><tr><td colspan="6">No security events match the selected filters.</td></tr><?php else: while ($event = $eventRows->fetch_assoc()): ?><tr><td><?php echo h($event['created_at']); ?></td><td><?php echo h($event['event_type']); ?></td><td><?php echo h($event['email'] ?? '—'); ?></td><td><?php echo h($event['ip_address'] ?? '—'); ?></td><td><?php echo h($event['details'] ?? ''); ?></td><td><?php echo h($event['user_agent'] ?? ''); ?></td></tr><?php endwhile; endif; ?>
            </tbody></table></div>
        </section>
    </main>
</div>
<script>setInterval(function(){fetch('admin_security_data.php',{credentials:'same-origin'}).then(function(r){if(!r.ok)throw new Error('unauthorized');return r.json();}).then(function(){var n=document.getElementById('live-note');if(n)n.textContent='Live refresh enabled · last checked '+new Date().toLocaleTimeString();}).catch(function(){var n=document.getElementById('live-note');if(n)n.textContent='Live refresh unavailable';});},60000);</script></body>
</html>
