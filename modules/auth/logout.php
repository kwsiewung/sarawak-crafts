<?php

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

auth_start_session();
auth_assert_csrf();

$cookie = session_get_cookie_params();
unset($cookie['lifetime']);
$cookie['expires'] = time() - 3600;
setcookie(session_name(), '', $cookie);
$_SESSION = [];
session_destroy();

auth_redirect('modules/auth/login.php');
