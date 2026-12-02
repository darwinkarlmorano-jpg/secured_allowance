<?php

require_once "../backend/db_connect.php";
require_once "../backend/functions.php";

requireLogin();

$user_id = (int) $_SESSION["user_id"];
$month = date("Y-m");

$summary = [
    "allowance" => 0,
    "expense" => 0
];


// GET MONTHLY ALLOWANCE AND EXPENSES
$stmt = $conn->prepare(
    "SELECT
        type,
        COALESCE(SUM(amount), 0) total
    FROM transactions
    WHERE user_id = ?
    AND DATE_FORMAT(transaction_date, '%Y-%m') = ?
    GROUP BY type"
);

$stmt->bind_param("is", $user_id, $month);
$stmt->execute();

$r = $stmt->get_result();

while ($row = $r->fetch_assoc()) {
    $summary[$row["type"]] = (float) $row["total"];
}


// GET MONTHLY BUDGET
$stmt = $conn->prepare(
    "SELECT amount
    FROM budgets
    WHERE user_id = ?
    AND month_year = ?"
);

$stmt->bind_param("is", $user_id, $month);
$stmt->execute();

$r = $stmt->get_result();

$budget = $r->num_rows
    ? (float) $r->fetch_assoc()["amount"]
    : 0;


// CALCULATE BALANCE AND BUDGET PROGRESS
$balance = $summary["allowance"] - $summary["expense"];

$remaining = $budget - $summary["expense"];

$percent = $budget > 0
    ? min(100, ($summary["expense"] / $budget) * 100)
    : 0;

$flash = getFlash();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AMS - Dashboard</title>

    <link rel="stylesheet" href="../css/style.css">

    <script src="../js/script.js" defer></script>
</head>

