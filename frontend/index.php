
<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

if (isset($_SESSION['user_id'])) {
    redirectTo('dashboard.php');
}

$flash = getFlash();

if (isset($_GET['timeout'])) {
    $flash = [
        'message' => 'You were logged out after 15 minutes of inactivity.',
        'type' => 'info'
    ];
}

$showForgot = !empty($_SESSION['show_forgot']);
unset($_SESSION['show_forgot']);
$lockoutUntil = (int)($_SESSION['lockout_until'] ?? 0);
$lockoutSeconds = max(0, $lockoutUntil - time());
if ($lockoutSeconds <= 0) {
    unset($_SESSION['lockout_until']);
    $lockoutSeconds = 0;
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>AMS - Login</title>

    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/script.js" defer></script>
</head>

<body>
    <div class="auth-page">
        <div class="auth-card">

            <div class="logo">AMS</div>

            <p class="eyebrow center">
                Simple money tracker
            </p>

            <h1>Allowance Monitoring System</h1>

            <p class="auth-subtitle">
                Track your allowance, expenses, and monthly budget in one place. A 6-digit OTP will be sent to your verified email after your password is accepted.
            </p>

            <?php if ($flash): ?>
                <div class="alert <?php echo h($flash['type']); ?>">
                    <?php echo h($flash['message']); ?>
                </div>
            <?php endif; ?>
            <?php if ($lockoutSeconds > 0): ?>
                <div class="alert error lockout-alert" role="alert" aria-live="assertive">
                    Account temporarily locked. Please wait
                    <strong id="lockoutSeconds"><?php echo $lockoutSeconds; ?></strong>
                    second<?php echo $lockoutSeconds === 1 ? '' : 's'; ?> before trying again.
                </div>
            <?php endif; ?>

            <form
                method="post"
                action="../backend/auth_action.php"
                class="login-form"
                data-validate<?php echo $lockoutSeconds > 0 ? ' data-lockout-seconds="' . $lockoutSeconds . '"' : ''; ?>
            >
                <?php echo csrfField(); ?>

                <label>
                    Username or email
                    <input
                        type="text"
                        name="identifier"
                        placeholder="username or you@example.com"
                        required
                        autocomplete="username"
                    >
                </label>

                <label>
                    Password
                    <input
                        type="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >
                </label>

                <div class="captcha-field">
                    <label for="login-captcha">CAPTCHA</label>
                    <div class="captcha-box">
                        <div class="captcha-art" data-captcha-art role="img" aria-label="Visual CAPTCHA code"><?php echo captchaSvg(); ?></div>
                        <button class="captcha-refresh" type="button" data-captcha-refresh="login" onclick="return refreshCaptcha(this)" aria-label="Get a new CAPTCHA">New CAPTCHA</button>
                    </div>
                    <small class="captcha-status" data-captcha-status aria-live="polite"></small>
                    <input id="login-captcha" type="text" name="captcha" maxlength="6" minlength="6" pattern="[A-Za-z0-9]{6}" autocomplete="off" placeholder="Enter the 6 characters" required>
                </div>

                <button class="primary-button" type="submit"<?php echo $lockoutSeconds > 0 ? ' disabled' : ''; ?>>
                    Login to dashboard
                </button>
            </form>

            <?php if ($showForgot): ?>
                <p class="auth-footer">
                    <a href="forgot_password.php">Forgot Password?</a>
                </p>
            <?php endif; ?>

            <p class="auth-footer">
                Don't have an account?
                <a href="register.php">Create one</a>
            </p>

        </div>
    </div>
</body>
</html>
