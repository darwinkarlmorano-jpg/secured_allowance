<?php

require_once "../backend/db_connect.php";
require_once "../backend/functions.php";

requireLogin();

$flash = getFlash();

$budgetMode = ($_GET["mode"] ?? "") === "budget";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        AMS - <?php echo $budgetMode ? "Budget" : "Add Record"; ?>
    </title>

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

                <a
                    class="<?php echo !$budgetMode ? "active" : ""; ?>"
                    href="record.php"
                >
                    ＋ <span>Add Record</span>
                </a>

                <a href="history.php">
                    ◷ <span>History</span>
                </a>

                <a
                    class="<?php echo $budgetMode ? "active" : ""; ?>"
                    href="record.php?mode=budget"
                >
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
                    <p class="eyebrow">Money management</p>

                    <h1>
                        <?php echo $budgetMode
                            ? "Monthly budget"
                            : "Add a record"; ?>
                    </h1>
                </div>

                <a class="header-button" href="dashboard.php">
                    Back to dashboard
                </a>

            </header>


            <!-- FLASH MESSAGE -->
            <?php if ($flash): ?>

                <div class="alert <?php echo h($flash["type"]); ?>">
                    <?php echo h($flash["message"]); ?>
                </div>

            <?php endif; ?>


            <!-- RECORD FORM PANEL -->
            <section class="panel narrow-panel">

                <div class="section-heading">

                    <div>

                        <p class="eyebrow">
                            <?php echo $budgetMode
                                ? "Planning"
                                : "Money movement"; ?>
                        </p>

                        <h2>
                            <?php echo $budgetMode
                                ? "Set your monthly budget"
                                : "Record allowance or expense"; ?>
                        </h2>

                    </div>

                </div>


                <!-- MONTHLY BUDGET FORM -->
                <?php if ($budgetMode): ?>

                    <form
                        method="POST"
                        action="../backend/record_action.php"
                        class="record-form"
                        data-validate
                    >

                        <?php echo csrfField(); ?>

                        <input
                            type="hidden"
                            name="action"
                            value="save_budget"
                        >

                        <label>
                            Month

                            <input
                                type="month"
                                name="month_year"
                                value="<?php echo date("Y-m"); ?>"
                                required
                            >
                        </label>


                        <label>
                            Budget amount (₱)

                            <input
                                type="number"
                                name="budget_amount"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                                required
                            >
                        </label>


                        <button
                            class="primary-button full-width"
                            type="submit"
                        >
                            Save monthly budget
                        </button>

                    </form>


                <?php else: ?>


                    <!-- ALLOWANCE AND EXPENSE FORM -->
                    <form
                        method="POST"
                        action="../backend/record_action.php"
                        class="record-form"
                        data-validate
                    >

                        <?php echo csrfField(); ?>

                        <input
                            type="hidden"
                            name="action"
                            value="save_transaction"
                        >


                        <label>
                            Record type

                            <select name="type">

                                <option value="allowance">
                                    Allowance received
                                </option>

                                <option value="expense">
                                    Expense
                                </option>

                            </select>
                        </label>


                        <label>
                            Amount (₱)

                            <input
                                type="number"
                                name="amount"
                                min="0.01"
                                step="0.01"
                                placeholder="0.00"
                                required
                            >
                        </label>


                        <label>
                            Category

                            <select name="category" required>

                                <option value="">
                                    Choose a category
                                </option>

                                <option>Food</option>
                                <option>Transportation</option>
                                <option>School needs</option>
                                <option>Load / Internet</option>
                                <option>Personal</option>
                                <option>Other</option>

                            </select>
                        </label>


                        <label>
                            Date

                            <input
                                type="date"
                                name="transaction_date"
                                value="<?php echo date("Y-m-d"); ?>"
                                required
                            >
                        </label>


                        <label class="full-width">
                            Description
                            <span class="optional">(optional)</span>

                            <input
                                type="text"
                                name="description"
                                maxlength="255"
                                placeholder="e.g. Weekly allowance or lunch"
                            >
                        </label>


                        <p class="form-total full-width">
                            Amount preview:
                            <strong id="amountPreview">₱0.00</strong>
                        </p>


                        <button
                            class="primary-button full-width"
                            type="submit"
                        >
                            Save record
                        </button>

                    </form>

                <?php endif; ?>

            </section>

        </main>

    </div>

</body>
</html>