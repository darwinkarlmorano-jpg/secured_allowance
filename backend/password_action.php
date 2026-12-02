<?php require_once 'db_connect.php';require_once 'functions.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!checkCsrf()){flash('Invalid security token.','error');redirectTo('../frontend/index.php');}$action=$_POST['action']??'';

function sendReset(mysqli $db, int $uid, string $email): void {
    // Invalidate previous unused reset links for this account.
    $invalidate = $db->prepare(
        'UPDATE password_resets
         SET used_at = NOW()
         WHERE user_id = ? AND used_at IS NULL'
    );
    $invalidate->bind_param('i', $uid);
    $invalidate->execute();

    // Generate a new cryptographically secure reset token.
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);

    $s = $db->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))'
    );
    $s->bind_param('is', $uid, $hash);
    $s->execute();

    $link = 'http://localhost/secured_allowance/frontend/reset_password.php?token='
        . urlencode($token);

    sendSecurityEmail(
        $email,
        'AMS password reset',
        'Use this link within 15 minutes: ' . $link
    );

    audit($db, 'password_reset_requested', $email, $uid);
}

if($action==='forgot'||$action==='forgot_start'){if(!checkCaptcha('forgot')){audit($conn,'CAPTCHA_FAILED',null);flash('Invalid CAPTCHA. Please try again.','error');redirectTo('../frontend/forgot_password.php');}$email=strtolower(trim($_POST['email']??''));$s=$conn->prepare('SELECT id,email FROM users WHERE (email=? OR username=?) AND is_active=1');$s->bind_param('ss',$email,$email);$s->execute();$u=$s->get_result()->fetch_assoc();if($u){$s=$conn->prepare('SELECT question_id FROM user_security_questions WHERE user_id=?');$s->bind_param('i',$u['id']);$s->execute();$hasQuestions=$s->get_result()->num_rows===3;if($hasQuestions){$_SESSION['forgot_user_id']=(int)$u['id'];$_SESSION['forgot_email']=$u['email'];redirectTo('../frontend/forgot_questions.php');}sendReset($conn,(int)$u['id'],$u['email']);}flash('If the email is registered, continue with the verification instructions.','success');if($u&&$hasQuestions)redirectTo('../frontend/forgot_questions.php');redirectTo('../frontend/forgot_password.php');}
if($action==='verify_questions'){if(empty($_SESSION['forgot_user_id'])){flash('Forgot-password session expired.','error');redirectTo('../frontend/forgot_password.php');}$uid=(int)$_SESSION['forgot_user_id'];$ids=[(int)($_POST['question_1']??0),(int)($_POST['question_2']??0),(int)($_POST['question_3']??0)];$answers=[strtolower(trim($_POST['answer_1']??'')),strtolower(trim($_POST['answer_2']??'')),strtolower(trim($_POST['answer_3']??''))];$s=$conn->prepare('SELECT question_id,answer_hash FROM user_security_questions WHERE user_id=?');$s->bind_param('i',$uid);$s->execute();$r=$s->get_result();$stored=[];while($x=$r->fetch_assoc())$stored[(int)$x['question_id']]=$x['answer_hash'];$valid=count(array_unique($ids))===3;for($i=0;$i<3;$i++){$valid=$valid&&!empty($stored[$ids[$i]])&&$answers[$i]!==''&&password_verify($answers[$i],$stored[$ids[$i]]);}if(!$valid){audit($conn,'password_questions_failed',$_SESSION['forgot_email']??null,$uid);flash('The authentication answers did not match.','error');redirectTo('../frontend/forgot_questions.php');}sendReset($conn,$uid,$_SESSION['forgot_email']);unset($_SESSION['forgot_user_id'],$_SESSION['forgot_email']);flash('Authentication verified. Check your email/log file for the reset link.','success');redirectTo('../frontend/forgot_password.php');}
if($action==='reset'){$token=$_POST['token']??'';$pass=$_POST['password']??'';$confirm=$_POST['confirm_password']??'';$hash=hash('sha256',$token);$s=$conn->prepare('SELECT id,user_id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() ORDER BY id DESC LIMIT 1');$s->bind_param('s',$hash);$s->execute();$r=$s->get_result();if(!$r->num_rows||$pass!==$confirm||strlen($pass)<MIN_PASSWORD_LENGTH||!preg_match('/[A-Z]/',$pass)||!preg_match('/[a-z]/',$pass)||!preg_match('/[0-9]/',$pass)||!preg_match('/[^a-zA-Z0-9]/',$pass)){flash('Invalid/expired link or weak/mismatched password.','error');redirectTo('../frontend/reset_password.php?token='.urlencode($token));}$x=$r->fetch_assoc();if(passwordWasRecentlyUsed($conn,(int)$x['user_id'],$pass)){flash('You cannot reuse a recent password.','error');redirectTo('../frontend/reset_password.php?token='.urlencode($token));}$ph=password_hash($pass,PASSWORD_DEFAULT);rememberPassword($conn,(int)$x['user_id'],$ph);$u=$conn->prepare('UPDATE users SET password=? WHERE id=?');$u->bind_param('si',$ph,$x['user_id']);$u->execute();$u=$conn->prepare('UPDATE password_resets SET used_at=NOW() WHERE id=?');$u->bind_param('i',$x['id']);$u->execute();audit($conn,'PASSWORD_CHANGED',null,(int)$x['user_id']);flash('Password changed. Please log in again.','success');redirectTo('../frontend/index.php');}
if($action==='change'){requireLogin();$old=$_POST['current_password']??'';$pass=$_POST['password']??'';$confirm=$_POST['confirm_password']??'';$u=currentUser($conn);$s=$conn->prepare('SELECT password FROM users WHERE id=?');$s->bind_param('i',$u['id']);$s->execute();$row=$s->get_result()->fetch_assoc();if(!password_verify($old,$row['password'])||passwordWasRecentlyUsed($conn,(int)$u['id'],$pass)||$pass!==$confirm||strlen($pass)<MIN_PASSWORD_LENGTH||!preg_match('/[A-Z]/',$pass)||!preg_match('/[a-z]/',$pass)||!preg_match('/[0-9]/',$pass)||!preg_match('/[^a-zA-Z0-9]/',$pass)){flash('Current password is incorrect or the new password is weak.','error');redirectTo('../frontend/change_password.php');}$ph=password_hash($pass,PASSWORD_DEFAULT);rememberPassword($conn,(int)$u['id'],$ph);$s=$conn->prepare('UPDATE users SET password=? WHERE id=?');$s->bind_param('si',$ph,$u['id']);$s->execute();sendSecurityEmail($u['email'],'AMS password changed','Your password was changed. If this was not you, use Forgot password immediately.');audit($conn,'PASSWORD_CHANGED',$u['email'],(int)$u['id']);flash('Password changed successfully.','success');redirectTo('../frontend/dashboard.php');}
redirectTo('../frontend/index.php');
?>
