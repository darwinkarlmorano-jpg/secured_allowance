<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

$purpose = $_GET['purpose'] ?? 'login';
$flash = getFlash();

$email = $purpose === 'login'
    ? ($_SESSION['pending_login_email'] ?? '')
    : ($_SESSION['pending_email'] ?? '');

if (!$email) {
    redirectTo('index.php');
}
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AMS - Verification</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="logo">AMS</div>

            <p class="eyebrow center">Security verification</p>

            <h1>
                <?php echo $purpose === 'login'
                    ? 'Enter login OTP'
                    : 'Verify your email'; ?>
            </h1>

            <p class="auth-subtitle">
                A six-digit code was sent to <?php echo h($email); ?>.
                It expires in <?php echo OTP_MINUTES; ?> minutes.
            </p>

            <?php if ($flash): ?>
                <div class="alert <?php echo h($flash['type']); ?>">
                    <?php echo h($flash['message']); ?>
                </div>
            <?php endif; ?>

            <form method="post"
                  action="../backend/otp_action.php"
                  class="login-form">

                <?php echo csrfField(); ?>

                <input type="hidden"
                       name="purpose"
                       value="<?php echo h($purpose); ?>">

                <label>
                    One-time password
                    <input
                        type="text"
                        name="otp"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        required
                        autofocus
                    >
                </label>

                <button class="primary-button" type="submit">
                    Verify code
                </button>
            </form>

            <?php $otpStatus = otpResendStatus($purpose); ?>
            <form method="post" action="../backend/otp_action.php" class="login-form" style="margin-top:12px">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="resend">
                <input type="hidden" name="purpose" value="<?php echo h($purpose); ?>">
                <button class="header-button" type="submit" <?php echo !$otpStatus['allowed'] ? 'disabled' : ''; ?>>Resend OTP<?php echo !$otpStatus['allowed'] && $otpStatus['wait'] ? ' ('.$otpStatus['wait'].'s)' : ''; ?></button>
            </form>
            <p class="auth-footer">
                <a href="index.php">Return to login</a>
            </p>
        </div>
    </div>
</body>
</html>