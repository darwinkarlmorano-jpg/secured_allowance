<?php
require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

$flash = getFlash();
$questions = [];
$qr = $conn->query('SELECT id,question_text FROM security_questions ORDER BY id');
while ($q = $qr->fetch_assoc()) $questions[] = $q;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>AMS - Register</title>
    <link rel="stylesheet" href="../css/style.css?v=20261124-4">
    <script src="../js/script.js?v=20261124-4" defer></script>
</head>
<body>
<div class="auth-page auth-page-register">
    <div class="auth-card auth-card-register">
        <div class="logo">AMS</div>
        <p class="eyebrow center">Create your secure account</p>
        <h1>Register for AMS</h1>
        <p class="auth-subtitle">Complete the three steps below. After registration, you can log in immediately; a login OTP will still protect your account.</p>
        <?php if ($flash): ?>
            <div class="alert <?php echo h($flash['type']); ?>" role="alert"><?php echo h($flash['message']); ?></div>
        <?php endif; ?>

        <div class="register-progress" data-register-progress aria-label="Registration progress">
            <div class="register-progress-item is-active" data-progress-item="1"><span>1</span><strong>Personal Info</strong></div>
            <div class="register-progress-line"></div>
            <div class="register-progress-item" data-progress-item="2"><span>2</span><strong>Account</strong></div>
            <div class="register-progress-line"></div>
            <div class="register-progress-item" data-progress-item="3"><span>3</span><strong>Security</strong></div>
        </div>

        <form method="post" action="../backend/register_action.php" class="login-form register-form" data-validate data-register-wizard>
            <?php echo csrfField(); ?>

            <section class="register-step is-active" data-register-step="1" aria-labelledby="step-one-title">
                <div class="step-heading">
                    <p class="eyebrow">Step 1 of 3</p>
                    <h2 id="step-one-title">Personal information</h2>
                    <p>Tell us a little about yourself so your account profile is complete.</p>
                </div>
                <div class="step-fields">
                    <label>Full name<input type="text" name="full_name" maxlength="50" placeholder="Your full name" autocomplete="name" required></label>
                    <label>Age<input type="number" name="age" min="13" max="120" placeholder="e.g. 21" inputmode="numeric" required></label>
                    <label class="form-span-2">Birthdate<input type="date" name="birthdate" max="<?php echo date('Y-m-d'); ?>" autocomplete="bday" required><small class="field-hint">You must be at least 13 years old to create an account.</small></label>
                </div>
                <button class="primary-button step-next" type="button" data-next-step="2">Continue to account details</button>
            </section>

            <section class="register-step" data-register-step="2" aria-labelledby="step-two-title" hidden>
                <div class="step-heading">
                    <p class="eyebrow">Step 2 of 3</p>
                    <h2 id="step-two-title">Account details</h2>
                    <p>Use a unique username and an email address you can access for OTP verification.</p>
                </div>
                <div class="step-fields">
                    <label>Username<input type="text" name="username" minlength="6" maxlength="20" pattern="[a-zA-Z0-9._]+" placeholder="6-20 characters" autocomplete="username" required><small class="field-hint">Lowercase letters, numbers, dot, or underscore.</small></label>
                    <label>Email<input type="email" name="email" placeholder="you@example.com" autocomplete="email" required><small class="field-hint">The OTP will be sent to this address.</small></label>
                    <label>Password<input type="password" name="password" minlength="8" placeholder="Create a strong password" autocomplete="new-password" required></label>
                    <label>Confirm password<input type="password" name="confirm_password" placeholder="Repeat your password" autocomplete="new-password" required></label>
                    <p class="password-info form-span-2">Minimum 8 characters with uppercase, lowercase, number, and special character.</p>
                </div>
                <div class="step-actions">
                    <button class="secondary-button" type="button" data-prev-step="1">Back</button>
                    <button class="primary-button" type="button" data-next-step="3">Continue to security questions</button>
                </div>
            </section>

            <section class="register-step" data-register-step="3" aria-labelledby="step-three-title" hidden>
                <div class="step-heading">
                    <p class="eyebrow">Step 3 of 3</p>
                    <h2 id="step-three-title">Authentication questions</h2>
                    <p>Choose three different questions and remember your answers. They are used for password recovery. After you register, you can log in right away.</p>
                </div>
                <div class="question-grid form-span-2">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <div class="question-pair">
                            <label>Authentication question <?php echo $i; ?>
                                <select class="security-question-select" name="question_<?php echo $i; ?>" required>
                                    <option value="">Choose a different question</option>
                                    <?php foreach ($questions as $q): ?>
                                        <option value="<?php echo (int)$q['id']; ?>"><?php echo h($q['question_text']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Answer <?php echo $i; ?>
                                <input class="security-answer-input" type="text" name="answer_<?php echo $i; ?>" minlength="2" maxlength="50" pattern="[A-Za-z ]{2,50}" placeholder="Choose a question first" required>
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
                <div class="privacy-row form-span-2">
                    <p><a href="privacy_notice.php" target="_blank" rel="noopener">Read the Privacy Notice</a></p>
                    <label><input type="checkbox" name="privacy_consent" value="1" required> I have read the Privacy Notice and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173).</label>
                </div>
                <div class="captcha-field">
                    <label for="register-captcha">CAPTCHA</label>
                    <div class="captcha-box">
                        <div class="captcha-art" data-captcha-art role="img" aria-label="Visual CAPTCHA code"><?php echo captchaSvg('register'); ?></div>
                        <button class="captcha-refresh" type="button" data-captcha-refresh="register" onclick="return refreshCaptcha(this)" aria-label="Get a new CAPTCHA">New CAPTCHA</button>
                    </div>
                    <small class="captcha-status" data-captcha-status aria-live="polite"></small>
                    <input id="register-captcha" type="text" name="captcha" maxlength="6" minlength="6" pattern="[A-Za-z0-9]{6}" autocomplete="off" placeholder="Enter the 6 characters" required>
                </div>
                <div class="step-actions">
                    <button class="secondary-button" type="button" data-prev-step="2">Back</button>
                    <button class="primary-button register-submit" type="submit">Create account and continue to login</button>
                </div>
            </section>
        </form>
        <p class="auth-footer">Already have an account? <a href="index.php">Login</a></p>
    </div>
</div>
</body>
</html>
