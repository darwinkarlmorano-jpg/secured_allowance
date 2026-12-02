<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$flash = getFlash();
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AMS - Set Password</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="logo">AMS</div>

            <h1>Set a new password</h1>

            <?php if ($flash): ?>
                <div class="alert <?php echo h($flash['type']); ?>">
                    <?php echo h($flash['message']); ?>
                </div>
            <?php endif; ?>

            <form method="post"
                  action="../backend/password_action.php"
                  class="login-form">

                <?php echo csrfField(); ?>

                <input type="hidden" name="action" value="reset">

                <input type="hidden"
                       name="token"
                       value="<?php echo h($token); ?>">

                <label>
                    New password
                    <input type="password" name="password" required>
                </label>

                <label>
                    Confirm password
                    <input type="password" name="confirm_password" required>
                </label>

                <button class="primary-button" type="submit">
                    Change password
                </button>
            </form>
        </div>
    </div>
</body>
</html>