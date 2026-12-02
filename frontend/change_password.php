<?php

require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

requireLogin();

$flash = getFlash();

?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>AMS - Change Password</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <div class="auth-page">
        <div class="auth-card">

            <div class="logo">AMS</div>

            <h1>Change password</h1>

            <?php if ($flash): ?>
                <div class="alert <?php echo h($flash['type']); ?>">
                    <?php echo h($flash['message']); ?>
                </div>
            <?php endif; ?>

            <form
                method="post"
                action="../backend/password_action.php"
                class="login-form"
            >

                <?php echo csrfField(); ?>

                <input
                    type="hidden"
                    name="action"
                    value="change"
                >

                <label>
                    Current password
                    <input
                        type="password"
                        name="current_password"
                        required
                    >
                </label>

                <label>
                    New password
                    <input
                        type="password"
                        name="password"
                        required
                    >
                </label>

                <label>
                    Confirm new password
                    <input
                        type="password"
                        name="confirm_password"
                        required
                    >
                </label>

                <button class="primary-button" type="submit">
                    Update password
                </button>

            </form>

            <p class="auth-footer">
                <a href="dashboard.php">Back to dashboard</a>
            </p>

        </div>
    </div>

</body>
</html>