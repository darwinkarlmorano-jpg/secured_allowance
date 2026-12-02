<?php
require_once __DIR__ . '/functions.php';

$scope = (string)($_GET['scope'] ?? 'login');
$allowedScopes = ['login', 'register', 'forgot'];

if (!in_array($scope, $allowedScopes, true)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Invalid CAPTCHA scope.';
    exit;
}

unset($_SESSION['captcha_' . $scope]);

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
echo captchaSvg($scope);
