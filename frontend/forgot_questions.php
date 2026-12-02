
<?php

require_once '../backend/db_connect.php';
require_once '../backend/functions.php';

if (empty($_SESSION['forgot_user_id'])) {
    redirectTo('forgot_password.php');
}

$flash = getFlash();
$uid = (int) $_SESSION['forgot_user_id'];

$s = $conn->prepare(
    'SELECT sq.id, sq.question_text
     FROM security_questions sq
     JOIN user_security_questions usq
     ON usq.question_id = sq.id
     WHERE usq.user_id = ?
     ORDER BY sq.id'
);

$s->bind_param('i', $uid);
$s->execute();

$questions = [];
$r = $s->get_result();

while ($q = $r->fetch_assoc()) {
    $questions[] = $q;
}

?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>AMS - Authentication Questions</title>

    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/script.js" defer></script>
</head>

<body>

    <div class="auth-page">
        <div class="auth-card">

            <div class="logo">AMS</div>

            <h1>Verify your identity</h1>

            <p class="auth-subtitle">
                Answer all three authentication questions to receive a password-reset link.
            </p>

            <div class="auth-help" role="note">
                <strong>Need an example?</strong>
                <p>If the question asks for your first pet's name, an answer could be <em>Bingo</em>. If it asks for your elementary school, enter the school name, such as <em>Riverside Elementary</em>. Use the same answer you entered when you registered.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert <?php echo h($flash['type']); ?>">
                    <?php echo h($flash['message']); ?>
                </div>
            <?php endif; ?>

            <form method="post"
                  action="../backend/password_action.php"
                  class="login-form">

                <?php echo csrfField(); ?>

                <input type="hidden"
                       name="action"
                       value="verify_questions">

                <?php for ($i = 1; $i <= 3; $i++): ?>

                    <label>
                        Question <?php echo $i; ?>

                        <select class="security-question-select" name="question_<?php echo $i; ?>" required>
                            <option value="">
                                Choose your saved question
                            </option>

                            <?php foreach ($questions as $q): ?>
                                <option value="<?php echo (int) $q['id']; ?>">
                                    <?php echo h($q['question_text']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </label>

                    <label>
                        Answer <?php echo $i; ?>

                        <input class="security-answer-input" type="text"
                               name="answer_<?php echo $i; ?>"
                               placeholder="Choose a question to see an answer example"
                               required>
                    </label>

                <?php endfor; ?>

                <button class="primary-button" type="submit">
                    Verify answers
                </button>

            </form>

            <p class="auth-footer">
                <a href="index.php">Return to login</a>
            </p>

        </div>
    </div>

</body>
</html>
