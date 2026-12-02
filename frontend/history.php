<?php

require_once "../backend/db_connect.php";
require_once "../backend/functions.php";

requireLogin();

$flash = getFlash();
$user_id = (int) $_SESSION["user_id"];


// GET ALL TRANSACTION RECORDS
$stmt = $conn->prepare(
    "SELECT
        type,
        amount,
        category,
        description,
        transaction_date
    FROM transactions
    WHERE user_id = ?
    ORDER BY transaction_date DESC, id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$records = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AMS - History</title>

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


            <!-- USER INFORMATION -->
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


            <!-- NAVIGATION -->
            <nav>

                <a href="dashboard.php">
                    ▦ <span>Dashboard</span>
                </a>

                <a href="record.php">
                    ＋ <span>Add Record</span>
                </a>

                <a class="active" href="history.php">
                    ◷ <span>History</span>
                </a>

                <a href="record.php?mode=budget">
                    ◫ <span>Monthly Budget</span>
                </a>

                <a href="security_monitor.php">
                    ◉ <span>Security monitor</span>
                </a>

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

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOPBAR -->
            <header class="topbar">

                <div>
                    <p class="eyebrow">Your activity</p>
                    <h1>Transaction history</h1>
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


            <!-- TRANSACTION HISTORY -->
            <section class="panel">

                <div class="section-heading">

                    <div>
                        <p class="eyebrow">All records</p>
                        <h2>Allowance and expenses</h2>
                    </div>

                    <span class="muted">
                        <?php echo $records->num_rows; ?> record(s)
                    </span>

                </div>


                <?php if ($records->num_rows): ?>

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

                                <?php while ($t = $records->fetch_assoc()): ?>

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

                    <div class="empty-state">

                        <h3>No records yet</h3>

                        <p>
                            Your saved allowance and expense records
                            will appear here.
                        </p>

                        <a
                            class="primary-button small-button"
                            href="record.php"
                        >
                            Add first record
                        </a>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</body>
</html>