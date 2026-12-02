<?php

require_once "db_connect.php";
require_once "functions.php";

requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !checkCsrf()) {
    redirectTo("../frontend/dashboard.php");
}

$user_id = (int) $_SESSION["user_id"];
$action = $_POST["action"] ?? "";

if ($action === "save_transaction") {
    $type = $_POST["type"] ?? "expense";
    $amount = (float) ($_POST["amount"] ?? 0);
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $date = $_POST["transaction_date"] ?? date("Y-m-d");

    $valid_types = ["allowance", "expense"];

    if (
        !in_array($type, $valid_types, true) ||
        $amount <= 0 ||
        $category === ""
    ) {
        flash("Please enter a valid amount and category.", "error");
        redirectTo("../frontend/record.php");
    }

    $stmt = $conn->prepare(
        "INSERT INTO transactions
            (user_id, type, amount, category, description, transaction_date)
         VALUES (?, ?, ?, ?, ?, ?)",
    );

    $stmt->bind_param(
        "isdsss",
        $user_id,
        $type,
        $amount,
        $category,
        $description,
        $date,
    );

    $stmt->execute();

    flash(ucfirst($type) . " recorded successfully.", "success");
    redirectTo("../frontend/dashboard.php");
}

if ($action === "save_budget") {
    $month = $_POST["month_year"] ?? date("Y-m");
    $amount = (float) ($_POST["budget_amount"] ?? 0);

    if (!preg_match('/^\d{4}-\d{2}$/', $month) || $amount < 0) {
        flash("Please enter a valid monthly budget.", "error");
        redirectTo("../frontend/record.php?mode=budget");
    }

    $stmt = $conn->prepare(
        "INSERT INTO budgets (user_id, month_year, amount)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE amount = VALUES(amount)",
    );

    $stmt->bind_param("isd", $user_id, $month, $amount);
    $stmt->execute();

    flash("Monthly budget saved successfully.", "success");
    redirectTo("../frontend/dashboard.php");
}

redirectTo("../frontend/dashboard.php");
