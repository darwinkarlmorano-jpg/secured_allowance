<?php
// Automatic logout after inactivity. Fixed project setting: 15 minutes.
const IDLE_TIMEOUT_SECONDS = 900;

function enforceIdleTimeout(): void
{
    if (empty($_SESSION['user_id'])) {
        return;
    }

    $now = time();
    $lastActivity = (int)($_SESSION['last_activity'] ?? $now);

    if (($now - $lastActivity) >= IDLE_TIMEOUT_SECONDS) {
        $userId = (int)$_SESSION['user_id'];
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
        $target = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/backend/') !== false)
            ? '../frontend/index.php?timeout=1'
            : 'index.php?timeout=1';
        header('Location: '.$target);
        exit();
    }

    $_SESSION['last_activity'] = $now;
}

enforceIdleTimeout();
?>
