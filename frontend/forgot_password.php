<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

$flash = getFlash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>AMS - Forgot Password</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/script.js" defer></script>
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="logo">AMS</div>
        <h1>Reset your password</h1>
        <p class="auth-subtitle">Enter your registered email. The response is intentionally generic to prevent account enumeration.</p>
        <?php if ($flash): ?>
            <div class="alert <?php echo h($flash['type']); ?>"><?php echo h($flash['message']); ?></div>
        <?php endif; ?>
        <form method="post" action="../backend/password_action.php" class="login-form">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="forgot_start">
            <label>
                Username or email
                <input type="text" name="email" required>
            </label>
            <div class="captcha-field">
                <label for="forgot-captcha">CAPTCHA</label>
                <div class="captcha-box">
                    <div class="captcha-art" data-captcha-art role="img" aria-label="Visual CAPTCHA code"><?php echo captchaSvg('forgot'); ?></div>
                    <button class="captcha-refresh" type="button" data-captcha-refresh="forgot" onclick="return refreshCaptcha(this)" aria-label="Get a new CAPTCHA">New CAPTCHA</button>
                </div>
                <small class="captcha-status" data-captcha-status aria-live="polite"></small>
                <input id="forgot-captcha" type="text" name="captcha" maxlength="6" minlength="6" pattern="[A-Za-z0-9]{6}" autocomplete="off" required>
            </div>
            <button class="primary-button" type="submit">Send reset link</button>
        </form>
        <p class="auth-footer"><a href="index.php">Return to login</a></p>
    </div>
</div>
</body>
</html>
