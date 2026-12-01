<?php
/**
 * Session Logout Handler
 * Fluxinet Platform
 */

session_start();

// Unset all active session variables
$_SESSION = array();

// Destroy session cookie on client browser if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session data on server
session_destroy();

// Redirect back to login page
header('Location: login.php?status=logged_out');
exit;