<?php
require_once 'db_connect.php';
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !checkCsrf()) {
    flash('Invalid security token. Please try again.', 'error');
    redirectTo('../frontend/register.php');
}

$name = trim((string)($_POST['full_name'] ?? ''));
$nameLength = preg_match_all('/./us', $name);
$validName = $nameLength !== false
    && $nameLength >= 1
    && $nameLength <= MAX_NAME_LENGTH
    && preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\p{Zs}.\'’\-]*$/u', $name) === 1;
$age = filter_var($_POST['age'] ?? null, FILTER_VALIDATE_INT);
$birthdate = trim($_POST['birthdate'] ?? '');
$username = strtolower(trim($_POST['username'] ?? ''));
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';
$questionIds = [(int)($_POST['question_1'] ?? 0), (int)($_POST['question_2'] ?? 0), (int)($_POST['question_3'] ?? 0)];
$answers = [trim($_POST['answer_1'] ?? ''), trim($_POST['answer_2'] ?? ''), trim($_POST['answer_3'] ?? '')];
$captchaValid = checkCaptcha('register');
$privacyConsent = isset($_POST['privacy_consent']) && $_POST['privacy_consent'] === '1';
$error = '';

$birthDateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate);
$birthDateErrors = DateTimeImmutable::getLastErrors();
$validBirthdate = $birthDateObject !== false && ($birthDateErrors === false || ($birthDateErrors['warning_count'] === 0 && $birthDateErrors['error_count'] === 0)) && $birthDateObject->format('Y-m-d') === $birthdate;
$today = new DateTimeImmutable('today');
$calculatedAge = $validBirthdate ? $birthDateObject->diff($today)->y : 0;

if (!$privacyConsent) {
    $error = 'You must agree to the Privacy Notice to register.';
} elseif (!$captchaValid) {
    $error = 'Invalid CAPTCHA. Please enter the displayed code.';
}

if ($error === '' && (!$validName || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $error = 'Full name must contain 1-50 valid characters and email must be valid.';
} elseif ($error === '' && (!$validBirthdate || $birthDateObject > $today || $calculatedAge < 13 || $calculatedAge > 120 || !is_int($age) || $age < 13 || $age > 120 || $age !== $calculatedAge)) {
    $error = 'Enter a valid birthdate and age between 13 and 120 that match each other.';
} elseif ($error === '' && (strlen($username) < MIN_USERNAME_LENGTH || strlen($username) > MAX_USERNAME_LENGTH || !preg_match('/^[a-z0-9._]+$/', $username))) {
    $error = 'Username must be 6-20 characters using lowercase letters, numbers, dot, or underscore.';
} elseif ($error === '' && (strlen($password) < MIN_PASSWORD_LENGTH || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password))) {
    $error = 'Password needs 8+ characters, uppercase, lowercase, number, and special character.';
} elseif ($error === '' && $password !== $confirm) {
    $error = 'Passwords do not match.';
} elseif ($error === '' && (count(array_unique($questionIds)) !== 3 || in_array(0, $questionIds, true) || in_array('', $answers, true) || count(array_filter($answers, static function ($answer) { return !preg_match('/^[A-Za-z ]{2,50}$/', $answer) || strpos($answer, '  ') !== false; })) > 0)) {
    $error = 'Choose 3 different authentication questions and answer all of them.';
} elseif ($error === '') {
    $placeholders = implode(',', array_fill(0, 3, '?'));
    [$questionOne, $questionTwo, $questionThree] = $questionIds;
    $statement = $conn->prepare("SELECT COUNT(*) AS total FROM security_questions WHERE id IN ({$placeholders})");
    $statement->bind_param('iii', $questionOne, $questionTwo, $questionThree);
    $statement->execute();
    $questionCount = (int)$statement->get_result()->fetch_assoc()['total'];
    if ($questionCount !== 3) $error = 'Choose 3 questions from the available authentication-question bank.';
}

if ($error === '') {
    $statement = $conn->prepare('SELECT id FROM users WHERE email=? OR username=?');
    $statement->bind_param('ss', $email, $username);
    $statement->execute();
    if ($statement->get_result()->num_rows) $error = 'Email or username is already registered.';
}

if ($error !== '') {
    audit($conn, 'REGISTER_FAILED', $email, null, $error);
    flash($error, 'error');
    redirectTo('../frontend/register.php');
}

$conn->begin_transaction();
try {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $statement = $conn->prepare('INSERT INTO users(full_name,age,birthdate,username,email,password,email_verified,privacy_consent_at) VALUES(?,?,?,?,?,?,1,NOW())');
    $statement->bind_param('sissss', $name, $age, $birthdate, $username, $email, $passwordHash);
    if (!$statement->execute()) throw new Exception('user');
    $userId = $conn->insert_id;

    $statement = $conn->prepare('INSERT INTO user_security_questions(user_id,question_id,answer_hash) VALUES(?,?,?)');
    for ($i = 0; $i < 3; $i++) {
        $answerHash = password_hash(strtolower($answers[$i]), PASSWORD_DEFAULT);
        $statement->bind_param('iis', $userId, $questionIds[$i], $answerHash);
        if (!$statement->execute()) throw new Exception('questions');
    }
    $conn->commit();
} catch (Throwable $exception) {
    $conn->rollback();
    flash('Registration failed. Please try again.', 'error');
    redirectTo('../frontend/register.php');
}

audit($conn, 'REGISTERED', $email, $userId, 'Account created and email marked verified');
flash('Registration successful. You can now log in using your new account. Login OTP verification will still be required.', 'success');
redirectTo('../frontend/index.php');
?>