<body>

    <div class="app-shell">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="brand">
                <div class="logo">AMS</div>

                <div>
                    <strong>Allowance</strong>
                    <span>Monitoring System</span>
                </div>
            </div>

            <div class="user-mini">

                <div class="avatar">
                    <?php echo h(strtoupper(substr($_SESSION["full_name"], 0, 1))); ?>
                </div>

                <div>
                    <strong>
                        <?php echo h($_SESSION["full_name"]); ?>
                    </strong>

                    <small>Student account</small>
                </div>

            </div>

            <nav>

                <a class="active" href="dashboard.php">
                    ▦ <span>Dashboard</span>
                </a>

                <a href="record.php">
                    ＋ <span>Add Record</span>
                </a>

                <a href="history.php">
                    ◷ <span>History</span>
                </a>

                <a href="record.php?mode=budget">
                    ◫ <span>Monthly Budget</span>
                </a>

                <a href="security_monitor.php">
                    ◉ <span>Security monitor</span>
                </a>
                <?php if (($_SESSION['role'] ?? 'user') === 'admin'): ?>
                <a href="admin_security.php">
                    🛡 <span>Admin monitoring</span>
                </a>
                <?php endif; ?>

                <a href="change_password.php">
                    🔒 <span>Change password</span>
                </a>

                <a
                    href="../backend/auth_action.php?logout=1"
                    data-confirm="Are you sure you want to logout?"
                >
                    ↪ <span>Logout</span>
                </a>

            </nav>

            <div class="sidebar-tip">
                <strong>Tip</strong>

                <p>
                    Record your allowance and expenses regularly
                    to keep your budget accurate.
                </p>
            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOPBAR -->
            <header class="topbar">

                <div>
                    <p class="eyebrow">
                        <?php echo date("l, F j, Y"); ?>
                    </p>

                    <h1>
                        Good day, <?php echo h($_SESSION["full_name"]); ?>!
                    </h1>
                </div>

                <a class="header-button" href="record.php">
                    ＋ Add record
                </a>

            </header>


            <!-- FLASH MESSAGE -->
            <?php if ($flash): ?>

                <div class="alert <?php echo h($flash["type"]); ?>">
                    <?php echo h($flash["message"]); ?>
                </div>

            <?php endif; ?>


            <!-- SUMMARY CARDS -->
            <section class="stats-grid">

                <div class="stat-card blue">

                    <span>Allowance this month</span>

                    <strong>
                        ₱<?php echo number_format($summary["allowance"], 2); ?>
                    </strong>

                    <small>Money received</small>

                </div>


                <div class="stat-card orange">

                    <span>Expenses this month</span>

                    <strong>
                        ₱<?php echo number_format($summary["expense"], 2); ?>
                    </strong>

                    <small>Money spent</small>

                </div>


                <div class="stat-card green">

                    <span>Current balance</span>

                    <strong>
                        ₱<?php echo number_format($balance, 2); ?>
                    </strong>

                    <small>Allowance less expenses</small>

                </div>

            </section>


            <!-- BUDGET OVERVIEW -->
            <section class="content-grid">

                <div class="panel">

                    <div class="section-heading">

                        <div>
                            <p class="eyebrow">Overview</p>
                            <h2>Budget progress</h2>
                        </div>

                        <a href="record.php?mode=budget" class="text-link">
                            Set budget
                        </a>

                    </div>


                    <?php if ($budget > 0): ?>

                        <div class="budget-line">

                            <span>
                                ₱<?php echo number_format($summary["expense"], 2); ?> spent
                            </span>

                            <strong>
                                ₱<?php echo number_format(max(0, $remaining), 2); ?> left
                            </strong>

                        </div>


                        <div class="progress">
                            <span style="width:<?php echo $percent; ?>%"></span>
                        </div>


                        <p class="muted">
                            You have used
                            <?php echo number_format($percent, 0); ?>%
                            of your ₱<?php echo number_format($budget, 2); ?>
                            budget for <?php echo date("F"); ?>.
                        </p>


                    <?php else: ?>

                        <div class="empty-state">

                            <div class="empty-icon">◫</div>

                            <h3>No budget set yet</h3>

                            <p>
                                Set a monthly budget to see your spending progress.
                            </p>

                            <a
                                class="primary-button small-button"
                                href="record.php?mode=budget"
                            >
                                Set monthly budget
                            </a>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- QUICK NOTE -->
                <div class="panel balance-panel">

                    <p class="eyebrow">Quick note</p>

                    <h2>
                        <?php echo $balance >= 0
                            ? "You're doing well!"
                            : "Watch your spending"; ?>
                    </h2>

                    <p>
                        <?php echo $balance >= 0
                            ? "Keep recording your expenses so your balance stays updated."
                            : "Your expenses are higher than your recorded allowance this month."; ?>
                    </p>

                    <a href="record.php" class="text-link">
                        Add a record →
                    </a>

                </div>

            </section>


            <!-- RECENT TRANSACTIONS -->
            <section class="panel">

                <div class="section-heading">

                    <div>
                        <p class="eyebrow">Activity</p>
                        <h2>Recent transactions</h2>
                    </div>

                    <a href="history.php" class="text-link">
                        View all →
                    </a>

                </div>


                <?php

                $stmt = $conn->prepare(
                    "SELECT
                        type,
                        amount,
                        category,
                        description,
                        transaction_date
                    FROM transactions
                    WHERE user_id = ?
                    ORDER BY transaction_date DESC, id DESC
                    LIMIT 5"
                );

                $stmt->bind_param("i", $user_id);
                $stmt->execute();

                $recent = $stmt->get_result();

                if ($recent->num_rows):

                ?>

                    <div class="table-wrap">

                        <table>

                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Date</th>
                                    <th class="amount-cell">Amount</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php while ($t = $recent->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            <span class="type-pill <?php echo h($t["type"]); ?>">
                                                <?php echo ucfirst($t["type"]); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php echo h($t["category"]); ?>
                                        </td>

                                        <td>
                                            <?php echo h($t["description"] ?: "—"); ?>
                                        </td>

                                        <td>
                                            <?php echo date(
                                                "M j, Y",
                                                strtotime($t["transaction_date"])
                                            ); ?>
                                        </td>

                                        <td class="amount-cell <?php echo $t["type"] === "allowance"
                                            ? "positive"
                                            : "negative"; ?>">

                                            <?php echo $t["type"] === "allowance"
                                                ? "+"
                                                : "-"; ?>₱<?php echo number_format($t["amount"], 2); ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            </tbody>

                        </table>

                    </div>


                <?php else: ?>

                    <div class="empty-state compact">

                        <h3>No transactions yet</h3>

                        <p>
                            Start by adding your allowance or first expense.
                        </p>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</body>
</html>